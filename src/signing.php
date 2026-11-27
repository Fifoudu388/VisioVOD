<?php
declare(strict_types=1);

/**
 * Liens de segments signés — même principe que le relais signé des
 * extracteurs : HMAC-SHA256 sur "chemin|expiration", paramètres exp + sig.
 * Sans secret configuré, la signature est désactivée (développement local).
 */

function signingSecret(): string
{
    return env('STREAM_SIGNING_SECRET', '') ?? '';
}

function signPath(string $path, ?int $ttl = null): array
{
    $exp = time() + ($ttl ?? envInt('STREAM_LINK_TTL', 43200));
    $secret = signingSecret();
    if ($secret === '' || $secret === 'change-moi-par-une-longue-chaine-aleatoire') {
        return ['exp' => $exp, 'sig' => ''];
    }
    $sig = hash_hmac('sha256', $path . '|' . $exp, $secret);
    return ['exp' => $exp, 'sig' => $sig];
}

function signedUrl(string $path, ?int $ttl = null): string
{
    $params = signPath($path, $ttl);
    if ($params['sig'] === '') {
        return $path;
    }
    return $path . '?exp=' . $params['exp'] . '&sig=' . $params['sig'];
}

function verifySignedPath(string $path, int $exp, string $sig): bool
{
    $secret = signingSecret();
    if ($secret === '' || $secret === 'change-moi-par-une-longue-chaine-aleatoire') {
        return true; // signature désactivée en développement
    }
    if ($exp < time()) {
        return false;
    }
    $expected = hash_hmac('sha256', $path . '|' . $exp, $secret);
    return hash_equals($expected, $sig);
}
