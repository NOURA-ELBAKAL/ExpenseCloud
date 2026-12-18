<?php
require_once __DIR__ . '/auth.php';
$page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ExpenseCloud</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= estConnecte() ? 'index.php' : 'login.php' ?>">💰 ExpenseCloud</a>
    <?php if (estConnecte()): ?>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav me-auto">
        <?php foreach (ACCES as $fichier => [$label, $rolesAutorises]): ?>
          <?php if (aRole($rolesAutorises)): ?>
            <li class="nav-item">
              <a class="nav-link <?= $page === $fichier ? 'active fw-bold' : '' ?>" href="<?= $fichier ?>"><?= $label ?></a>
            </li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ul>
      <div class="d-flex align-items-center gap-2 text-white">
        <span>👤 <?= htmlspecialchars(utilisateur()['nom']) ?>
          <span class="badge bg-light text-success"><?= ROLES[roleActuel()] ?? roleActuel() ?></span>
        </span>
        <a class="btn btn-outline-light btn-sm" href="logout.php">Déconnexion</a>
      </div>
    </div>
    <?php endif; ?>
  </div>
</nav>
<main class="container py-4">
<?php if (!empty($_SESSION['flash'])): ?>
  <div class="alert alert-<?= htmlspecialchars($_SESSION['flash']['type']) ?> alert-dismissible fade show">
    <?= htmlspecialchars($_SESSION['flash']['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>