FROM php:8.2-apache

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git curl libpng-dev libonig-dev libxml2-dev zip unzip \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Enable Apache modules
RUN a2enmod rewrite headers

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Install PHPMailer dulu (cache layer Docker)
COPY composer.json /var/www/html/composer.json
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

# Copy source files
COPY src/ /var/www/html/

# Buat direktori yang diperlukan
RUN mkdir -p /var/www/html/public/uploads/payment-proofs \
    && mkdir -p /var/www/html/public/uploads/backups \
    && mkdir -p /var/www/html/logs \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 777 /var/www/html/public/uploads \
    && chmod -R 777 /var/www/html/logs

# Apache config
COPY docker/php/apache-config.conf /etc/apache2/sites-available/000-default.conf

# PHP config
COPY docker/php/php.ini /usr/local/etc/php/conf.d/custom.ini

# Entrypoint script
COPY docker/php/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

EXPOSE 80
ENTRYPOINT ["/entrypoint.sh"]
