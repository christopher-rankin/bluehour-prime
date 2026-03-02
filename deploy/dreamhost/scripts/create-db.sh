#!/usr/bin/env bash
set -euo pipefail

# This script creates the DreamHost MySQL database + app user via SQL.
# It requires an admin MySQL account with CREATE DATABASE/USER/GRANT privileges.
# If your DreamHost account does not have those privileges, create DB/user in panel
# and skip to deploy script.

: "${MYSQL_ADMIN_HOST:?Set MYSQL_ADMIN_HOST (example: mysql.example.com)}"
: "${MYSQL_ADMIN_USER:?Set MYSQL_ADMIN_USER}"
: "${MYSQL_ADMIN_PASS:?Set MYSQL_ADMIN_PASS}"

: "${APP_DB_NAME:?Set APP_DB_NAME (example: crankin_gallery)}"
: "${APP_DB_USER:?Set APP_DB_USER (example: crankin_user)}"
: "${APP_DB_PASS:?Set APP_DB_PASS}"
APP_DB_USER_HOST="${APP_DB_USER_HOST:-%}"

mysql \
  --host="$MYSQL_ADMIN_HOST" \
  --user="$MYSQL_ADMIN_USER" \
  --password="$MYSQL_ADMIN_PASS" <<SQL
CREATE DATABASE IF NOT EXISTS \`${APP_DB_NAME}\`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS '${APP_DB_USER}'@'${APP_DB_USER_HOST}'
  IDENTIFIED BY '${APP_DB_PASS}';

GRANT ALL PRIVILEGES ON \`${APP_DB_NAME}\`.*
  TO '${APP_DB_USER}'@'${APP_DB_USER_HOST}';

FLUSH PRIVILEGES;
SQL

echo "Database and user setup complete."
