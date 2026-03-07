#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

PHP_BIN="${PHP_BIN:-/usr/local/bin/php-8.4}"

if [ ! -x "$PHP_BIN" ]; then
  if command -v php-8.4 >/dev/null 2>&1; then
    PHP_BIN="$(command -v php-8.4)"
  else
    echo "Error: PHP 8.4 was not found."
    echo "Set PHP_BIN to your PHP 8.4 binary path and rerun."
    exit 1
  fi
fi

PHP_MM="$("$PHP_BIN" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
if [ "$PHP_MM" != "8.4" ]; then
  echo "Error: expected PHP 8.4 for deploy, got ${PHP_MM} at ${PHP_BIN}."
  exit 1
fi

if [ ! -f .env ]; then
  echo "Error: .env is missing in ${ROOT_DIR}."
  echo "Refusing to create .env automatically in production."
  exit 1
fi

env_value() {
  local key="$1"
  grep -E "^${key}=" .env | tail -n 1 | cut -d= -f2- || true
}

require_non_placeholder() {
  local key="$1"
  local value
  value="$(env_value "$key")"
  if [ -z "$value" ]; then
    echo "Error: ${key} is missing/empty in .env."
    exit 1
  fi

  case "$value" in
    change-me|changeme|password|secret|example|your_*|*placeholder*)
      echo "Error: ${key} in .env appears to be a placeholder value."
      exit 1
      ;;
  esac
}

if ! grep -Eq '^APP_KEY=base64:[A-Za-z0-9+/=]+' .env; then
  echo "Error: APP_KEY is missing or invalid in .env."
  echo "Set APP_KEY before running deploy."
  exit 1
fi

require_non_placeholder DB_HOST
require_non_placeholder DB_DATABASE
require_non_placeholder DB_USERNAME
require_non_placeholder DB_PASSWORD

DB_HOST_VALUE="$(env_value DB_HOST)"
DB_SOCKET_VALUE="$(env_value DB_SOCKET)"
if [ "$DB_HOST_VALUE" = "localhost" ] && [ -z "$DB_SOCKET_VALUE" ]; then
  echo "Error: DB_HOST=localhost without DB_SOCKET usually fails on DreamHost shared."
  echo "Use your DreamHost MySQL host (example: db.yourdomain.tld)."
  exit 1
fi

bootstrap_composer() {
  local install_dir="${ROOT_DIR}/.deploy"
  local installer="${install_dir}/composer-setup.php"
  local composer_phar="${install_dir}/composer.phar"
  mkdir -p "$install_dir"

  if command -v curl >/dev/null 2>&1; then
    curl -fsSL https://getcomposer.org/installer -o "$installer"
  else
    "$PHP_BIN" -r "copy('https://getcomposer.org/installer', '${installer}');"
  fi

  "$PHP_BIN" "$installer" --quiet --install-dir="$install_dir" --filename=composer.phar
  rm -f "$installer"
  echo "$composer_phar"
}

if command -v composer >/dev/null 2>&1; then
  COMPOSER_CMD=("$PHP_BIN" "$(command -v composer)")
elif [ -x "$HOME/.php/composer/composer" ]; then
  COMPOSER_CMD=("$PHP_BIN" "$HOME/.php/composer/composer")
elif [ -f "$ROOT_DIR/composer.phar" ]; then
  COMPOSER_CMD=("$PHP_BIN" "$ROOT_DIR/composer.phar")
else
  COMPOSER_PHAR="$(bootstrap_composer)"
  COMPOSER_CMD=("$PHP_BIN" "$COMPOSER_PHAR")
fi

LOCK_DIR="${ROOT_DIR}/storage/framework/.deploy-lock"
if ! mkdir "$LOCK_DIR" 2>/dev/null; then
  echo "Error: another deployment appears to be running (${LOCK_DIR})."
  exit 1
fi
cleanup() {
  rmdir "$LOCK_DIR" >/dev/null 2>&1 || true
}
trap cleanup EXIT

if git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
  if [ "${SKIP_GIT_PULL:-0}" != "1" ]; then
    git pull --ff-only
  fi
fi

"${COMPOSER_CMD[@]}" install --no-dev --optimize-autoloader --no-interaction --prefer-dist
"$PHP_BIN" artisan migrate --force --no-interaction
"$PHP_BIN" artisan config:clear
"$PHP_BIN" artisan route:clear
"$PHP_BIN" artisan view:clear
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache

chmod -R ug+rwX storage bootstrap/cache

echo "Deployment complete with ${PHP_BIN}."
