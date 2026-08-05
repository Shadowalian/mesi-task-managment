# PrintHouse Management System

Multi-branch commercial printing workflow platform — orders, design, production, delivery, and billing in one monorepo.

## Tech stack

| Layer | Stack |
|-------|-------|
| API | Laravel 12, PHP 8.4, Sanctum SPA auth, Spatie RBAC, Reverb |
| Web | React 19, Vite, TypeScript, TanStack Query, shadcn/ui, Tailwind |
| Data | MySQL 8.4, Redis 7 |
| Runtime | Docker Compose (Nginx, PHP-FPM, queue worker, Mailpit) |

## Repository structure

```
.
├── apps/
│   ├── api/          # Laravel REST API (/api/v1)
│   └── web/          # React SPA (Vite dev server :5173)
├── docker/           # Nginx, PHP, MySQL configs
├── docs/             # Architecture, deployment, CI
└── docker-compose.yml
```

## Quick start (Docker Compose)

```bash
# 1. Start infrastructure + API stack
docker compose up -d

# 2. Install API dependencies (first run)
docker compose exec api composer install

# 3. Configure environment
cp apps/api/.env.example apps/api/.env
docker compose exec api php artisan key:generate

# 4. Migrate and seed demo data
docker compose exec api php artisan migrate --seed

# 5. Web app (host machine)
cd apps/web && npm install && npm run dev
```

Open:

- **API:** http://localhost:8000
- **SPA:** http://localhost:5173
- **Mailpit:** http://localhost:8025

## Demo logins

All seeded users use password **`password`**.

The **Manager** is the company admin (locations, team, settings).

| Role | Email |
|------|-------|
| Manager (admin) | `manager@printhouse.test` |
| Designer | `designer1@printhouse.test` |
| Workshop reception | `workshop@printhouse.test` |
| Branch reception (BR-01) | `reception@br01.printhouse.test` |
| Branch reception (BR-02) | `reception@br02.printhouse.test` |
| Branch reception (BR-03) | `reception@br03.printhouse.test` |

## Running tests

```bash
cd apps/api
composer install
php artisan test
# or: ./vendor/bin/phpunit
```

Tests use SQLite in-memory (`phpunit.xml`) for speed.

## Further reading

- [Architecture](docs/architecture.md)
- [RBAC matrix](docs/rbac-matrix.md)
- [Deployment](docs/deployment.md)
- [CI pipeline](docs/ci.md)
