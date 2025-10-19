FROM php:8.1-apache

# Si usas base de datos MySQL, deja esta línea:
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Copiar tu sitio web
COPY . /var/www/html/

# Dar permisos
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80