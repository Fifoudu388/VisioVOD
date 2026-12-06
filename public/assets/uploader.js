// Envoi découpé en morceaux : un appel par chunk, puis finalisation.
// Aucune dépendance : la barre de progression et l'état du fichier sont
// pilotés directement en DOM.
(function () {
  var form = document.getElementById('upload-form');
  if (!form) return;

  var status = document.getElementById('f-status');
  var input = document.getElementById('f-file');
  var drop = document.getElementById('f-drop');
  var fileName = document.getElementById('f-file-name');
  var submit = document.getElementById('f-submit');
  var wrap = document.getElementById('f-progress-wrap');
  var bar = document.getElementById('f-progress');
  var fill = document.getElementById('f-progress-fill');
  var pct = document.getElementById('f-progress-pct');

  function human(bytes) {
    if (bytes < 1024) return bytes + ' o';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1).replace('.', ',') + ' Ko';
    if (bytes < 1024 * 1024 * 1024) return (bytes / (1024 * 1024)).toFixed(1).replace('.', ',') + ' Mo';
    return (bytes / (1024 * 1024 * 1024)).toFixed(2).replace('.', ',') + ' Go';
  }

  function showFile() {
    var file = input.files && input.files[0];
    if (!file) {
      drop.classList.remove('has-file');
      fileName.textContent = '';
      return;
    }
    drop.classList.add('has-file');
    fileName.textContent = file.name + ' · ' + human(file.size);
    if (!document.getElementById('f-title').value) {
      document.getElementById('f-title').value = file.name.replace(/\.[^.]+$/, '');
    }
  }

  input.addEventListener('change', showFile);

  ['dragenter', 'dragover'].forEach(function (type) {
    drop.addEventListener(type, function (e) {
      e.preventDefault();
      drop.classList.add('is-dragging');
    });
  });
  ['dragleave', 'dragend', 'drop'].forEach(function (type) {
    drop.addEventListener(type, function () { drop.classList.remove('is-dragging'); });
  });
  drop.addEventListener('drop', function () { setTimeout(showFile, 0); });

  function setProgress(value) {
    var v = Math.max(0, Math.min(100, Math.round(value)));
    fill.style.width = v + '%';
    pct.textContent = v + ' %';
    bar.setAttribute('aria-valuenow', String(v));
  }

  function randomId() {
    var bytes = new Uint8Array(16);
    crypto.getRandomValues(bytes);
    return Array.from(bytes, function (b) { return b.toString(16).padStart(2, '0'); }).join('');
  }

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    var file = input.files && input.files[0];
    if (!file) {
      status.textContent = 'Choisissez d\'abord un fichier.';
      return;
    }

    submit.disabled = true;
    wrap.classList.add('is-visible');
    setProgress(0);
    status.textContent = 'Préparation…';

    var uploadId = randomId();
    var chunkBytes = window.VH.chunkBytes;
    var total = Math.ceil(file.size / chunkBytes);

    try {
      for (var i = 0; i < total; i++) {
        var data = new FormData();
        data.append('upload_id', uploadId);
        data.append('index', String(i));
        data.append('csrf', window.VH.csrf);
        data.append('chunk', file.slice(i * chunkBytes, (i + 1) * chunkBytes), 'chunk');
        var res = await fetch('/api/upload_chunk.php', { method: 'POST', body: data });
        var json = await res.json();
        if (!json.ok) throw new Error(json.error || 'Échec de l\'envoi');
        setProgress(((i + 1) / total) * 100);
        status.textContent = 'Envoi du morceau ' + (i + 1) + ' sur ' + total + '…';
      }

      var finish = new FormData();
      finish.append('upload_id', uploadId);
      finish.append('filename', file.name);
      finish.append('title', document.getElementById('f-title').value);
      finish.append('total_chunks', String(total));
      finish.append('csrf', window.VH.csrf);

      status.textContent = 'Finalisation…';
      var res2 = await fetch('/api/upload_finish.php', { method: 'POST', body: finish });
      var json2 = await res2.json();
      if (!json2.ok) throw new Error(json2.error || 'Finalisation impossible');

      setProgress(100);
      status.textContent = 'Vidéo reçue, encodage en file. Redirection…';
      setTimeout(function () { window.location = '/dashboard.php'; }, 800);
    } catch (err) {
      status.textContent = 'Erreur : ' + err.message;
      submit.disabled = false;
    }
  });
})();
