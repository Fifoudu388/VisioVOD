</main>
<footer class="foot">
  <div class="foot__inner">
    <div class="foot__brand">
      <a class="brand" href="/">
        <span class="brand__mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none"><path d="M8 5.5v13l11-6.5-11-6.5z" fill="#fff"/></svg>
        </span>
        VisioVOD
      </a>
      <p>Hébergement vidéo en HLS, stockage TeraBox, lecteur sans publicité.
         Vos sources restent vos sources.</p>
    </div>
    <div class="foot__col">
      <h2>Produit</h2>
      <a href="/#features">Fonctionnalités</a>
      <a href="/#comment">Comment ça marche</a>
      <?php if (currentUser()): ?>
        <a href="/dashboard.php">Mes vidéos</a>
        <a href="/upload.php">Envoyer</a>
      <?php endif; ?>
    </div>
    <div class="foot__col">
      <h2>Compte</h2>
      <?php if (currentUser()): ?>
        <a href="/logout.php">Se déconnecter</a>
      <?php else: ?>
        <a href="/login.php">Se connecter</a>
        <a href="/register.php">Créer un compte</a>
      <?php endif; ?>
      <a href="/">Accueil</a>
    </div>
  </div>

  <?php /* Wordmark décoratif : le texte vient du CSS, il n'existe pas dans le
           DOM (ni pour les lecteurs d'écran, ni pour les contrôles de contraste). */ ?>
  <div class="foot__word" aria-hidden="true"><b></b><span></span><b></b></div>

  <div class="foot__bottom">
    <span>© <?= date('Y') ?> VisioVOD — hébergement vidéo en HLS, stockage TeraBox.</span>
    <span>Fait sans publicité ni pisteur.</span>
  </div>
</footer>
<script>
// Révélation progressive. Le contenu est visible par défaut : la classe .js
// (qui masque les éléments en attente) n'est posée que si ce script va au
// bout. Une erreur JS laisse donc la page entièrement lisible.
(function () {
  var items = document.querySelectorAll('[data-reveal]');
  if (!items.length) return;
  if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    return;
  }
  document.documentElement.classList.add('js');
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        io.unobserve(entry.target);
      }
    });
  }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
  items.forEach(function (el) { io.observe(el); });
})();
</script>
</body>
</html>
