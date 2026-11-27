<?php
declare(strict_types=1);

/**
 * Routeur pour le serveur PHP intégré (développement) :
 *   php -S localhost:8000 -t public public/router.php
 * En production, public/.htaccess fait le même travail sous Apache,
 * ou l'équivalent en nginx (voir README).
 */

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

if (preg_match('#^/embed/([a-z0-9]+)$#', $uri, $m)) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/embed.php';
    return true;
}
if (preg_match('#^/hls/([a-z0-9]+)/master\.m3u8$#', $uri, $m)) {
    require dirname(__DIR__) . '/src/bootstrap.php';
    require dirname(__DIR__) . '/src/hls/serve.php';
    authStart();
    serveMaster($m[1]);
    return true;
}
if (preg_match('#^/hls/([a-z0-9]+)/([a-z0-9]+)\.m3u8$#', $uri, $m)) {
    require dirname(__DIR__) . '/src/bootstrap.php';
    require dirname(__DIR__) . '/src/hls/serve.php';
    authStart();
    serveMedia($m[1], $m[2]);
    return true;
}
if (preg_match('#^/seg/([a-z0-9]+)/([a-z0-9]+)/([a-zA-Z0-9._-]+)$#', $uri, $m)) {
    require dirname(__DIR__) . '/src/bootstrap.php';
    require dirname(__DIR__) . '/src/hls/serve.php';
    authStart();
    serveSegment($m[1], $m[2], $m[3]);
    return true;
}
if (preg_match('#^/poster/([a-z0-9]+)$#', $uri, $m)) {
    require dirname(__DIR__) . '/src/bootstrap.php';
    require dirname(__DIR__) . '/src/hls/serve.php';
    authStart();
    servePoster($m[1]);
    return true;
}

// Fichiers réels de public/ (pages, assets) : laisser le serveur servir.
if ($uri !== '/' && is_file(__DIR__ . $uri)) {
    return false;
}
require __DIR__ . '/index.php';
return true;
