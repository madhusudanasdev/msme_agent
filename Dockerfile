FROM php:8.3-apache

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libonig-dev \
    libicu-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libxml2-dev \
    && docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
    && docker-php-ext-install -j2 \
        pdo_mysql \
        mbstring \
        zip \
        intl \
        gd \
        bcmath \
        opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache modules
RUN a2enmod rewrite headers

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy application files
COPY . .

# Create Laravel required directories
RUN mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Install Laravel dependencies
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

# Configure Apache and PHP
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/custom.ini

# Limit Apache workers for small VPS
RUN sed -i \
    -e 's/StartServers .*/StartServers 1/' \
    -e 's/MinSpareServers .*/MinSpareServers 1/' \
    -e 's/MaxSpareServers .*/MaxSpareServers 2/' \
    -e 's/MaxRequestWorkers .*/MaxRequestWorkers 5/' \
    /etc/apache2/mods-available/mpm_prefork.conf

# Set Laravel permissions
RUN chown -R www-data:www-data \
    storage bootstrap/cache \
    && chmod -R ug+rwX \
    storage bootstrap/cache

EXPOSE 80

CMD ["apache2-foreground"]