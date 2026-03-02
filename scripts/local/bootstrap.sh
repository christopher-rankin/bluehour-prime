#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

if ! command -v php >/dev/null 2>&1; then
  echo "Error: php is not installed or not on PATH."
  exit 1
fi

if command -v composer >/dev/null 2>&1; then
  COMPOSER_CMD=(composer)
elif [ -x "$HOME/.php/composer/composer" ]; then
  COMPOSER_CMD=("$HOME/.php/composer/composer")
elif [ -f "$ROOT_DIR/composer.phar" ]; then
  COMPOSER_CMD=(php "$ROOT_DIR/composer.phar")
else
  echo "Error: composer is not installed or not on PATH."
  echo "Install locally with:"
  echo "  curl -sS https://getcomposer.org/installer | php"
  echo "Then rerun this script."
  exit 1
fi

if [ ! -f .env ]; then
  cp .env.example .env
  echo "Created .env from .env.example"
fi

"${COMPOSER_CMD[@]}" install

php artisan key:generate

echo ""
echo "Bootstrap complete."
echo "Next steps:"
echo "1) Edit .env for your local MySQL database credentials"
echo "2) Run: php artisan migrate"
echo "3) Run: php artisan serve"
