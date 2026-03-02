#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

if ! command -v php >/dev/null 2>&1; then
  echo "Error: php is not installed on this host."
  exit 1
fi

if command -v composer >/dev/null 2>&1; then
  COMPOSER_CMD=(composer)
elif [ -x "$HOME/.php/composer/composer" ]; then
  COMPOSER_CMD=("$HOME/.php/composer/composer")
elif [ -f "$ROOT_DIR/composer.phar" ]; then
  COMPOSER_CMD=(php "$ROOT_DIR/composer.phar")
else
  echo "Error: composer is not installed on this host."
  echo "Install in this directory with:"
  echo "  cd $ROOT_DIR"
  echo "  curl -sS https://getcomposer.org/installer | php"
  echo "Then rerun this script."
  exit 1
fi

if [ ! -f .env ]; then
  cp .env.example .env
  echo "Created .env from .env.example"
fi

"${COMPOSER_CMD[@]}" install --no-dev --optimize-autoloader

# Generate APP_KEY only if it's missing.
if ! grep -Eq '^APP_KEY=base64:' .env; then
  php artisan key:generate --force
fi

php artisan migrate --force

php artisan config:cache
php artisan route:cache
php artisan view:cache

chmod -R ug+rwx storage bootstrap/cache

echo "Deployment complete."
