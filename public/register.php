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
$mainClass = 'wrap wrap--narrow';
require __DIR__ . '/partials/header.php';
?>
<div class="auth">
  <div class="auth__card">
    <h1>Créer un compte</h1>
    <p class="muted">Quelques secondes, et votre première vidéo est en ligne.</p>
    <?php if ($error): ?><p class="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="form">
      <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
      <label class="field">Adresse e-mail
        <input type="email" name="email" required autocomplete="email">
      </label>
      <label class="field">Mot de passe (8 caractères minimum)
        <input type="password" name="password" required minlength="8" autocomplete="new-password">
      </label>
      <button class="btn btn--wide" type="submit">Créer mon compte</button>
    </form>
    <p class="auth__alt">Déjà un compte ? <a href="/login.php">Se connecter</a></p>
  </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
