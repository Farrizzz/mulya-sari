FROM php:8.4-apache-bookworm

WORKDIR /var/www/html

ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_NAME="Persediaan Mulia Sari" \
    APP_LOCALE=id \
    APP_FALLBACK_LOCALE=id \
    DB_CONNECTION=pgsql \
    DB_SSLMODE=require \
    SESSION_DRIVER=database \
    SESSION_ENCRYPT=true \
    SESSION_SECURE_COOKIE=true \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync \
    LOG_CHANNEL=stderr \
    ML_PREDICT_URL=http://127.0.0.1:8001/predict/bahan-utama \
    PORT=10000

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libgomp1 \
        libpq-dev \
        python3 \
        python3-venv \
        unzip \
    && docker-php-ext-install -j"$(nproc)" bcmath opcache pdo_pgsql \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite \
    && sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf \
    && echo 'ServerName localhost' > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername \
    && printf '<IfModule mpm_prefork_module>\n\
    StartServers 2\n\
    MinSpareServers 1\n\
    MaxSpareServers 3\n\
    MaxRequestWorkers 8\n\
    MaxConnectionsPerChild 500\n\
</IfModule>\n' > /etc/apache2/mods-available/mpm_prefork.conf \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

RUN python3 -m venv /opt/venv \
    && /opt/venv/bin/pip install --no-cache-dir \
        fastapi \
        pandas \
        pydantic \
        uvicorn \
        xgboost

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY composer.json composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install \
    --no-dev \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader \
    --no-interaction

COPY . .

RUN sed -i 's/\r$//' /var/www/html/docker-entrypoint.sh \
    && mv /var/www/html/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh \
    && mkdir -p \
        bootstrap/cache \
        storage/app/models \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
    && COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --optimize --no-dev --no-interaction \
    && chown -R www-data:www-data bootstrap/cache storage

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
