# Déploiement VisioVOD sur Altare — plan B sans veille

Guide préparé le 28 novembre 2026, **non encore testé sur un compte
réel** : Altare est une plateforme récente dont l'offre change vite,
et c'est la console, au moment de l'inscription, qui fait foi — pas
la page tarifaire. L'intérêt du lieu : offre « Always Free » sans
carte bancaire, sans date d'expiration et **sans mise en veille**,
avec un type de serveur « Sandbox » donnant SSH root et Docker. Le
`docker-compose.yml` de VisioVOD peut donc y tourner tel quel.

## Avant de commencer

- Conditions d'Altare : 13 ans minimum et, pour les moins de 18 ans,
  autorisation d'un parent ou tuteur — à régler avant le compte.
- Créer le compte Altare (e-mail seul, aucun moyen de paiement
  demandé), puis **lier le compte Discord** : obligatoire pour
  démarrer un serveur.
- Créer un serveur de type **Sandbox**.

## 1. Noter le pool réellement accordé

L'annonce (6 Go de RAM, 150 % CPU, 10 Go de disque) est un **pool
partagé** entre les serveurs du compte, et les allocations constatées
fin novembre 2026 varient beaucoup selon l'inscription — de 0,5 vCPU /
512 Mo / 4 Go / 8 Go sortants jusqu'à 4 Go de RAM / 40 Go. Relever
dans la console ce qui est effectivement accordé avant d'installer :
en dessous d'1 Go de RAM, préférer le repli sans Docker (§ 3b), les
constructions d'images y sont trop lourdes.

## 2. Connexion et état des lieux

Se connecter en SSH (console web du panneau ou identifiants fournis),
puis vérifier :

```bash
docker --version && docker compose version
free -m && df -h
```

Pas de systemd dans le conteneur : si le démon Docker n'est pas
démarré, le lancer en arrière-plan durable —

```bash
tmux new -d -s dockerd 'dockerd > /var/log/dockerd.log 2>&1'
```

— ou via la commande de démarrage du panneau, s'il en propose une.

## 3a. Installation avec Docker (RAM ≥ 1 Go)

```bash
git clone https://github.com/Fifoudu388/VisioVOD.git
cd VisioVOD
cp .env.example .env   # régler selon le § 4
docker compose --profile tunnel up -d --build
```

Si le dépôt est privé, le clone demande un jeton d'accès personnel
GitHub en HTTPS — le saisir à la main, ne jamais l'écrire dans un
script ni dans le code.

## 3b. Repli sans Docker (petites allocations)

```bash
apt update && apt install -y php-cli php-sqlite3 php-curl ffmpeg git
git clone https://github.com/Fifoudu388/VisioVOD.git
cd VisioVOD
cp .env.example .env   # régler selon le § 4
deploy/start-all.sh    # site sur le port 8080 + worker, journaux dans data/
```

## 4. Le .env pour Altare

- `APP_URL` = l'adresse du domaine personnel. Le **tunnel
  cloudflared** est recommandé ici aussi : il rend l'adresse
  indépendante des ports exposés par le panneau.
- `CLOUDFLARE_TUNNEL_TOKEN` = le jeton du tunnel, routé vers
  `http://web:80` en Docker, ou `http://localhost:8080` en repli
  sans Docker.
- `STREAM_SIGNING_SECRET` = une longue chaîne aléatoire.
- `STORAGE_DRIVER=terabox` et `TERABOX_COOKIE` du compte de service —
  seulement après validation du pilote (`tests/test_terabox.php`).
- `SEGMENT_DELIVERY=redirect` (le défaut) ou `direct` :
  **indispensable ici** — certaines allocations n'ont que ~8 Go
  sortants, le mode `proxy` les brûlerait en quelques visionnages.
- `UPLOAD_MAX_BYTES=2147483648` : le disque du pool n'est que de
  10 Go, partagés entre les serveurs du compte.

## 5. Redémarrage sans systemd

Le panneau peut redémarrer le serveur, et sans systemd rien ne se
relance tout seul. Si le panneau propose une commande de démarrage,
y mettre :

```bash
cd ~/VisioVOD && docker compose --profile tunnel up -d
```

(en repli sans Docker : `cd ~/VisioVOD && deploy/start-all.sh`).
À défaut, relancer à la main après chaque redémarrage, puis vérifier
avec `docker compose ps`.

## 6. Vérifications après installation

- **Persistance** : `touch data/PERSIST-TEST`, redémarrer le serveur
  depuis le panneau, contrôler que le fichier et
  `data/visiovod.sqlite` sont toujours là.
- **Encodage** : compte de test, courte vidéo H.264 (mode `copy`,
  chronométrer), puis un court `adaptive` pour mesurer le CPU réel —
  attendu plusieurs fois plus lent que les 4 vCPU d'InstaBox.
- **Embed** : ouvrir une vidéo depuis un autre appareil, via le
  domaine.

## Limites propres à Altare

- CPU annoncé à 1,5 cœur, souvent moins en pratique : l'`adaptive`
  est lent, et 512 Mo de RAM peut être juste pour du 1080p. Les modes
  `copy` et `audio_fix` — le cas le plus fréquent — restent à l'aise.
- Disque de 10 Go partagé dans le pool : tenable parce que la source
  est supprimée après encodage et que les segments partent sur
  TeraBox, mais une grosse vidéo demande plusieurs Go temporaires.
- Sortant parfois limité à ~8 Go : modes `redirect`/`direct`
  obligatoires, publications à étaler.
- Plateforme récente, aucun SLA publié, créations de serveurs
  parfois bloquées par la demande (« panel is busy »,
  « no allocations »).
