<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
authStart();
$user = currentUser();
$title = 'Hébergez vos vidéos';
require __DIR__ . '/partials/header.php';
$base = rtrim((string) env('APP_URL', 'https://exemple.tld'), '/');
$host = parse_url($base, PHP_URL_HOST) ?: $base;
?>
<section class="hero">
  <span class="badge"><i></i>Hébergement vidéo — sans publicité</span>
  <h1>Vos vidéos, un lien,<br><span class="dim">un lecteur prêt à l'emploi.</span></h1>
  <p class="hero__lead">Envoyez une vidéo : elle est découpée en HLS adaptatif, stockée sur
     TeraBox, et vous recevez un code d'intégration à coller partout.</p>
  <div class="hero__actions">
    <?php if ($user): ?>
      <a class="btn" href="/upload.php">Envoyer une vidéo <span class="arrow">→</span></a>
      <a class="btn btn--ghost" href="/dashboard.php">Mes vidéos</a>
    <?php else: ?>
      <a class="btn" href="/register.php">Commencer <span class="arrow">→</span></a>
      <a class="btn btn--ghost" href="#comment">Comment ça marche</a>
    <?php endif; ?>
  </div>
  <div class="hero__proof">
    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>Sans publicité</span>
    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>Sans pisteur</span>
    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>HLS adaptatif</span>
  </div>

  <div class="showcase" aria-label="Aperçu de l'interface">
    <div class="showcase__bar">
      <span class="showcase__dots" aria-hidden="true"><i></i><i></i><i></i></span>
      <span class="showcase__url"><?= e($host) ?></span>
    </div>
    <div class="showcase__grid">
      <div class="showcase__screen">
        <span class="showcase__tag">HLS adaptatif</span>
        <span class="showcase__play" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5-11-6.5z"/></svg>
        </span>
      </div>
      <div class="showcase__info">
        <div class="showcase__name">demo.mp4 <span>· 1,4 Go</span></div>
        <div class="showcase__row"><span>Publiée en HLS</span><b>Oui</b></div>
        <div class="showcase__row"><span>Résolution</span><b>1920 × 1080</b></div>
        <div class="showcase__row"><span>Durée</span><b>01:50</b></div>
        <div class="showcase__row"><span>Segments</span><b>6 s</b></div>
        <div class="showcase__row"><span>Mode</span><b>copy</b></div>
        <div class="showcase__code">&lt;iframe src="<?= e($host) ?>/embed/abc123"&gt;</div>
      </div>
    </div>
  </div>
</section>

<section class="section" id="features" aria-labelledby="atouts">
  <span class="eyebrow">Fonctionnalités</span>
  <div class="section-head">
    <h2 id="atouts">Pensé pour la vidéo,<br>simple à utiliser.</h2>
    <p>Tout ce qu'il faut pour héberger, préparer et diffuser — sans réglage à faire.</p>
  </div>
  <div class="cards">
    <article class="card" data-reveal>
      <div class="card__icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3.5 12h17M12 3c2.5 2.6 2.5 15.4 0 18M12 3c-2.5 2.6-2.5 15.4 0 18"/></svg>
      </div>
      <h3>HLS adaptatif</h3>
      <p>Le lecteur choisit la qualité selon la connexion du visiteur. Lecture fluide
         sur mobile comme sur grand écran.</p>
    </article>
    <article class="card" data-reveal style="--reveal-delay:60ms">
      <div class="card__icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2 4.5 13.5H11L10 22l8.5-11.5H12z"/></svg>
      </div>
      <h3>Découpe directe</h3>
      <p>Déjà en H.264 + AAC ? La vidéo est segmentée sans réencodage. Prête en
         quelques secondes, sans perte de qualité.</p>
    </article>
    <article class="card" data-reveal style="--reveal-delay:120ms">
      <div class="card__icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5"/><path d="M4 15v3.5A2.5 2.5 0 0 0 6.5 21h11a2.5 2.5 0 0 0 2.5-2.5V15"/></svg>
      </div>
      <h3>Envoi par morceaux</h3>
      <p>Les gros fichiers passent par une connexion moyenne : un envoi interrompu
         reprend là où il s'est arrêté.</p>
    </article>
    <article class="card" data-reveal>
      <div class="card__icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M10 9.2v5.6l5-2.8-5-2.8z" fill="currentColor" stroke="none"/></svg>
      </div>
      <h3>Lecteur prêt à l'emploi</h3>
      <p>Une page lecteur et un code iframe pour chaque vidéo. Contrôles natifs,
         plein écran, image d'attente.</p>
    </article>
    <article class="card" data-reveal style="--reveal-delay:60ms">
      <div class="card__icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3.5 5 6.5v5c0 4.3 3 7.6 7 9 4-1.4 7-4.7 7-9v-5l-7-3z"/><path d="m9.2 12.2 2 2 3.6-3.9"/></svg>
      </div>
      <h3>Sans publicité ni pisteur</h3>
      <p>Vos vidéos restent vos vidéos : aucun script tiers dans le lecteur,
         aucun suivi du spectateur.</p>
    </article>
    <article class="card" data-reveal style="--reveal-delay:120ms">
      <div class="card__icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 18a4 4 0 0 1-.6-7.96A5.5 5.5 0 0 1 17.3 8.5 3.75 3.75 0 0 1 17 18z"/><path d="M12 12v5m0 0-2-2m2 2 2-2"/></svg>
      </div>
      <h3>Stockage TeraBox</h3>
      <p>Les segments sont hébergés chez TeraBox et servis par le relais du site,
         derrière des liens signés.</p>
    </article>
  </div>
</section>

<section class="section" id="comment" aria-labelledby="etapes">
  <span class="eyebrow">Trois étapes</span>
  <div class="section-head">
    <h2 id="etapes">De l'envoi au lien partagé</h2>
    <p>Aucune configuration à faire : envoyez, laissez préparer, partagez.</p>
  </div>
  <div class="steps">
    <article class="step" data-reveal>
      <span class="step__num">1</span>
      <h3>Envoyez</h3>
      <p>Le fichier part par morceaux depuis le navigateur. Une connexion moyenne
         suffit, même pour plusieurs gigaoctets.</p>
    </article>
    <article class="step" data-reveal style="--reveal-delay:70ms">
      <span class="step__num">2</span>
      <h3>On prépare</h3>
      <p>Découpe directe si le codec est déjà bon, sinon réencodage en plusieurs
         qualités pour l'adaptatif.</p>
    </article>
    <article class="step" data-reveal style="--reveal-delay:140ms">
      <span class="step__num">3</span>
      <h3>Partagez</h3>
      <p>Un lien de lecteur, un code d'intégration à copier, et c'est prêt.</p>
    </article>
  </div>
</section>

<section class="section example" aria-labelledby="exemple">
  <div data-reveal>
    <span class="eyebrow" style="text-align:left">Exemple</span>
    <h2 id="exemple">Un lecteur, une iframe</h2>
    <p class="muted">Collez ce bloc dans n'importe quelle page : la vidéo s'affiche
       avec ses contrôles, en adaptatif, sans dépendance à votre site.</p>
    <a class="btn" href="/register.php">Obtenir mon lien <span class="arrow">→</span></a>
  </div>
  <div class="code" data-reveal aria-label="Exemple de code d'intégration">
    <span class="code__dots" aria-hidden="true"><i></i><i></i><i></i></span>
<pre><span class="tag">&lt;iframe</span>
  <span class="attr">src</span>=<span class="str">"<?= e($host) ?>/embed/abc123"</span>
  <span class="attr">width</span>=<span class="str">"640"</span> <span class="attr">height</span>=<span class="str">"360"</span>
  <span class="attr">allow</span>=<span class="str">"autoplay; fullscreen; picture-in-picture"</span>
  <span class="attr">allowfullscreen</span><span class="tag">&gt;&lt;/iframe&gt;</span></pre>
  </div>
</section>

<section class="section section--flush" style="padding-top:0">
  <div class="cta" data-reveal>
    <h2>Prêt à publier votre première vidéo ?</h2>
    <p>Quelques minutes suffisent : envoyez, laissez préparer, partagez.</p>
    <?php if ($user): ?>
      <a class="btn" href="/upload.php">Envoyer une vidéo <span class="arrow">→</span></a>
    <?php else: ?>
      <a class="btn" href="/register.php">Créer un compte <span class="arrow">→</span></a>
      <a class="btn btn--ghost" href="/login.php">Se connecter</a>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
