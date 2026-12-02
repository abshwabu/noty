# Shared-hosting deployment (primary)

This is the recommended deployment for a normal PHP shared host. It does not require SSH, Redis, workers, WebSockets, or a long-running process. The relay uses SQLite by default and stores encrypted file content only temporarily.

## Hosting checklist

- PHP 8.2 or newer.
- PHP extensions: `sodium`, `pdo_sqlite` (or `pdo_mysql` when using MySQL), `mbstring`, `fileinfo`, and `intl` (required by the `/admin` Filament panel).
- HTTPS for the entire application, including `/api/v1`.
- A writable `server/storage/` directory.
- A writable `server/database/` directory and SQLite file.
- A cron facility for `schedule:run`.
- PHP request limits large enough for the chosen chunk size. The default is 8 MiB.
- Document root pointed at `server/public/`.

## Upload and document root

Build dependencies locally, then upload the application with production dependencies:

```sh
cd server
composer install --no-dev -o
```

Point the domain or subdomain document root to `server/public/`. Do not expose `.env`, `storage/`, `database/`, or `vendor/` directly.

If the host cannot change the document root, use a small protected `index.php` shim that requires `server/public/index.php`, and copy the `server/public/.htaccess` fallback. A document-root change is safer and preferred.

## Environment

Copy `.env.example` to `.env`, generate an application key using the host’s one-time command runner, and set production values:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://sync.example.com

DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/server/database/database.sqlite
QUEUE_CONNECTION=sync
CACHE_STORE=file
SESSION_DRIVER=file

REGISTRATION=open
BLOB_TTL_DAYS=14
INACTIVE_DEVICE_DAYS=30
DEFAULT_QUOTA_MB=500
MAX_CHUNK_BYTES=8388608
ADMIN_IP_ALLOWLIST=
```

Create the database file if necessary, ensure the PHP user can write both the file and its containing directory, then run migrations once:

```sh
php artisan key:generate
php artisan migrate --force
```

If SSH is unavailable, use the host’s protected “run PHP command” feature or import the migration SQL through the database panel. Never expose an artisan runner publicly.

MySQL is supported by changing `DB_CONNECTION` and the normal `DB_*` values. SQLite remains the simplest shared-hosting option. The application enables foreign keys, a 5-second busy timeout, and WAL mode for SQLite; keep transactions short and avoid concurrent manual maintenance.

The `/admin` panel additionally requires the `intl` extension. Create the first administrator only from a protected command runner:

```sh
php artisan sync:create-admin admin@example.com
php artisan filament:assets
php artisan filament:optimize
```

Run the asset commands locally before upload when shell access is unavailable, and commit/upload the generated `server/public/css/filament` and `server/public/js/filament` directories. The create-admin command prints a TOTP secret and recovery codes. Store them securely; ordinary sync registrations never create administrators. Set `ADMIN_IP_ALLOWLIST` to a comma-separated list of trusted addresses when the panel should be restricted by source IP.

## Cron and maintenance

Install the only required cron entry:

```cron
* * * * * php /absolute/path/to/server/artisan schedule:run >/dev/null 2>&1
```

The scheduler runs blob purging every ten minutes and daily history/change pruning, database optimization, and backup maintenance. Backups are written under `storage/backups`; keep the directory outside the public document root and copy backups to a separate location.

Useful protected commands:

```sh
php artisan sync:create-invite
php artisan sync:users
php artisan sync:set-quota USER_OR_ID 500
php artisan sync:revoke-device DEVICE_ID
php artisan sync:purge
php artisan sync:backup
php artisan sync:restore /absolute/path/to/backup.sqlite
```

Before restore, put the service in maintenance mode if available, preserve the current database, restore only a trusted backup, and verify the health endpoint afterward.

## Verify the deployment

1. Visit `https://sync.example.com/api/v1/health` and confirm a JSON success response.
2. Open Noty, choose Settings > Sync, enter the server URL, and select **Test server**.
3. Confirm the app reports a clear server/configuration error if HTTPS, the URL, or the API is incorrect.
4. Register or sign in, create a vault, and test a small file before uploading large attachments.
5. Confirm `storage/app/tenants/` and `storage/backups/` are not web-accessible.

## Large uploads

Uploads are resumable and chunked. A 200 MB attachment is split into requests rather than sent as one PHP request. Keep `MAX_CHUNK_BYTES` below the host’s `post_max_size`, proxy limit, and timeout limits. The client automatically shrinks chunks after a 413 response or timeout and resumes from the last completed chunk.

## Privacy summary

See [PRIVACY.md](PRIVACY.md) for the complete storage model. In E2EE mode, filenames are opaque path IDs and file bodies are ciphertext. The relay permanently retains account/device records, vault metadata, file metadata, change cursors, and sync history; ciphertext blobs remain only until all active devices acknowledge them or their TTL expires.

## Public website and releases

Build the public CSS locally before uploading (Node is not needed on the host):

    cd server
    npm install
    npm run build

Upload public/build and public/images. In /admin, publish releases from Releases with a platform, semantic version, changelog, checksum, and either an uploaded file or HTTPS external URL. Use external_url for large APKs when upload_max_filesize or post_max_size is too small.

Check PHP upload limits and any proxy request limit. If symlinks are supported, run php artisan storage:link. If they are blocked, the download controller streams release files directly without exposing the storage directory. Keep uploaded files under the releases/ storage directory.
