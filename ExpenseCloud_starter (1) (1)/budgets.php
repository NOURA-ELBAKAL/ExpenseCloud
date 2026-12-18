<?php
session_start();
require_once __DIR__ . '/config/db.php';

function flash($type, $msg) { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }

// AJOUTER BUDGET
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter'])) {
    $montant = (float)$_POST['montant_max'];
    $mois    = (int)$_POST['mois'];
    $annee   = (int)$_POST['annee'];
    if ($montant <= 0 || $mois < 1 || $mois > 12) {
        flash('danger', 'Montant > 0 et mois entre 1 et 12 obligatoires.');
    } else {
        $pdo->prepare("INSERT INTO budgets (categorie_id, montant_max, mois, annee) VALUES (?, ?, ?, ?)")
            ->execute([(int)$_POST['categorie_id'], $montant, $mois, $annee]);
        flash('success', 'Budget enregistré.');
    }
    header('Location: budgets.php'); exit;
}

// SUPPRIMER (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer'])) {
    $pdo->prepare("DELETE FROM budgets WHERE id = ?")->execute([(int)$_POST['supprimer']]);
    flash('success', 'Budget supprimé.');
    header('Location: budgets.php'); exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();
$budgets = $pdo->query("SELECT b.*, c.nom AS cat FROM budgets b LEFT JOIN categories c ON b.categorie_id = c.id ORDER BY b.annee DESC, b.mois DESC")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<h2>📊 Budgets</h2>

<div class="card p-3 mt-4">
  <h5>Définir un Budget</h5>
  <form method="POST" class="row g-2">
    <div class="col-md-3">
      <select name="categorie_id" class="form-select" required>
        <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nom']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3"><input name="montant_max" type="number" step="0.01" min="0.01" class="form-control" placeholder="Montant Max DH" required></div>
    <div class="col-md-2"><input name="mois" type="number" min="1" max="12" value="<?= date('n') ?>" class="form-control" required></div>
    <div class="col-md-2"><input name="annee" type="number" value="<?= date('Y') ?>" class="form-control" required></div>
    <div class="col-md-2"><button name="ajouter" class="btn btn-primary w-100">Enregistrer</button></div>
  </form>
</div>

<div class="card p-3 mt-3 mb-5">
  <h5>Liste des Budgets</h5>
  <table class="table align-middle">
    <thead><tr><th>Catégorie</th><th>Montant Max</th><th>Mois / Année</th><th></th></tr></thead>
    <tbody>
      <?php if (empty($budgets)): ?>
        <tr><td colspan="4" class="text-center text-muted">Aucun budget</td></tr>
      <?php else: foreach ($budgets as $b): ?>
        <tr>
          <td><span class="badge bg-primary"><?= htmlspecialchars($b['cat'] ?? '—') ?></span></td>
          <td><?= number_format($b['montant_max'], 2, ',', ' ') ?> DH</td>
          <td><?= $b['mois'] ?> / <?= $b['annee'] ?></td>
          <td class="text-end">
            <form method="POST" class="d-inline" onsubmit="return confirmerSuppression()">
              <button name="supprimer" value="<?= $b['id'] ?>" class="btn btn-danger btn-sm">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>