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

/** Vrai si un secret réel est configuré (ni vide, ni le placeholder livré). */
function signingConfigured(): bool
{
    $secret = signingSecret();
    return $secret !== '' && $secret !== 'change-moi-par-une-longue-chaine-aleatoire';
}

function signPath(string $path, ?int $ttl = null): array
{
    $exp = time() + ($ttl ?? envInt('STREAM_LINK_TTL', 43200));
    if (!signingConfigured()) {
        return ['exp' => $exp, 'sig' => ''];
    }
    $secret = signingSecret();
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
    if (!signingConfigured()) {
        return true; // désactivée : bootstrap.php refuse ce cas en production
    }
    $secret = signingSecret();
    if ($exp < time()) {
        return false;
    }
    $expected = hash_hmac('sha256', $path . '|' . $exp, $secret);
    return hash_equals($expected, $sig);
}
