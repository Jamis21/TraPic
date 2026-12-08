FROM php:8.2-apache
RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev libonig-dev \
    && docker-php-ext-install pdo_mysql curl mbstring \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*
RUN { \
    echo 'upload_max_filesize=6M'; \
    echo 'post_max_size=8M'; \
    echo 'max_execution_time=90'; \
    echo 'date.timezone=Asia/Manila'; \
} > /usr/local/etc/php/conf.d/trapic.ini
RUN chown -R www-data:www-data /var/www/html
