FROM php:8.3-cli

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# System deps + PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
    git curl zip unzip libpq-dev libsqlite3-dev libonig-dev libxml2-dev libzip-dev libicu-dev \
    libcurl4-openssl-dev pkg-config \
    && docker-php-ext-install pdo_pgsql pdo_sqlite mbstring xml zip curl bcmath intl opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Node 22 for Vite build (packages require >=22)
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . .

# 1. Install PHP dependencies first so vendor/ exists for Wayfinder
RUN export APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
    && composer install --no-dev --optimize-autoloader --no-interaction

# 2. Build frontend; provide dummy envs for Wayfinder
RUN export APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
    && export DB_CONNECTION=sqlite \
    && export DB_DATABASE=:memory: \
    && if [ -f package-lock.json ]; then npm ci --include=dev; else npm install --include=dev; fi \
    && npm run build

EXPOSE 8000

CMD php artisan config:clear \
 && php artisan migrate --database=pgsql_direct --force \
 && php artisan config:cache \
 && php artisan route:cache \
 && php artisan view:cache \
 && PHP_CLI_SERVER_WORKERS=4 php artisan serve --host=0.0.0.0 --port=${PORT:-8000}