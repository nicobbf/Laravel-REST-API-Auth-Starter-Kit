# Docker setup

The Docker Compose configuration runs the Laravel API behind Apache and a MySQL 8 database. It exposes the API on host port `8001` and keeps MySQL on the Compose network only.

## Start the application

1. Copy the environment template:

   ```bash
   cp .env.example .env
   ```

2. Configure the Docker database values in `.env`:

   ```dotenv
   DOCKER_CONTAINER_NAME=laravel-api-app
   DB_CONNECTION=mysql
   DB_HOST=mysql
   DB_PORT=3306
   DB_DATABASE=laravel_backend_starter_kit
   DB_USERNAME=root
   DB_PASSWORD=secret
   ```

3. Build and start the containers:

   ```bash
   docker compose up -d --build
   ```

4. Generate the application key and run migrations:

   ```bash
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate
   ```

The API is available at `http://localhost:8001/api`, and the generated API documentation is at `http://localhost:8001/docs/api`.

## Common commands

```bash
# Follow application logs
docker compose logs -f app

# Run Artisan
docker compose exec app php artisan route:list

# Open a shell in the application container
docker compose exec app sh

# Run the test suite
docker compose exec app php artisan test

# Stop the containers
docker compose down

# Stop the containers and delete the MySQL volume
docker compose down -v
```

## Database behavior

MySQL is reachable inside the Compose network as `mysql`. It is not published to the host by the provided Compose file. The `mysql_data` volume preserves database data across container restarts.

## PHP extensions

The Docker image installs PDO MySQL and several extensions required by common Laravel functionality. If you add a package that requires another PHP extension, add it to the `Dockerfile` and rebuild:

```bash
docker compose up -d --build
```

## Cloud deployment

For a host or platform, build and push the image with its required architecture:

```bash
docker build -t laravel-rest-api-auth-starter-kit .
docker build --platform=linux/amd64 -t laravel-rest-api-auth-starter-kit .
```

Before deploying, configure the platform's environment variables and use a managed or persistent MySQL database. Run migrations with `php artisan migrate --force` as part of your deployment process. Consult Docker's [sharing and deployment guide](https://docs.docker.com/get-started/) for registry-specific steps.
