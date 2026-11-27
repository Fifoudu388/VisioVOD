# Plan de fonctionnement — VisioVOD, hébergeur vidéo

## Le principe en une phrase

Visionary, c'est pour regarder ; le nouveau service, c'est pour
héberger : un utilisateur envoie une vidéo, elle repart encodée en HLS
sur TeraBox, et il reçoit un lecteur embed prêt à coller partout.

## Côté utilisateur (ce qu'il voit)

1. **Inscription** — e-mail + mot de passe, rien d'autre.
2. **Envoi** — il choisit sa vidéo, lui donne un titre. L'envoi part par
   morceaux de 8 Mo avec barre de progression (reprend proprement sur
   une connexion moyenne). Limites : formats vidéo courants, 4 Go max,
   quota par compte.
3. **Préparation** — la vidéo apparaît dans son tableau de bord avec un
   statut honnête : *En file → Encodage… → Prête*. Selon la source :
   quelques secondes (découpe directe) à la durée de la vidéo
   (réencodage adaptatif).
4. **Publication** — dès qu'elle est prête : un lien lecteur
   (`/embed/<id>`) et un code iframe à copier en un clic.
5. **Gestion** — il retrouve toutes ses vidéos, leur statut, leur
   taille, et peut les supprimer (les segments sont effacés du
   stockage avec).

## Côté visiteur (ce que voit celui qui regarde)

- Une page lecteur propre, sans pub ni pisteur : lecture immédiate,
  avance rapide, qualité automatique selon sa connexion (HLS), plein
  écran, compatible mobile et Safari (HLS natif) comme Chrome (hls.js).

## En coulisses (ce qu'il ne voit pas)

1. Le site PHP reçoit les morceaux, les réassemble en zone d'attente
   et met la vidéo en file (table `jobs`).
2. Le **worker** (sur un VPS avec ffmpeg) prend la vidéo : ffprobe
   l'analyse, l'**encodeur malin** choisit — `copy` (découpe directe),
   `audio_fix` (audio seul converti), `hybrid` (originale publiée
   d'abord, qualités ajoutées après), `adaptive` (échelle complète
   1080p → 360p) — puis ffmpeg découpe en segments fMP4 de 6 s et
   extrait l'affiche.
3. Les segments partent sur **TeraBox** via le module d'accès direct
   (precreate → blocs de 4 Mo → create), dans
   `/visiovod/videos/<id>/<qualité>/`. La source est ensuite effacée
   du serveur : seul TeraBox stocke.
4. À la lecture, le serveur génère les **playlists à la volée** et
   signe chaque adresse de segment (HMAC, 12 h). Sans signature valide :
   403. Le segment est ensuite relayé par le serveur (ou redirigé,
   selon le réglage) depuis TeraBox.
5. Suppression : le tableau de bord efface la ligne, toutes les
   renditions et tous les segments sur TeraBox.

## Qui fait tourner quoi

Décision du 27 novembre 2026 : **tout sur le seul VPS InstaBox, rien
ailleurs** (détails et limites dans `DEPLOY.md`).

| Pièce | Où | Rôle |
| --- | --- | --- |
| Site PHP | VPS InstaBox (conteneur web) | comptes, envois, pages, playlists, relais |
| Worker ffmpeg | VPS InstaBox (conteneur worker) | analyse + encodage, un travail à la fois |
| Base SQLite | VPS InstaBox (`data/`) | utilisateurs, vidéos, segments, file |
| TeraBox | compte du service | stockage des segments et affiches |

Limites de la box à garder en tête : 4 vCPU / 8 Gio / 20 Gio, pause
après 30 min d'inactivité et 8 h max en continu. Parades retenues :
domaine personnel branché par tunnel Cloudflare (adresse publique
stable, aucun port ouvert) et ping extérieur toutes les 20 min sur le
lien InstaBox pour empêcher l'endormissement — il reste une coupure
brève toutes les 8 h, jusqu'au ping qui réveille la box. Un service
de test et de partage entre connaissances, pas un vrai 24/24.

## Nom

**VisioVOD**, choisi par Rafael le 27 novembre 2026 — « Visio », le
diminutif naturel de Visionary, et « VOD » pour le métier : la vidéo à
la demande. Le duo se retient : **Visionary pour regarder, VisioVOD
pour héberger.**
À vérifier avant l'ouverture publique : disponibilité du domaine et
absence de marque gênante.
