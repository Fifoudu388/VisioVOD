<?php
declare(strict_types=1);

require_once __DIR__ . '/playlist.php';

/** Sert les listes de lecture dynamiques et les segments signés. */

function serveMaster(string $publicId): void
{
    $video = findVideoByPublicId($publicId);
    if ($video === null) {
        http_response_code(404);
        exit('Vidéo introuvable.');
    }
    $renditions = videoRenditions((int) $video['id']);
    if ($renditions === []) {
        http_response_code(425);
        exit('Encodage en cours.');
    }
    header('Content-Type: application/vnd.apple.mpegurl');
    header('Cache-Control: no-cache');
    echo buildMasterPlaylist(
        $renditions,
        fn ($r) => '/hls/' . $publicId . '/' . $r['name'] . '.m3u8'
    );
}

function serveMedia(string $publicId, string $renditionName): void
{
    $video = findVideoByPublicId($publicId);
    if ($video === null) {
        http_response_code(404);
        exit('Vidéo introuvable.');
    }
    $rendition = null;
    foreach (videoRenditions((int) $video['id']) as $r) {
        if ($r['name'] === $renditionName) {
            $rendition = $r;
            break;
        }
    }
    if ($rendition === null) {
        http_response_code(404);
        exit('Qualité introuvable.');
    }
    $segments = renditionSegments((int) $rendition['id']);
    $max = 0.0;
    foreach ($segments as $seg) {
        $max = max($max, (float) $seg['duration']);
    }
    // Mode « direct » : la liste embarque les liens du stockage lui-même,
    // résolus en lot. Le lecteur parle alors directement à TeraBox, le
    // serveur n'est plus sollicité pendant la lecture. Tout segment sans
    // lien direct retombe sur son adresse signée (redirection ou relais).
    $links = [];
    if (env('SEGMENT_DELIVERY', 'redirect') === 'direct') {
        $links = storage()->downloadLinks(array_column($segments, 'storage_path'));
    }
    header('Content-Type: application/vnd.apple.mpegurl');
    header('Cache-Control: no-cache');
    echo buildMediaPlaylist(
        $segments,
        fn ($seg) => $links[$seg['storage_path']]
            ?? signedUrl('/seg/' . $publicId . '/' . $renditionName . '/' . $seg['filename']),
        $max
    );
}

function serveSegment(string $publicId, string $renditionName, string $filename): void
{
    $path = '/seg/' . $publicId . '/' . $renditionName . '/' . $filename;
    $exp = (int) ($_GET['exp'] ?? 0);
    $sig = (string) ($_GET['sig'] ?? '');
    if (!verifySignedPath($path, $exp, $sig)) {
        http_response_code(403);
        exit('Lien de segment invalide ou expiré.');
    }
    $video = findVideoByPublicId($publicId);
    if ($video === null) {
        http_response_code(404);
        exit;
    }
    $segment = null;
    foreach (videoRenditions((int) $video['id']) as $r) {
        if ($r['name'] !== $renditionName) {
            continue;
        }
        $segment = findSegment((int) $r['id'], $filename);
        break;
    }
    if ($segment === null) {
        http_response_code(404);
        exit;
    }
    $store = storage();
    $local = $store->localPath($segment['storage_path']);
    if ($local !== null) {
        header('Content-Type: ' . (str_ends_with($filename, '.mp4') ? 'video/mp4' : 'video/iso.segment'));
        header('Content-Length: ' . filesize($local));
        header('Cache-Control: private, max-age=3600');
        readfile($local);
        return;
    }
    $link = $store->downloadLink($segment['storage_path']);
    if ($link === null) {
        http_response_code(502);
        exit('Lien de stockage indisponible.');
    }
    // Défaut « redirect » (et repli du mode « direct ») : le lecteur va
    // chercher le segment directement chez TeraBox, seuls quelques octets
    // de redirection passent par le serveur. Le mode « proxy », explicite,
    // est le seul où le flux vidéo transite par le serveur.
    if (env('SEGMENT_DELIVERY', 'redirect') !== 'proxy') {
        header('Location: ' . $link, true, 302);
        return;
    }
    // Relais : le serveur streame le segment, la signature reste la seule porte.
    header('Content-Type: video/iso.segment');
    $ch = curl_init($link);
    curl_setopt_array($ch, [
        CURLOPT_WRITEFUNCTION => function ($ch, $data) {
            echo $data;
            return strlen($data);
        },
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    curl_exec($ch);
    curl_close($ch);
}

function servePoster(string $publicId): void
{
    $video = findVideoByPublicId($publicId);
    if ($video === null || empty($video['poster_path'])) {
        http_response_code(404);
        exit;
    }
    $store = storage();
    $local = $store->localPath($video['poster_path']);
    if ($local !== null) {
        header('Content-Type: image/jpeg');
        header('Content-Length: ' . filesize($local));
        readfile($local);
        return;
    }
    $link = $store->downloadLink($video['poster_path']);
    if ($link !== null) {
        header('Location: ' . $link, true, 302);
        return;
    }
    http_response_code(502);
}
