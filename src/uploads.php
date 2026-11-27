<?php
declare(strict_types=1);

/** Réception des envois découpés en morceaux. */

function uploadsDir(int $userId, string $uploadId): string
{
    if (!preg_match('/^[a-f0-9]{32}$/', $uploadId)) {
        jsonOut(['ok' => false, 'error' => 'Identifiant d\'envoi invalide.'], 400);
    }
    $dir = dirname(__DIR__) . '/data/uploads/' . $userId . '/' . $uploadId;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    return $dir;
}

function stagingDir(): string
{
    $dir = dirname(__DIR__) . '/data/staging';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    return $dir;
}
