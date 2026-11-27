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
    $result = authRegister($_POST['email'] ?? '', $_POST['password'] ?? '');
    if ($result['ok']) {
        redirect('/dashboard.php');
    }
    $error = $result['error'];
}
$title = 'Créer un compte';
require __DIR__ . '/partials/header.php';
?>
<h1>Créer un compte</h1>
<?php if ($error): ?><p class="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" class="form">
  <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
  <label>Adresse e-mail <input type="email" name="email" required autocomplete="email"></label>
  <label>Mot de passe (8 caractères minimum) <input type="password" name="password" required autocomplete="new-password"></label>
  <button class="btn" type="submit">Créer mon compte</button>
</form>
<p>Déjà un compte ? <a href="/login.php">Se connecter</a></p>
<?php require __DIR__ . '/partials/footer.php'; ?>
