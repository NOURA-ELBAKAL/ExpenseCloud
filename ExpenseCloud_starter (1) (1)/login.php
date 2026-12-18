<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';

if (estConnecte()) { header('Location: index.php'); exit; }

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $mdp   = $_POST['mot_de_passe'] ?? '';

    $s = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ?");
    $s->execute([$email]);
    $u = $s->fetch();

    if ($u && password_verify($mdp, $u['mot_de_passe'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$u['id'], 'nom' => $u['nom'], 'role' => $u['role']];
        header('Location: index.php'); exit;
    }
    $erreur = 'Email ou mot de passe incorrect.';
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center mt-4">
  <div class="col-md-5">
    <div class="card p-4">
      <h3 class="text-center mb-3">🔐 Connexion</h3>
      <?php if ($erreur): ?><div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div><?php endif; ?>
      <form method="POST">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control mb-3" required autofocus
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        <label class="form-label">Mot de passe</label>
        <input type="password" name="mot_de_passe" class="form-control mb-3" required>
        <button class="btn btn-success w-100">Se connecter</button>
      </form>
      <p class="text-center mt-3 mb-0">Pas de compte ? <a href="register.php">Créer un compte</a></p>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>