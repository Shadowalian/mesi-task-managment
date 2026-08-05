# CI pipeline

Reference workflow for GitHub Actions, GitLab CI, or local pre-merge checks.

## Pipeline stages

1. **Compose up** — start MySQL + Redis (and optionally full stack)
2. **Install** — Composer + npm dependencies
3. **Migrate** — fresh schema against CI database
4. **Test** — PHPUnit (API) + Vitest (web)
5. **Build** — `npm run build` for the SPA

## Local CI dry-run

```bash
# Infrastructure
docker compose up -d mysql redis

# API
cd apps/api
cp .env.example .env
# For CI/host testing against compose MySQL:
# DB_HOST=127.0.0.1 DB_DATABASE=printhouse DB_USERNAME=printhouse DB_PASSWORD=secret
composer install
php artisan key:generate
php artisan migrate --force
php artisan test

# Web
cd ../web
npm ci
npm run test -- --run
npm run build
```

## GitHub Actions example

```yaml
name: CI

on:
  push:
    branches: [main]
  pull_request:

jobs:
  test:
    runs-on: ubuntu-latest

    services:
      mysql:
        image: mysql:8.4
        env:
          MYSQL_ROOT_PASSWORD: secret
          MYSQL_DATABASE: printhouse
        ports: ['3306:3306']
        options: >-
          --health-cmd="mysqladmin ping -h localhost -usecret -psecret"
          --health-interval=5s
          --health-retries=10
      redis:
        image: redis:7-alpine
        ports: ['6379:6379']

    steps:
      - uses: actions/checkout@v4

      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.4'
          extensions: mbstring, pdo_mysql, redis

      - name: API tests
        working-directory: apps/api
        env:
          DB_CONNECTION: sqlite
          DB_DATABASE: ':memory:'
        run: |
          composer install --prefer-dist --no-progress
          cp .env.example .env
          php artisan key:generate
          php artisan test

      - uses: actions/setup-node@v4
        with:
          node-version: '20'
          cache: npm
          cache-dependency-path: apps/web/package-lock.json

      - name: Web test + build
        working-directory: apps/web
        run: |
          npm ci
          npm run test -- --run
          npm run build
```

## Notes

- PHPUnit uses SQLite `:memory:` from `phpunit.xml` — no MySQL required for unit/feature tests.
- Feature tests that need MySQL-specific behavior should document that requirement explicitly.
- Full integration tests can use `docker compose up -d` before the test job.
- Fail the pipeline on any non-zero exit from `php artisan test` or `npm run build`.
