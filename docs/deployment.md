# Deployment — Ubuntu production

Production stack: **Nginx** → **PHP-FPM 8.4** → **Laravel API**, **MySQL 8.4**, **Redis**, **Supervisor** (queue + Reverb), **SSL** via Let's Encrypt.

## Server requirements

- Ubuntu 22.04+ LTS
- PHP 8.4 with extensions: `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `intl`, `gd`, `redis`, `bcmath`
- MySQL 8.4, Redis 7, Nginx, Supervisor, Composer 2
- Node.js 20+ (build SPA assets on deploy host or CI)

## Layout

```
/var/www/printhouse/
├── apps/api/          # Laravel (document root via public/)
├── apps/web/dist/     # Built SPA static files (optional separate vhost)
└── storage/           # Ensure api/storage and bootstrap/cache are writable
```

## Environment variables

Copy `apps/api/.env.example` to `apps/api/.env` and set:

| Variable | Production example |
|----------|-------------------|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://api.yourdomain.com` |
| `DB_*` | MySQL host, database, user, password |
| `REDIS_HOST` | `127.0.0.1` |
| `CACHE_STORE` | `redis` |
| `QUEUE_CONNECTION` | `redis` |
| `SESSION_DRIVER` | `redis` |
| `SANCTUM_STATEFUL_DOMAINS` | `yourdomain.com,app.yourdomain.com` |
| `SESSION_DOMAIN` | `.yourdomain.com` |
| `FRONTEND_URL` | `https://app.yourdomain.com` |
| `BROADCAST_CONNECTION` | `reverb` |
| `REVERB_*` | App id/key/secret, host, port, scheme |

### S3 file storage switch

For attachments and exports in production, set:

```env
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=...
AWS_SECRET_ACCESS_KEY=...
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=printhouse-prod
```

Local/dev uses `FILESYSTEM_DISK=local`.

## Nginx (API)

```nginx
server {
    listen 443 ssl http2;
    server_name api.yourdomain.com;
    root /var/www/printhouse/apps/api/public;

    ssl_certificate     /etc/letsencrypt/live/api.yourdomain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/api.yourdomain.com/privkey.pem;

    index index.php;
    client_max_body_size 64M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

Serve the React SPA from a separate `server` block or CDN pointing at `apps/web/dist`.

## Deploy steps

```bash
cd /var/www/printhouse/apps/api
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link
```

Build frontend:

```bash
cd /var/www/printhouse/apps/web
npm ci && npm run build
```

## Supervisor

`/etc/supervisor/conf.d/printhouse.conf`:

```ini
[program:printhouse-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/printhouse/apps/api/artisan queue:work redis --sleep=1 --tries=3 --max-time=3600
autostart=true
autorestart=true
numprocs=2
user=www-data

[program:printhouse-reverb]
command=php /var/www/printhouse/apps/api/artisan reverb:start --host=127.0.0.1 --port=8080
autostart=true
autorestart=true
user=www-data
```

```bash
sudo supervisorctl reread && sudo supervisorctl update
sudo supervisorctl start printhouse-queue:* printhouse-reverb
```

## SSL

Use Certbot with the Nginx plugin:

```bash
sudo certbot --nginx -d api.yourdomain.com -d app.yourdomain.com
```

## Backup & restore

Artisan stubs (extend for cron automation):

```bash
# MySQL dump (requires mysqldump on PATH)
php artisan db:backup --path=/var/backups/printhouse-$(date +%F).sql

# Restore — interactive confirmation, destructive
php artisan db:restore /var/backups/printhouse-2026-08-04.sql
```

Schedule nightly backups via cron:

```cron
0 2 * * * www-data cd /var/www/printhouse/apps/api && php artisan db:backup --path=/var/backups/printhouse-$(date +\%F).sql
```

SQLite dev copies are supported when `DB_CONNECTION=sqlite` and a file path is configured.

## Health check

- HTTP: `GET /up` (Laravel health route)
- Queue: `supervisorctl status printhouse-queue:*`
- Reverb: confirm WebSocket port responds from the SPA
