<?php
/** $title doit être défini avant l'inclusion. $mainClass est optionnel. */
$user = $user ?? currentUser();
$current = basename($_SERVER['SCRIPT_NAME'] ?? '');
$isCurrent = static fn (string $path): string => $current === $path ? ' aria-current="page"' : '';
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="theme-color" content="#ffffff">
<title><?= e($title ?? 'VisioVOD') ?> — VisioVOD</title>
<link rel="preload" href="/assets/fonts/inter-var.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<a class="skip-link" href="#contenu">Aller au contenu</a>
<header class="topbar">
  <a class="brand" href="/">
    <span class="brand__mark" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none"><path d="M8 5.5v13l11-6.5-11-6.5z" fill="#fff"/></svg>
    </span>
    VisioVOD
  </a>
  <nav>
    <?php if ($user): ?>
      <a class="nav-link" href="/dashboard.php"<?= $isCurrent('dashboard.php') ?>>Mes vidéos</a>
      <a class="nav-link nav-link--opt" href="/upload.php"<?= $isCurrent('upload.php') ?>>Envoyer</a>
      <a class="btn small" href="/logout.php">Se déconnecter</a>
    <?php else: ?>
      <a class="nav-link" href="/login.php"<?= $isCurrent('login.php') ?>>Se connecter</a>
      <a class="btn small" href="/register.php">Créer un compte</a>
    <?php endif; ?>
  </nav>
</header>
<main class="<?= e($mainClass ?? 'wrap') ?>" id="contenu">
