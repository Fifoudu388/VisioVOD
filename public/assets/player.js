// Lecteur HLS de la page embed : hls.js là où il faut, natif sur Safari.
// Le voile de chargement disparaît dès la première image décodée.
(function () {
  var video = document.getElementById('player');
  if (!video) return;

  var loader = document.getElementById('loader');
  function hideLoader() {
    if (loader) loader.classList.add('is-hidden');
  }
  function fail(message) {
    if (loader) {
      loader.classList.remove('is-hidden');
      loader.innerHTML = '<p class="msg">' + message + '</p>';
    }
  }

  video.addEventListener('loadeddata', hideLoader);
  video.addEventListener('canplay', hideLoader);

  var src = video.dataset.master;

  // Safari / iOS : HLS natif, qualités automatiques.
  if (video.canPlayType('application/vnd.apple.mpegurl')) {
    video.src = src;
    video.addEventListener('error', function () {
      fail('Lecture impossible pour le moment.');
    });
    return;
  }

  if (window.Hls && Hls.isSupported()) {
    var hls = new Hls({ capLevelToPlayerSize: true });
    hls.loadSource(src);
    hls.attachMedia(video);
    hls.on(Hls.Events.ERROR, function (_, data) {
      if (data && data.fatal) {
        fail('Lecture impossible pour le moment.');
      }
    });
    return;
  }

  fail('Votre navigateur ne prend pas en charge le HLS.');
})();
