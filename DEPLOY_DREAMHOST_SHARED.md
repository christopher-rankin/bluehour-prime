# Deploying Laravel On DreamHost Shared (PHP 8.4)

This app is now PHP-native and fits DreamHost shared hosting better than CGI Python.

## Deployment assets in this repo
- DreamHost deploy script: [deploy/dreamhost/scripts/deploy.sh](/Users/chris/Projects/crankin/deploy/dreamhost/scripts/deploy.sh)
- DreamHost DB creation script: [deploy/dreamhost/scripts/create-db.sh](/Users/chris/Projects/crankin/deploy/dreamhost/scripts/create-db.sh)
- DreamHost env template: [deploy/dreamhost/.env.dreamhost.example](/Users/chris/Projects/crankin/deploy/dreamhost/.env.dreamhost.example)
- Admin promotion script: [deploy/dreamhost/scripts/promote-admin.sh](/Users/chris/Projects/crankin/deploy/dreamhost/scripts/promote-admin.sh)

## 1. Domain web directory
Set your domain web directory to the Laravel `public/` folder.

Example layout:
```text
~/example.com/
  app/
  bootstrap/
  config/
  database/
  public/
  resources/
  routes/
  storage/
  vendor/
  .env
  artisan
```

If DreamHost cannot point directly to `public/`, use a subdirectory web root that maps to this `public/` folder.

## 2. PHP version
You already set PHP 8.4, which is correct for this project.

## 3. Install dependencies
From SSH on DreamHost:
```bash
cd ~/example.com
composer install --no-dev --optimize-autoloader
```

If `composer` is unavailable in PATH, use DreamHost's documented Composer install method or upload a local build including `vendor/`.

## 4. Environment config
```bash
cp deploy/dreamhost/.env.dreamhost.example .env
php artisan key:generate
```
Edit `.env`:
- `APP_URL=https://your-domain`
- `DB_*` credentials for DreamHost MySQL
- `APP_ENV=production`
- `APP_DEBUG=false`

## 5. Database setup
### Preferred on shared hosting
Create the MySQL database/user in DreamHost panel (Databases > MySQL Databases), then set those credentials in `.env`.

### SQL script option (if your MySQL account has admin privileges)
```bash
export MYSQL_ADMIN_HOST="mysql.example.com"
export MYSQL_ADMIN_USER="admin_user"
export MYSQL_ADMIN_PASS="admin_password"
export APP_DB_NAME="crankin_gallery"
export APP_DB_USER="crankin_user"
export APP_DB_PASS="app_password"
export APP_DB_USER_HOST="%"
./deploy/dreamhost/scripts/create-db.sh
```

Then run Laravel migrations:
```bash
php artisan migrate --force
```

## 6. File permissions
Ensure writable paths:
- `storage/`
- `bootstrap/cache/`

Typical command:
```bash
chmod -R ug+rwx storage bootstrap/cache
```

## 7. Performance caches
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 8. Metadata tools
By default, metadata extraction uses PHP EXIF. To enable richer EXIF/IPTC/XMP extraction, set:
```env
ENABLE_EXIFTOOL=true
```
Only do this if `exiftool` is installed and callable on your DreamHost shell/PHP environment.

## 9. Storage design
This app serves original, thumb, and display images from Laravel's local disk (`storage/app/private`) via controlled routes, so restricted-gallery checks apply to downloads.

## 10. PHP extensions
Confirm these extensions are enabled for your PHP 8.4 runtime:
- `gd` (required for thumbnail/display image generation)
- `exif` (recommended for metadata fallback extraction)

## 11. One-command app deploy
After `.env` is configured:
```bash
./deploy/dreamhost/scripts/deploy.sh
```

From your local repo, you can also deploy in one command over SSH:
```bash
DREAMHOST_SSH_USER="your_ssh_user" \
DREAMHOST_SSH_HOST="your-domain-or-host" \
DREAMHOST_APP_DIR="~/example.com" \
./scripts/deploy-dreamhost.sh
```

## 12. Promote first admin user
After registering in the UI:
```bash
export ADMIN_EMAIL="you@example.com"
./deploy/dreamhost/scripts/promote-admin.sh
```
