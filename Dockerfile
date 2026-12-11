FROM php:8.3-apache
RUN apt-get update && apt-get install -y libpq-dev libsqlite3-dev default-libmysqlclient-dev \
    && docker-php-ext-install pdo pdo_mysql pdo_pgsql pdo_sqlite \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*
ENV APACHE_DOCUMENT_ROOT=/var/www/html
WORKDIR /var/www/html
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html \
    && sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf
EXPOSE 80
