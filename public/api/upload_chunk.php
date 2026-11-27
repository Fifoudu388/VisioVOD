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
if (!isset($_FILES['chunk']) || $_FILES['chunk']['error'] !== UPLOAD_ERR_OK) {
    jsonOut(['ok' => false, 'error' => 'Morceau manquant.'], 400);
}
$uploadId = $_POST['upload_id'] ?? '';
$index = (int) ($_POST['index'] ?? -1);
if ($index < 0 || $index > 100000) {
    jsonOut(['ok' => false, 'error' => 'Index de morceau invalide.'], 400);
}
$dir = uploadsDir((int) $user['id'], $uploadId);
$dest = sprintf('%s/chunk-%06d.part', $dir, $index);
if (!move_uploaded_file($_FILES['chunk']['tmp_name'], $dest)) {
    jsonOut(['ok' => false, 'error' => 'Écriture du morceau impossible.'], 500);
}
jsonOut(['ok' => true, 'index' => $index]);
