# GhostDrop

**Send it. Then let it disappear.**

GhostDrop is a self-destructing file-sharing web application built with Laravel and MySQL for the TechWave Developers Independent Project Assignment. You upload a file, share a secret link, and decide how many times the file can be downloaded and how long the link stays alive. When the last download is used or the timer runs out, the file is deleted from the server permanently.

![GhostDrop home page](screenshots/01-home-upload.png)

---

## Features

- **Upload a file privately** — stored in `storage/app/private/drops` with a random filename; never exposed in the public folder.
- **Secret share link** — a random 40-character token (e.g. `/d/8a6AuCJQK5...`).
- **Download limit** — unlimited, or 1, 2, 3, 5, 10 downloads. Counted atomically with a database transaction.
- **Expiry time** — never, 1 hour, 24 hours, 3 days, or 7 days.
- **Optional password** — hashed with bcrypt; wrong attempts are rate-limited (5 per minute).
- **Self-destruction** — the moment the last download is served (or the expiry passes), the physical file is deleted from the server.
- **Live countdown** on the download page.
- **My drops** — every drop created from your browser, with live status badges (Active / Expired / Burned out), download counts, copy-link and delete actions.
- **Automatic cleanup** — `php artisan ghostdrop:purge` removes files of expired/burned drops; scheduled every minute.
- **Validation** — allow-listed file types, 10 MB size limit, clean error messages.
- **Responsive dark UI** — custom CSS (no frameworks, no build step), mobile/tablet/desktop.

## Screenshots

| Home / upload page | Secret link created |
|---|---|
| ![Home page](screenshots/01-home-upload.png) | ![Link created](screenshots/02-link-created.png) |

| Download page | Password-protected drop |
|---|---|
| ![Download page](screenshots/03-download-page.png) | ![Password protected](screenshots/04-password-protected.png) |

| Link burned out (HTTP 410) | Link expired (HTTP 410) |
|---|---|
| ![Burned out](screenshots/05-link-burned-out.png) | ![Expired](screenshots/06-link-expired.png) |

**My drops dashboard**

![My drops dashboard](screenshots/07-my-drops.png)

| Mobile home | Mobile download page |
|---|---|
| ![Mobile home](screenshots/08-mobile-home.png) | ![Mobile download page](screenshots/09-mobile-download-page.png) |

## Requirements

- PHP 8.3+ (tested on PHP 8.5.12 with XAMPP)
- MySQL / MariaDB (tested on MariaDB 10.11 via XAMPP)
- Composer (only needed to install dependencies once)

## Setup with XAMPP

1. Start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Copy the `GhostDrop` folder into `C:\xampp\htdocs\ghostdrop` (or clone this repo there).
3. Create the database (phpMyAdmin or MySQL console):
   ```sql
   CREATE DATABASE ghostdrop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
4. Install PHP dependencies and create your `.env` file:
   ```
   composer install
   copy .env.example .env
   C:\xampp\php\php.exe artisan key:generate
   ```
   Then check the DB block in `.env`:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=ghostdrop
   DB_USERNAME=root
   DB_PASSWORD=
   ```
5. Run the migrations (creates `drops`, `downloads`, `sessions`, `cache`, `jobs` tables):
   ```
   C:\xampp\php\php.exe artisan migrate --force
   ```
6. Open in the browser:
   ```
   http://localhost/ghostdrop/public
   ```

> Always use the `/public` suffix — Laravel's entry point is the `public` folder. The app itself never exposes the private storage folder (`serve => false` in `config/filesystems.php`).

### Optional: automatic scheduled cleanup

The app deletes files lazily on access (expired/exhausted links are purged the first time anyone visits them), and shows the "expired" page immediately. To also purge untouched expired files automatically, run the scheduler in a terminal:

```
C:\xampp\php\php.exe artisan schedule:work
```

or run it manually any time:

```
C:\xampp\php\php.exe artisan ghostdrop:purge
```

## Running the tests

The test suite uses an in-memory SQLite database (no MySQL needed) and a fake storage disk:

```
C:\xampp\php\php.exe artisan test
```

14 tests / 81 assertions cover: upload, validation, download counting, burn-out and file deletion, expiry, 404 links, password protection, rate limiting, My Drops ownership/deletion, and the purge command.

## How the self-destruction works

1. `StoreDropRequest` validates the upload and `DropService::create()` stores the file on the private `local` disk with a random name, saving metadata + hashed password + expiry in `drops`.
2. `DropController::download()` calls `DropService::claimDownload()`, which runs inside `DB::transaction()` with `lockForUpdate()` — so two simultaneous clicks cannot exceed the download limit.
3. When the claim was the last allowed download (`ok_final`), the controller reads the file bytes, deletes the physical file, records the download in `downloads`, and returns the file with `Cache-Control: no-store`.
4. Expired drops are blocked in `landing()` and `download()`; their files are deleted on access, and the scheduled `ghostdrop:purge` command removes any leftovers.

## Project structure (key files)

| File | Purpose |
|---|---|
| `routes/web.php` | 7 routes: upload, success, landing, download, my drops, delete |
| `app/Models/Drop.php` | Status logic: `isExpired()`, `isExhausted()`, `isActive()`, download limits |
| `app/Models/Download.php` | Download log (IP + user agent + time) |
| `app/Services/DropService.php` | Business logic: create, atomic `claimDownload()`, file deletion, purge |
| `app/Http/Requests/StoreDropRequest.php` | File/limit/expiry/password validation rules |
| `app/Http/Controllers/DropController.php` | All page + download actions |
| `app/Console/Commands/PurgeInactiveDrops.php` | `ghostdrop:purge` command |
| `database/migrations/2026_12_15_000001_create_drops_table.php` | Drops table |
| `database/migrations/2026_12_15_000002_create_downloads_table.php` | Downloads table |
| `resources/views/drops/*.blade.php` | Create, success, download, expired, my-drops pages |
| `public/css/app.css`, `public/js/app.js` | Custom UI styles and interaction (copy, dropzone, countdown) |
| `tests/Feature/GhostDropTest.php` | Feature tests |

## Tech stack

Laravel 13 · PHP 8.5 · MySQL / MariaDB 10.11 · Blade · HTML5 · CSS3 · Vanilla JavaScript · PHPUnit 12 · XAMPP (Apache)

## AI tools acknowledgment

An AI coding assistant (Qoder) was used for guidance, code review, and generating parts of the initial code and documentation. The project was reviewed, tested end-to-end, and is fully understood by the author, as required by the assignment's originality policy.
