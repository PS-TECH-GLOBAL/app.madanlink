# app.madanlink

PHP/MySQL billing, inventory, and invoicing web application.

## Docker Compose Deployment (Prebuilt Image + External MariaDB)

1. Copy `.env.example` to `.env` and set your database, `APP_URL`, `APP_HASH_KEY`, `APP_PORT`, and SMTP values.
2. Import your database dump into your running MariaDB instance.
3. Connect the app container to your MariaDB network or set `DB_HOST` (for example `host.docker.internal` or the MariaDB container hostname) and start:
   ```bash
   docker compose pull
   docker compose up -d
   ```

The prebuilt image `ghcr.io/ps-tech-global/app.madanlink:latest` is automatically built and published by [`.github/workflows/docker-image.yml`](.github/workflows/docker-image.yml) on every push to `main`.

## Local / Shared Hosting Setup

1. Copy `inc/config.local.example.php` to `inc/config.local.php`.
2. Update `inc/config.local.php` with your database, `APP_URL`, `APP_HASH_KEY`, and SMTP credentials (or provide them via environment variables).
3. Ensure `assets/img/category-img` and `assets/img/product-img` are writable by PHP.
