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
<div class="page-head">
  <div>
    <h1>Mes vidéos</h1>
    <p class="muted">
      <?= (int) $usage['n'] ?> vidéo(s) · <?= humanBytes((int) $usage['total']) ?> de sources
    </p>
  </div>
  <a class="btn" href="/upload.php">+ Envoyer une vidéo</a>
</div>

<?php if ($videos === []): ?>
  <section class="empty" data-reveal>
    <div class="empty__icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M10 9.2v5.6l5-2.8-5-2.8z" fill="currentColor" stroke="none"/></svg>
    </div>
    <h2>Aucune vidéo pour l'instant</h2>
    <p>Envoyez votre première vidéo : elle sera préparée puis disponible
       derrière un simple lien.</p>
    <a class="btn" href="/upload.php">Envoyer une vidéo</a>
  </section>
<?php endif; ?>

<?php if ($videos !== []): ?>
<div class="video-grid">
  <?php foreach ($videos as $video): ?>
    <?php $status = (string) $video['status']; ?>
    <article class="video-card" data-reveal>
      <div class="video-card__media">
        <span class="pill pill--<?= e($status) ?>"><i></i><?= e($statusLabels[$status] ?? $status) ?></span>
        <?php if (!empty($video['poster_path'])): ?>
          <img class="thumb" src="/poster/<?= e($video['public_id']) ?>" alt=""
               loading="lazy" decoding="async">
        <?php else: ?>
          <div class="thumb-empty" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M10 9.2v5.6l5-2.8-5-2.8z" fill="currentColor" stroke="none"/></svg>
          </div>
        <?php endif; ?>
      </div>

      <div class="video-card__body">
        <h2><?= e($video['title']) ?></h2>
        <p class="video-meta">
          <span><?= humanBytes((int) $video['size_bytes']) ?></span>
          <?php if ($video['duration_sec']): ?><span><i>·</i> <?= gmdate('H:i:s', (int) $video['duration_sec']) ?></span><?php endif; ?>
          <?php if ($video['encode_mode']): ?><span><i>·</i> mode <?= e($video['encode_mode']) ?></span><?php endif; ?>
        </p>

        <?php if ($status === 'error' && $video['error_message']): ?>
          <p class="alert"><?= e($video['error_message']) ?></p>
        <?php endif; ?>

        <?php if ($status === 'ready'): ?>
          <label class="embed-label">Code d'intégration
            <span class="embed-row">
              <input type="text" readonly value="<?= e(embedCode($video['public_id'])) ?>" onclick="this.select()">
              <button type="button" class="btn small btn--ghost" data-copy="<?= e(embedCode($video['public_id'])) ?>">Copier</button>
            </span>
          </label>
        <?php elseif ($status === 'queued' || $status === 'encoding' || $status === 'uploaded'): ?>
          <div class="skeleton" style="height:10px;width:70%" aria-hidden="true"></div>
        <?php endif; ?>

        <div class="video-actions">
          <?php if ($status === 'ready'): ?>
            <a class="btn small" href="/embed/<?= e($video['public_id']) ?>" target="_blank" rel="noopener">Ouvrir le lecteur</a>
          <?php endif; ?>
          <form method="post" action="/delete.php" onsubmit="return confirm('Supprimer définitivement cette vidéo et tous ses segments ?')">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="public_id" value="<?= e($video['public_id']) ?>">
            <button type="submit" class="btn small btn--danger">Supprimer</button>
          </form>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<script>
document.querySelectorAll('[data-copy]').forEach(function (btn) {
  btn.addEventListener('click', async function () {
    try {
      await navigator.clipboard.writeText(btn.dataset.copy);
      var old = btn.textContent;
      btn.textContent = 'Copié ✓';
      setTimeout(function () { btn.textContent = old; }, 1500);
    } catch (e) {
      var input = btn.parentElement.querySelector('input');
      if (input) { input.select(); }
    }
  });
});
</script>
<?php require __DIR__ . '/partials/footer.php'; ?>
