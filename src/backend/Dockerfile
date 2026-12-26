FROM php:8.5-fpm AS base

# Modifiables depuis le fichier compose (build.args)
ARG user=laravel
ARG uid=1000

# Installe les dépendances système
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

# Installe les extensions PHP
RUN docker-php-ext-install pdo_pgsql mbstring exif pcntl bcmath gd

# Récupère la dernière version de Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Crée l'utilisateur système qui exécute Composer et Artisan
RUN useradd -G www-data,root -u $uid -d /home/$user $user
RUN mkdir -p /home/$user/.composer && \
    chown -R $user:$user /home/$user /var/www

# Définit le répertoire de travail
WORKDIR /var/www

USER $user

COPY --chown=$user:$user composer.json composer.lock ./

# ---------- Développement ----------
FROM base AS dev

RUN composer install --no-interaction --no-progress --no-scripts --no-autoloader

COPY --chown=$user:$user . .
RUN composer dump-autoload --optimize

EXPOSE 8000

# --no-reload est indispensable : sans lui, « artisan serve » ne transmet pas les
# variables d'environnement du conteneur (DB_HOST, ...) au serveur PHP.
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]

# ---------- Production (PHP-FPM, derrière le Nginx du frontend) ----------
FROM base AS prod

USER root
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
USER $user

RUN composer install --no-dev --no-interaction --no-progress --no-scripts --no-autoloader

COPY --chown=$user:$user . .
RUN composer dump-autoload --no-dev --optimize

EXPOSE 9000
CMD ["php-fpm"]
