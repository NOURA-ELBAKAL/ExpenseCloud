<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';
requirePage();
require_once __DIR__ . '/includes/header.php';

// Seulement les dépenses validées, du mois et de l'année en cours
$mois  = (int)date('n');
$annee = (int)date('Y');
$debutMois = date('Y-m') . '%';
$debutAnnee = date('Y') . '-%';

// L'employé ne voit que ses propres dépenses
$employe = aRole(['employe']);
$filtre = $employe ? ' AND utilisateur_id = ' . (int)utilisateur()['id'] : '';

function somme($pdo, $sql, $params) {
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return (float)$s->fetchColumn();
}

$total = somme($pdo, "SELECT SUM(montant) FROM depenses WHERE statut='validee' AND date_depense LIKE ?" . $filtre, [$debutMois]);
$totalAnnee = somme($pdo, "SELECT SUM(montant) FROM depenses WHERE statut='validee' AND date_depense LIKE ?" . $filtre, [$debutAnnee]);
$budgetTotal = somme($pdo, "SELECT SUM(montant_max) FROM budgets WHERE periode='mensuel' AND mois=? AND annee=?", [$mois, $annee]);
$budgetAnnuel = somme($pdo, "SELECT SUM(montant_max) FROM budgets WHERE periode='annuel' AND annee=?", [$annee]);
$nb = somme($pdo, "SELECT COUNT(*) FROM depenses WHERE statut='validee' AND date_depense LIKE ?" . $filtre, [$debutMois]);

$s = $pdo->prepare("SELECT c.nom, SUM(d.montant) as total FROM depenses d LEFT JOIN categories c ON d.categorie_id=c.id WHERE d.statut='validee' AND d.date_depense LIKE ?" . $filtre . " GROUP BY c.nom");
$s->execute([$debutMois]);
$parCat = $s->fetchAll();
$dernieres = $pdo->query("SELECT d.*, c.nom as cat FROM depenses d LEFT JOIN categories c ON d.categorie_id=c.id WHERE 1=1" . $filtre . " ORDER BY d.date_depense DESC LIMIT 5")->fetchAll();
$pct = $budgetTotal > 0 ? round($total/$budgetTotal*100) : 0;

// Alertes par catégorie (budgets du mois et de l'année)
$s = $pdo->prepare("SELECT b.periode, b.montant_max, c.nom,
    (SELECT COALESCE(SUM(montant),0) FROM depenses d WHERE d.categorie_id=b.categorie_id AND d.statut='validee'
     AND d.date_depense LIKE CASE WHEN b.periode='annuel' THEN ? ELSE ? END) AS depense
    FROM budgets b JOIN categories c ON c.id=b.categorie_id
    WHERE b.annee=? AND (b.periode='annuel' OR b.mois=?)");
$s->execute([$debutAnnee, $debutMois, $annee, $mois]);
$alertes = [];
foreach ($employe ? [] : $s->fetchAll() as $b) {
    if ($b['montant_max'] <= 0) continue;
    $p = round($b['depense'] / $b['montant_max'] * 100);
    if ($p >= 80) {
        $alertes[] = ['type' => $p >= 100 ? 'danger' : 'warning',
                      'texte' => $b['nom'] . ' (budget ' . $b['periode'] . ') : ' . $p . '% utilisé'];
    }
}
?>

<div class="container mt-4">
  <h2 class="text-center">💰 ExpenseCloud</h2>
  <p class="text-center text-muted">Mois <?= $mois ?> / <?= $annee ?> (dépenses validées)</p>

  <?php foreach ($alertes as $a): ?>
    <div class="alert alert-<?= $a['type'] ?>"><?= htmlspecialchars($a['texte']) ?></div>
  <?php endforeach; ?>

  <div class="row mt-4">
    <?php if (!$employe): ?>
    <div class="col-md-3"><div class="card p-3 text-center"><h6>Budget du mois</h6><h3><?= $budgetTotal ?> DH</h3></div></div>
    <?php endif; ?>
    <div class="col-md-3"><div class="card p-3 text-center"><h6>Dépensé ce mois</h6><h3 class="text-danger"><?= $total ?> DH</h3></div></div>
    <?php if (!$employe): ?>
    <div class="col-md-3"><div class="card p-3 text-center"><h6>Reste</h6><h3 class="text-success"><?= $budgetTotal-$total ?> DH</h3></div></div>
    <?php endif; ?>
    <div class="col-md-3"><div class="card p-3 text-center"><h6>Nb Dépenses</h6><h3><?= $nb ?></h3></div></div>
  </div>
  <?php if (!$employe): ?>
  <div class="card p-3 mt-3 text-center">Année <?= $annee ?> : <?= $totalAnnee ?> DH dépensés / budget annuel <?= $budgetAnnuel ?> DH</div>

  <div class="card p-3 mt-3">
    <label>Progression : <?= $pct ?>%</label>
    <div class="progress mt-2" style="height:20px;"><div class="progress-bar <?= $pct>=100?'bg-danger':($pct>=80?'bg-warning':'bg-success') ?>" style="width:<?= min($pct,100) ?>%"><?= $pct ?>%</div></div>
    <?php if($pct>=100): ?><div class="alert alert-danger mt-3">🚨 Budget dépassé !</div><?php elseif($pct>=80): ?><div class="alert alert-warning mt-3">⚠️ 80% du budget atteint !</div><?php endif; ?>
    <div class="mt-3"><?php if (aRole(ACCES['depenses.php'][1])): ?><a href="depenses.php" class="btn btn-success">+ Ajouter Dépense</a><?php endif; ?>
      <?php if (aRole(ACCES['budgets.php'][1])): ?><a href="budgets.php" class="btn btn-primary">Définir Budget</a><?php endif; ?></div>
  </div>

  <?php endif; ?>
  <?php if ($employe): ?><a href="depenses.php" class="btn btn-success mt-3">+ Ajouter Dépense</a><?php endif; ?>

  <div class="row mt-3 mb-5">
    <div class="col-md-6"><div class="card p-3"><h5>Par Catégorie</h5><?php foreach($parCat as $p): ?><p><?= htmlspecialchars($p['nom']) ?> : <b><?= $p['total'] ?> DH</b></p><?php endforeach; ?></div></div>
    <div class="col-md-6"><div class="card p-3"><h5>Dernières Dépenses</h5><?php foreach($dernieres as $d): ?><p><?= htmlspecialchars($d['description']) ?> - <?= $d['montant'] ?> DH <small>(<?= htmlspecialchars($d['cat'] ?? '') ?>)</small></p><?php endforeach; ?></div></div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>