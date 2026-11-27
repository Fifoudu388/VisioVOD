<?php
declare(strict_types=1);

/**
 * L'encodeur malin : à partir de l'analyse ffprobe, choisit la voie la
 * plus rapide qui donne un HLS propre.
 *
 *  copy      — H.264 + AAC, débit raisonnable, images-clés régulières :
 *              découpe sans réencodage, quelques secondes.
 *  audio_fix — H.264 mais audio non AAC : vidéo copiée, audio réencodé.
 *  hybrid    — H.264 + AAC mais débit excessif : l'originale est publiée
 *              tout de suite (phase 1), les qualités inférieures sont
 *              réencodées ensuite (phase 2).
 *  adaptive  — tout le reste (HEVC, VP9, AV1, images-clés trop espacées…) :
 *              réencodage complet en échelle de qualités.
 */

const LADDER = [
    // hauteur => [débit vidéo b/s, débit audio b/s]
    1080 => [5_000_000, 128_000],
    720  => [2_800_000, 128_000],
    480  => [1_400_000, 128_000],
    360  => [800_000, 96_000],
];

function even(int $n): int
{
    return $n % 2 === 0 ? $n : $n - 1;
}

function renditionSize(int $srcW, int $srcH, int $targetH): array
{
    if ($srcH <= 0) {
        return [$targetH * 16 / 9, $targetH];
    }
    $width = (int) round($targetH * $srcW / $srcH);
    return [even($width), $targetH];
}

function makeRendition(string $name, int $w, int $h, int $videoBitrate, int $audioBitrate, int $phase, string $videoMode, string $audioMode): array
{
    return [
        'name'          => $name,
        'width'         => $w,
        'height'        => $h,
        'video_bitrate' => $videoBitrate,
        'audio_bitrate' => $audioBitrate,
        'bandwidth'     => $videoBitrate + $audioBitrate,
        'phase'         => $phase,
        'video_mode'    => $videoMode,   // copy | transcode
        'audio_mode'    => $audioMode,   // copy | aac | none
    ];
}

/** Échelle adaptative : toutes les hauteurs du ladder inférieures ou égales à la source. */
function ladderRenditions(array $info, int $phase = 1, bool $strictlyBelow = false): array
{
    $srcH = (int) $info['height'];
    $out = [];
    foreach (LADDER as $height => [$vBitrate, $aBitrate]) {
        if ($strictlyBelow ? $height >= $srcH : $height > $srcH) {
            continue;
        }
        [$w, $h] = renditionSize((int) $info['width'], $srcH, $height);
        $out[] = makeRendition($height . 'p', $w, $h, $vBitrate, $aBitrate, $phase, 'transcode', 'aac');
    }
    if ($out === []) {
        // Source plus petite que le plus bas échelon : une rendition à sa taille.
        [$w, $h] = renditionSize((int) $info['width'], $srcH, max(2, $srcH));
        $out[] = makeRendition($srcH . 'p', $w, $h, 800_000, 96_000, $phase, 'transcode', 'aac');
    }
    return $out;
}

function decidePlan(array $info, ?float $maxKeyframeGap = null): array
{
    $isH264 = ($info['video_codec'] ?? '') === 'h264';
    $audioCodec = $info['audio_codec'] ?? null;
    $isAAC = $audioCodec === null || $audioCodec === 'aac';
    $audioMode = $audioCodec === null ? 'none' : ($isAAC ? 'copy' : 'aac');
    $height = (int) ($info['height'] ?? 0);
    $bitrate = (int) ($info['video_bitrate'] ?? 0);

    $threshold = $height >= 1080 ? 10_000_000 : ($height >= 720 ? 6_500_000 : 4_000_000);
    $excessive = $bitrate > $threshold;
    $badKeyframes = $maxKeyframeGap !== null && $maxKeyframeGap > 9.0;

    $original = fn (string $vMode, string $aMode, int $phase = 1) => makeRendition(
        'original',
        (int) $info['width'],
        $height,
        $bitrate > 0 ? $bitrate : 2_800_000,
        $audioCodec === null ? 0 : 128_000,
        $phase,
        $vMode,
        $aMode
    );

    if (!$isH264) {
        return ['mode' => 'adaptive', 'reason' => 'codec vidéo ' . ($info['video_codec'] ?? '?') . ' non lisible partout',
            'renditions' => ladderRenditions($info)];
    }
    if ($badKeyframes) {
        return ['mode' => 'adaptive', 'reason' => 'images-clés espacées de plus de 9 s : découpe propre impossible sans réencodage',
            'renditions' => ladderRenditions($info)];
    }
    if (!$isAAC) {
        return ['mode' => 'audio_fix', 'reason' => 'audio ' . $audioCodec . ' converti en AAC, vidéo copiée',
            'renditions' => [$original('copy', 'aac')]];
    }
    if ($excessive) {
        return ['mode' => 'hybrid', 'reason' => 'débit de ' . round($bitrate / 1_000_000, 1) . ' Mb/s excessif pour du ' . $height . 'p',
            'renditions' => array_merge(
                [$original('copy', 'copy')],
                ladderRenditions($info, 2, true)
            )];
    }
    return ['mode' => 'copy', 'reason' => 'H.264 + AAC : découpe directe sans réencodage',
        'renditions' => [$original('copy', $audioMode)]];
}
