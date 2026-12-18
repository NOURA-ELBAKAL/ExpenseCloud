<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';

if (estConnecte()) { header('Location: index.php'); exit; }

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom    = trim($_POST['nom'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $mdp    = $_POST['mot_de_passe'] ?? '';
    $mdp2   = $_POST['confirmation'] ?? '';

    if ($nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Nom et email valides obligatoires.';
    } elseif (strlen($mdp) < 6) {
        $erreur = 'Le mot de passe doit contenir au moins 6 caractères.';
    } elseif ($mdp !== $mdp2) {
        $erreur = 'Les deux mots de passe ne sont pas identiques.';
    } else {
        $s = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = ?");
        $s->execute([$email]);
        if ($s->fetchColumn() > 0) {
            $erreur = 'Cet email est déjà utilisé.';
        } else {
            // Le tout premier compte créé devient administrateur, les suivants sont employés
            $premier = $pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn() == 0;
            $role = $premier ? 'admin' : 'employe';

            $pdo->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES (?, ?, ?, ?)")
                ->execute([$nom, $email, password_hash($mdp, PASSWORD_DEFAULT), $role]);

            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$pdo->lastInsertId(), 'nom' => $nom, 'role' => $role];
            flash('success', 'Compte créé. Bienvenue ' . $nom . ' !');
            header('Location: index.php'); exit;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center mt-4">
  <div class="col-md-5">
    <div class="card p-4">
      <h3 class="text-center mb-3">📝 Créer un compte</h3>
      <?php if ($erreur): ?><div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div><?php endif; ?>
      <form method="POST">
        <label class="form-label">Nom complet</label>
        <input type="text" name="nom" class="form-control mb-3" required value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control mb-3" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        <label class="form-label">Mot de passe (6 caractères minimum)</label>
        <input type="password" name="mot_de_passe" class="form-control mb-3" required>
        <label class="form-label">Confirmer le mot de passe</label>
        <input type="password" name="confirmation" class="form-control mb-3" required>
        <button class="btn btn-success w-100">S'inscrire</button>
      </form>
      <p class="text-center mt-3 mb-0">Déjà un compte ? <a href="login.php">Se connecter</a></p>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>