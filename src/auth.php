<?php
declare(strict_types=1);

function authStart(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}

function currentUser(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, email, created_at FROM users WHERE id = :id');
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();
    return $user === false ? null : $user;
}

function requireUser(): array
{
    $user = currentUser();
    if ($user === null) {
        redirect('/login.php');
    }
    return $user;
}

function authRegister(string $email, string $password): array
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Adresse e-mail invalide.'];
    }
    if (strlen($password) < 8) {
        return ['ok' => false, 'error' => 'Mot de passe trop court (8 caractères minimum).'];
    }
    $stmt = db()->prepare('SELECT id FROM users WHERE email = :e');
    $stmt->execute([':e' => $email]);
    $existing = $stmt->fetch();
    $stmt->closeCursor(); // sinon l'INSERT qui suit peut être refusé (BUSY)
    if ($existing) {
        return ['ok' => false, 'error' => 'Un compte existe déjà avec cette adresse.'];
    }
    $stmt = db()->prepare('INSERT INTO users (email, password_hash) VALUES (:e, :p)');
    $stmt->execute([':e' => $email, ':p' => password_hash($password, PASSWORD_DEFAULT)]);
    $_SESSION['user_id'] = (int) db()->lastInsertId();
    return ['ok' => true];
}

function authLogin(string $email, string $password): array
{
    $email = strtolower(trim($email));
    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = :e');
    $stmt->execute([':e' => $email]);
    $user = $stmt->fetch();
    if ($user === false || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'error' => 'Identifiants incorrects.'];
    }
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    return ['ok' => true];
}

function authLogout(): void
{
    $_SESSION = [];
    session_destroy();
}
