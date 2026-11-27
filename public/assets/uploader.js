// Envoi découpé en morceaux : un appel par chunk, puis finalisation.
(function () {
  var form = document.getElementById('upload-form');
  if (!form) return;
  var status = document.getElementById('f-status');
  var progress = document.getElementById('f-progress');
  var submit = document.getElementById('f-submit');

  function randomId() {
    var bytes = new Uint8Array(16);
    crypto.getRandomValues(bytes);
    return Array.from(bytes, function (b) { return b.toString(16).padStart(2, '0'); }).join('');
  }

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    var file = document.getElementById('f-file').files[0];
    if (!file) return;
    submit.disabled = true;
    progress.hidden = false;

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
        var pct = Math.round(((i + 1) / total) * 100);
        progress.value = pct;
        status.textContent = 'Envoi… ' + pct + ' %';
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
      status.textContent = 'Vidéo reçue, encodage en file. Redirection…';
      setTimeout(function () { window.location = '/dashboard.php'; }, 800);
    } catch (err) {
      status.textContent = 'Erreur : ' + err.message;
      submit.disabled = false;
    }
  });
})();
