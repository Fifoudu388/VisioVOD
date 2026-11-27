<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
authStart();
$video = findVideoByPublicId($_GET['id'] ?? '');
if ($video === null) {
    http_response_code(404);
    exit('Vidéo introuvable.');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($video['title']) ?> — VisioVOD</title>
<style>
  html, body { margin: 0; height: 100%; background: #000; }
  video { width: 100%; height: 100%; display: block; background: #000; }
  .msg { color: #ddd; font-family: system-ui, sans-serif; display: flex; height: 100%;
         align-items: center; justify-content: center; text-align: center; padding: 1rem; }
</style>
</head>
<body>
<?php if ($video['status'] !== 'ready'): ?>
  <div class="msg">Cette vidéo est en cours de préparation…<br>Revenez dans un instant.</div>
<?php else: ?>
  <video id="player" controls playsinline preload="metadata"
         poster="/poster/<?= e($video['public_id']) ?>"
         data-master="/hls/<?= e($video['public_id']) ?>/master.m3u8"></video>
  <script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.13/dist/hls.min.js"></script>
  <script src="/assets/player.js"></script>
<?php endif; ?>
</body>
</html>
