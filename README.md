# PaperSync — Core PHP Real-Time Document Editor

Offline-first MVP using HTML/CSS/JavaScript, Core PHP, MySQL and Python FastAPI WebSockets. No Laravel.

## Features
- PHP registration/login with password hashing and PHP sessions.
- MySQL document storage and owner-scoped CRUD API.
- Browser IndexedDB local-first saves; service worker caches the app shell.
- Python WebSocket room broadcasts live document updates.
- Manual/automatic sync when connectivity returns.

## Important limitations
This is an MVP foundation, not a Google Docs replacement. It uses last-write-wins whole-document updates; simultaneous edits can overwrite one another. For production-grade collaborative editing, integrate Yjs/CRDT or Operational Transformation. The WebSocket service is a simple room broadcaster and does not yet authenticate room membership. Do not expose it publicly until you add signed, expiring room tokens and permission checks. Offline login is not supported for a fresh session; sign in online first, then cached documents can be edited offline.

## Requirements
PHP 8.1+ (`pdo_mysql`), MySQL 8+/MariaDB, Python 3.10+, modern browser. Service workers need localhost or HTTPS.

## Setup
1. Create/import database:
   `mysql -u root -p < database/schema.sql`
2. Edit `config/config.php` database credentials.
3. Start PHP from project root:
   `php -S 127.0.0.1:8000 -t public`
4. In another terminal:
   `cd python-service`
   `python -m venv .venv`
   Windows: `.venv\\Scripts\\activate`
   macOS/Linux: `source .venv/bin/activate`
   `pip install -r requirements.txt`
   `uvicorn main:app --host 127.0.0.1 --port 8001 --reload`
5. Open http://127.0.0.1:8000 and register.

For XAMPP, configure Apache's document root to this project's `public` directory, or visit the `/public/` subfolder. Keep the PHP and Python services running.

## Offline workflow
Visit the app once on localhost/HTTPS, sign in while online, open a document, then disconnect. Edits save to IndexedDB on that browser. Reconnect and press Sync now. Offline documents are uploaded to MySQL when online.

## Online deployment
Use HTTPS for PHP and WSS for Python through a reverse proxy. Update `public/assets/js/config.js` with the public API base and `wss://your-domain`. Configure CORS/origins, add WebSocket authorization, implement sharing/membership, backups, rate limits and CSRF/session hardening. Never commit real credentials.
