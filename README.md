# Courier Management API

A RESTful API built with Laravel for managing courier master data as part of a technical assessment.

## Features

- Courier CRUD operations
- Pagination and sorting
- Multi-keyword search
- Filtering by courier levels
- Input normalization and validation
- Feature testing with PHPUnit
- Automated testing with GitHub Actions

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

Configure the database connection in `.env` before running migrations.

## API Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/couriers` | List couriers |
| POST | `/api/couriers` | Create a courier |
| GET | `/api/couriers/{id}` | Retrieve a courier |
| PUT/PATCH | `/api/couriers/{id}` | Update a courier |
| DELETE | `/api/couriers/{id}` | Delete a courier |

### Query Parameters

| Parameter | Description | Default |
|---|---|---|
| `search` | Search by name using multiple keywords | - |
| `sort` | `name` or `created_at` | `name` |
| `direction` | `asc` or `desc` | `asc` |
| `level` | Comma-separated courier levels (1–5) | - |
| `per_page` | Number of records per page | 15 |
| `page` | Page number | 1 |

### Example Request

```http
GET /api/couriers?search=budi+agung&level=2,3
```

### Example Payload

```json
{
    "name": "Budiono Hadi Agung",
    "email": "budi@example.com",
    "phone": "+6281234567890",
    "address": "Yogyakarta",
    "level": 2
}
```

## Architecture

The application follows Laravel's conventional architecture, keeping the
implementation simple and maintainable.

- **Controllers:** Handle HTTP requests, Eloquent queries, and responses.
- **Form Requests:** Handle input validation and normalization.
- **Models:** Handle database persistence and attribute casting.
- **Enums:** Define valid courier levels.
- **Custom Validation Rules:** Validate Indonesian mobile numbers.
- **Factories:** Generate test data.

## Testing

Run the entire test suite:

```bash
php artisan test
```

Run courier-specific feature tests:

```bash
php artisan test --filter=CourierControllerTest
```

## Continuous Integration

GitHub Actions automatically runs the test suite on pushes to the main branch and pull requests targeting the main branch using PHP 8.3 and an isolated SQLite database.