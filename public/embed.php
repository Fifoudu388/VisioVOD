<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
authStart();
$video = findVideoByPublicId($_GET['id'] ?? '');
if ($video === null) {
    http_response_code(404);
    exit('Vidéo introuvable.');
}
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="dark">
<title><?= e($video['title']) ?> — VisioVOD</title>
<style>
  html, body { margin: 0; height: 100%; background: #000; }
  body { display: grid; place-items: center; }
  .player { position: relative; width: 100%; height: 100%; }
  video { width: 100%; height: 100%; display: block; background: #000; }
  .loader {
    position: absolute; inset: 0; display: grid; place-items: center;
    pointer-events: none; transition: opacity .35s ease;
  }
  .loader.is-hidden { opacity: 0; }
  .spinner {
    width: 42px; height: 42px; border-radius: 50%;
    border: 3px solid rgba(255, 255, 255, .18); border-top-color: #fff;
    animation: spin .9s linear infinite;
  }
  @keyframes spin { to { transform: rotate(360deg); } }
  .msg {
    color: #dfe4f2; font-family: system-ui, sans-serif; text-align: center;
    padding: 1rem; max-width: 36ch; line-height: 1.5;
  }
  .sr-only {
    position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
    overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; border: 0;
  }
  @media (prefers-reduced-motion: reduce) { .spinner { animation-duration: 2.4s; } }
</style>
</head>
<body>
<?php if ($video['status'] !== 'ready'): ?>
  <main>
    <h1 class="sr-only"><?= e($video['title']) ?></h1>
    <div class="msg">Cette vidéo est en cours de préparation…<br>Revenez dans un instant.</div>
  </main>
<?php else: ?>
  <main class="player">
    <h1 class="sr-only"><?= e($video['title']) ?></h1>
    <video id="player" controls playsinline preload="metadata"
           poster="/poster/<?= e($video['public_id']) ?>"
           data-master="/hls/<?= e($video['public_id']) ?>/master.m3u8"></video>
    <div class="loader" id="loader" aria-hidden="true"><span class="spinner"></span></div>
  </main>
  <script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.13/dist/hls.min.js" defer></script>
  <script src="/assets/player.js" defer></script>
<?php endif; ?>
</body>
</html>
