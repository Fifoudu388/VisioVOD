<?php
declare(strict_types=1);

/**
 * Test de l'encodeur malin sans base ni serveur web :
 *   php tests/test_encoder.php chemin/vers/video.mp4 [dossier-sortie]
 * Affiche l'analyse, le plan choisi, encode chaque rendition et
 * vérifie les listes produites.
 */

if (PHP_SAPI !== 'cli' || $argc < 2) {
    exit("Usage : php tests/test_encoder.php <video> [sortie]\n");
}

require dirname(__DIR__) . '/src/env.php';
loadEnv(dirname(__DIR__) . '/.env');
require dirname(__DIR__) . '/src/hls/probe.php';
require dirname(__DIR__) . '/src/hls/decide.php';
require dirname(__DIR__) . '/src/hls/encode.php';
require dirname(__DIR__) . '/src/hls/playlist.php';

$input = $argv[1];
$outBase = $argv[2] ?? sys_get_temp_dir() . '/visiovod-test-' . time();

$info = probeVideo($input);
echo "Analyse : {$info['video_codec']} {$info['width']}x{$info['height']}, audio "
    . ($info['audio_codec'] ?? 'aucun') . ', ' . round($info['duration'], 1) . ' s, '
    . round($info['video_bitrate'] / 1_000_000, 2) . " Mb/s\n";

$gap = probeMaxKeyframeGap($input);
echo 'Écart max entre images-clés : ' . ($gap === null ? 'inconnu' : round($gap, 2) . ' s') . "\n";

$plan = decidePlan($info, $gap);
echo "Plan : mode {$plan['mode']} — {$plan['reason']}\n";

foreach ($plan['renditions'] as $rendition) {
    $dir = $outBase . '/' . $rendition['name'];
    $files = encodeRendition($input, $rendition, $dir);
    $segments = array_values(array_filter($files, fn ($f) => !$f['is_init']));
    $max = max(array_column($segments, 'duration'));
    echo "  {$rendition['name']} ({$rendition['video_mode']}/{$rendition['audio_mode']}, phase {$rendition['phase']}) : "
        . count($segments) . " segments, durée max " . round($max, 2) . " s\n";
    foreach ($files as $f) {
        if (!is_file($dir . '/' . $f['filename'])) {
            exit("ÉCHEC : fichier manquant {$f['filename']}\n");
        }
    }
}

// Vérification des playlists générées à la volée.
$master = buildMasterPlaylist($plan['renditions'], fn ($r) => '/' . $r['name'] . '.m3u8');
if (!str_contains($master, '#EXT-X-STREAM-INF')) {
    exit("ÉCHEC : master playlist invalide\n");
}
echo "Master playlist : OK\n";
echo "Sortie dans $outBase\n";
echo "TEST ENCODEUR : OK\n";
