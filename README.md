# Bluehour Archive (Laravel)

Koken-style gallery app built for PHP 8.4 + MySQL.

## Features
- Image upload interface (multi-file)
- Gallery assignment during upload and later via library
- Thumbnail gallery interface
- Lightbox full-screen image viewing
- Full-resolution download from lightbox/image page
- Database-driven (MySQL)
- Anonymous access for public galleries
- User accounts (register/login/logout)
- Public and user-restricted galleries
- Logged-in comments on individual images
- Logged-in 1-5 star ratings
- Anonymous thumbs up/down voting
- Metadata storage for uploaded images
- Admin interface for user management
- Admin interface for per-gallery metadata field display

## Stack
- Laravel 12
- MySQL
- Blade templates + vanilla JS/CSS
- GD image functions for thumbnail/display derivatives
- Optional `exiftool` support for broader metadata extraction

## Local setup
1. Install PHP and Composer (macOS/Homebrew):
```bash
brew update
brew install php composer
php -v
composer --version
```
2. Bootstrap the app:
```bash
./scripts/local/bootstrap.sh
```
3. Configure DB credentials in `.env`.
4. Run migrations.
```bash
php artisan migrate
```
5. Start server.
```bash
php artisan serve
```

## First admin account
1. Register normally in the UI.
2. Promote to admin:
```sql
UPDATE users SET role='admin' WHERE email='you@example.com';
```

## DreamHost shared
Use [DEPLOY_DREAMHOST_SHARED.md](/Users/chris/Projects/crankin/DEPLOY_DREAMHOST_SHARED.md).
