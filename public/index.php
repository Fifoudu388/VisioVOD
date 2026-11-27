<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
authStart();
$user = currentUser();
$title = 'Hébergez vos vidéos';
require __DIR__ . '/partials/header.php';
?>
<section class="hero">
  <h1>Vos vidéos, un lien, un lecteur prêt à l'emploi.</h1>
  <p>Envoyez une vidéo : elle est encodée en HLS adaptatif, stockée sur
     TeraBox, et vous recevez un code d'intégration à coller partout.</p>
  <?php if ($user): ?>
    <a class="btn" href="/upload.php">Envoyer une vidéo</a>
  <?php else: ?>
    <a class="btn" href="/register.php">Commencer</a>
  <?php endif; ?>
</section>
<section class="cards">
  <article>
    <h2>Encodage malin</h2>
    <p>Déjà en H.264 + AAC ? La vidéo est découpée telle quelle, prête en
       quelques secondes. Sinon, elle est réencodée en plusieurs qualités.</p>
  </article>
  <article>
    <h2>Lecture fluide</h2>
    <p>Le lecteur HLS choisit la qualité selon la connexion du visiteur,
       démarre vite et permet d'avancer sans tout charger.</p>
  </article>
  <article>
    <h2>Embed en un copier-coller</h2>
    <p>Chaque vidéo a sa page lecteur et son code iframe, sans publicité
       ni pisteur.</p>
  </article>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
