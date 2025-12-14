FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql

# Rewrite modunu aç
RUN a2enmod rewrite

# Apache virtual host'u doğru şekilde override edilecek şekilde düzenle
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
COPY . /var/www/html
