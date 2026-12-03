FROM php:8.2-apache

LABEL org.opencontainers.image.source="https://github.com/PS-TECH-GLOBAL/app.madanlink"
LABEL org.opencontainers.image.description="app.madanlink PHP/Apache web application"

RUN docker-php-ext-install mysqli \
    && a2enmod rewrite headers

RUN { \
        echo "ServerName localhost"; \
        echo "<Directory /var/www/html>"; \
        echo "    AllowOverride All"; \
        echo "    Require all granted"; \
        echo "</Directory>"; \
    } > /etc/apache2/conf-available/app-madanlink.conf \
    && a2enconf app-madanlink

RUN { \
        echo "upload_max_filesize = 20M"; \
        echo "post_max_size = 25M"; \
        echo "memory_limit = 256M"; \
    } > /usr/local/etc/php/conf.d/app-madanlink.ini

WORKDIR /var/www/html

COPY . /var/www/html/

RUN mkdir -p /var/www/html/assets/img/category-img /var/www/html/assets/img/product-img \
    && chown -R www-data:www-data /var/www/html/assets/img

EXPOSE 80
