<?php
declare(strict_types=1);

/**
 * Validation du pilote TeraBox direct, sur un compte de TEST uniquement.
 *
 *   TERABOX_COOKIE='...' php tests/test_terabox.php
 *
 * Le cookie peut aussi venir du .env (TERABOX_COOKIE), comme pour le
 * reste du projet — mais ne mets jamais le cookie de ton compte
 * principal ici : crée un compte TeraBox dédié aux tests, avec juste
 * ce qu'il faut dedans. Le script n'affiche jamais le cookie.
 *
 * Étapes, chacune avec son verdict :
 *   1. Connexion : jsToken/bdstoken récupérés (cookie valide, pas de
 *      mur anti-robot) — testé via la recherche d'un fichier absent.
 *   2. Envoi : un tout petit fichier (quelques dizaines d'octets, un
 *      seul bloc de 4 Mo) monté dans /visiovod-test, à part des
 *      vraies vidéos de /visiovod.
 *   3. Lien direct : downloadLink() renvoie un lien https, vérifié
 *      par une requête HEAD (sans télécharger le contenu).
 *   4. Suppression : delete() puis downloadLink() doit revenir null —
 *      c'est la preuve que le fichier a bien disparu.
 * Le fichier de test local est supprimé dans tous les cas.
 * Code de sortie 0 si tout passe, 1 sinon.
 */

if (PHP_SAPI !== 'cli') {
    exit("Usage : TERABOX_COOKIE='...' php tests/test_terabox.php\n");
}

require dirname(__DIR__) . '/src/env.php';
loadEnv(dirname(__DIR__) . '/.env');
require dirname(__DIR__) . '/src/storage/StorageInterface.php';
require dirname(__DIR__) . '/src/storage/TeraboxStorage.php';

$cookie = getenv('TERABOX_COOKIE') ?: (env('TERABOX_COOKIE', '') ?? '');
if (trim((string) $cookie) === '') {
    fwrite(STDERR, "ÉCHEC : TERABOX_COOKIE manquant — définis-le en variable d'environnement (compte de test uniquement).\n");
    exit(1);
}

echo "Compte de test uniquement — le cookie n'est jamais affiché.\n";

$stamp = date('Ymd-His');
$remotePath = "test-{$stamp}.txt";
$local = tempnam(sys_get_temp_dir(), 'vhtest');
file_put_contents($local, "visiovod-test {$stamp}\n");

$failed = false;
$step = static function (string $label, callable $run) use (&$failed): mixed {
    try {
        $out = $run();
        echo "[OK] $label\n";
        return $out;
    } catch (Throwable $e) {
        $failed = true;
        echo "[ÉCHEC] $label — {$e->getMessage()}\n";
        return null;
    }
};

try {
    $storage = new TeraboxStorage((string) $cookie, '/visiovod-test');

    // 1. Connexion : un fichier absent doit revenir null, pas une exception.
    $step('1. Connexion (jsToken/bdstoken, cookie accepté)', static function () use ($storage, $remotePath): void {
        if ($storage->downloadLink($remotePath) !== null) {
            throw new RuntimeException('fichier de test déjà présent — nettoie /visiovod-test et relance.');
        }
    });

    // 2. Envoi du petit fichier.
    $step('2. Envoi (precreate → superfile2 → create)', static function () use ($storage, $local, $remotePath): void {
        $storage->put($local, $remotePath);
    });

    // 3. Lien direct + HEAD.
    $step('3. Lien direct (downloadLink + HEAD)', static function () use ($storage, $remotePath): void {
        $link = $storage->downloadLink($remotePath);
        if (!is_string($link) || !str_starts_with($link, 'https://')) {
            throw new RuntimeException('aucun lien direct renvoyé.');
        }
        $ch = curl_init($link);
        curl_setopt_array($ch, [
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 20,
        ]);
        curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($code < 200 || $code >= 400) {
            throw new RuntimeException("lien direct injoignable (HTTP $code).");
        }
    });

    // 4. Suppression, puis preuve de disparition.
    $step('4. Suppression (delete puis lien absent)', static function () use ($storage, $remotePath): void {
        $storage->delete($remotePath);
        if ($storage->downloadLink($remotePath) !== null) {
            throw new RuntimeException('fichier toujours présent après delete.');
        }
    });
} finally {
    if (is_file($local)) {
        unlink($local);
    }
}

echo $failed ? "TEST TERABOX : ÉCHEC — voir l'étape en cause ci-dessus.\n" : "TEST TERABOX : OK\n";
exit($failed ? 1 : 0);
