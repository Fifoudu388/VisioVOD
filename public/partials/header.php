<?php
/** $title doit être défini avant l'inclusion. */
$user = $user ?? currentUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'VisioVOD') ?> — VisioVOD</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="/">VisioVOD</a>
  <nav>
    <?php if ($user): ?>
      <a href="/dashboard.php">Mes vidéos</a>
      <a href="/upload.php">Envoyer</a>
      <a href="/logout.php">Se déconnecter</a>
    <?php else: ?>
      <a href="/login.php">Se connecter</a>
      <a class="btn small" href="/register.php">Créer un compte</a>
    <?php endif; ?>
  </nav>
</header>
<main class="wrap">
