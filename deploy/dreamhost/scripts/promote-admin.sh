#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$ROOT_DIR"

: "${ADMIN_EMAIL:?Set ADMIN_EMAIL to the user email you want to promote}"

php artisan tinker --execute="\\App\\Models\\User::where('email', '${ADMIN_EMAIL}')->update(['role' => 'admin']);"

echo "Promoted ${ADMIN_EMAIL} to admin (if account exists)."
