FROM php:8.2-apache

# Устанавливаем зависимости
RUN apt-get update && apt-get install -y \
    libpq-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    && docker-php-ext-install pdo pdo_pgsql zip

RUN a2enmod rewrite \
    && sed -ri 's!DocumentRoot /var/www/html!DocumentRoot /var/www/html/public!' /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' 'DocumentRoot /var/www/html/public' '<Directory /var/www/html/public>' '    AllowOverride All' '    Options -Indexes +FollowSymLinks' '</Directory>' > /etc/apache2/conf-available/laravel-public.conf \
    && a2enconf laravel-public

# Устанавливаем Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Keep compiled views writable when the application is bind-mounted.
RUN install -d -o www-data -g www-data /var/cache/laravel/views
ENV VIEW_COMPILED_PATH=/var/cache/laravel/views

WORKDIR /var/www/html
