<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/bootstrap.php';
require dirname(__DIR__, 2) . '/src/uploads.php';
authStart();
$user = currentUser();
if ($user === null) {
    jsonOut(['ok' => false, 'error' => 'Non connecté.'], 401);
}
csrfCheck();

$uploadId = $_POST['upload_id'] ?? '';
$filename = basename($_POST['filename'] ?? '');
$title = trim($_POST['title'] ?? '');
$totalChunks = (int) ($_POST['total_chunks'] ?? 0);
if ($totalChunks < 1) {
    jsonOut(['ok' => false, 'error' => 'Envoi incomplet.'], 400);
}
$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
$allowed = array_map('trim', explode(',', env('UPLOAD_ALLOWED_EXT', 'mp4,mkv,webm,mov,avi,m4v,ts')));
if (!in_array($ext, $allowed, true)) {
    jsonOut(['ok' => false, 'error' => 'Format non accepté : .' . $ext], 400);
}

// Quotas.
$usage = userUsage((int) $user['id']);
if ((int) $usage['n'] >= envInt('USER_MAX_VIDEOS', 50)) {
    jsonOut(['ok' => false, 'error' => 'Quota de vidéos atteint.'], 403);
}

// Assemblage des morceaux, dans l'ordre.
$dir = uploadsDir((int) $user['id'], $uploadId);
$staging = stagingDir() . '/' . $uploadId . '.' . $ext;
$out = fopen($staging, 'wb');
$size = 0;
for ($i = 0; $i < $totalChunks; $i++) {
    $part = sprintf('%s/chunk-%06d.part', $dir, $i);
    if (!is_file($part)) {
        fclose($out);
        unlink($staging);
        jsonOut(['ok' => false, 'error' => 'Morceau ' . $i . ' manquant.'], 400);
    }
    $in = fopen($part, 'rb');
    $size += stream_copy_to_stream($in, $out);
    fclose($in);
}
fclose($out);

if ($size <= 0 || $size > envInt('UPLOAD_MAX_BYTES', 4294967296)) {
    unlink($staging);
    jsonOut(['ok' => false, 'error' => 'Taille de fichier hors limites.'], 400);
}
if ((int) $usage['total'] + $size > envInt('USER_MAX_TOTAL_BYTES', 21474836480)) {
    unlink($staging);
    jsonOut(['ok' => false, 'error' => 'Quota de stockage atteint.'], 403);
}

// Nettoyage des morceaux.
for ($i = 0; $i < $totalChunks; $i++) {
    unlink(sprintf('%s/chunk-%06d.part', $dir, $i));
}
rmdir($dir);

if ($title === '') {
    $title = pathinfo($filename, PATHINFO_FILENAME);
}
$video = createVideo((int) $user['id'], $title, $filename, $staging, $size);
jsonOut(['ok' => true, 'public_id' => $video['public_id']]);
