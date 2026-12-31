# Court Booking API

A Laravel 12 JSON API for browsing court availability, booking a slot and managing personal booking history. Anyone can browse slots. Customers use a Sanctum Bearer token to create, view and cancel bookings.

[Setup](#setup) · [Demo accounts](#demo-accounts) · [Endpoints](#endpoints) · [Request examples](#request-examples) · [Design decisions](#design-decisions) · [Testing](#testing)

## Setup

### Requirements

- PHP 8.2 or later with PDO MySQL and the extensions required by Composer
- Composer 2 with development dependencies enabled for factories and tests
- MariaDB with InnoDB or MySQL 8.0.16+ with enforced check constraints

The verified environment used PHP 8.2.12, Laravel 12.78.0 and MariaDB 10.4.32 through Laravel’s `mysql` driver. MySQL 8 is a compatibility target and has not been independently verified. The migrations use stored generated columns and `ALTER TABLE ... ADD CONSTRAINT` syntax that requires changes for SQLite. No frontend build is required.

### 1. Install dependencies

Clone the repository or extract the archive. Open a terminal in the directory containing `artisan` and `composer.json`.

```sh
composer install
composer check-platform-reqs
```

For a new installation, create `.env` from the template. Choose the command for your shell.

| Shell | Command |
| --- | --- |
| Windows Command Prompt | `if not exist .env copy .env.example .env` |
| PowerShell | `if (!(Test-Path .env)) { Copy-Item .env.example .env }` |
| macOS or Linux | `cp -n .env.example .env` |

Generate the application key once for the new environment.

```sh
php artisan key:generate
```

### 2. Configure the database

Start the database server. Run this SQL in a MySQL client or phpMyAdmin.

```sql
CREATE DATABASE court_booking_api
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Edit `.env` and keep the generated `APP_KEY`. Replace the credentials below with a local account that can create and alter tables. Leave `DB_URL` unset when using these fields.

```dotenv
APP_ENV=local
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=court_booking_api
DB_USERNAME=your_local_user
DB_PASSWORD=your_local_password
DB_TIMEZONE=+00:00
```

### 3. Migrate, seed and start the API

Run these commands against the empty development database.

```sh
php artisan config:clear
php artisan migrate --seed
php artisan route:list --path=api
php artisan serve
```

Open [the available slots endpoint](http://127.0.0.1:8000/api/slots) or run this command in a second terminal.

```sh
curl -H "Accept: application/json" "http://127.0.0.1:8000/api/slots"
```

**Expected result** — On a freshly seeded database, `meta.total` is **52**. The first page contains 15 slots. If you already ran migrations on an empty database, run `php artisan db:seed` once. Repeating the demo seed can violate unique constraints.

## Demo accounts

Use these credentials only for local evaluation. The [database seeder](database/seeders/DatabaseSeeder.php) creates both accounts.

| Customer | Email | Password |
| --- | --- | --- |
| Customer One | `customer1@example.com` | `Demo1234` |
| Customer Two | `customer2@example.com` | `Demo1234` |

Courts A, B and C each have three one-hour slots per day at 09:00, 10:00 and 11:00 UTC for six days starting tomorrow. Of the 54 slots, two have confirmed bookings. The third seeded booking is cancelled, so its slot remains available.

## Endpoints

Use `http://127.0.0.1:8000` as the origin for the paths below.

| Method | Path | Access | Success |
| --- | --- | --- | --- |
| POST | `/api/register` | Public | 201 · Customer and token |
| POST | `/api/login` | Public | 200 · Customer and token |
| GET | `/api/slots` | Public | 200 · Available future slots |
| POST | `/api/bookings` | Bearer token | 201 · Confirmed booking |
| GET | `/api/bookings` | Bearer token | 200 · My booking history |
| POST | `/api/bookings/{bookingId}/cancel` | Bearer token | 200 · Cancelled booking |

Send `Accept: application/json` on every request and `Content-Type: application/json` for JSON bodies. Registration and login each issue a token in `data.token`. Include it on all three booking endpoints.

```http
Authorization: Bearer <token>
```

Keep tokens private. The API determines ownership from the authenticated account. Sending `userId` cannot change the owner. Registration and login use Laravel’s `throttle:10,1` middleware and can share a limit of 10 requests per minute for an unauthenticated client.

### List parameters

| Parameter | Endpoints | Rules |
| --- | --- | --- |
| `page` | Both lists | Integer ≥ 1, default 1 |
| `perPage` | Both lists | Integer from 1 to 100, default 15 |
| `courtId` | Slots | Existing court ID |
| `date` | Slots | UTC start date in `YYYY-MM-DD` format |

All parameters are optional. Combine `courtId` and `date` to narrow results. Slots sort by start time, then ID. Booking history includes both statuses, newest booking ID first.

## Request examples

The examples follow a new customer. To try a demo account instead, skip registration and use its credentials at login. Replace the illustrative dates and IDs with values returned by your server.

### 1. Register

`POST /api/register` accepts a name and unique email of up to 255 characters each. The password must contain at least eight characters and match `passwordConfirmation`.

```json
{
  "name": "Test Customer",
  "email": "test@example.com",
  "password": "TestPassword123!",
  "passwordConfirmation": "TestPassword123!"
}
```

**201 Created**

```json
{
  "message": "Customer registered successfully",
  "data": {
    "user": {
      "id": 3,
      "name": "Test Customer",
      "email": "test@example.com"
    },
    "token": "<registration-token>",
    "tokenType": "Bearer"
  }
}
```

### 2. Sign in

`POST /api/login`

```json
{
  "email": "test@example.com",
  "password": "TestPassword123!"
}
```

**200 OK**

```json
{
  "message": "Customer logged in successfully",
  "data": {
    "user": {
      "id": 3,
      "name": "Test Customer",
      "email": "test@example.com"
    },
    "token": "<login-token>",
    "tokenType": "Bearer"
  }
}
```

### 3. Find an available slot

Start with `GET /api/slots` to find a seeded date. To try cancellation later, choose a slot starting **more than two hours** from now.

`GET /api/slots?courtId=2&date=2030-01-06&page=1&perPage=1`

**200 OK**

```json
{
  "data": [
    {
      "id": 19,
      "courtId": 2,
      "courtName": "Court B",
      "startTime": "2030-01-06T09:00:00+00:00",
      "endTime": "2030-01-06T10:00:00+00:00"
    }
  ],
  "meta": {
    "currentPage": 1,
    "perPage": 1,
    "lastPage": 3,
    "total": 3
  }
}
```

### 4. Book the slot

`POST /api/bookings` requires a Bearer token and a positive integer `slotId`.

```json
{
  "slotId": 19
}
```

**201 Created**

```json
{
  "message": "Booking created successfully",
  "data": {
    "id": 4,
    "slotId": 19,
    "courtId": 2,
    "courtName": "Court B",
    "startTime": "2030-01-06T09:00:00+00:00",
    "endTime": "2030-01-06T10:00:00+00:00",
    "status": "confirmed",
    "cancelledAt": null
  }
}
```

Save the returned booking ID (`4`). The slot ID (`19`) will disappear from availability while the booking is confirmed.

### 5. View personal booking history

`GET /api/bookings?page=1&perPage=10` with the same Bearer token.

**200 OK**

```json
{
  "data": [
    {
      "id": 4,
      "slotId": 19,
      "courtId": 2,
      "courtName": "Court B",
      "startTime": "2030-01-06T09:00:00+00:00",
      "endTime": "2030-01-06T10:00:00+00:00",
      "status": "confirmed",
      "cancelledAt": null
    }
  ],
  "meta": {
    "currentPage": 1,
    "perPage": 10,
    "lastPage": 1,
    "total": 1
  }
}
```

### 6. Cancel the booking

`POST /api/bookings/4/cancel` uses the **booking ID**. Send the Bearer token and no request body.

**200 OK**

```json
{
  "message": "Booking cancelled successfully",
  "data": {
    "id": 4,
    "slotId": 19,
    "courtId": 2,
    "courtName": "Court B",
    "startTime": "2030-01-06T09:00:00+00:00",
    "endTime": "2030-01-06T10:00:00+00:00",
    "status": "cancelled",
    "cancelledAt": "2030-01-05T12:00:00+00:00"
  }
}
```

Repeat the cancellation to verify that `cancelledAt` stays unchanged. Check availability again, then sign in as a different customer to book the released slot.

### Error responses

| Status | Meaning |
| --- | --- |
| 401 | Invalid credentials or missing or invalid token |
| 404 | Missing resource or booking owned by another customer |
| 409 | Slot already started, occupied or previously booked by this customer, or cancellation deadline missed |
| 422 | Invalid request fields, including a duplicate registration email |
| 429 | Rate limit reached. Check the `Retry-After` header. |
| 500 | Unexpected server error. Internal details are hidden. |

**422** — Missing `slotId`

```json
{
  "message": "The slot id field is required.",
  "errors": {
    "slotId": [
      "The slot id field is required."
    ]
  }
}
```

**404** — Unknown booking or another customer’s booking

```json
{
  "message": "Resource not found."
}
```

**409** — Another customer has confirmed the slot

```json
{
  "message": "This slot is already booked."
}
```

## Design decisions

### Ownership and data model

Laravel’s `User` model represents a customer. Sanctum issues personal access tokens without requiring a separate customer table. [Routes](routes/api.php) protect all booking operations with `auth:sanctum`. Form Requests validate input, [services](app/Services) enforce business rules and [API Resources](app/Http/Resources) serialize camelCase fields.

```mermaid
erDiagram
    USERS ||--o{ BOOKINGS : owns
    COURTS ||--o{ SLOTS : offers
    SLOTS ||--o{ BOOKINGS : records
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : holds
```

The API assumes a fixed inventory of courts and slots. Each slot must end after it starts. A court cannot have two slots with the same start time. Overlapping intervals with different start times are possible at the schema level. The seeder creates non-overlapping slots.

### Concurrent bookings

1. [BookingService](app/Services/BookingService.php) opens a transaction and locks the slot with `SELECT ... FOR UPDATE`. The slot provides a shared row to lock even before the first booking exists.
2. Under the lock, the service checks the start time, the customer’s booking history for that slot and any existing confirmation.
3. The first successful request inserts a confirmed booking and commits. A competing request then sees the confirmation and returns HTTP 409. Both creation and cancellation allow up to three transaction attempts for retryable concurrency errors.

The [bookings migration](database/migrations/2026_12_30_125809_create_bookings_table.php) adds a unique index on the stored generated column `confirmed_slot_id`.

```sql
CASE WHEN status = 'confirmed' THEN slot_id ELSE NULL END
```

The unique index prevents two confirmed bookings for the same slot, even if a write bypasses the service. Cancelled rows can share `NULL`. The service separately checks the customer’s complete booking history under the slot lock.

### Cancellation and rebooking

Cancellation first looks up the booking through the authenticated customer’s relationship. Unknown and foreign booking IDs both return the same 404 response. The transaction locks the slot before locking and rechecking the booking, matching the lock order used during creation.

| Booking state | Result |
| --- | --- |
| Confirmed, 2 hours and 1 second remaining | 200 · Cancelled |
| Confirmed, exactly 2 hours remaining | 409 · Unchanged |
| Confirmed, less than 2 hours remaining or already started | 409 · Unchanged |
| Already cancelled, including a retry after the cutoff | 200 · Original cancellation timestamp preserved |

Cancellation updates `status` and `cancelled_at` together. A database check requires a cancellation timestamp only for cancelled records.

**Rebooking policy** — Each customer can book a given slot only once, including cancelled bookings. Cancellation releases the slot for other customers. Public availability therefore includes slots that a previous customer can no longer book.

### UTC and query performance

Laravel and the database connection use UTC. API timestamps use ISO 8601 with the `+00:00` offset. The date filter selects start times from midnight inclusive to the next midnight exclusive. This keeps the indexed column free of date functions and excludes slots that have already started.

| Index | Purpose |
| --- | --- |
| `users_email_unique` | Unique email and login lookup |
| `slots_start_time_id_index` | Future slot filtering and stable ordering |
| `slots_court_start_unique` | Court and date filtering, unique start per court |
| `bookings_slot_status_index` | Confirmed booking lookup |
| `bookings_user_id_index` | Customer history ordered by booking ID |
| `bookings_confirmed_slot_unique` | One confirmed booking per slot |

Booking history eager-loads `slot.court`. The [history test](tests/Feature/BookingHistoryTest.php) verifies four queries for 50 bookings with authentication already supplied. These fetch the count, bookings, slots and courts.

## Testing

**Use a dedicated disposable database.** Laravel’s `RefreshDatabase` can drop and rebuild every table in the selected schema. The [test base class](tests/ApiTestCase.php) checks the environment, configuration cache, driver, host and active database before allowing a refresh.

### 1. Prepare the test environment

Create the following local database and grant the test account permission to rebuild its tables.

```sql
CREATE DATABASE court_booking_api_test
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Create `.env.testing` from `.env.testing.example` if it does not already exist.

| Shell | Command |
| --- | --- |
| Windows Command Prompt | `if not exist .env.testing copy .env.testing.example .env.testing` |
| PowerShell | `if (!(Test-Path .env.testing)) { Copy-Item .env.testing.example .env.testing }` |
| macOS or Linux | `cp -n .env.testing.example .env.testing` |

Set the following values in `.env.testing`. Replace the credentials and adjust the port if needed. Keep the host and database name exactly as shown. Leave `DB_URL` unset.

```dotenv
APP_ENV=testing
APP_DEBUG=false
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=court_booking_api_test
DB_USERNAME=your_test_user
DB_PASSWORD=your_test_password
DB_TIMEZONE=+00:00
CACHE_STORE=array
SESSION_DRIVER=array
QUEUE_CONNECTION=sync
```

Clear cached configuration. Generate a separate application key once for the new testing file. Keep both `.env` and `.env.testing` out of version control.

```sh
php artisan config:clear
php artisan key:generate --env=testing
php artisan tinker --env=testing
```

In Tinker, run `app()->environment()` and `DB::connection()->getDatabaseName()`. Continue only if the results are `testing` and `court_booking_api_test` respectively. Type `exit` to leave Tinker.

### 2. Run the suite

```sh
php artisan test
```

To run selected tests independently, use either command below.

```sh
php artisan test --filter=AvailableSlotsTest
php artisan test tests/Feature/BookingTest.php
```

The feature tests create their own fixtures and freeze time for exact cutoff checks. No manual seeding is needed. Coverage includes token authentication, UTC filtering, ownership, pagination, query counts, database uniqueness and cancellation retries.

The verified PHPUnit 11.5.58 run passed **41 tests with 118 assertions**, including 39 API tests and two Laravel example tests.

### 3. Verify simultaneous requests separately

Use a separate disposable database with committed demo data. Run two independent PHP servers against that same database. Sign in as two different customers and send simultaneous `POST /api/bookings` requests for the same available slot, one to each server.

Each round should return one **201** and one **409**. Check the target slot in SQL, replacing `19` with the tested slot ID. The result should be exactly one.

```sql
SELECT COUNT(*) AS confirmed_count
FROM bookings
WHERE slot_id = 19 AND status = 'confirmed';
```

Five independent rounds on MariaDB 10.4.32 each produced one successful request, one conflict and one confirmed row. This HTTP check complements the PHPUnit test that attempts a second confirmation directly through the database.
