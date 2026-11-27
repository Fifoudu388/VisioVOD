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
