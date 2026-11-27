<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Identifiant public d'une vidéo : 12 caractères, non devinables en séquence. */
function newPublicId(): string
{
    $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
    $id = '';
    foreach (str_split(random_bytes(12)) as $byte) {
        $id .= $alphabet[ord($byte) % strlen($alphabet)];
    }
    return $id;
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function jsonOut(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

function appUrl(string $path = ''): string
{
    return rtrim(env('APP_URL', 'http://localhost:8000'), '/') . $path;
}

/** Code d'intégration donné à l'utilisateur. */
function embedCode(string $publicId): string
{
    $src = appUrl('/embed/' . $publicId);
    return '<iframe src="' . $src . '" width="640" height="360" frameborder="0" '
        . 'allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>';
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrfCheck(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(419);
        exit('Session expirée, merci de réessayer.');
    }
}

function humanBytes(int $bytes): string
{
    $units = ['o', 'Ko', 'Mo', 'Go', 'To'];
    $i = 0;
    $value = (float) $bytes;
    while ($value >= 1024 && $i < count($units) - 1) {
        $value /= 1024;
        $i++;
    }
    return rtrim(rtrim(number_format($value, 1, ',', ' '), '0'), ',') . ' ' . $units[$i];
}
