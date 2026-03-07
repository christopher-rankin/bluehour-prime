# Deploying Laravel On DreamHost Shared (PHP 8.4)

This app is now PHP-native and fits DreamHost shared hosting better than CGI Python.

## Deployment assets in this repo
- DreamHost deploy script: `deploy/dreamhost/scripts/deploy.sh`
- DreamHost DB creation script: `deploy/dreamhost/scripts/create-db.sh`
- DreamHost env template: `deploy/dreamhost/.env.dreamhost.example`
- Admin promotion script: `deploy/dreamhost/scripts/promote-admin.sh`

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
From SSH on DreamHost (manual path):
```bash
cd ~/example.com
/usr/local/bin/php-8.4 composer.phar install --no-dev --optimize-autoloader
```

The deploy script below can also bootstrap `composer.phar` automatically if needed.

## 4. Environment config
```bash
cp deploy/dreamhost/.env.dreamhost.example .env
/usr/local/bin/php-8.4 artisan key:generate
```
Edit `.env`:
- `APP_URL=https://your-domain`
- `DB_*` credentials for DreamHost MySQL
- `APP_ENV=production`
- `APP_DEBUG=false`
- Ensure `APP_KEY` is present (the deploy script will fail fast if missing/invalid)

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
/usr/local/bin/php-8.4 artisan migrate --force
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
/usr/local/bin/php-8.4 artisan config:cache
/usr/local/bin/php-8.4 artisan route:cache
/usr/local/bin/php-8.4 artisan view:cache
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
PHP_BIN=/usr/local/bin/php-8.4 ./deploy/dreamhost/scripts/deploy.sh
```

Safety behavior of `deploy.sh`:
- Refuses to create or overwrite `.env`
- Refuses to run with placeholder DB values
- Refuses to run without a valid `APP_KEY`
- Uses PHP 8.4 for Composer + Artisan

## 12. Promote first admin user
After registering in the UI:
```bash
export ADMIN_EMAIL="you@example.com"
./deploy/dreamhost/scripts/promote-admin.sh
```
