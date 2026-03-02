# Crankin Gallery (Koken-style starter)

Database-driven gallery app with:
- Image upload + thumbnail/display variants
- Gallery assignment (including post-upload reassignment)
- Public and restricted galleries
- Anonymous access for public galleries
- User accounts and admin user management
- Lightbox full-screen viewer + full-resolution download
- Logged-in comments and 1-5 star ratings
- Anonymous thumbs up/down voting
- Metadata extraction + per-gallery metadata display configuration

## Stack
- Flask
- SQLAlchemy
- MySQL (preferred) via `PyMySQL`
- Pillow for image processing

## Quick start
1. Create and activate a virtualenv.
2. Install dependencies:
   ```bash
   pip install -r requirements.txt
   ```
3. Copy env file and update values:
   ```bash
   cp .env.example .env
   ```
4. Create MySQL database and user (example):
   ```sql
   CREATE DATABASE crankin_gallery CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'gallery_user'@'localhost' IDENTIFIED BY 'gallery_pass';
   GRANT ALL PRIVILEGES ON crankin_gallery.* TO 'gallery_user'@'localhost';
   FLUSH PRIVILEGES;
   ```
5. Initialize schema:
   ```bash
   flask --app run.py init-db
   ```
6. Run app:
   ```bash
   flask --app run.py run --debug
   ```

## DreamHost shared deployment
- Use the DreamHost guide in [DEPLOY_DREAMHOST_SHARED.md](/Users/chris/Projects/crankin/DEPLOY_DREAMHOST_SHARED.md).
- This project uses a CGI entrypoint for shared hosting compatibility.
- For better performance and reliability at higher traffic, use a host that supports persistent WSGI app processes.

## Bootstrap admin account
- Register a normal account in the UI.
- Promote it to admin in SQL:
  ```sql
  UPDATE users SET role='admin' WHERE email='you@example.com';
  ```

## Metadata extraction
- The app first attempts `exiftool -j` to ingest broad EXIF/IPTC/XMP fields.
- If `exiftool` is unavailable, it falls back to Pillow EXIF metadata.

## File storage
- Originals are stored under `app/uploads/original`.
- Thumbnails are stored under `app/uploads/thumb`.
- Display-sized lightbox images are stored under `app/uploads/display`.
