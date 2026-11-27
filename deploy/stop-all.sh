#!/bin/bash
# Arrête le site et le worker lancés par start-all.sh.
cd "$(dirname "$0")/.."
for name in web worker; do
  pidfile="data/run/$name.pid"
  if [ -f "$pidfile" ]; then
    pid=$(cat "$pidfile")
    if kill -0 "$pid" 2>/dev/null; then
      kill "$pid" && echo "$name arrêté (pid $pid)."
    fi
    rm -f "$pidfile"
  fi
done
