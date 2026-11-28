FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && printf 'upload_max_filesize=5M\npost_max_size=7M\nexpose_php=Off\n' > /usr/local/etc/php/conf.d/qiara.ini
COPY . /var/www/html/
EXPOSE 80
