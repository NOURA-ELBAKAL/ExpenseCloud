<?php
session_start();
require_once __DIR__ . '/config/db.php';

function flash($type, $msg) { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }

// Catégories depuis la base (plus de liste écrite en dur)
$categories = $pdo->query("SELECT id, nom FROM categories ORDER BY nom")->fetchAll();

// SUPPRIMER (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer'])) {
    $pdo->prepare("DELETE FROM depenses WHERE id = ?")->execute([(int)$_POST['supprimer']]);
    flash('success', 'Dépense supprimée.');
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
        $pdo->prepare("UPDATE depenses SET categorie_id=?, montant=?, date_depense=?, description=? WHERE id=?")
            ->execute([$cat_id, $montant, $date, $description, $edit_id]);
        flash('success', 'Dépense modifiée.');
    } else {
        // TODO Phase 1 : remplacer 1 par $_SESSION['user_id'] (login)
        $pdo->prepare("INSERT INTO depenses (utilisateur_id, categorie_id, montant, date_depense, description) VALUES (?, ?, ?, ?, ?)")
            ->execute([1, $cat_id, $montant, $date, $description]);
        flash('success', 'Dépense ajoutée.');
    }
    header('Location: depenses.php'); exit;
}

// Dépense à modifier
$edit = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare("SELECT * FROM depenses WHERE id = ?");
    $s->execute([(int)$_GET['edit']]);
    $edit = $s->fetch();
}

// Liste avec le NOM de la catégorie
$depenses = $pdo->query("
    SELECT d.*, c.nom AS categorie
    FROM depenses d LEFT JOIN categories c ON d.categorie_id = c.id
    ORDER BY d.date_depense DESC, d.id DESC
")->fetchAll();
$total = array_sum(array_column($depenses, 'montant'));

require_once __DIR__ . '/includes/header.php';
?>

<h2>💳 Mes Dépenses</h2>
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

<div class="card p-3">
  <div class="table-responsive">
    <table class="table align-middle">
      <thead><tr><th>Date</th><th>Description</th><th>Catégorie</th><th>Montant</th><th>Statut</th><th></th></tr></thead>
      <tbody>
        <?php if (empty($depenses)): ?>
          <tr><td colspan="6" class="text-center text-muted">Aucune dépense enregistrée.</td></tr>
        <?php else: foreach ($depenses as $d): ?>
          <tr>
            <td><?= htmlspecialchars($d['date_depense']) ?></td>
            <td><?= htmlspecialchars($d['description']) ?></td>
            <td><span class="badge bg-primary"><?= htmlspecialchars($d['categorie'] ?? '—') ?></span></td>
            <td><?= number_format($d['montant'], 2, ',', ' ') ?> DH</td>
            <td><span class="badge bg-warning text-dark"><?= htmlspecialchars($d['statut']) ?></span></td>
            <td class="text-end">
              <a href="depenses.php?edit=<?= $d['id'] ?>" class="btn btn-warning btn-sm">Modifier</a>
              <form method="POST" class="d-inline" onsubmit="return confirmerSuppression()">
                <button name="supprimer" value="<?= $d['id'] ?>" class="btn btn-danger btn-sm">Supprimer</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>