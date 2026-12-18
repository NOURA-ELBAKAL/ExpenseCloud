<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';
requirePage(); // admin seulement

$moi = utilisateur();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['changer_role'])) {
    $id   = (int)$_POST['id'];
    $role = $_POST['role'] ?? '';

    if (!array_key_exists($role, ROLES)) {
        flash('danger', 'Rôle invalide.');
    } elseif ($id === $moi['id']) {
        flash('warning', 'Vous ne pouvez pas modifier votre propre rôle.');
    } else {
        $pdo->prepare("UPDATE utilisateurs SET role = ? WHERE id = ?")->execute([$role, $id]);
        flash('success', 'Rôle mis à jour.');
    }
    header('Location: utilisateurs.php'); exit;
}

$utilisateurs = $pdo->query("SELECT id, nom, email, role, created_at FROM utilisateurs ORDER BY id")->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>

<h2>👥 Utilisateurs</h2>

<div class="card p-3 mt-3 mb-5">
  <table class="table align-middle">
    <thead><tr><th>ID</th><th>Nom</th><th>Email</th><th>Rôle</th><th>Inscrit le</th></tr></thead>
    <tbody>
      <?php foreach ($utilisateurs as $u): ?>
      <tr>
        <td><?= $u['id'] ?></td>
        <td><?= htmlspecialchars($u['nom']) ?></td>
        <td><?= htmlspecialchars($u['email']) ?></td>
        <td>
          <?php if ((int)$u['id'] === $moi['id']): ?>
            <span class="badge bg-success"><?= ROLES[$u['role']] ?? $u['role'] ?></span> <small class="text-muted">(vous)</small>
          <?php else: ?>
            <form method="POST" class="d-flex gap-2">
              <input type="hidden" name="id" value="<?= $u['id'] ?>">
              <select name="role" class="form-select form-select-sm">
                <?php foreach (ROLES as $code => $label): ?>
                  <option value="<?= $code ?>" <?= $u['role'] === $code ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
              </select>
              <button name="changer_role" class="btn btn-primary btn-sm">OK</button>
            </form>
          <?php endif; ?>
        </td>
        <td><?= htmlspecialchars($u['created_at']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>