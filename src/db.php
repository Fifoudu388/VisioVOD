<?php
declare(strict_types=1);

/** Connexion PDO unique + création du schéma si besoin. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = env('DB_DSN', 'sqlite:' . dirname(__DIR__) . '/data/visiovod.sqlite');
    if (str_starts_with($dsn, 'sqlite:')) {
        // Chemin relatif : toujours le résoudre depuis la racine du projet.
        // (Le serveur PHP intégré change le dossier courant selon le script
        // appelé : sans ça, public/ et public/api/ ouvraient deux bases
        // différentes — bug trouvé au test de bout en bout.)
        $path = substr($dsn, strlen('sqlite:'));
        if ($path !== ':memory:' && !str_starts_with($path, '/')) {
            $path = dirname(__DIR__) . '/' . $path;
            $dsn = 'sqlite:' . $path;
        }
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
    }
    $pdo = new PDO($dsn, env('DB_USER') ?: null, env('DB_PASS') ?: null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        // Deux processus écrivent dans la même base (le site et le worker) :
        // sans WAL ni délai d'attente, le second reçoit immédiatement
        // SQLITE_BUSY (« database is locked »). Et SQLite n'applique les
        // clés étrangères déclarées que si on le demande explicitement.
        $mode = $pdo->query('PRAGMA journal_mode = WAL');
        $mode->fetchColumn();
        $mode->closeCursor();
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    // Le schéma n'est exécuté qu'à la création de la base. Le rejouer à
    // chaque requête prenait un verrou d'écriture par page : pendant un
    // envoi, le worker échouait alors sur « database is locked ». Une
    // évolution du schéma demande désormais une migration explicite.
    $needsSchema = true;
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $check = $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'users'");
        $needsSchema = (int) $check->fetchColumn() === 0;
        $check->closeCursor();
    }
    if ($needsSchema) {
        $schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
        foreach (array_filter(array_map('trim', explode(';', $schema))) as $stmt) {
            if (!str_contains($stmt, '--')) {
                $pdo->exec($stmt);
                continue;
            }
            // Retire les lignes de commentaires avant d'exécuter.
            $lines = array_filter(explode("\n", $stmt), fn ($l) => !str_starts_with(trim($l), '--'));
            $sql = trim(implode("\n", $lines));
            if ($sql !== '') {
                $pdo->exec($sql);
            }
        }
    }
    return $pdo;
}

function dbNow(PDO $pdo, int $videoId, string $status, ?string $error = null): void
{
    $stmt = $pdo->prepare(
        "UPDATE videos SET status = :s, error_message = :e, updated_at = datetime('now') WHERE id = :id"
    );
    $stmt->execute([':s' => $status, ':e' => $error, ':id' => $videoId]);
}
