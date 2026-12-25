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

Create a MySQL database named `laravel_backend_starter_kit`, then set `DB_*` in `.env` to match your database. The example config uses MySQL on `127.0.0.1:3306` with username `root` and password `secret`.

Run migrations and start the development server:

```bash
php artisan migrate
php artisan serve
```

The API base URL is `http://localhost:8000/api`. Mail uses Laravel's `log` driver by default, so reset and verification messages are written to `storage/logs/laravel.log`. Set `FRONTEND_URL` to the origin of your frontend; links are generated for its `/reset-password` route and signed verification URL.

Interactive API documentation is available at `http://localhost:8000/docs/api`.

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

Interactive API documentation is available at `http://localhost:8001/docs/api`. See [README.Docker.md](README.Docker.md) for the Docker setup and common commands.

## Authentication endpoints

All routes are prefixed with `/api/auth`.

| Method | Endpoint | Access | Purpose |
| --- | --- | --- | --- |
| `POST` | `/register` | Public | Create a user and issue a token |
| `POST` | `/login` | Public | Authenticate and issue a token; limited to 5 requests per minute per IP |
| `POST` | `/logout` | Bearer token | Revoke the current token |
| `GET` | `/me` | Bearer token | Return the authenticated user |
| `POST` | `/forgot-password` | Public | Send a password reset link |
| `POST` | `/reset-password` | Public | Reset a password using its token |
| `GET` | `/email/verify/{id}/{hash}` | Signed URL | Verify an email address |
| `POST` | `/email/verification-notification` | Bearer token | Resend verification email |

Protected endpoints require `Authorization: Bearer <token>`.

### Validation

| Endpoint | Required fields | Additional rules |
| --- | --- | --- |
| `POST /auth/register` | `name`, `email`, `password`, `password_confirmation` | Name up to 255 characters; valid, unique email; password at least 8 characters |
| `POST /auth/login` | `email`, `password` | Valid email format |
| `POST /auth/forgot-password` | `email` | Valid email format |
| `POST /auth/reset-password` | `email`, `token`, `password`, `password_confirmation` | Password at least 8 characters |

### Response format

Successful responses use `success`, `message`, and `data`:

```json
{
  "success": true,
  "message": "Login successful.",
  "data": {
    "user": {
      "id": 1,
      "name": "Jane Doe",
      "email": "jane@example.com",
      "email_verified": false,
      "created_at": "2026-12-25T08:59:29.000000Z"
    },
    "token": "1|examplePlainTextToken"
  }
}
```

Errors use `success`, `message`, and `errors`. Validation failures normally return HTTP `422`; authentication failures return HTTP `401`; rate-limited requests return HTTP `429`.

```json
{
  "success": false,
  "message": "The given data was invalid.",
  "errors": {
    "email": ["Please enter a valid email address."]
  }
}
```

### Example: register

```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d '{"name":"Jane Doe","email":"jane@example.com","password":"password","password_confirmation":"password"}'
```

Use the returned `data.token` as the bearer token for protected endpoints. Request validation and response fields are defined by the Form Requests, API Resource, and `ApiResponse` helper in `app/`.

### Example: login and access the profile

```bash
TOKEN=$(curl -sS -X POST http://localhost:8000/api/auth/login \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d '{"email":"jane@example.com","password":"password"}' |
  php -r '$response = json_decode(stream_get_contents(STDIN), true); echo $response["data"]["token"] ?? "";')

curl -sS http://localhost:8000/api/auth/me \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

Logging in revokes the user's existing API tokens. Password reset also revokes all tokens. Logout revokes only the token used for the logout request.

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
