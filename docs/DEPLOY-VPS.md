# VPS deployment (Docker Compose + Caddy)

Use this option when you control a VPS and want managed HTTPS, isolated services, and scheduled backups. The Laravel relay works with `QUEUE_CONNECTION=sync`, file cache, and SQLite; no worker or Redis is required for core sync.

## Hosting checklist

- PHP 8.2+ in the application image.
- PHP extensions: `sodium`, `pdo_sqlite` (or `pdo_mysql`), `mbstring`, `fileinfo`, and `intl`.
- Docker Engine and Docker Compose v2.
- Persistent volumes for `server/database/` and `server/storage/`.
- DNS A/AAAA records pointing the sync hostname at the VPS.
- HTTPS termination through Caddy.
- A scheduled `schedule:run` invocation.
- Off-host encrypted backups with a tested restore procedure.

## Example Compose layout

The `server/` directory is the Laravel application. A production image should include Composer production dependencies, PHP-FPM, the public document root, and the required extensions:

```yaml
services:
  app:
    build: ./server
    environment:
      APP_ENV: production
      APP_DEBUG: "false"
      APP_URL: https://sync.example.com
      DB_CONNECTION: sqlite
      DB_DATABASE: /var/www/html/database/database.sqlite
      QUEUE_CONNECTION: sync
      CACHE_STORE: file
      SESSION_DRIVER: file
      REGISTRATION: invite
      BLOB_TTL_DAYS: 14
      INACTIVE_DEVICE_DAYS: 30
      DEFAULT_QUOTA_MB: 500
      MAX_CHUNK_BYTES: 8388608
    volumes:
      - noty_database:/var/www/html/database
      - noty_storage:/var/www/html/storage

  caddy:
    image: caddy:2-alpine
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./Caddyfile:/etc/caddy/Caddyfile:ro
      - noty_caddy_data:/data
      - noty_caddy_config:/config
    depends_on:
      - app

volumes:
  noty_database:
  noty_storage:
  noty_caddy_data:
  noty_caddy_config:
```

Run migrations once before accepting traffic:

```sh
docker compose run --rm app php artisan migrate --force
docker compose up -d
```

Build and publish Filament assets during image preparation, not at runtime on shared infrastructure:

```sh
docker compose run --rm app php artisan filament:assets
docker compose run --rm app php artisan filament:optimize
```

Commit or include the generated `server/public/css/filament` and `server/public/js/filament` assets in the image.

## Caddy

For a PHP-FPM image exposing port 9000, a basic Caddyfile is:

```caddyfile
sync.example.com {
    root * /var/www/html/public
    encode zstd gzip
    php_fastcgi app:9000
    file_server
}
```

Caddy obtains and renews certificates automatically once DNS and firewall rules are correct. Restrict the firewall to SSH, HTTP, and HTTPS, and never publish the database or PHP-FPM port.

## Scheduler and backups

Core sync does not need a worker. Run the scheduler from host cron:

```cron
* * * * * cd /absolute/path/to/noty && docker compose exec -T app php artisan schedule:run >/dev/null 2>&1
```

Scheduled commands purge eligible/expired blobs, prune old sync history and change-log rows, optimize the database, and create rolling backups. Also copy backups off-host:

```sh
docker compose exec -T app php artisan sync:backup
rsync -a --ignore-existing server/storage/backups/ backup-host:/srv/noty-backups/
```

Keep at least seven recent local backups and a longer encrypted off-host retention set. Test `sync:restore` on a disposable instance quarterly.

## Optional Reverb

Reverb/WebSockets are optional and not required by the client or relay. If real-time notifications are added later, run Reverb as a separate service, proxy its WebSocket path through Caddy, and keep the sync API functional when Reverb is stopped. Manual sync and the scheduled manifest check remain the compatibility path for ordinary clients.

## Verify

```sh
curl --fail https://sync.example.com/api/v1/health
docker compose exec -T app php artisan about
docker compose exec -T app php artisan sync:backup
```

Then use Settings > Sync > **Test server** in Noty and perform a two-device smoke test. Confirm persistent volumes survive container recreation and that blob files disappear after acknowledgement or TTL expiry.

For the data and privacy model, see [PRIVACY.md](PRIVACY.md).
