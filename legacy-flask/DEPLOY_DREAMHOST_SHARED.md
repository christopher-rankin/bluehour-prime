# Deploying On DreamHost Shared

This project can run on DreamHost shared via CGI, but there are constraints.

## Important platform constraints
As of February 26, 2026, DreamHost shared hosting docs indicate:
- Passenger app hosting is not available on shared servers.
- Python is supported for CGI/FCGI scripts.

That means this Flask app should be deployed through CGI routing, not as a persistent WSGI app server.

## Recommended directory layout
Use your domain home folder as project root, with the web root as `public/`.

```text
~/example.com/
  app/
  deploy/
  venv/
  .env
  run.py
  wsgi.py
  public/
    index.cgi
    .htaccess
    static -> ../app/static
```

## 1. Upload code + create virtualenv

```bash
cd ~/example.com
python3 -m venv venv
source venv/bin/activate
pip install --upgrade pip
pip install -r requirements.txt
```

## 2. Configure environment

```bash
cp .env.example .env
```

Edit `.env`:
- Set `SECRET_KEY`.
- Set `DATABASE_URL` to your DreamHost MySQL database/user/host.
- Keep `ENABLE_EXIFTOOL=0` unless you have `exiftool` installed and available in PATH.

## 3. Prepare web root files

```bash
cd ~/example.com/public
cp ../deploy/dreamhost/index.cgi ./index.cgi
cp ../deploy/dreamhost/.htaccess.example ./.htaccess
chmod 755 index.cgi
ln -s ../app/static static
```

If a `static` file/folder already exists, remove or rename it first.

## 4. Initialize database

```bash
cd ~/example.com
./venv/bin/flask --app run.py init-db
```

## 5. Create first admin
1. Register a normal account in the site UI.
2. Promote it in MySQL:

```sql
UPDATE users SET role='admin' WHERE email='you@example.com';
```

## Operational notes for shared hosting
- Keep upload sizes modest; CGI startup overhead is higher than persistent app servers.
- Image derivative generation happens during upload; very large batches may hit request time limits.
- If traffic grows, move this app to DreamHost VPS/Dedicated (or another platform with persistent WSGI hosting).
