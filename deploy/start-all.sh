#!/bin/bash
# Repli sans Docker : lance le site (serveur PHP intégré) et le worker
# en arrière-plan. Utile si Docker est indisponible sur la machine.
set -e
cd "$(dirname "$0")/.."
mkdir -p data/run data/logs

# Le serveur PHP intégré ne lit pas deploy/php.ini : sans ces limites,
# upload_max_filesize reste à 2M et PHP rejette les morceaux de 8 Mio
# (l'envoi échoue alors en « Morceau manquant »).
PHP_INI_OPTS="-d upload_max_filesize=16M -d post_max_size=20M -d memory_limit=256M -d max_execution_time=120"

if [ ! -f .env ]; then
  SECRET=$(openssl rand -hex 24 2>/dev/null || head -c 48 /dev/urandom | od -An -tx1 | tr -d ' \n')
  sed -e "s#STREAM_SIGNING_SECRET=.*#STREAM_SIGNING_SECRET=$SECRET#" \
      -e "s#APP_URL=.*#APP_URL=http://localhost:8080#" .env.example > .env
  echo ".env créé avec un secret de signature neuf — pense à régler APP_URL et TERABOX_COOKIE."
fi

if [ -f data/run/web.pid ] && kill -0 "$(cat data/run/web.pid)" 2>/dev/null; then
  echo "Site déjà lancé."
else
  nohup php $PHP_INI_OPTS -S 0.0.0.0:8080 -t public public/router.php > data/logs/web.log 2>&1 &
  echo $! > data/run/web.pid
  echo "Site lancé sur le port 8080 (pid $(cat data/run/web.pid))."
fi

if [ -f data/run/worker.pid ] && kill -0 "$(cat data/run/worker.pid)" 2>/dev/null; then
  echo "Worker déjà lancé."
else
  nohup php worker/worker.php > data/logs/worker.log 2>&1 &
  echo $! > data/run/worker.pid
  echo "Worker lancé (pid $(cat data/run/worker.pid))."
fi
