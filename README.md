# VisioVOD

Hébergeur vidéo : les utilisateurs envoient leurs vidéos, elles sont
encodées en **HLS adaptatif** (segments fMP4), stockées sur **TeraBox**
et livrées avec une **page embed** et un lecteur prêt à l'emploi.

Squelette fonctionnel, en PHP découpé en petits modules. Testé de bout
en bout avec le pilote de stockage local ; le pilote TeraBox direct est
écrit mais reste à valider sur un compte de test (voir plus bas).

## Architecture

```
Navigateur ──envoi par morceaux──▶ Site PHP (public/ + src/)
                                      │  file d'attente (table jobs)
                                      ▼
                              Worker (worker/worker.php)
                              ffprobe → décision → ffmpeg
                                      │  segments + affiche
                                      ▼
                    Pilote de stockage (src/storage/)
                    ├─ LocalStorage  : disque du serveur (dev, tests)
                    └─ TeraboxStorage: API web TeraBox directe, sans OpenList
                                      │
Visiteur ◀── /embed/<id> ── lecteur hls.js ── /hls/<id>/master.m3u8
             playlists générées à la volée, segments signés (HMAC, exp+sig)
```

### L'encodeur malin (`src/hls/`)

`probe.php` analyse la source (codecs, résolution, débit, écart maximal
entre images-clés). `decide.php` choisit la voie la plus rapide :

| Mode | Condition | Travail |
| --- | --- | --- |
| `copy` | H.264 + AAC, débit sain, images-clés régulières | découpe sans réencodage (secondes) |
| `audio_fix` | H.264, audio non AAC | vidéo copiée, audio converti en AAC |
| `hybrid` | H.264 + AAC mais débit excessif | originale copiée publiée d'abord (phase 1), qualités inférieures réencodées ensuite (phase 2) |
| `adaptive` | HEVC, VP9, AV1, MPEG-4, images-clés > 9 s… | réencodage complet : 1080p 5 Mb/s, 720p 2,8, 480p 1,4, 360p 0,8, jamais au-dessus de la source |

`encode.php` construit les commandes ffmpeg (segments fMP4 de 6 s,
images-clés forcées toutes les 2 s en réencodage) et lit les listes
produites. Les playlists servies aux lecteurs ne sont **jamais stockées** :
`serve.php` les génère à chaque demande, avec des adresses de segments
signées (`signing.php`, même principe que le relais signé des
extracteurs : HMAC-SHA256, expiration 12 h, 403 si falsifié ou expiré).

### Stockage TeraBox direct (`src/storage/TeraboxStorage.php`)

Sans OpenList : le module parle à l'API web de TeraBox avec le cookie du
compte du service (variable `TERABOX_COOKIE`, uniquement dans le `.env`
du serveur). Envoi en blocs de 4 Mo : `precreate` → `superfile2` (un
appel par bloc manquant) → `create` ; lecture via `api/list` +
`api/download` ; suppression via `api/filemanager`.

⚠️ **À valider sur un compte de test** : API non officielle, susceptible
de changer ou de déclencher des contrôles anti-robot. Le pilote lève une
exception précise à chaque étape pour isoler le maillon qui casse.
Livraison des segments, trois modes (`SEGMENT_DELIVERY`) : `redirect`
par défaut (302 vers le lien direct TeraBox — la vidéo ne transite pas
par le serveur), `direct` (les liens TeraBox directement dans la liste
de lecture, résolus en lot — le serveur n'est plus sollicité pendant la
lecture, sous réserve des en-têtes CORS du CDN TeraBox) et `proxy`
(relais complet par le serveur, repli fiable).

## Installation

Prérequis serveur : PHP 8.1+ avec `pdo_sqlite`, `curl`,
`ffmpeg` + `ffprobe` sur la machine du worker.

```bash
cp .env.example .env      # remplir APP_URL et STREAM_SIGNING_SECRET
# -d … : le serveur intégré ne lit pas deploy/php.ini (morceaux de 8 Mio)
php -d upload_max_filesize=16M -d post_max_size=20M -S localhost:8000 -t public public/router.php   # développement
php worker/worker.php                                # worker, en parallèle
```

En production : tout est déployé d'un coup sur le seul VPS InstaBox
(Docker Compose : un conteneur web, un conteneur worker, dossier
`data/` partagé) — voir **DEPLOY.md**. Hors InstaBox, pointer le
serveur web sur `public/` (Apache : `.htaccess` fourni ; nginx :
réécrire les mêmes routes que `public/router.php`), lancer le worker
en service permanent, et passer `STORAGE_DRIVER=terabox` quand le
pilote est validé.

## Tests

```bash
php tests/test_encoder.php une-video.mp4        # analyse, plan, encodage, playlists
TERABOX_COOKIE='...' php tests/test_terabox.php # pilote TeraBox, compte de test uniquement
find . -name '*.php' -exec php -l {} \;
```

### Vérifié le 6 décembre 2026 — bout en bout, stockage local

PHP 8.5.8 + ffmpeg 7.0.2, serveur intégré lancé avec les limites de
`deploy/php.ini` :

- **Lint** : `php -l` sur les 34 fichiers, aucune erreur.
- **Parcours nominal** : inscription, envoi d'une source 1080p de
  18,5 Mo **en 3 morceaux de 8 Mio**, worker ffmpeg (`mode copy`,
  init + 4 segments), statut « Prête », affiche extraite.
- **Lecture** : master playlist (1920x1080), media playlist, `init.mp4`
  et segment signé servis en 200 ; recombinaison init + segment relue
  par ffprobe → H.264 1080p + AAC.
- **Signature** : segment sans `exp`/`sig` → **403**, signature
  falsifiée → **403**.
- **Transcodage** : source MPEG-4 + MP3 → `mode adaptive`, 3 qualités
  (720p / 480p / 360p), playlist et segment en 200 pour chacune.
- **Charge** : worker en cours d'encodage + 25 inscriptions et
  25 lectures simultanées → aucune erreur, aucun « database is locked ».
- **Échec contrôlé** : fichier non vidéo → statut « Erreur » avec le
  message ffprobe, source et fichiers de travail effacés.
- **Suppression** : stockage vidé (fichiers et dossiers), master → 404,
  aucun résidu dans `data/`.

Deux défauts trouvés et corrigés à cette occasion : le worker échouait
sur « database is locked » dès qu'il écrivait pendant un envoi
(instantané de lecture resté ouvert pendant ffmpeg), et un encodage en
échec laissait sa source et ses segments partiels sur le disque. Les
précautions à ne pas défaire sont décrites dans `DEPLOY.md`.

### Vérifié le 27 novembre 2026

- **Encodeur** : les 4 modes sur fichiers réels — `copy` (H.264+AAC),
  `audio_fix` (H.264+MP3), `adaptive` (MPEG-4), `hybrid` (H.264 à
  8,4 Mb/s en 360p : originale en phase 1, 360p réencodée en phase 2) ;
  cas « images-clés à 15 s » → `adaptive`.
- **Bug trouvé et corrigé grâce au test** : le chemin SQLite relatif
  était résolu selon le script appelé (`public/` et `public/api/`
  ouvraient deux bases différentes). `src/db.php` résout désormais tout
  chemin relatif depuis la racine du projet.

Reste à faire quand un compte de test TeraBox sera disponible :
`tests/test_terabox.php` (envoi, lien direct, suppression).

## Limites et suite

- Pilote TeraBox à valider sur compte réel ; prévoir un repli si
  TeraBox serre ses contrôles (le pilote local permet de continuer à
  développer sans lui).
- Un seul worker à la fois (file simple) ; parallélisation à prévoir.
- Pas encore : vérification d'e-mail, mot de passe oublié, pages
  d'administration et de signalement/suppression de contenu — à ajouter
  avant toute ouverture publique (obligations d'hébergeur).
- Les vidéos longues en mode adaptatif prennent du temps CPU :
  dimensionner le VPS du worker en conséquence.
