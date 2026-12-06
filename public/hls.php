<?php
declare(strict_types=1);

/** Point d'entrée HLS pour Apache (voir .htaccess). En développement,
 *  c'est router.php qui appelle directement les mêmes fonctions. */
require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/hls/serve.php';
// Pas de session : ces routes sont publiques. En ouvrir une verrouillerait
// le fichier de session à chaque segment (requêtes sérialisées) et
// poserait un cookie inutile.

match ($_GET['kind'] ?? '') {
    'master'  => serveMaster($_GET['id'] ?? ''),
    'media'   => serveMedia($_GET['id'] ?? '', $_GET['rendition'] ?? ''),
    'segment' => serveSegment($_GET['id'] ?? '', $_GET['rendition'] ?? '', $_GET['file'] ?? ''),
    'poster'  => servePoster($_GET['id'] ?? ''),
    default   => (function () { http_response_code(404); exit; })(),
};
