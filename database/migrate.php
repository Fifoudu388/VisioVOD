<?php
declare(strict_types=1);

/**
 * Migrations de la base.
 *   php database/migrate.php            applique ce qui est en attente
 *   php database/migrate.php --status   affiche l'état sans rien appliquer
 *
 * Le site les applique aussi tout seul au premier accès ; ce script sert à
 * voir où en est la base et à migrer sans passer par une requête HTTP.
 * Il n'inclut pas bootstrap.php volontairement : une migration ne doit pas
 * dépendre de la configuration de diffusion (secret de signature, etc.).
 *
 * Codes de sortie : 0 = à jour (ou migration réussie), 1 = en attente,
 * échec, ou base inaccessible.
 */

if (PHP_SAPI !== 'cli') {
    exit('CLI uniquement.');
}

require dirname(__DIR__) . '/src/env.php';
loadEnv(dirname(__DIR__) . '/.env');
require dirname(__DIR__) . '/src/db.php';

$statusOnly = in_array('--status', $argv, true);
$files = array_map('basename', glob(dirname(__DIR__) . '/database/migrations/*.sql') ?: []);
sort($files);

$pdo = dbConnect();
try {
    $applied = $pdo->query('SELECT version, applied_at FROM schema_migrations')
        ->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException) {
    $applied = [];
}

if ($statusOnly) {
    echo 'Base : ' . $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) . PHP_EOL;
    if ($applied === []) {
        echo 'Aucune migration enregistrée (base neuve ou antérieure aux migrations).' . PHP_EOL;
    }
    foreach ($files as $file) {
        echo sprintf(
            '  %-13s %s%s',
            isset($applied[$file]) ? '[appliquée]' : '[en attente]',
            $file,
            isset($applied[$file]) ? ' — ' . $applied[$file] : ''
        ) . PHP_EOL;
    }
    exit(array_diff($files, array_keys($applied)) === [] ? 0 : 1);
}

$before = count($applied);
unset($pdo);            // db() ouvre sa propre connexion et applique
try {
    $pdo = db();
} catch (Throwable $ex) {
    // applyMigrations() préfixe déjà ses erreurs : on n'en remet pas une couche.
    fwrite(STDERR, $ex->getMessage() . PHP_EOL);
    exit(1);
}

$after = $pdo->query('SELECT version, applied_at FROM schema_migrations')
    ->fetchAll(PDO::FETCH_KEY_PAIR);
printf(
    '%d migration(s) appliquée(s) — %d fichier(s), %d déjà passée(s).' . PHP_EOL,
    count($after) - $before,
    count($files),
    $before
);
foreach ($after as $version => $at) {
    echo '  ' . $version . ' — ' . $at . PHP_EOL;
}

$pending = array_diff($files, array_keys($after));
if ($pending !== []) {
    echo 'En attente : ' . implode(', ', $pending) . PHP_EOL;
    exit(1);
}
exit(0);
