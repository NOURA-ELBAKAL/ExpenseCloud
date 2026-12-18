<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';
requirePage();
require_once __DIR__ . '/includes/header.php';

$total = $pdo->query("SELECT SUM(montant) as t FROM depenses")->fetch()['t'] ?? 0;
$budgetTotal = $pdo->query("SELECT SUM(montant_max) as b FROM budgets")->fetch()['b'] ?? 0;
$nb = $pdo->query("SELECT COUNT(*) as n FROM depenses")->fetch()['n'];
$parCat = $pdo->query("SELECT c.nom, SUM(d.montant) as total FROM depenses d LEFT JOIN categories c ON d.categorie_id=c.id GROUP BY c.nom")->fetchAll();
$dernieres = $pdo->query("SELECT d.*, c.nom as cat FROM depenses d LEFT JOIN categories c ON d.categorie_id=c.id ORDER BY d.date_depense DESC LIMIT 5")->fetchAll();
$pct = $budgetTotal > 0 ? round($total/$budgetTotal*100) : 0;
?>

<div class="container mt-4">
  <h2 class="text-center">💰 ExpenseCloud</h2>
  <p class="text-center text-muted">Gestion des Dépenses d'une Entreprise</p>

  <div class="row mt-4">
    <div class="col-md-3"><div class="card p-3 text-center"><h6>Budget Total</h6><h3><?= $budgetTotal ?> DH</h3></div></div>
    <div class="col-md-3"><div class="card p-3 text-center"><h6>Total Dépensé</h6><h3 class="text-danger"><?= $total ?> DH</h3></div></div>
    <div class="col-md-3"><div class="card p-3 text-center"><h6>Reste</h6><h3 class="text-success"><?= $budgetTotal-$total ?> DH</h3></div></div>
    <div class="col-md-3"><div class="card p-3 text-center"><h6>Nb Dépenses</h6><h3><?= $nb ?></h3></div></div>
  </div>

  <div class="card p-3 mt-3">
    <label>Progression : <?= $pct ?>%</label>
    <div class="progress mt-2" style="height:20px;"><div class="progress-bar <?= $pct>=100?'bg-danger':($pct>=80?'bg-warning':'bg-success') ?>" style="width:<?= min($pct,100) ?>%"><?= $pct ?>%</div></div>
    <?php if($pct>=100): ?><div class="alert alert-danger mt-3">🚨 Budget dépassé !</div><?php elseif($pct>=80): ?><div class="alert alert-warning mt-3">⚠️ 80% du budget atteint !</div><?php endif; ?>
    <div class="mt-3"><a href="depenses.php" class="btn btn-success">+ Ajouter Dépense</a> <a href="budgets.php" class="btn btn-primary">Définir Budget</a></div>
  </div>

  <div class="row mt-3 mb-5">
    <div class="col-md-6"><div class="card p-3"><h5>Par Catégorie</h5><?php foreach($parCat as $p): ?><p><?= htmlspecialchars($p['nom']) ?> : <b><?= $p['total'] ?> DH</b></p><?php endforeach; ?></div></div>
    <div class="col-md-6"><div class="card p-3"><h5>Dernières Dépenses</h5><?php foreach($dernieres as $d): ?><p><?= htmlspecialchars($d['description']) ?> - <?= $d['montant'] ?> DH <small>(<?= $d['cat'] ?>)</small></p><?php endforeach; ?></div></div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>