<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require_once __DIR__ . '/env.php';
loadEnv($root . '/.env');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/signing.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/storage/storage.php';
require_once __DIR__ . '/videos.php';

// Garde-fou de production : sans secret de signature réel, signPath() et
// verifySignedPath() désactivent la signature en silence. Plutôt que de
// servir du contenu non protégé sans le dire, on refuse de démarrer.
if (env('APP_ENV', 'dev') === 'prod' && !signingConfigured()) {
    $message = 'STREAM_SIGNING_SECRET manquant ou laissé au placeholder : '
        . 'la signature des segments serait désactivée. Refus de démarrer en production.';
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
    http_response_code(500);
    exit($message);
}
