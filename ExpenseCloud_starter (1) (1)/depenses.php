<?php
require_once __DIR__ . '/includes/auth.php';
requirePage();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/csrf.php';
$_SESSION['user_id'] = utilisateur()['id'];
if (!isset($pdo) && isset($db)) { $pdo = $db; }
$message = "";
$edit = null;

// Dossier uploads/
$dossier_uploads = __DIR__ . '/uploads';
if (!is_dir($dossier_uploads)) { mkdir($dossier_uploads, 0777, true); }

if (isset($_GET['edit'])) {
    $s = $pdo->prepare("SELECT * FROM depenses WHERE id = ?");
    $s->execute([$_GET['edit']]);
    $edit = $s->fetch(PDO::FETCH_ASSOC);
}

if (isset($_GET['delete'])) {
    $s = $pdo->prepare("SELECT justificatif FROM depenses WHERE id = ?");
    $s->execute([$_GET['delete']]);
    $ancienne = $s->fetch(PDO::FETCH_ASSOC);
    if (!empty($ancienne['justificatif']) && file_exists(__DIR__ . '/' . $ancienne['justificatif'])) {
        unlink(__DIR__ . '/' . $ancienne['justificatif']);
    }
    $s = $pdo->prepare("DELETE FROM depenses WHERE id = ?");
    $s->execute([$_GET['delete']]);
    header("Location: depenses.php");
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['valider'])) {
    csrf_verify();
    if (aRole(['responsable', 'admin'])) {
        $pdo->prepare("UPDATE depenses SET statut = 'validee' WHERE id = ?")->execute([$_POST['valider']]);
    }
    header('Location: depenses.php'); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $description = trim($_POST['description'] ?? '');
    $montant = floatval($_POST['montant'] ?? 0);
    $categorie_nom = trim($_POST['categorie'] ?? 'Transport');
    $date = $_POST['date'] ?? date('Y-m-d');
    $edit_id = $_POST['edit_id'] ?? '';
    $justificatif = $_POST['ancien_justificatif'] ?? null;

    // Upload justificatif : PDF, JPG, PNG, max 2 Mo
    if (isset($_FILES['justificatif']) && $_FILES['justificatif']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['justificatif']['error'] !== UPLOAD_ERR_OK) {
            $message = "Erreur lors de l'envoi du fichier.";
        } else {
            $extensions = ['jpg', 'jpeg', 'png', 'pdf'];
            $extension = strtolower(pathinfo($_FILES['justificatif']['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, $extensions, true)) {
                $message = "Format non autorisé. Utilisez JPG, PNG ou PDF.";
            } elseif ($_FILES['justificatif']['size'] > 2 * 1024 * 1024) {
                $message = "Fichier trop grand, maximum 2 Mo.";
            } else {
                $nom_fichier = time() . '_' . uniqid() . '.' . $extension;
                if (move_uploaded_file($_FILES['justificatif']['tmp_name'], $dossier_uploads . '/' . $nom_fichier)) {
                    $justificatif = 'uploads/' . $nom_fichier;
                } else {
                    $message = "Impossible d'enregistrer le fichier dans uploads/.";
                }
            }
        }
    }

    if ($message === '' && $description !== '' && $montant > 0) {
        try {
            $cat_id = 1;
            $c = $pdo->prepare("SELECT id FROM categories WHERE nom = ? LIMIT 1");
            $c->execute([$categorie_nom]);
            $row = $c->fetch(PDO::FETCH_ASSOC);
            if ($row) $cat_id = $row['id'];

            if ($edit_id !== '') {
                $stmt = $pdo->prepare("UPDATE depenses SET categorie_id=?, montant=?, date_depense=?, description=?, justificatif=? WHERE id=?");
                $stmt->execute([$cat_id, $montant, $date, $description, $justificatif, $edit_id]);
                $message = "Dépense modifiée !";
            } else {
                $stmt = $pdo->prepare("INSERT INTO depenses (utilisateur_id, categorie_id, montant, date_depense, description, justificatif) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$_SESSION['user_id'], $cat_id, $montant, $date, $description, $justificatif]);
                $message = "Dépense ajoutée !";
            }
        } catch (Exception $e) { $message = "Erreur : " . $e->getMessage(); }
    }
}

// Catégories pour les listes
$categories = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

// Recherche par date et catégorie
$recherche_date = $_GET['recherche_date'] ?? '';
$recherche_categorie = $_GET['recherche_categorie'] ?? '';
$sql = "SELECT d.*, c.nom AS categorie_nom FROM depenses d LEFT JOIN categories c ON d.categorie_id = c.id WHERE 1=1";
$params = [];
if ($recherche_date !== '') { $sql .= " AND d.date_depense = ?"; $params[] = $recherche_date; }
if ($recherche_categorie !== '') { $sql .= " AND c.nom = ?"; $params[] = $recherche_categorie; }
$sql .= " ORDER BY d.date_depense DESC, d.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$depenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = 0;
foreach ($depenses as $d) { $total += floatval($d['montant'] ?? 0); }
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>Mes Dépenses</title>
<style>
body{font-family:Arial;padding:20px;background:#f5f5f5}
.container{max-width:800px;margin:auto;background:white;padding:20px;border-radius:10px}
input,select{width:100%;padding:10px;margin:5px 0;border:1px solid #ddd;border-radius:5px}
.btn{background:#28a745;color:white;padding:10px 20px;border:none;border-radius:5px;cursor:pointer}
.btn-retour{background:#6c757d;color:white;padding:8px 15px;text-decoration:none;border-radius:5px}
.btn-edit{background:#ffc107;padding:5px 10px;text-decoration:none;border-radius:5px;color:black}
.btn-del{background:#dc3545;color:white;padding:5px 10px;text-decoration:none;border-radius:5px}
table{width:100%;border-collapse:collapse;margin-top:20px}
th,td{padding:10px;border-bottom:1px solid #ddd;text-align:left}
.msg{background:#d4edda;padding:10px;border-radius:5px;margin:10px 0}
.recherche{display:flex;gap:10px;align-items:end;margin-top:20px}
.recherche div{flex:1}
</style>
</head>
<body>
<div class="container">
  <a href="index.php" class="btn-retour">← Retour Dashboard</a>
  <a href="budgets.php" class="btn-retour">Budgets</a>
  <h1>Mes Dépenses</h1>
  <h3>Total : <?php echo number_format($total, 2); ?> DH</h3>
  <?php if ($message): ?><div class="msg"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <form method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="edit_id" value="<?php echo $edit ? $edit['id'] : ''; ?>">
    <input type="hidden" name="ancien_justificatif" value="<?php echo $edit ? htmlspecialchars($edit['justificatif'] ?? '') : ''; ?>">
    <label>Description</label>
    <input type="text" name="description" value="<?php echo $edit ? htmlspecialchars($edit['description']) : ''; ?>" placeholder="Ex: Taxi" required>
    <label>Montant (DH)</label>
    <input type="number" step="0.01" name="montant" value="<?php echo $edit ? $edit['montant'] : ''; ?>" placeholder="Ex: 100" required>
    <label>Catégorie</label>
    <select name="categorie">
      <?php foreach ($categories as $c): ?>
      <option value="<?= htmlspecialchars($c['nom']) ?>" <?= ($edit && $edit['categorie_id'] == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
      <?php endforeach; ?>
    </select>
    <label>Date</label>
    <input type="date" name="date" value="<?php echo $edit ? $edit['date_depense'] : date('Y-m-d'); ?>" required>
    <label>Justificatif (PDF, JPG ou PNG, maximum 2 Mo)</label>
    <input type="file" name="justificatif" accept=".jpg,.jpeg,.png,.pdf">
    <?php if ($edit && !empty($edit['justificatif'])): ?>
      <p>Fichier actuel : <a href="<?php echo htmlspecialchars($edit['justificatif']); ?>" target="_blank">Voir le justificatif</a></p>
    <?php endif; ?>
    <br><br>
    <button type="submit" class="btn"><?php echo $edit ? 'Enregistrer Modification' : '+ Ajouter Dépense'; ?></button>
    <?php if ($edit): ?><a href="depenses.php" class="btn-retour">Annuler</a><?php endif; ?>
  </form>

  <form method="GET" class="recherche">
    <div>
      <label>Recherche par date</label>
      <input type="date" name="recherche_date" value="<?= htmlspecialchars($recherche_date) ?>">
    </div>
    <div>
      <label>Recherche par catégorie</label>
      <select name="recherche_categorie">
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $c): ?>
        <option value="<?= htmlspecialchars($c['nom']) ?>" <?= $recherche_categorie === $c['nom'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn">Rechercher</button>
    <a href="depenses.php" class="btn-retour">Réinitialiser</a>
  </form>

  <table>
    <tr><th>Date</th><th>Description</th><th>Catégorie</th><th>Montant</th><th>Justificatif</th><th>Action</th></tr>
    <?php if (empty($depenses)): ?>
      <tr><td colspan="6" style="text-align:center; color:#6c757d; padding:20px;">Aucune dépense trouvée.</td></tr>
    <?php else: ?>
      <?php foreach ($depenses as $d): ?>
      <tr>
        <td><?php echo htmlspecialchars($d['date_depense'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($d['description'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($d['categorie_nom'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($d['montant'] ?? ''); ?> DH</td>
        <td>
          <?php if (!empty($d['justificatif'])): ?>
            <a href="<?php echo htmlspecialchars($d['justificatif']); ?>" target="_blank">Voir</a>
          <?php else: ?>Aucun<?php endif; ?>
        </td>
        <?php if (aRole(['responsable', 'admin']) && $d['statut'] !== 'validee'): ?>
  <form method="POST" style="display:inline">
    <?= csrf_field() ?>
    <input type="hidden" name="valider" value="<?= (int) $d['id'] ?>">
    <button class="btn">Valider</button>
  </form>
<?php endif; ?>
        <td>
          <a href="depenses.php?edit=<?php echo $d['id']; ?>" class="btn-edit">Modifier</a>
          <a href="depenses.php?delete=<?php echo $d['id']; ?>" class="btn-del" onclick="return confirm('Supprimer ?')">Supprimer</a>
        </td>
      </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </table>
</div>
</body>
</html>