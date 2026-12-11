FROM php:8.2-apache

RUN docker-php-ext-install mysqli && docker-php-ext-enable mysqli \
    && a2enmod rewrite

RUN echo "upload_max_filesize = 32M\npost_max_size = 36M\nmemory_limit = 256M\nmax_execution_time = 120" > /usr/local/etc/php/conf.d/uploads.ini

COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

EXPOSE 80