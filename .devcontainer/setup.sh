#!/usr/bin/env bash
# Prepara l'app la prima volta che si crea il Codespace.
set -e

composer install --no-interaction
[ -f .env ] || cp .env.example .env

# Indirizzo pubblico del Codespace (https://<nome>-8000.app.github.dev)
if [ -n "$CODESPACE_NAME" ]; then
  url="https://${CODESPACE_NAME}-8000.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN}"
  sed -i "s#^APP_URL=.*#APP_URL=${url}#" .env
fi

[ -f database/database.sqlite ] || touch database/database.sqlite
php artisan key:generate --force
php artisan migrate:fresh --seed --force
php artisan storage:link || true

npm ci
npm run build
