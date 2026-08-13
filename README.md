# Translation Management Service

A small API for managing translations across multiple locales — create/search/export
translation keys, tag them for context (web, mobile, desktop), and pull them into a
frontend as a flat JSON locale file (works well with `vue-i18n` and similar libraries).

Built with Laravel 13 on PHP 8.3.

## Requirements

- PHP 8.3+
- Composer
- MySQL 8+ / MariaDB (SQLite also works, see below)

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Point `.env` at your database:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=translation_management
DB_USERNAME=root
DB_PASSWORD=
```

Then run migrations and start the server:

```bash
php artisan migrate
php artisan serve
```

The API is now available at `http://127.0.0.1:8000/api`.

> The test suite runs on SQLite in-memory (configured in `phpunit.xml`), so
> `php artisan test` needs no database setup at all. Content search relies on
> a MySQL FULLTEXT index; on SQLite it falls back to a plain `LIKE` match.

### Try it out

```bash
curl -s -X POST http://127.0.0.1:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{"name":"Ada","email":"ada@example.com","password":"correct-horse-battery-staple","password_confirmation":"correct-horse-battery-staple"}'
# => {"user": {...}, "token": "1|xxxxxxxx"}

TOKEN=1|xxxxxxxx

curl -s -X POST http://127.0.0.1:8000/api/languages \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"code":"en","name":"English"}'

curl -s -X POST http://127.0.0.1:8000/api/translations \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"key":"auth.login.title","translations":{"en":"Login"},"tags":["web"]}'

curl -s http://127.0.0.1:8000/api/export/en
# => {"auth.login.title":"Login"}
```

Every endpoint needs a bearer token except `GET /api/export/{locale}`, which is
public on purpose — it's the one meant to be hit directly by a frontend app or CDN.

Full endpoint reference: [`openapi.yaml`](openapi.yaml) — or run the app and open
`http://127.0.0.1:8000/docs` for a Swagger UI.

## Setup with Docker

```bash
cp .env.example .env && php artisan key:generate --show   # copy the printed key into .env as APP_KEY=
docker compose up -d --build
```

This starts nginx (port `8080`, override with `APP_PORT`), PHP-FPM, MySQL and
Redis. Migrations run automatically on container start. See
[`docker-compose.yml`](docker-compose.yml) and [`docker/`](docker) for details.

## Seeding data

```bash
php artisan translations:seed                       # 25,000 keys x 5 languages = 125,000 rows
php artisan translations:seed --keys=50000 --languages=8 --tags=10
php artisan translations:seed --truncate             # wipe translation data first
```

Safe to run more than once — it appends new keys instead of colliding with a
previous run.

## Testing

```bash
php artisan test
```

66 tests covering the API endpoints, the seeding command, cache invalidation,
and the performance budgets (search under 200ms, export under 500ms).

## A few notes on the design

- **Repository + Service layers** — controllers depend on interfaces
  (`TranslationServiceInterface`, `TranslationRepositoryInterface`), not
  Eloquent directly. Keeps persistence swappable and easy to test/mock.
- **Languages are a table, not a config array** — new locales can be added at
  runtime via `POST /languages`, no deploy needed.
- **Keys are normalized** — `translation_keys` holds each key once,
  `translations` holds one row per `(key, language)` pair.
- **Tags are many-to-many** so a key can carry several tags at once.
- **Export is cached** with a version counter that every write bumps, so the
  cache invalidates instantly without relying on Redis-specific cache tags
  (keeps it portable across cache stores).
- **Cursor pagination** on search, so paging deep into 100k+ rows doesn't get
  slower the further in you go.
- Auth is Sanctum personal access tokens (`Authorization: Bearer <token>`),
  with rate limiting on the API generally and a tighter limit on
  register/login to slow down credential stuffing.

## Out of scope

Kept out deliberately given the size of this project:

- Soft deletes / audit trail on translations
- Bulk import/export to file formats (CSV/PO/XLIFF)
- Per-user/team scoping — any authenticated user can manage all translations
