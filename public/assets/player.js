// Lecteur HLS de la page embed : hls.js là où il faut, natif sur Safari.
(function () {
  var video = document.getElementById('player');
  if (!video) return;
  var src = video.dataset.master;
  if (video.canPlayType('application/vnd.apple.mpegurl')) {
    video.src = src; // Safari / iOS : HLS natif, qualités automatiques
    return;
  }
  if (window.Hls && Hls.isSupported()) {
    var hls = new Hls({ capLevelToPlayerSize: true });
    hls.loadSource(src);
    hls.attachMedia(video);
  }
})();
