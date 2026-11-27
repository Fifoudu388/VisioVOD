<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
authStart();
$user = requireUser();
$videos = listUserVideos((int) $user['id']);
$usage = userUsage((int) $user['id']);
$statusLabels = [
    'uploaded' => 'Reçue', 'queued' => 'En file', 'encoding' => 'Encodage…',
    'ready' => 'Prête', 'error' => 'Erreur',
];
$title = 'Mes vidéos';
require __DIR__ . '/partials/header.php';
?>
<h1>Mes vidéos</h1>
<p class="muted"><?= (int) $usage['n'] ?> vidéo(s) — <?= humanBytes((int) $usage['total']) ?> de sources.
   <a class="btn small" href="/upload.php">Envoyer une vidéo</a></p>

<?php if ($videos === []): ?>
  <p>Aucune vidéo pour l'instant. <a href="/upload.php">Envoyez la première</a>.</p>
<?php endif; ?>

<?php foreach ($videos as $video): ?>
  <article class="video-card">
    <?php if (!empty($video['poster_path'])): ?>
      <img class="thumb" src="/poster/<?= e($video['public_id']) ?>" alt="">
    <?php endif; ?>
    <div class="video-main">
      <h2><?= e($video['title']) ?></h2>
      <p class="muted">
        <span class="badge status-<?= e($video['status']) ?>"><?= e($statusLabels[$video['status']] ?? $video['status']) ?></span>
        <?= humanBytes((int) $video['size_bytes']) ?>
        <?php if ($video['duration_sec']): ?> · <?= gmdate('H:i:s', (int) $video['duration_sec']) ?><?php endif; ?>
        <?php if ($video['encode_mode']): ?> · mode <?= e($video['encode_mode']) ?><?php endif; ?>
      </p>
      <?php if ($video['status'] === 'error' && $video['error_message']): ?>
        <p class="alert"><?= e($video['error_message']) ?></p>
      <?php endif; ?>
      <?php if ($video['status'] === 'ready'): ?>
        <label class="embed-label">Code d'intégration
          <span class="embed-row">
            <input type="text" readonly value="<?= e(embedCode($video['public_id'])) ?>" onclick="this.select()">
            <button type="button" class="btn small" data-copy="<?= e(embedCode($video['public_id'])) ?>">Copier</button>
          </span>
        </label>
        <p><a href="/embed/<?= e($video['public_id']) ?>" target="_blank" rel="noopener">Ouvrir le lecteur</a></p>
      <?php endif; ?>
      <form method="post" action="/delete.php" onsubmit="return confirm('Supprimer définitivement cette vidéo et tous ses segments ?')">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="public_id" value="<?= e($video['public_id']) ?>">
        <button type="submit" class="btn danger small">Supprimer</button>
      </form>
    </div>
  </article>
<?php endforeach; ?>
<script>
document.querySelectorAll('[data-copy]').forEach((btn) => {
  btn.addEventListener('click', async () => {
    await navigator.clipboard.writeText(btn.dataset.copy);
    btn.textContent = 'Copié ✓';
    setTimeout(() => { btn.textContent = 'Copier'; }, 1500);
  });
});
</script>
<?php require __DIR__ . '/partials/footer.php'; ?>
