<?php
declare(strict_types=1);

require_once __DIR__ . '/StorageInterface.php';
require_once __DIR__ . '/LocalStorage.php';
require_once __DIR__ . '/TeraboxStorage.php';

/** Fabrique du pilote de stockage, selon STORAGE_DRIVER. */
function storage(): StorageInterface
{
    static $instance = null;
    if ($instance instanceof StorageInterface) {
        return $instance;
    }
    $driver = env('STORAGE_DRIVER', 'local');
    $root = dirname(__DIR__, 2);
    $instance = match ($driver) {
        'terabox' => new TeraboxStorage(
            env('TERABOX_COOKIE', '') ?? '',
            env('TERABOX_ROOT', '/visiovod') ?? '/visiovod'
        ),
        default => new LocalStorage(
            $root . '/' . trim(env('LOCAL_STORAGE_DIR', 'data/storage'), '/')
        ),
    };
    return $instance;
}
