FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql \
    && echo "DirectoryIndex home.php index.php" > /etc/apache2/conf-available/sharecng-dir.conf \
    && a2enconf sharecng-dir

COPY . /var/www/html/

EXPOSE 80