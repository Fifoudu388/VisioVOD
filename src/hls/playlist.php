<?php
declare(strict_types=1);

/**
 * Construction des listes de lecture HLS — fonctions pures, testables
 * sans base ni serveur. Les listes ne sont jamais stockées : elles sont
 * générées à la volée, avec des adresses de segments signées et fraîches.
 */

/** Master playlist : une ligne par rendition. */
function buildMasterPlaylist(array $renditions, callable $mediaUrl): string
{
    $out = "#EXTM3U\n#EXT-X-VERSION:6\n";
    foreach ($renditions as $r) {
        $out .= sprintf(
            "#EXT-X-STREAM-INF:BANDWIDTH=%d,RESOLUTION=%dx%d,CODECS=\"avc1.640028,mp4a.40.2\"\n%s\n",
            (int) $r['bandwidth'],
            (int) $r['width'],
            (int) $r['height'],
            $mediaUrl($r)
        );
    }
    return $out;
}

/**
 * Media playlist fMP4 : init en EXT-X-MAP, puis un segment par EXTINF.
 * $segments : lignes triées (init d'abord, is_init = 1, duration = 0).
 */
function buildMediaPlaylist(array $segments, callable $segmentUrl, float $maxDuration): string
{
    $target = max(1, (int) ceil($maxDuration));
    $out = "#EXTM3U\n#EXT-X-VERSION:6\n#EXT-X-TARGETDURATION:$target\n"
        . "#EXT-X-MEDIA-SEQUENCE:0\n#EXT-X-PLAYLIST-TYPE:VOD\n#EXT-X-INDEPENDENT-SEGMENTS\n";
    foreach ($segments as $seg) {
        if ((int) $seg['is_init'] === 1) {
            $out .= '#EXT-X-MAP:URI="' . $segmentUrl($seg) . "\"\n";
            continue;
        }
        $out .= sprintf("#EXTINF:%.3f,\n%s\n", (float) $seg['duration'], $segmentUrl($seg));
    }
    return $out . "#EXT-X-ENDLIST\n";
}
