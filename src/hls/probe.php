<?php
declare(strict_types=1);

/** Analyse d'une vidéo source avec ffprobe. */

function probeVideo(string $path): array
{
    $bin = env('FFPROBE_BIN', 'ffprobe');
    $cmd = sprintf(
        '%s -v error -show_streams -show_format -of json %s',
        escapeshellcmd($bin),
        escapeshellarg($path)
    );
    $json = shell_exec($cmd);
    $data = is_string($json) ? json_decode($json, true) : null;
    if (!is_array($data) || empty($data['streams'])) {
        throw new RuntimeException('ffprobe : vidéo illisible ou corrompue.');
    }
    $video = null;
    $audio = null;
    foreach ($data['streams'] as $stream) {
        if ($stream['codec_type'] === 'video' && $video === null) {
            $video = $stream;
        }
        if ($stream['codec_type'] === 'audio' && $audio === null) {
            $audio = $stream;
        }
    }
    if ($video === null) {
        throw new RuntimeException('ffprobe : aucune piste vidéo.');
    }
    $fps = 0.0;
    if (!empty($video['avg_frame_rate']) && str_contains($video['avg_frame_rate'], '/')) {
        [$num, $den] = explode('/', $video['avg_frame_rate']);
        $fps = (float) $den > 0 ? (float) $num / (float) $den : 0.0;
    }
    $duration = isset($data['format']['duration']) ? (float) $data['format']['duration'] : 0.0;
    $videoBitrate = isset($video['bit_rate']) ? (int) $video['bit_rate'] : 0;
    if ($videoBitrate === 0 && $duration > 0 && isset($data['format']['size'])) {
        $videoBitrate = (int) (((int) $data['format']['size']) * 8 / $duration);
    }
    return [
        'video_codec'   => $video['codec_name'] ?? 'unknown',
        'audio_codec'   => $audio['codec_name'] ?? null,
        'width'         => (int) ($video['width'] ?? 0),
        'height'        => (int) ($video['height'] ?? 0),
        'duration'      => $duration,
        'video_bitrate' => $videoBitrate,
        'fps'           => $fps,
    ];
}

/**
 * Plus grand écart entre deux images-clés successives (secondes).
 * Sert à savoir si une découpe sans réencodage donnera des segments
 * réguliers. Retourne null si la mesure échoue.
 */
function probeMaxKeyframeGap(string $path): ?float
{
    $bin = env('FFPROBE_BIN', 'ffprobe');
    $cmd = sprintf(
        '%s -v error -skip_frame nokey -select_streams v:0 -show_entries frame=pts_time -of csv=p=0 %s',
        escapeshellcmd($bin),
        escapeshellarg($path)
    );
    $out = shell_exec($cmd);
    if (!is_string($out) || trim($out) === '') {
        return null;
    }
    $times = array_map('floatval', array_filter(array_map('trim', explode("\n", $out)), fn ($l) => $l !== ''));
    sort($times);
    $max = 0.0;
    for ($i = 1, $n = count($times); $i < $n; $i++) {
        $max = max($max, $times[$i] - $times[$i - 1]);
    }
    return $max;
}
