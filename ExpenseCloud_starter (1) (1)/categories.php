<?php
require_once __DIR__ . '/includes/auth.php';
requirePage();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/csrf.php';

if (isset($_POST['ajouter'])) {
    csrf_verify();
    $nom = trim($_POST['nom']);
    if ($nom != "") {
        $stmt = $pdo->prepare("INSERT INTO categories (nom) VALUES (?)");
        $stmt->execute([$nom]);
        header("Location: categories.php");
        exit;
    }
}

if (isset($_GET['supprimer'])) {
    $id = (int)$_GET['supprimer'];
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: categories.php");
    exit;
}

if (isset($_POST['modifier'])) {
    csrf_verify();
    $id = (int)$_POST['id'];
    $nom = trim($_POST['nom']);
    $stmt = $pdo->prepare("UPDATE categories SET nom = ? WHERE id = ?");
    $stmt->execute([$nom, $id]);
    header("Location: categories.php");
    exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll();
?>
<h2>Catégories</h2>
<form method="POST">
    <?= csrf_field() ?>
    <input type="text" name="nom" placeholder="Ex: Transport" required>
    <button type="submit" name="ajouter">Ajouter</button>
</form>
<hr>
<table border="1" cellpadding="8">
    <tr><th>ID</th><th>Nom</th><th>Actions</th></tr>
    <?php foreach ($categories as $c): ?>
    <tr>
        <td><?= $c['id'] ?></td>
        <td><?= htmlspecialchars($c['nom']) ?></td>
        <td>
            <form method="POST" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                <input type="text" name="nom" value="<?= htmlspecialchars($c['nom']) ?>" required>
                <button type="submit" name="modifier">Modifier</button>
            </form>
            <a href="categories.php?supprimer=<?= $c['id'] ?>" onclick="return confirm('Supprimer ?')">Supprimer</a>
        </td>
    </tr>
    <?php endforeach; ?>
</table>