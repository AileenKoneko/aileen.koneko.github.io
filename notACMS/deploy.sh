#!/usr/bin/env bash
set -euo pipefail

PROD=false
PORT=""
args=("$@")
for ((i=0; i<${#args[@]}; i++)); do
  [[ "${args[$i]}" == "--prod" ]] && PROD=true
  if [[ "${args[$i]}" == "--port" ]]; then
    PORT="${args[$i+1]:-}"
  fi
done

COMPOSER_FLAGS="--optimize-autoloader --no-scripts --no-interaction"
if $PROD; then
  COMPOSER_FLAGS="--no-dev $COMPOSER_FLAGS"
fi

APP_ENV_FLAG=""
if $PROD; then
  APP_ENV_FLAG="-e APP_ENV=prod"
fi

if [[ -n "$PORT" ]]; then
  export NGINX_PORT="$PORT"
fi

ENV_LOCAL_FLAG=""
if [[ -f ".env.local" ]]; then
  ENV_LOCAL_FLAG="--env-file .env.local"
fi

echo "==> Stopping containers"
docker compose --env-file .env $ENV_LOCAL_FLAG down

echo "==> Ensuring external networks exist"
docker network inspect web >/dev/null 2>&1 || docker network create web

echo "==> Building PHP image"
docker compose --env-file .env $ENV_LOCAL_FLAG build --pull

echo "==> Starting services"
docker compose --env-file .env $ENV_LOCAL_FLAG up -d

echo "==> Installing dependencies"
docker compose --env-file .env $ENV_LOCAL_FLAG exec $APP_ENV_FLAG php composer install $COMPOSER_FLAGS

echo "==> Clearing cache"
docker compose --env-file .env $ENV_LOCAL_FLAG exec $APP_ENV_FLAG php php bin/console cache:clear

echo "==> Removing dart-sass binary (architecture-specific)"
docker compose --env-file .env $ENV_LOCAL_FLAG exec $APP_ENV_FLAG php rm -rf var/dart-sass

echo "==> Compiling SCSS"
docker compose --env-file .env $ENV_LOCAL_FLAG exec $APP_ENV_FLAG php php bin/console sass:build

echo "==> Clearing compiled assets"
docker compose --env-file .env $ENV_LOCAL_FLAG exec $APP_ENV_FLAG php rm -rf public/assets

echo "==> Compiling assets"
docker compose --env-file .env $ENV_LOCAL_FLAG exec $APP_ENV_FLAG php php bin/console asset-map:compile

echo "==> Rebuilding content and search index"
./rebuild-content.sh $($PROD && echo "--prod")
