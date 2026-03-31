#!/usr/bin/env bash
set -euo pipefail

DIR="$(dirname "$(readlink -f "$0")")"
cd "${DIR}"

PROD=false
for arg in "$@"; do
  [[ "${arg}" == "--prod" ]] && PROD=true
done

APP_ENV_FLAG=""
if $PROD; then
  APP_ENV_FLAG="-e APP_ENV=prod"
fi

ENV_LOCAL_FLAG=""
if [[ -f ".env.local" ]]; then
  ENV_LOCAL_FLAG="--env-file .env.local"
fi

echo "==> Building static site"
docker compose --env-file .env $ENV_LOCAL_FLAG exec $APP_ENV_FLAG php php bin/console app:build

echo "==> Building search index"
docker compose --env-file .env $ENV_LOCAL_FLAG exec -e npm_config_cache=/tmp/.npm $APP_ENV_FLAG php npx --yes pagefind --site public/static --output-path public/pagefind

echo "==> Done."
