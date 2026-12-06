<?php
declare(strict_types=1);

/**
 * Ouvre une connexion PDO (réglages compris), sans toucher au schéma.
 * Sert au script de migration, qui doit pouvoir regarder la base avant
 * d'appliquer quoi que ce soit.
 */
function dbConnect(): PDO
{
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
    return $pdo;
}

/** Versions déjà appliquées ; [] si la table n'existe pas encore. */
function migrationHistory(PDO $pdo): array
{
    try {
        $stmt = $pdo->query('SELECT version FROM schema_migrations');
        $versions = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $stmt->closeCursor();
        return $versions;
    } catch (PDOException) {
        return [];
    }
}

/** Ce fichier de migration est-il déjà noté dans l'historique ? */
function migrationApplied(PDO $pdo, string $version): bool
{
    try {
        $stmt = $pdo->prepare('SELECT 1 FROM schema_migrations WHERE version = :v');
        $stmt->execute([':v' => $version]);
        $found = $stmt->fetchColumn() !== false;
        $stmt->closeCursor();
        return $found;
    } catch (PDOException) {
        return false; // table pas encore créée
    }
}

/**
 * Prend le verrou d'écriture avant de migrer. Si un autre processus migre
 * déjà, on attend — puis on revérifie : s'il a appliqué ce fichier, il n'y a
 * plus rien à faire et la fonction retourne false.
 */
function acquireMigrationsLock(PDO $pdo, bool $isSqlite, string $version, float $deadline): bool
{
    if (!$isSqlite) {
        $pdo->beginTransaction();
        return true;
    }
    while (true) {
        try {
            $pdo->exec('BEGIN IMMEDIATE');
            return true;
        } catch (PDOException $ex) {
            if (!str_contains(strtolower($ex->getMessage()), 'locked')) {
                throw $ex;
            }
            if (microtime(true) > $deadline) {
                throw new RuntimeException(
                    'Base verrouillée par un autre processus de migration.',
                    0,
                    $ex
                );
            }
            usleep(100000);
            if (migrationApplied($pdo, $version)) {
                return false;
            }
        }
    }
}

/**
 * Applique les migrations de database/migrations/ qui ne sont pas encore
 * passées, dans l'ordre des noms de fichiers, et les note dans la table
 * schema_migrations.
 *
 * Quand tout est à jour, le coût se limite à un SELECT et à un glob() :
 * aucune écriture, donc aucun verrou — c'est ce qui permet au site et au
 * worker d'écrire dans la même base SQLite (voir DEPLOY.md).
 */
function applyMigrations(PDO $pdo): void
{
    $files = glob(dirname(__DIR__) . '/database/migrations/*.sql') ?: [];
    sort($files);
    if ($files === []) {
        return;
    }
    // Base neuve ou créée avant les migrations : la table n'existe pas encore.
    // On ne la crée pas ici — deux processus qui démarrent ensemble se
    // marcheraient dessus ; elle est créée sous verrou, au moment d'appliquer.
    $applied = array_flip(migrationHistory($pdo));

    // Sortie rapide : quand tout est appliqué, on ne touche à rien — ni
    // PRAGMA, ni transaction, ni écriture. C'est le cas de chaque requête.
    $pending = [];
    foreach ($files as $file) {
        if (!isset($applied[basename($file)])) {
            $pending[] = $file;
        }
    }
    if ($pending === []) {
        return;
    }

    $isSqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    if ($isSqlite) {
        $pdo->exec('PRAGMA foreign_keys = OFF'); // interdit dans une transaction
    }
    try {
        foreach ($pending as $file) {
            $version = basename($file);
            $sql = (string) file_get_contents($file);
            if (trim($sql) === '') {
                throw new RuntimeException('Migration vide : ' . $version);
            }
            // Budget d'attente remis à zéro pour chaque fichier : une migration
            // lente ne doit pas manger le temps d'attente des suivantes.
            // (busy_timeout ne couvre que 5 s.)
            $deadline = microtime(true) + 20.0;
            // Un fichier = une transaction : en cas d'échec, rien n'est appliqué.
            if (!acquireMigrationsLock($pdo, $isSqlite, $version, $deadline)) {
                continue; // un autre processus a appliqué ce fichier pendant l'attente
            }
            try {
                $pdo->exec(
                    "CREATE TABLE IF NOT EXISTS schema_migrations (
                        version    TEXT PRIMARY KEY,
                        applied_at TEXT NOT NULL DEFAULT (datetime('now'))
                    )"
                );
                // Relecture sous verrou : sans elle, deux processus partis
                // ensemble rejouent le même fichier et le second casse sur la
                // clé primaire de schema_migrations (erreur 500).
                if (migrationApplied($pdo, $version)) {
                    $pdo->exec('ROLLBACK');
                    continue;
                }
                $pdo->exec($sql);
                $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (:v)')
                    ->execute([':v' => $version]);
                $pdo->exec('COMMIT');
            } catch (Throwable $ex) {
                try {
                    $pdo->exec('ROLLBACK');
                } catch (Throwable) {
                    // Transaction déjà terminée : rien à annuler.
                }
                throw new RuntimeException(
                    'Migration échouée : ' . $version . ' — ' . $ex->getMessage(),
                    0,
                    $ex
                );
            }
        }
    } finally {
        if ($isSqlite) {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }
    }
}

/** Connexion de l'application : ouverture puis migrations en attente. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $pdo = dbConnect();
    applyMigrations($pdo);
    return $pdo;
}

function dbNow(PDO $pdo, int $videoId, string $status, ?string $error = null): void
{
    $stmt = $pdo->prepare(
        "UPDATE videos SET status = :s, error_message = :e, updated_at = datetime('now') WHERE id = :id"
    );
    $stmt->execute([':s' => $status, ':e' => $error, ':id' => $videoId]);
}
