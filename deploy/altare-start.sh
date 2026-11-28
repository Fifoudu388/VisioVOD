#!/bin/bash
# Démarrage « une seule app » pour un déploiement direct depuis GitHub
# (Altare, onglet GitHub — ou tout hébergeur qui ne lance qu'une seule
# commande) : le worker tourne en arrière-plan, relancé en boucle s'il
# s'arrête, et le serveur PHP intégré sert le site au premier plan sur
# le port $PORT (8080 par défaut).
#
# Commande de démarrage à indiquer dans le panneau :
#   bash deploy/altare-start.sh
#
# Les réglages se font par les variables d'environnement du panneau :
# env.php donne la priorité à l'environnement réel sur le fichier .env.
set -u
cd "$(dirname "$0")/.."
mkdir -p data/run data/logs data/staging data/storage

PORT="${PORT:-8080}"

# Sans ffmpeg, le worker ne peut rien encoder : les vidéos resteraient
# « en file » pour toujours. Autant le crier dans les journaux.
if ! command -v ffmpeg >/dev/null 2>&1 || ! command -v ffprobe >/dev/null 2>&1; then
  echo "ATTENTION : ffmpeg/ffprobe introuvables — encodage impossible sur cet hébergeur." >&2
fi

# Boucle du worker : relance automatique 5 s après tout arrêt.
(
  while true; do
    php worker/worker.php >> data/logs/worker.log 2>&1 || true
    echo "--- worker arrêté, relance dans 5 s ---" >> data/logs/worker.log
    sleep 5
  done
) &

echo "VisioVOD : site sur le port $PORT, worker en arrière-plan."
exec php -S "0.0.0.0:$PORT" -t public public/router.php
