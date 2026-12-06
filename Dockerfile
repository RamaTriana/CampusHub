# CampusHub: PHP 8.3 + Apache with mod_rewrite (the app relies on .htaccess).
FROM php:8.3-apache

RUN docker-php-ext-install mysqli \
    && a2enmod rewrite headers expires \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
    && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

# Production-like PHP defaults: never show errors to visitors.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && { \
        echo 'upload_max_filesize = 5M'; \
        echo 'post_max_size = 8M'; \
        echo 'date.timezone = Asia/Makassar'; \
    } > "$PHP_INI_DIR/conf.d/campushub.ini"

WORKDIR /var/www/html
COPY . .

# Upload folders must be writable by Apache (www-data).
RUN mkdir -p assets/uploads/organisasi assets/uploads/poster assets/uploads/dokumentasi \
        assets/uploads/profile assets/uploads/sertifikat \
    && chown -R www-data:www-data assets/uploads
