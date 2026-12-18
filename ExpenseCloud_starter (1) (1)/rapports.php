<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';
requirePage();

$par_categorie = $pdo->query("
    SELECT c.nom, COUNT(d.id) AS nb, COALESCE(SUM(d.montant), 0) AS total
    FROM categories c
    LEFT JOIN depenses d ON d.categorie_id = c.id
    GROUP BY c.id, c.nom
    ORDER BY total DESC
")->fetchAll();

$total_general = $pdo->query("SELECT COALESCE(SUM(montant), 0) AS total FROM depenses")->fetch();
$nb_total      = $pdo->query("SELECT COUNT(*) AS nb FROM depenses")->fetch();

require_once __DIR__ . '/includes/header.php';
?>

<h2>📑 Rapports</h2>

<div class="row mt-3">
  <div class="col-md-6"><div class="card p-3 text-center"><h6>Total des dépenses</h6><h3><?= number_format($total_general['total'], 2, ',', ' ') ?> DH</h3></div></div>
  <div class="col-md-6"><div class="card p-3 text-center"><h6>Nombre de dépenses</h6><h3><?= $nb_total['nb'] ?></h3></div></div>
</div>

<div class="card p-3 mt-3 mb-5">
  <h5>Total par catégorie</h5>
  <table class="table">
    <thead><tr><th>Catégorie</th><th>Nombre</th><th>Total</th></tr></thead>
    <tbody>
      <?php foreach ($par_categorie as $r): ?>
      <tr>
        <td><?= htmlspecialchars($r['nom']) ?></td>
        <td><?= $r['nb'] ?></td>
        <td><?= number_format($r['total'], 2, ',', ' ') ?> DH</td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>