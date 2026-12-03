#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
if [ -e .env ]; then
  echo '.env ya existe; se conserva sin cambios.'
  exit 0
fi
umask 077
fitos_key=$(head -c 32 /dev/urandom | base64 | tr -d '\n')
fitos_password=$(head -c 36 /dev/urandom | base64 | tr -d '\n')
cat > .env <<EOF
APP_KEY=base64:$fitos_key
DB_PASSWORD=$fitos_password
FRONTEND_PORT=3000
BACKEND_PORT=8000
FRONTEND_URL=http://localhost:3000
APP_URL=http://localhost:8000
SANCTUM_STATEFUL_DOMAINS=localhost:3000
EOF
echo 'Configuración local creada. Ejecuta: docker compose up --build'
