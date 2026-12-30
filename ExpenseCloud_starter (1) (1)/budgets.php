<?php
require_once __DIR__ . '/includes/auth.php';
requirePage();
require_once 'config/db.php';

// AJOUTER BUDGET
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter'])) {
    $periode = in_array($_POST['periode'], ['mensuel', 'annuel']) ? $_POST['periode'] : 'mensuel';
    $mois = $periode === 'annuel' ? null : (int) $_POST['mois'];

    if ($periode === 'mensuel' && ($mois < 1 || $mois > 12)) {
        flash('danger', 'Le mois est obligatoire pour un budget mensuel.');
        header('Location: budgets.php'); exit;
    }

    // Vérifier les doublons
    $check = $pdo->prepare("SELECT COUNT(*) FROM budgets WHERE categorie_id = ? AND annee = ? AND periode = ? AND COALESCE(mois, 0) = (? + 0)");
    $check->execute([$_POST['categorie_id'], $_POST['annee'], $periode, $mois ?? 0]);

    if ($check->fetchColumn() > 0) {
        flash('danger', 'Ce budget existe déjà pour cette catégorie et cette période.');
    } else {
        $sql = "INSERT INTO budgets (categorie_id, montant_max, mois, annee, periode) VALUES (?, ?, ?, ?, ?)";
        $pdo->prepare($sql)->execute([$_POST['categorie_id'], $_POST['montant_max'], $mois, $_POST['annee'], $periode]);
        flash('success', 'Budget enregistré.');
    }
    header('Location: budgets.php'); exit;
}
// SUPPRIMER
if (isset($_GET['supprimer'])) {
    $pdo->prepare("DELETE FROM budgets WHERE id = ?")->execute([$_GET['supprimer']]);
    header('Location: budgets.php'); exit;
}

$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
$budgets = $pdo->query("SELECT b.*, c.nom AS cat FROM budgets b LEFT JOIN categories c ON b.categorie_id = c.id ORDER BY b.annee DESC, b.mois DESC")->fetchAll();

require_once 'includes/header.php';
?>

<div class="container mt-4">
  <h2>📊 Budgets - ExpenseCloud</h2>

  <div class="card p-3 mt-4">
    <h5>Définir un Budget</h5>
    <form method="POST" class="row g-2">
      <div class="col-md-3">
        <select name="categorie_id" class="form-select" required>
          <?php foreach($categories as $c): ?><option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nom']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2"><input name="montant_max" type="number" step="0.01" class="form-control" placeholder="Montant Max DH" required></div>
      <div class="col-md-1"><input name="mois" type="number" min="1" max="12" class="form-control" placeholder="Mois"></div>
      <div class="col-md-2"><input name="annee" type="number" value="<?= date('Y') ?>" class="form-control" required></div>
      <div class="col-md-2"><select name="periode" class="form-select"><option value="mensuel">Mensuel</option><option value="annuel">Annuel</option></select></div>
      <div class="col-md-2"><button name="ajouter" class="btn btn-primary w-100">Enregistrer</button></div>
    </form>
    <small class="text-muted mt-2">Mois obligatoire pour un budget mensuel, laisser vide pour un budget annuel.</small>
  </div>

  <div class="card p-3 mt-3 mb-5">
    <h5>Liste des Budgets</h5>
    <table class="table">
      <thead><tr><th>Catégorie</th><th>Montant Max</th><th>Mois / Année</th><th>Période</th><th></th></tr></thead>
      <tbody>
        <?php if(empty($budgets)): ?><tr><td colspan="5" class="text-center">Aucun budget</td></tr>
        <?php else: foreach($budgets as $b): ?>
        <tr><td><span class="badge bg-primary"><?= htmlspecialchars($b['cat']) ?></span></td><td><?= $b['montant_max'] ?> DH</td><td><?= $b['mois'] ?? '-' ?> / <?= $b['annee'] ?></td><td><?= ucfirst($b['periode']) ?></td>
        <td><a href="budgets.php?supprimer=<?= $b['id'] ?>" onclick="return confirmerSuppression()" class="btn btn-danger btn-sm">Supprimer</a></td></tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>