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
$mainClass = 'wrap wrap--narrow';
require __DIR__ . '/partials/header.php';
?>
<div class="auth">
  <div class="auth__card">
    <h1>Content de vous revoir</h1>
    <p class="muted">Connectez-vous pour retrouver vos vidéos.</p>
    <?php if ($error): ?><p class="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="form">
      <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
      <label class="field">Adresse e-mail
        <input type="email" name="email" required autocomplete="email">
      </label>
      <label class="field">Mot de passe
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      <button class="btn btn--wide" type="submit">Se connecter</button>
    </form>
    <p class="auth__alt">Pas encore de compte ? <a href="/register.php">Créer un compte</a></p>
  </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
