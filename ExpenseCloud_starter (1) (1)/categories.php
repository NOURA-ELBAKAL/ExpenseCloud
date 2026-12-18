<?php
session_start();
require_once __DIR__ . '/config/db.php';

function flash($type, $msg) { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['ajouter'])) {
            $nom = trim($_POST['nom']);
            if ($nom === '') {
                flash('danger', 'Le nom est obligatoire.');
            } else {
                $pdo->prepare("INSERT INTO categories (nom) VALUES (?)")->execute([$nom]);
                flash('success', 'Catégorie ajoutée.');
            }
        }

        if (isset($_POST['modifier'])) {
            $nom = trim($_POST['nom']);
            if ($nom === '') {
                flash('danger', 'Le nom est obligatoire.');
            } else {
                $pdo->prepare("UPDATE categories SET nom = ? WHERE id = ?")->execute([$nom, (int)$_POST['id']]);
                flash('success', 'Catégorie modifiée.');
            }
        }

        if (isset($_POST['supprimer'])) {
            $id = (int)$_POST['supprimer'];
            // On refuse de supprimer une catégorie déjà utilisée
            $u = $pdo->prepare("SELECT (SELECT COUNT(*) FROM depenses WHERE categorie_id = ?) + (SELECT COUNT(*) FROM budgets WHERE categorie_id = ?)");
            $u->execute([$id, $id]);
            if ($u->fetchColumn() > 0) {
                flash('warning', 'Impossible : cette catégorie est utilisée par des dépenses ou des budgets.');
            } else {
                $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
                flash('success', 'Catégorie supprimée.');
            }
        }
    } catch (PDOException $e) {
        flash('danger', 'Cette catégorie existe déjà.');
    }
    header('Location: categories.php'); exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>

<h2>🏷️ Catégories</h2>

<div class="card p-3 mt-3">
  <h5>Nouvelle catégorie</h5>
  <form method="POST" class="row g-2">
    <div class="col-md-9"><input type="text" name="nom" class="form-control" placeholder="Ex: Transport" required></div>
    <div class="col-md-3"><button name="ajouter" class="btn btn-success w-100">Ajouter</button></div>
  </form>
</div>

<div class="card p-3 mt-3 mb-5">
  <table class="table align-middle">
    <thead><tr><th>ID</th><th>Nom</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
      <?php foreach ($categories as $c): ?>
      <tr>
        <td><?= $c['id'] ?></td>
        <td>
          <form method="POST" class="d-flex gap-2">
            <input type="hidden" name="id" value="<?= $c['id'] ?>">
            <input type="text" name="nom" value="<?= htmlspecialchars($c['nom']) ?>" class="form-control form-control-sm" required>
            <button name="modifier" class="btn btn-warning btn-sm">Modifier</button>
          </form>
        </td>
        <td class="text-end">
          <form method="POST" class="d-inline" onsubmit="return confirmerSuppression()">
            <button name="supprimer" value="<?= $c['id'] ?>" class="btn btn-danger btn-sm">Supprimer</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>