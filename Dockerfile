FROM php:8.3-apache

# Install required PHP extensions (pdo_mysql; pdo, openssl, mbstring, session, json are built-in)
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers

# Enable .htaccess overrides in Apache DocumentRoot
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

WORKDIR /var/www/html

COPY . /var/www/html/

# Ensure runtime storage and config are writable by Apache
RUN mkdir -p /var/www/html/storage/logs \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/config

# Render injects $PORT (default 10000); configure Apache to listen on it at startup
EXPOSE 10000
CMD ["sh", "-c", "PORT=${PORT:-80}; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf && sed -i \"s/<VirtualHost \\*:80>/<VirtualHost *:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
