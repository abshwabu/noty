# Shared-hosting deployment

Use PHP 8.2+ with SQLite (or switch `DB_CONNECTION` to MySQL). Point the domain document root at `server/public/`. If the host cannot change the document root, use a small `index.php` shim that requires `server/public/index.php` and copy the accompanying `.htaccess` fallback; keep `.env`, `storage`, and the SQLite file outside the public directory when possible.

Build locally and upload the application including `vendor/`:

```sh
composer install --no-dev -o
cp .env.example .env
php artisan key:generate
php artisan migrate --force
```

Set `DB_CONNECTION=sqlite`, `DB_DATABASE=/absolute/path/server/database/database.sqlite`, `QUEUE_CONNECTION=sync`, `CACHE_STORE=file`, `SESSION_DRIVER=file`, and `SESSION_DRIVER=file`. Set `REGISTRATION` to `open`, `invite`, or `closed`. The database directory and `storage/` must be writable by PHP. For invite mode, run `php artisan sync:create-invite` once from a protected shell or hosting command runner.

The only required cron is:

```cron
* * * * * php /absolute/path/server/artisan schedule:run
```

Enable HTTPS, then verify `GET /api/v1/health`. To back up, run `php artisan sync:backup`; it keeps seven days under `storage/backups`. Restore only during maintenance with `php artisan sync:restore /path/to/backup.sqlite`, then verify `/health`.

The server stores account/device identifiers, vault names and E2EE flags, opaque path IDs, ciphertext hashes/sizes, temporary ciphertext files, cursors, change metadata, upload state, and sync history. It does not store plaintext note content, filenames in E2EE mode, or passphrases. Blobs are removed after all recently active vault devices acknowledge the referencing cursor or after `BLOB_TTL_DAYS`.

Chunk uploads are resumable and default to 8 MiB chunks, so a 200 MB attachment does not require one PHP request or one in-memory body. Increase `MAX_CHUNK_BYTES` only within the host’s `post_max_size` and web-server limits.
