<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';
requirePage();

$moi      = utilisateur();
$voitTout = aRole(['responsable', 'admin']);   // voit et valide les dépenses de tout le monde

function trouverDepense($pdo, $id) {
    $s = $pdo->prepare("SELECT * FROM depenses WHERE id = ?");
    $s->execute([$id]);
    return $s->fetch();
}
// Admin : tout. Sinon : seulement ses propres dépenses encore "en attente"
function peutModifier(array $d) {
    if (aRole(['admin'])) return true;
    return (int)$d['utilisateur_id'] === utilisateur()['id'] && $d['statut'] === 'en_attente';
}

$categories = $pdo->query("SELECT id, nom FROM categories ORDER BY nom")->fetchAll();

// SUPPRIMER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer'])) {
    $d = trouverDepense($pdo, (int)$_POST['supprimer']);
    if ($d && peutModifier($d)) {
        $pdo->prepare("DELETE FROM depenses WHERE id = ?")->execute([$d['id']]);
        flash('success', 'Dépense supprimée.');
    } else {
        flash('danger', "Vous n'avez pas le droit de supprimer cette dépense.");
    }
    header('Location: depenses.php'); exit;
}

// VALIDER / REFUSER (responsable et admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['valider']) || isset($_POST['refuser']))) {
    $id = (int)($_POST['valider'] ?? $_POST['refuser']);
    $d  = trouverDepense($pdo, $id);
    if (!$voitTout || !$d) {
        flash('danger', 'Action non autorisée.');
    } elseif ((int)$d['utilisateur_id'] === $moi['id'] && !aRole(['admin'])) {
        flash('warning', 'Vous ne pouvez pas valider votre propre dépense.');
    } else {
        $statut = isset($_POST['valider']) ? 'validee' : 'refusee';
        $pdo->prepare("UPDATE depenses SET statut = ? WHERE id = ?")->execute([$statut, $id]);
        flash('success', $statut === 'validee' ? 'Dépense validée.' : 'Dépense refusée.');
    }
    header('Location: depenses.php'); exit;
}

// AJOUTER / MODIFIER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enregistrer'])) {
    $description = trim($_POST['description'] ?? '');
    $montant     = (float)($_POST['montant'] ?? 0);
    $cat_id      = (int)($_POST['categorie_id'] ?? 0);
    $date        = $_POST['date'] ?? date('Y-m-d');
    $edit_id     = (int)($_POST['edit_id'] ?? 0);

    $catExiste = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE id = ?");
    $catExiste->execute([$cat_id]);

    if ($description === '' || $montant <= 0 || !$catExiste->fetchColumn()) {
        flash('danger', 'Données invalides : description, montant > 0 et catégorie sont obligatoires.');
    } elseif ($edit_id > 0) {
        $d = trouverDepense($pdo, $edit_id);
        if ($d && peutModifier($d)) {
            $pdo->prepare("UPDATE depenses SET categorie_id=?, montant=?, date_depense=?, description=? WHERE id=?")
                ->execute([$cat_id, $montant, $date, $description, $edit_id]);
            flash('success', 'Dépense modifiée.');
        } else {
            flash('danger', "Vous n'avez pas le droit de modifier cette dépense.");
        }
    } else {
        $pdo->prepare("INSERT INTO depenses (utilisateur_id, categorie_id, montant, date_depense, description) VALUES (?, ?, ?, ?, ?)")
            ->execute([$moi['id'], $cat_id, $montant, $date, $description]);
        flash('success', 'Dépense ajoutée.');
    }
    header('Location: depenses.php'); exit;
}

// Dépense à modifier
$edit = null;
if (isset($_GET['edit'])) {
    $d = trouverDepense($pdo, (int)$_GET['edit']);
    if ($d && peutModifier($d)) { $edit = $d; }
    else { flash('danger', 'Modification non autorisée.'); header('Location: depenses.php'); exit; }
}

// Liste : l'employé ne voit que SES dépenses
$sql = "SELECT d.*, c.nom AS categorie, u.nom AS employe
        FROM depenses d
        LEFT JOIN categories c ON d.categorie_id = c.id
        LEFT JOIN utilisateurs u ON d.utilisateur_id = u.id";
$params = [];
if (!$voitTout) { $sql .= " WHERE d.utilisateur_id = ?"; $params[] = $moi['id']; }
$sql .= " ORDER BY d.date_depense DESC, d.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$depenses = $stmt->fetchAll();
$total = array_sum(array_column($depenses, 'montant'));

$badges = [
    'en_attente' => ['warning text-dark', 'En attente'],
    'validee'    => ['success', 'Validée'],
    'refusee'    => ['danger', 'Refusée'],
];

require_once __DIR__ . '/includes/header.php';
?>

<h2>💳 <?= $voitTout ? 'Toutes les dépenses' : 'Mes dépenses' ?></h2>
<p class="text-muted">Total : <b><?= number_format($total, 2, ',', ' ') ?> DH</b></p>

<div class="card p-3 mb-4">
  <h5><?= $edit ? 'Modifier la dépense' : 'Nouvelle dépense' ?></h5>
  <form method="POST" class="row g-2">
    <input type="hidden" name="edit_id" value="<?= $edit ? (int)$edit['id'] : '' ?>">
    <div class="col-md-4">
      <input type="text" name="description" class="form-control" placeholder="Description (ex: Taxi)"
             value="<?= $edit ? htmlspecialchars($edit['description']) : '' ?>" required>
    </div>
    <div class="col-md-2">
      <input type="number" step="0.01" min="0.01" name="montant" class="form-control" placeholder="Montant DH"
             value="<?= $edit ? $edit['montant'] : '' ?>" required>
    </div>
    <div class="col-md-2">
      <select name="categorie_id" class="form-select" required>
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c['id'] ?>" <?= ($edit && $edit['categorie_id'] == $c['id']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['nom']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <input type="date" name="date" class="form-control"
             value="<?= $edit ? $edit['date_depense'] : date('Y-m-d') ?>" required>
    </div>
    <div class="col-md-2 d-flex gap-1">
      <button name="enregistrer" class="btn btn-success w-100"><?= $edit ? 'Modifier' : '+ Ajouter' ?></button>
      <?php if ($edit): ?><a href="depenses.php" class="btn btn-secondary">✕</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="card p-3 mb-5">
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>Date</th>
          <?php if ($voitTout): ?><th>Employé</th><?php endif; ?>
          <th>Description</th><th>Catégorie</th><th>Montant</th><th>Statut</th><th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($depenses)): ?>
          <tr><td colspan="7" class="text-center text-muted">Aucune dépense enregistrée.</td></tr>
        <?php else: foreach ($depenses as $d): ?>
          <?php [$classe, $libelle] = $badges[$d['statut']] ?? ['secondary', $d['statut']]; ?>
          <tr>
            <td><?= htmlspecialchars($d['date_depense']) ?></td>
            <?php if ($voitTout): ?><td><?= htmlspecialchars($d['employe'] ?? '—') ?></td><?php endif; ?>
            <td><?= htmlspecialchars($d['description']) ?></td>
            <td><span class="badge bg-primary"><?= htmlspecialchars($d['categorie'] ?? '—') ?></span></td>
            <td><?= number_format($d['montant'], 2, ',', ' ') ?> DH</td>
            <td><span class="badge bg-<?= $classe ?>"><?= $libelle ?></span></td>
            <td class="text-end">
              <?php if ($voitTout && $d['statut'] === 'en_attente'): ?>
                <form method="POST" class="d-inline">
                  <button name="valider" value="<?= $d['id'] ?>" class="btn btn-success btn-sm">Valider</button>
                  <button name="refuser" value="<?= $d['id'] ?>" class="btn btn-outline-danger btn-sm">Refuser</button>
                </form>
              <?php endif; ?>
              <?php if (peutModifier($d)): ?>
                <a href="depenses.php?edit=<?= $d['id'] ?>" class="btn btn-warning btn-sm">Modifier</a>
                <form method="POST" class="d-inline" onsubmit="return confirmerSuppression()">
                  <button name="supprimer" value="<?= $d['id'] ?>" class="btn btn-danger btn-sm">Supprimer</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>