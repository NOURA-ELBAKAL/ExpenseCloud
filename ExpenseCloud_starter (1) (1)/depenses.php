<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/csrf.php';
requirePage();
$user_id = (int) utilisateur()['id'];
// L'employé ne voit et ne touche que ses propres dépenses
$seul = roleActuel() === 'employe';

function trouverDepense($pdo, $id, $user_id, $seul) {
    $sql = "SELECT * FROM depenses WHERE id = ?";
    $params = [$id];
    if ($seul) { $sql .= " AND utilisateur_id = ?"; $params[] = $user_id; }
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return $s->fetch(PDO::FETCH_ASSOC) ?: null;
}

function refuser() {
    http_response_code(403);
    exit('Accès refusé.');
}

function verrouillee($d, $seul) { return $seul && $d['statut'] === 'validee'; }
$message = "";
$edit = null;

// Dossier uploads/
$dossier_uploads = __DIR__ . '/uploads';
if (!is_dir($dossier_uploads)) { mkdir($dossier_uploads, 0777, true); }

if (isset($_GET['edit'])) {
    $edit = trouverDepense($pdo, $_GET['edit'], $user_id, $seul);
    if (!$edit || verrouillee($edit, $seul)) { refuser(); }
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

    // Suppression : POST + CSRF + vérification du propriétaire
    if (isset($_POST['delete_id'])) {
        $d = trouverDepense($pdo, $_POST['delete_id'], $user_id, $seul);
        if (!$d || verrouillee($d, $seul)) { refuser(); }
        $pdo->prepare("DELETE FROM depenses WHERE id = ?")->execute([$d['id']]);
        if (!empty($d['justificatif']) && is_file(__DIR__ . '/' . $d['justificatif'])) {
            unlink(__DIR__ . '/' . $d['justificatif']);
        }
        header("Location: depenses.php");
        exit;
    }

    $description = trim($_POST['description'] ?? '');
    $montant = floatval($_POST['montant'] ?? 0);
    $categorie_nom = trim($_POST['categorie'] ?? 'Transport');
    $date = $_POST['date'] ?? date('Y-m-d');
    $edit_id = $_POST['edit_id'] ?? '';
    $justificatif = null;
    if ($edit_id !== '') {
        $ancienne = trouverDepense($pdo, $edit_id, $user_id, $seul);
        if (!$ancienne || verrouillee($ancienne, $seul)) { refuser(); }
        $justificatif = $ancienne['justificatif'];
    }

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
                $stmt->execute([$user_id, $cat_id, $montant, $date, $description, $justificatif]);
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
if ($seul) { $sql .= " AND d.utilisateur_id = ?"; $params[] = $user_id; }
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
        <td>
        <?php if (aRole(['responsable', 'admin']) && $d['statut'] !== 'validee'): ?>
  <form method="POST" style="display:inline">
    <?= csrf_field() ?>
    <input type="hidden" name="valider" value="<?= (int) $d['id'] ?>">
    <button class="btn">Valider</button>
  </form>
<?php endif; ?>
          <?php if (!verrouillee($d, $seul)): ?><a href="depenses.php?edit=<?php echo $d['id']; ?>" class="btn-edit">Modifier</a>
          <form method="POST" action="depenses.php" style="display:inline" onsubmit="return confirm('Supprimer ?')">
            <?= csrf_field() ?>
            <input type="hidden" name="delete_id" value="<?= (int) $d['id'] ?>">
            <button type="submit" class="btn-del" style="border:none;cursor:pointer">Supprimer</button>
          </form><?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </table>
</div>
</body>
</html>