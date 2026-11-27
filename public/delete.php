<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
authStart();
$user = requireUser();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/dashboard.php');
}
csrfCheck();
$video = findVideoByPublicId($_POST['public_id'] ?? '');
if ($video !== null && (int) $video['user_id'] === (int) $user['id']) {
    deleteVideo($video);
}
redirect('/dashboard.php');
