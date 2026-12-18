# Laravel API Starter

A baseline Laravel REST API that I use as a checkpoint when starting new projects.
It is intentionally small: one resource, full CRUD, validation, filtering, pagination and
feature tests, so the patterns can be copied into the next project.

The sample resource is **Courier** (a delivery courier with a level from 1 to 5).
It is only an example. To reuse this starter, replace the Courier model, migration,
resource, controller, seeder and tests with your own domain.

## What is inside

- Model, migration and seeder for `couriers`
- CRUD API controller (`index`, `store`, `show`, `update`, `destroy`)
- API Resource (`CourierResource`) to control the JSON shape
- Input validation on store and update (including unique rules)
- Index with pagination, sorting, search and level filter
- Consistent JSON errors for 404 and 405 (`bootstrap/app.php`)
- Feature tests for every endpoint

## Requirements

- PHP (version required by `composer.json`)
- Composer
- SQLite (default) or any database supported by Laravel

## Installation

```bash
git clone https://github.com/fhaarn/laravel-api-starter.git
cd laravel-api-starter

composer install
cp .env.example .env
php artisan key:generate
```

If you use SQLite, make sure the database file exists:

```bash
touch database/database.sqlite
```

## Database

Run the migration to create the `couriers` table:

```bash
php artisan migrate
```

Optionally fill it with 10 sample couriers:

```bash
php artisan db:seed --class=CourierSeeder
```

To wipe everything and start over (local database only, it drops all tables):

```bash
php artisan migrate:fresh --seeder=CourierSeeder
```

### `couriers` table

| Column | Type | Notes |
|---|---|---|
| id | bigint | primary key |
| name | string | required |
| email | string | required, unique |
| phone | string | required, unique, max 20 characters |
| level | integer | required, 1 to 5 |
| created_at / updated_at | timestamp | set automatically |

## Run the server

```bash
php artisan serve
```

The API is then available at `http://127.0.0.1:8000/api`.

## Endpoints

| Method | URL | Description |
|---|---|---|
| GET | `/api/couriers` | List couriers (paginated) |
| POST | `/api/couriers` | Create a courier |
| GET | `/api/couriers/{id}` | Show one courier |
| PATCH | `/api/couriers/{id}` | Update a courier |
| DELETE | `/api/couriers/{id}` | Delete a courier |

> `PATCH /api/couriers/{id}` requires all fields (`name`, `email`, `phone`, `level`).

Send `Accept: application/json` with every request.

### Query parameters for `GET /api/couriers`

| Param | Example | Description |
|---|---|---|
| `page` | `?page=2` | Page number (default 1) |
| `per_page` | `?per_page=20` | Items per page (default 10, minimum 1, maximum 100) |
| `sort` | `?sort=-created_at` | Allowed: `name` (default) and `created_at`. Prefix with `-` for descending. Any other value falls back to `name` ascending |
| `search` | `?search=budi+agung` | Every word must appear somewhere in the name, so it matches "Budiono Hadi Agung" but not "Budi Santoso" |
| `level` | `?level=2,3` | Only couriers with one of these levels |

Parameters can be combined: `/api/couriers?search=budi&level=2,3&sort=-created_at&per_page=5`

### Example response (`GET /api/couriers`)

```json
{
    "meta": {
        "current_page": 1,
        "last_page": 1,
        "per_page": 10,
        "total": 1
    },
    "data": [
        {
            "id": 1,
            "name": "Budi Agung",
            "email": "budi@example.com",
            "phone": "08123456789",
            "level": 2,
            "created_at": "2026-12-06T06:50:05.000000Z",
            "updated_at": "2026-12-16T06:50:05.000000Z"
        }
    ]
}
```

### Status codes

| Code | When |
|---|---|
| 200 | OK |
| 201 | Courier created |
| 404 | Courier not found (`{"message": "Resource not found"}`) |
| 405 | Wrong HTTP method for the URL |
| 422 | Validation failed (the response lists the errors per field) |

## Tests

```bash
php artisan test
```

Or only the courier tests:

```bash
php artisan test tests/Feature/CourierTest.php
```

Tests use `RefreshDatabase`, so every test starts with an empty database and never touches
your local data. Each test creates the couriers it needs and does not depend on the seeder.

What is covered:

- **Index**: default sort by name, sort by `created_at` (ascending and descending), invalid sort falls
  back to name, pagination, `per_page` cap, level filter, search, search and level combined
- **Show**: returns all fields, 404 for a missing courier
- **Store**: saves to the database, required fields, invalid email, level outside 1 to 5,
  duplicate email, duplicate phone
- **Update**: saves new values, can keep its own email and phone, rejects another courier's
  email and phone, validation, 404 for a missing courier
- **Destroy**: removes the row from the database, 404 for a missing courier and other rows
  stay untouched

## Using this as a starter

1. Copy or fork this repository.
2. Replace the Courier files with your own resource:
   `app/Models`, `database/migrations`, `database/seeders`, `app/Http/Resources`,
   `app/Http/Controllers/Api` and `tests/Feature`.
3. Keep the parts that are not specific to couriers: the JSON error handlers in
   `bootstrap/app.php`, and the sort, search, filter and pagination pattern in `index`.