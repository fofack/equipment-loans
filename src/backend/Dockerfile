FROM php:8.5-fpm AS base

# Overridable from the compose file (build.args)
ARG user=laravel
ARG uid=1000

# Install system dependencies
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libpq-dev \
    libxml2-dev \
    zip \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install pdo_pgsql mbstring exif pcntl bcmath gd

# Get latest Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Create system user to run Composer and Artisan Commands
RUN useradd -G www-data,root -u $uid -d /home/$user $user
RUN mkdir -p /home/$user/.composer && \
    chown -R $user:$user /home/$user /var/www

# Set working directory
WORKDIR /var/www

USER $user

COPY --chown=$user:$user composer.json composer.lock ./

# ---------- Development ----------
FROM base AS dev

RUN composer install --no-interaction --no-progress --no-scripts --no-autoloader

COPY --chown=$user:$user . .
RUN composer dump-autoload --optimize

EXPOSE 8000

# --no-reload is required: without it, "artisan serve" does not pass the
# container's environment variables (DB_HOST, ...) to the PHP server.
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]

# ---------- Production (PHP-FPM, served by the frontend's Nginx) ----------
FROM base AS prod

USER root
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
USER $user

RUN composer install --no-dev --no-interaction --no-progress --no-scripts --no-autoloader

COPY --chown=$user:$user . .
RUN composer dump-autoload --no-dev --optimize

EXPOSE 9000
CMD ["php-fpm"]
