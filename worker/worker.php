<?php
declare(strict_types=1);

/**
 * Worker d'encodage — à lancer sur le serveur qui porte ffmpeg :
 *   php worker/worker.php          (boucle permanente)
 *   php worker/worker.php --once   (un seul travail, pour cron / tests)
 *
 * File d'attente dans la table jobs. Un seul worker à la fois supposé.
 */

if (PHP_SAPI !== 'cli') {
    exit('CLI uniquement.');
}

require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/hls/probe.php';
require dirname(__DIR__) . '/src/hls/decide.php';
require dirname(__DIR__) . '/src/hls/encode.php';

$once = in_array('--once', $argv, true);

function claimJob(PDO $pdo): ?array
{
    $stmt = $pdo->query("SELECT * FROM jobs WHERE status = 'pending' ORDER BY id ASC LIMIT 1");
    $job = $stmt->fetch();
    $stmt->closeCursor(); // libère l'instantané de lecture avant l'UPDATE
    if ($job === false) {
        return null;
    }
    $pdo->prepare("UPDATE jobs SET status = 'running', attempts = attempts + 1, updated_at = datetime('now') WHERE id = :id")
        ->execute([':id' => $job['id']]);
    return $job;
}

function finishJob(PDO $pdo, int $jobId, string $status, ?string $message = null): void
{
    $pdo->prepare("UPDATE jobs SET status = :s, message = :m, updated_at = datetime('now') WHERE id = :id")
        ->execute([':s' => $status, ':m' => $message, ':id' => $jobId]);
}

function removeDir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    rmdir($dir);
}

/**
 * Un travail en échec ne doit pas laisser la source ni les segments
 * partiels sur le disque : 20 Go sur le VPS, une vidéo peut en peser 2.
 */
function cleanupFailedJob(PDO $pdo, int $videoId): void
{
    $stmt = $pdo->prepare('SELECT public_id, staging_path FROM videos WHERE id = :id');
    $stmt->execute([':id' => $videoId]);
    $video = $stmt->fetch();
    $stmt->closeCursor();
    if ($video === false) {
        return;
    }
    removeDir(dirname(__DIR__) . '/data/work/' . $video['public_id']);
    if (!empty($video['staging_path']) && is_file($video['staging_path'])) {
        @unlink($video['staging_path']);
    }
    $pdo->prepare('UPDATE videos SET staging_path = NULL WHERE id = :id')->execute([':id' => $videoId]);
}

function processJob(PDO $pdo, array $job): void
{
    $stmt = $pdo->prepare('SELECT * FROM videos WHERE id = :id');
    $stmt->execute([':id' => $job['video_id']]);
    $video = $stmt->fetch();
    // Sans closeCursor(), la transaction de lecture reste ouverte pendant
    // tout l'encodage : la moindre écriture du site ensuite fait échouer la
    // nôtre immédiatement (SQLITE_BUSY_SNAPSHOT, sans attendre busy_timeout).
    $stmt->closeCursor();
    if ($video === false || empty($video['staging_path']) || !is_file($video['staging_path'])) {
        throw new RuntimeException('Vidéo ou fichier source introuvable.');
    }
    $publicId = $video['public_id'];
    $input = $video['staging_path'];
    dbNow($pdo, (int) $video['id'], 'encoding');

    // 1. Analyse puis décision de l'encodeur malin.
    $info = probeVideo($input);
    $gap = probeMaxKeyframeGap($input);
    $plan = decidePlan($info, $gap);
    $pdo->prepare("UPDATE videos SET encode_mode = :m, duration_sec = :d, width = :w, height = :h WHERE id = :id")
        ->execute([':m' => $plan['mode'], ':d' => $info['duration'], ':w' => $info['width'], ':h' => $info['height'], ':id' => $video['id']]);
    fwrite(STDOUT, "[visiovod] $publicId : mode {$plan['mode']} — {$plan['reason']}\n");

    $workDir = dirname(__DIR__) . '/data/work/' . $publicId;
    if (!is_dir($workDir)) {
        mkdir($workDir, 0775, true);
    }
    $store = storage();

    // 2. Affiche.
    $posterLocal = $workDir . '/poster.jpg';
    if (extractPoster($input, $posterLocal, $info['duration'])) {
        $posterRemote = 'videos/' . $publicId . '/poster.jpg';
        $store->put($posterLocal, $posterRemote);
        $pdo->prepare('UPDATE videos SET poster_path = :p WHERE id = :id')
            ->execute([':p' => $posterRemote, ':id' => $video['id']]);
    }

    // 3. Renditions, phase par phase : la phase 1 rend la vidéo lisible,
    //    la phase 2 (hybride) ajoute ses qualités ensuite.
    foreach ([1, 2] as $phase) {
        foreach ($plan['renditions'] as $rendition) {
            if ((int) $rendition['phase'] !== $phase) {
                continue;
            }
            $outDir = $workDir . '/' . $rendition['name'];
            $files = encodeRendition($input, $rendition, $outDir);

            $pdo->prepare(
                'INSERT INTO renditions (video_id, name, width, height, bandwidth, phase)
                 VALUES (:v, :n, :w, :h, :b, :p)'
            )->execute([
                ':v' => $video['id'], ':n' => $rendition['name'], ':w' => $rendition['width'],
                ':h' => $rendition['height'], ':b' => $rendition['bandwidth'], ':p' => $phase,
            ]);
            $renditionId = (int) $pdo->lastInsertId();

            $idx = 0;
            foreach ($files as $file) {
                $local = $outDir . '/' . $file['filename'];
                $remote = 'videos/' . $publicId . '/' . $rendition['name'] . '/' . $file['filename'];
                $store->put($local, $remote);
                $pdo->prepare(
                    'INSERT INTO segments (rendition_id, idx, filename, duration, is_init, storage_path, size_bytes)
                     VALUES (:r, :i, :f, :d, :init, :s, :sz)'
                )->execute([
                    ':r' => $renditionId,
                    ':i' => $file['is_init'] ? -1 : $idx++,
                    ':f' => $file['filename'],
                    ':d' => $file['duration'],
                    ':init' => $file['is_init'],
                    ':s' => $remote,
                    ':sz' => filesize($local),
                ]);
            }
            fwrite(STDOUT, "[visiovod] $publicId : {$rendition['name']} en ligne (" . count($files) . " fichiers)\n");
        }
        if ($phase === 1) {
            dbNow($pdo, (int) $video['id'], 'ready');
        }
    }

    // 4. Nettoyage : la source ne sert plus, les segments sont stockés.
    removeDir($workDir);
    unlink($input);
    $pdo->prepare('UPDATE videos SET staging_path = NULL WHERE id = :id')->execute([':id' => $video['id']]);
}

$pdo = db();
do {
    $job = claimJob($pdo);
    if ($job === null) {
        if ($once) {
            break;
        }
        sleep(5);
        continue;
    }
    try {
        processJob($pdo, $job);
        finishJob($pdo, (int) $job['id'], 'done');
    } catch (Throwable $ex) {
        dbNow($pdo, (int) $job['video_id'], 'error', substr($ex->getMessage(), 0, 500));
        finishJob($pdo, (int) $job['id'], 'error', substr($ex->getMessage(), 0, 500));
        cleanupFailedJob($pdo, (int) $job['video_id']);
        fwrite(STDERR, '[visiovod] échec : ' . $ex->getMessage() . "\n");
    }
} while (!$once);
