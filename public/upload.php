<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
authStart();
$user = requireUser();
$title = 'Envoyer une vidéo';
require __DIR__ . '/partials/header.php';
?>
<h1>Envoyer une vidéo</h1>
<p class="muted">Formats acceptés : <?= e(env('UPLOAD_ALLOWED_EXT', 'mp4,mkv,webm,mov,avi,m4v,ts')) ?> —
   jusqu'à <?= humanBytes(envInt('UPLOAD_MAX_BYTES', 4294967296)) ?>. L'envoi se fait par morceaux :
   il reprend proprement même sur une connexion moyenne.</p>
<form class="form" id="upload-form">
  <label>Titre <input type="text" id="f-title" maxlength="200" placeholder="Le nom de fichier sera utilisé si vide"></label>
  <label>Fichier vidéo <input type="file" id="f-file" accept="video/*,.mkv,.ts" required></label>
  <button class="btn" type="submit" id="f-submit">Envoyer</button>
  <progress id="f-progress" value="0" max="100" hidden></progress>
  <p id="f-status" class="muted"></p>
</form>
<script>
  window.VH = { chunkBytes: <?= envInt('UPLOAD_CHUNK_BYTES', 8388608) ?>, csrf: <?= json_encode(csrfToken()) ?> };
</script>
<script src="/assets/uploader.js"></script>
<?php require __DIR__ . '/partials/footer.php'; ?>
