# Imagen oficial PHP 8.3 con Apache para producción en Railway
FROM php:8.3-apache

# Instalar extensiones requeridas para Supabase (PostgreSQL) y habilitar módulos de Apache
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev \
        unzip \
        git \
    && docker-php-ext-install -j"$(nproc)" pdo pdo_pgsql pgsql \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Configuración PHP endurecida para producción
RUN { \
        echo "expose_php = Off"; \
        echo "display_errors = Off"; \
        echo "log_errors = On"; \
        echo "error_log = /dev/stderr"; \
        echo "upload_max_filesize = 10M"; \
        echo "post_max_size = 12M"; \
    } > /usr/local/etc/php/conf.d/smartsach-prod.ini

# Configurar Apache apuntando DocumentRoot estrictamente a /var/www/html/public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && { \
        echo "ServerName localhost"; \
        echo "ServerTokens Prod"; \
        echo "ServerSignature Off"; \
        echo "<Directory /var/www/html/public>"; \
        echo "    Options -Indexes +FollowSymLinks"; \
        echo "    AllowOverride All"; \
        echo "    Require all granted"; \
        echo "</Directory>"; \
        echo "<FilesMatch \"^\\.\">"; \
        echo "    Require all denied"; \
        echo "</FilesMatch>"; \
        echo "<IfModule mod_headers.c>"; \
        echo "    Header always set X-Content-Type-Options \"nosniff\""; \
        echo "    Header always set X-Frame-Options \"SAMEORIGIN\""; \
        echo "</IfModule>"; \
    } > /etc/apache2/conf-available/smartsach.conf \
    && a2enconf smartsach

WORKDIR /var/www/html

# Copiar Composer y el código de la aplicación
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json ./
COPY backend ./backend
COPY frontend ./frontend
COPY public ./public
COPY database ./database

# Generar autoload PSR-4 optimizado en el entorno Linux de producción
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress \
    && chown -R www-data:www-data /var/www/html

# Escuchar dinámicamente en $PORT inyectado por Railway (idempotente ante reinicios)
CMD ["bash", "-c", "PORT=${PORT:-8080}; sed -ri \"s/^Listen [0-9]+/Listen ${PORT}/\" /etc/apache2/ports.conf; sed -ri \"s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT}>/\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
