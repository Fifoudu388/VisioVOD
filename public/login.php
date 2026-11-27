<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
authStart();
if (currentUser() !== null) {
    redirect('/dashboard.php');
}
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $result = authLogin($_POST['email'] ?? '', $_POST['password'] ?? '');
    if ($result['ok']) {
        redirect('/dashboard.php');
    }
    $error = $result['error'];
}
$title = 'Se connecter';
require __DIR__ . '/partials/header.php';
?>
<h1>Se connecter</h1>
<?php if ($error): ?><p class="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" class="form">
  <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
  <label>Adresse e-mail <input type="email" name="email" required autocomplete="email"></label>
  <label>Mot de passe <input type="password" name="password" required autocomplete="current-password"></label>
  <button class="btn" type="submit">Se connecter</button>
</form>
<p>Pas encore de compte ? <a href="/register.php">Créer un compte</a></p>
<?php require __DIR__ . '/partials/footer.php'; ?>
