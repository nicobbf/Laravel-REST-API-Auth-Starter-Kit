# Laravel REST API Auth Starter Kit

A Laravel 13 starter kit for building JSON APIs with user registration, Sanctum personal access tokens, email verification, and password reset flows.

## Features

- Registration and login with bearer tokens
- Logout revokes the current token; a new login revokes the user's existing tokens
- Authenticated profile endpoint
- Email verification and password reset links for a frontend application
- Form Request validation, API resources, and a shared JSON response helper
- Pest feature tests for authentication flows

## Requirements

- PHP 8.3 or newer with the extensions required by Laravel
- Composer
- MySQL 8 (or another Laravel-supported database)
- Node.js and npm only if you plan to build or run the included frontend assets
- Docker Compose instead of a local PHP/MySQL setup, if using the Docker option

## Quick start

```bash
git clone https://github.com/Wowmeww/Laravel-REST-API-Auth-Starter-Kit.git
cd Laravel-REST-API-Auth-Starter-Kit
composer install
cp .env.example .env
php artisan key:generate
```

Create the database named `laravel_backend_starter_kit`, then set `DB_*` values in `.env` to match your database. The example config uses MySQL on `127.0.0.1:3306` with username `root` and password `secret`.

Run migrations and start the development server:

```bash
php artisan migrate
php artisan serve
```

The API base URL is `http://localhost:8000/api`. Mail uses Laravel's `log` driver by default, so reset and verification messages are written to `storage/logs/laravel.log`. Set `FRONTEND_URL` to the origin of your frontend; links are generated for its `/reset-password` route and signed verification URL.

## Docker

The Compose setup exposes the API on port `8001`. MySQL listens on port `3306` inside the Compose network and is not published to the host:

```bash
cp .env.example .env
```

For Docker, set the database values in `.env` to:

```dotenv
DB_HOST=mysql
DB_DATABASE=laravel_backend_starter_kit
DB_USERNAME=root
DB_PASSWORD=secret
```

Then build and start the services, generate the app key, and migrate:

```bash
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

The API is available at `http://localhost:8001/api`. Stop the services with `docker compose down`. To also delete the database volume, run `docker compose down -v`.

## Authentication endpoints

All routes are prefixed with `/api/auth`.

| Method | Endpoint | Access | Purpose |
| --- | --- | --- | --- |
| `POST` | `/register` | Public | Create a user and issue a token |
| `POST` | `/login` | Public | Authenticate and issue a token |
| `POST` | `/logout` | Bearer token | Revoke the current token |
| `GET` | `/me` | Bearer token | Return the authenticated user |
| `POST` | `/forgot-password` | Public | Send a password reset link |
| `POST` | `/reset-password` | Public | Reset a password using its token |
| `GET` | `/email/verify/{id}/{hash}` | Signed URL | Verify an email address |
| `POST` | `/email/verification-notification` | Bearer token | Resend verification email |

Protected endpoints require `Authorization: Bearer <token>`.

### Example: register

```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d '{"name":"Jane Doe","email":"jane@example.com","password":"password","password_confirmation":"password"}'
```

Use the returned `data.token` as the bearer token for protected endpoints. Request validation and response fields are defined by the Form Requests, API Resource, and `ApiResponse` helper in `app/`.

## Configuration

- `FRONTEND_URL`: frontend origin used to generate password reset and email verification links.
- `TOKEN_EXPIRATION`: Sanctum token lifetime in minutes; defaults to `60`.
- `MAIL_*`: mail transport settings. The default `log` mailer is useful for local development.
- `DB_*`: database connection settings. In Docker, `DB_HOST` must be `mysql`.

## Tests

Run the Pest suite with:

```bash
php artisan test
```

## License

`composer.json` declares the MIT license. The repository does not currently include a `LICENSE` file.
