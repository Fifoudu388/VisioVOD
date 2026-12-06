<?php
declare(strict_types=1);

/** Accès aux vidéos, aux renditions et aux segments. */

function findVideoByPublicId(string $publicId): ?array
{
    $stmt = db()->prepare('SELECT * FROM videos WHERE public_id = :p');
    $stmt->execute([':p' => $publicId]);
    $video = $stmt->fetch();
    $stmt->closeCursor(); // évite de garder un instantané de lecture
    return $video === false ? null : $video;
}

function listUserVideos(int $userId): array
{
    $stmt = db()->prepare('SELECT * FROM videos WHERE user_id = :u ORDER BY created_at DESC, id DESC');
    $stmt->execute([':u' => $userId]);
    return $stmt->fetchAll();
}

function userUsage(int $userId): array
{
    $stmt = db()->prepare('SELECT COUNT(*) AS n, COALESCE(SUM(size_bytes),0) AS total FROM videos WHERE user_id = :u');
    $stmt->execute([':u' => $userId]);
    $usage = $stmt->fetch();
    $stmt->closeCursor();
    return $usage;
}

function createVideo(int $userId, string $title, string $originalName, string $stagingPath, int $size): array
{
    $pdo = db();
    do {
        $publicId = newPublicId();
        $stmt = $pdo->prepare('SELECT id FROM videos WHERE public_id = :p');
        $stmt->execute([':p' => $publicId]);
        $taken = $stmt->fetch();
        $stmt->closeCursor();
    } while ($taken);

    $stmt = $pdo->prepare(
        'INSERT INTO videos (user_id, public_id, title, original_name, staging_path, status, size_bytes)
         VALUES (:u, :p, :t, :o, :s, :st, :sz)'
    );
    $stmt->execute([
        ':u' => $userId, ':p' => $publicId, ':t' => $title, ':o' => $originalName,
        ':s' => $stagingPath, ':st' => 'queued', ':sz' => $size,
    ]);
    $videoId = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO jobs (video_id, type) VALUES (:v, :t)')
        ->execute([':v' => $videoId, ':t' => 'encode']);
    return findVideoByPublicId($publicId);
}

function videoRenditions(int $videoId): array
{
    $stmt = db()->prepare('SELECT * FROM renditions WHERE video_id = :v ORDER BY height DESC');
    $stmt->execute([':v' => $videoId]);
    return $stmt->fetchAll();
}

function renditionSegments(int $renditionId): array
{
    $stmt = db()->prepare('SELECT * FROM segments WHERE rendition_id = :r ORDER BY is_init DESC, idx ASC');
    $stmt->execute([':r' => $renditionId]);
    return $stmt->fetchAll();
}

function findSegment(int $renditionId, string $filename): ?array
{
    $stmt = db()->prepare('SELECT * FROM segments WHERE rendition_id = :r AND filename = :f');
    $stmt->execute([':r' => $renditionId, ':f' => $filename]);
    $seg = $stmt->fetch();
    return $seg === false ? null : $seg;
}

/** Supprime une vidéo, ses segments chez le pilote de stockage et ses lignes. */
function deleteVideo(array $video): void
{
    $pdo = db();
    $store = storage();
    foreach (videoRenditions((int) $video['id']) as $rendition) {
        foreach (renditionSegments((int) $rendition['id']) as $seg) {
            $store->delete($seg['storage_path']);
        }
    }
    if (!empty($video['poster_path'])) {
        $store->delete($video['poster_path']);
    }
    if (!empty($video['staging_path']) && is_file($video['staging_path'])) {
        unlink($video['staging_path']);
    }
    $pdo->prepare('DELETE FROM segments WHERE rendition_id IN (SELECT id FROM renditions WHERE video_id = :v)')
        ->execute([':v' => $video['id']]);
    $pdo->prepare('DELETE FROM renditions WHERE video_id = :v')->execute([':v' => $video['id']]);
    $pdo->prepare('DELETE FROM jobs WHERE video_id = :v')->execute([':v' => $video['id']]);
    $pdo->prepare('DELETE FROM videos WHERE id = :v')->execute([':v' => $video['id']]);
}
