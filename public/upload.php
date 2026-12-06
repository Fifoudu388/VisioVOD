<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
authStart();
$user = requireUser();
$title = 'Envoyer une vidéo';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
  <div>
    <h1>Envoyer une vidéo</h1>
    <p class="muted">Formats acceptés : <?= e(env('UPLOAD_ALLOWED_EXT', 'mp4,mkv,webm,mov,avi,m4v,ts')) ?> —
       jusqu'à <?= humanBytes(envInt('UPLOAD_MAX_BYTES', 4294967296)) ?>.</p>
  </div>
</div>

<form class="form" id="upload-form" style="max-width:720px">
  <label class="field">Titre
    <input type="text" id="f-title" maxlength="200" placeholder="Le nom de fichier sera utilisé si vide">
  </label>

  <div class="dropzone" id="f-drop">
    <input type="file" id="f-file" accept="video/*,.mkv,.ts" required aria-label="Fichier vidéo">
    <div class="dropzone__icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5"/><path d="M4 15v3.5A2.5 2.5 0 0 0 6.5 21h11a2.5 2.5 0 0 0 2.5-2.5V15"/></svg>
    </div>
    <p class="dropzone__title">Déposez votre vidéo ici</p>
    <p class="dropzone__hint">ou cliquez pour parcourir — l'envoi se fait par morceaux, une connexion moyenne suffit</p>
    <p class="dropzone__file" id="f-file-name"></p>
  </div>

  <button class="btn btn--wide" type="submit" id="f-submit">Envoyer</button>

  <div class="progress-wrap" id="f-progress-wrap">
    <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="f-progress">
      <span class="progress__fill" id="f-progress-fill"></span>
    </div>
    <span class="progress__pct" id="f-progress-pct">0 %</span>
  </div>

  <p id="f-status" class="muted small" role="status" aria-live="polite"></p>
</form>
<script>
  window.VH = { chunkBytes: <?= envInt('UPLOAD_CHUNK_BYTES', 8388608) ?>, csrf: <?= json_encode(csrfToken()) ?> };
</script>
<script src="/assets/uploader.js" defer></script>
<?php require __DIR__ . '/partials/footer.php'; ?>
