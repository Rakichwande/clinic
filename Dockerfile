FROM php:8.3-cli

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# System deps + PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
    git curl zip unzip libpq-dev libsqlite3-dev libonig-dev libxml2-dev libzip-dev libicu-dev \
    libcurl4-openssl-dev pkg-config \
    && docker-php-ext-install pdo_pgsql pdo_sqlite mbstring xml zip curl bcmath intl opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Node 20 for Vite build
RUN curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . .

# Build frontend (dummy APP_KEY only for build-time Wayfinder generation)
RUN APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
    ( [ -f package-lock.json ] && npm ci --include=dev || npm install --include=dev ) \
    && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= npm run build

# Production PHP deps
RUN APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
    composer install --no-dev --optimize-autoloader --no-interaction

EXPOSE 8000

CMD php artisan config:clear \
 && php artisan migrate --database=pgsql_direct --force \
 && php artisan config:cache \
 && php artisan route:cache \
 && php artisan view:cache \
 && PHP_CLI_SERVER_WORKERS=4 php artisan serve --host=0.0.0.0 --port=${PORT:-8000}