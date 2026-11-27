<?php
declare(strict_types=1);

/** Construction et exécution des commandes ffmpeg de l'encodeur HLS. */

function buildFfmpegCommand(string $input, array $rendition, string $outDir): string
{
    $ffmpeg = env('FFMPEG_BIN', 'ffmpeg');
    $segSeconds = envInt('SEGMENT_SECONDS', 6);
    $parts = [escapeshellcmd($ffmpeg), '-y', '-i', escapeshellarg($input)];

    if ($rendition['video_mode'] === 'copy') {
        $parts[] = '-c:v copy';
    } else {
        $v = (int) $rendition['video_bitrate'];
        $parts[] = sprintf(
            '-vf %s -c:v libx264 -preset %s -profile:v high -b:v %d -maxrate %d -bufsize %d -sc_threshold 0 -force_key_frames %s',
            escapeshellarg('scale=' . (int) $rendition['width'] . ':' . (int) $rendition['height'] . ':flags=bicubic'),
            escapeshellarg(env('FFMPEG_PRESET', 'veryfast')),
            $v,
            (int) ($v * 1.07),
            (int) ($v * 1.5),
            escapeshellarg('expr:gte(t,n_forced*2)')
        );
    }

    $parts[] = match ($rendition['audio_mode']) {
        'copy'  => '-c:a copy',
        'none'  => '-an',
        default => sprintf('-c:a aac -b:a %d -ac 2 -ar 48000', (int) $rendition['audio_bitrate']),
    };

    $parts[] = sprintf(
        '-f hls -hls_time %d -hls_segment_type fmp4 -hls_fmp4_init_filename %s -hls_segment_filename %s -hls_playlist_type vod -hls_flags independent_segments %s',
        $segSeconds,
        escapeshellarg('init.mp4'),
        escapeshellarg($outDir . '/seg-%05d.m4s'),
        escapeshellarg($outDir . '/index.m3u8')
    );
    return implode(' ', $parts);
}

/**
 * Encode une rendition dans $outDir.
 * Retourne la liste ordonnée des fichiers produits :
 * [ ['filename' => 'init.mp4', 'duration' => 0, 'is_init' => 1], … ]
 */
function encodeRendition(string $input, array $rendition, string $outDir): array
{
    if (!is_dir($outDir)) {
        mkdir($outDir, 0775, true);
    }
    $cmd = buildFfmpegCommand($input, $rendition, $outDir);
    $log = shell_exec($cmd . ' 2>&1');
    $playlist = $outDir . '/index.m3u8';
    if (!is_file($playlist)) {
        throw new RuntimeException('ffmpeg a échoué pour ' . $rendition['name'] . ' : ' . substr((string) $log, -800));
    }
    return parseLocalPlaylist($playlist);
}

function parseLocalPlaylist(string $playlistPath): array
{
    $files = [];
    $pendingDuration = null;
    foreach (file($playlistPath, FILE_IGNORE_NEW_LINES) as $line) {
        $line = trim($line);
        if (preg_match('/#EXT-X-MAP:URI="([^"]+)"/', $line, $m)) {
            $files[] = ['filename' => $m[1], 'duration' => 0.0, 'is_init' => 1];
        } elseif (preg_match('/#EXTINF:([\d.]+)/', $line, $m)) {
            $pendingDuration = (float) $m[1];
        } elseif ($line !== '' && $line[0] !== '#' && $pendingDuration !== null) {
            $files[] = ['filename' => $line, 'duration' => $pendingDuration, 'is_init' => 0];
            $pendingDuration = null;
        }
    }
    if ($files === []) {
        throw new RuntimeException('Playlist locale vide : ' . $playlistPath);
    }
    return $files;
}

/** Affiche de la vidéo : une image à 10 % de la durée. */
function extractPoster(string $input, string $output, float $duration): bool
{
    $ffmpeg = env('FFMPEG_BIN', 'ffmpeg');
    $at = $duration > 0 ? max(0.1, $duration * 0.1) : 1;
    $cmd = sprintf(
        '%s -y -ss %.2f -i %s -frames:v 1 -q:v 3 %s 2>/dev/null',
        escapeshellcmd($ffmpeg),
        $at,
        escapeshellarg($input),
        escapeshellarg($output)
    );
    shell_exec($cmd);
    return is_file($output) && filesize($output) > 0;
}
