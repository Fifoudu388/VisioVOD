# Déploiement tout-en-un sur le VPS InstaBox

Décision du 27 novembre 2026 : **tout VisioVOD sur le seul VPS
InstaBox, rien ailleurs** — le site, le worker ffmpeg, la base SQLite
et les fichiers temporaires vivent sur cette machine ; seuls les
segments vidéo partent sur TeraBox, comme prévu dès le départ.

La machine (offre gratuite vérifiée le 26 novembre) : Debian, Docker,
**4 vCPU / 8 Gio de RAM / 20 Gio de disque** — largement assez pour
PHP + ffmpeg en preset veryfast.

## Lancement (Docker, voie normale)

```bash
# 1. Amener le projet sur la box (git clone ou transfert du dossier)
cd visiovod
cp .env.example .env

# 2. Régler le .env (voir plus bas), puis :
docker compose --profile tunnel up -d --build
```

Le service web écoute sur le port **8080** de la box, le worker tourne
à côté dans son propre conteneur, les deux partagent le dossier
`data/` (base, envois en transit, journaux). `restart: unless-stopped`
fait repartir tout le monde tout seul après une pause ou un
redémarrage de la box — tunnel compris.

## Domaine personnel via cloudflared (décision du 27 novembre)

Le domaine de Rafael est branché par un **tunnel Cloudflare** : la
box n'ouvre aucun port, cloudflared tient une connexion sortante vers
Cloudflare, et l'adresse publique devient stable — les embeds ne
dépendent plus du lien InstaBox.

1. Dans Cloudflare : ajouter le domaine, puis Zero Trust →
   Networks → Tunnels → créer un tunnel `visiovod`, copier son jeton
   dans `CLOUDFLARE_TUNNEL_TOKEN` du `.env`.
2. Dans le tunnel, ajouter un *public hostname* : le (sous-)domaine
   choisi (par exemple `visiovod.exemple.fr`) → service
   `http://web:80`.
3. `APP_URL=https://visiovod.exemple.fr` dans le `.env`, puis
   relancer avec le profil `tunnel`.

Le port 8080 de la box n'a alors plus besoin d'être publié pour le
public — mais **garder le lien publié InstaBox** : c'est lui que le
ping anti-sommeil utilise (voir plus bas).

Sans Docker (repli) : `bash deploy/start-all.sh` lance les mêmes deux
processus en arrière-plan, `bash deploy/stop-all.sh` les arrête.

## Anti-sommeil : le ping extérieur

La box s'endort après 30 min d'inactivité, et une requête sur son
lien la réveille (vérifié le 26 novembre). Parade retenue : **un ping
toutes les 20 minutes sur le lien publié InstaBox** — 20 plutôt que
25, pour garder une marge si un ping échoue.

Trois précisions qui comptent :

- Le ping doit viser **le lien InstaBox**, pas seulement le domaine
  Cloudflare : box endormie = tunnel tombé, Cloudflare répond 530 et
  la requête n'atteint jamais la box, donc ne la réveille pas. Le
  domaine sert le public ; le lien InstaBox sert de réveil.
- Le ping doit venir **de l'extérieur** : un cron sur la box ne peut
  pas réveiller une box endormie. **Choix de Rafael (27 novembre) :
  un moniteur externe type UptimeRobot**, réglé par lui — moniteur
  HTTP(s) sur le lien publié InstaBox, intervalle 20 min (le plan
  gratuit permet même 5 min), alerte en bonus si la box ne répond
  plus.
- Le plafond de **8 h de fonctionnement continu** reste : la box
  coupera quand même, ping ou pas. Le ping suivant (20 min plus tard
  au pire) la réveille et tout repart tout seul. Coupure brève
  toutes les 8 h environ, donc — acceptable pour un service entre
  connaissances.

## Le .env de production

- `APP_URL` = l'adresse publique du domaine branché par le tunnel
  (les embeds sont construits avec — elle ne change plus).
- `STREAM_SIGNING_SECRET` = une longue chaîne aléatoire (générée
  automatiquement par `start-all.sh`, à faire à la main avec Docker).
- `STORAGE_DRIVER=terabox` et `TERABOX_COOKIE` = le cookie du compte
  TeraBox du service. **Jamais le pilote local en production** : les
  segments mangeraient les 20 Gio de la box.
- Quotas resserrés pour le disque de 20 Gio :
  `UPLOAD_MAX_BYTES=2147483648` (2 Gio par vidéo — la zone d'attente
  et le dossier de travail vivent sur la box le temps de l'encodage),
  et surveiller `data/` : le worker efface la source et son dossier
  de travail dès qu'une vidéo est prête — et fait de même quand
  l'encodage échoue, donc il n'y a plus de traces à nettoyer à la main.

## Base SQLite et worker : à ne pas défaire en touchant au code

**Le schéma passe par des migrations, plus par un rejeu à chaque
requête.** Les fichiers de `database/migrations/` sont appliqués une
seule fois, dans l'ordre de leur nom, et notés dans la table
`schema_migrations`. Quand tout est à jour, le coût par requête se
limite à une lecture et à un listage de dossier : aucun verrou
d'écriture, sans quoi le worker échoue sur « database is locked » quand
il écrit pendant qu'un utilisateur navigue.

Pour faire évoluer la base, ajouter un fichier numéroté — par exemple
`database/migrations/002_signalements.sql` — puis rien d'autre : il
s'appliquera au premier accès. Trois règles :

- **ne jamais modifier une migration déjà appliquée** : en ajouter une
  nouvelle à la suite ;
- **sauvegarder avant** : arrêter le worker puis copier
  `data/visiovod.sqlite` (avec WAL, un `cp` pendant l'activité peut être
  incohérent), ou `sqlite3 data/visiovod.sqlite ".backup data/backup.sqlite"` ;
- **vérifier avec `php database/migrate.php --status`**, puis appliquer à
  la main avec `php database/migrate.php` si besoin.

Un fichier est joué en une seule transaction : s'il échoue, il est annulé
entièrement et la base reste dans son état précédent.

**Trois `PRAGMA` sont posés à chaque connexion** dans `src/db.php` :
`journal_mode=WAL`, `busy_timeout=5000` et `foreign_keys=ON`. Le site et
le worker écrivent dans le même fichier `data/visiovod.sqlite` ; sans
ces réglages, le second écrivain est refusé immédiatement.

**Un encodage en échec ne laisse plus de traces.** Le worker efface la
source et son dossier de travail aussi bien quand la vidéo est prête
que quand l'encodage échoue. Il n'y a donc plus rien à nettoyer à la
main dans `data/` : la vidéo reste dans le tableau de bord avec le
statut « Erreur » et le message de ffprobe/ffmpeg.

## Ce qu'InstaBox impose — à assumer en connaissance de cause

Vérifié le 26 novembre 2026, et ça change le statut du service :

1. **Pause après 30 min d'inactivité et 8 h max de fonctionnement
   continu.** Le ping extérieur toutes les 20 min neutralise la
   pause d'inactivité ; il reste une coupure brève toutes les 8 h,
   jusqu'au ping qui réveille la box. Pas un vrai 24/24 donc, mais
   un service quasi continu — parfait pour tester et partager entre
   connaissances, pas tenable comme hébergeur public permanent.
2. **Pas d'IPv4 publique propre** : contourné par le tunnel
   Cloudflare et le domaine personnel — l'adresse publique est
   stable, les embeds tiennent. Le lien InstaBox ne sert plus qu'au
   ping de réveil.
3. **Persistance du disque à vérifier dès la première pause** :
   après le premier arrêt automatique, relancer la box et contrôler
   que `data/visiovod.sqlite` et le `.env` sont toujours là. Test
   rapide avant de mettre de vraies vidéos :
   `touch data/PERSIST-TEST`, redémarrer la box, vérifier que le
   fichier existe encore. Si le disque est réinitialisé, il faudra
   déplacer `data/` vers l'éventuel espace persistant de la box
   avant tout usage réel.
4. **Bande passante sortante : 100 Go/mois** (limite InstaBox,
   signalée par Rafael le 27 novembre). C'est la raison du défaut
   `redirect` : en mode `proxy`, un film de ~2 Go vu une cinquantaine
   de fois épuiserait le quota du mois ; en `redirect` ou `direct`,
   un visionnage ne coûte que quelques Ko de listes et de
   redirections. Il reste un coût sortant unique par vidéo : l'envoi
   des segments vers TeraBox par le worker (la taille des renditions)
   — étaler les grosses publications sur le mois si besoin.

## Après le lancement

- Créer le compte de test, envoyer une courte vidéo H.264 (mode
  `copy`, prête en secondes), vérifier l'embed depuis un autre
  appareil.
- Puis une vidéo en mode `adaptive` pour éprouver ffmpeg sur les
  4 vCPU (surveiller la RAM et le temps dans `docker compose logs worker`).
- Enfin seulement, ouvrir les inscriptions.
