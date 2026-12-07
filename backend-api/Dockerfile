# syntax=docker/dockerfile:1
#
# API Laravel del consultorio odontológico: imagen de laboratorio (práctica 4.1).
#
#   docker build -t u4-api:v1 backend-api
#   docker run -d --init --name instancia-1 -p 8101:8000 --env-file backend-api/.env.docker \
#              -e BACKEND_INSTANCE=instancia-1 u4-api:v1
#
# --init: artisan serve no atiende SIGTERM cuando es el PID 1; sin un init, docker stop
# espera 10 s y lo mata con SIGKILL (código 137). Con --init se detiene en menos de 1 s.
#
# Tres etapas que parten de la misma base:
#   base    -> PHP 8.3 CLI con las extensiones que usa la aplicación
#   vendor  -> instala dependencias con Composer (solo existe durante el build)
#   runtime -> imagen final: base + código + vendor, sin Composer, git ni unzip

ARG PHP_VERSION=8.3

# ---------------------------------------------------------------- base -------
FROM php:${PHP_VERSION}-cli AS base

# Extensiones que exige composer.lock y que no trae la imagen oficial:
#   pdo_pgsql -> PostgreSQL (base de datos del sistema)
#   ftp       -> league/flysystem-ftp (servidor de archivos)
#   zip       -> lectura de paquetes comprimidos
# pdo_sqlite, mbstring, openssl y tokenizer ya vienen incluidas.
RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev libzip-dev \
 && docker-php-ext-install pdo_pgsql ftp zip \
 && rm -rf /var/lib/apt/lists/*

WORKDIR /app

# -------------------------------------------------------------- vendor -------
FROM base AS vendor

RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# 1.º solo los manifiestos: si composer.json/lock no cambian, Docker reutiliza
#     esta capa y no vuelve a descargar las dependencias en cada build.
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress \
        --no-scripts --no-autoloader

# 2.º el código (lo listado en .dockerignore no entra: .env, vendor, tests...).
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-interaction

# ------------------------------------------------------------- runtime -------
FROM base AS runtime

# Solo valores NO secretos. APP_KEY, base de datos y nombre de instancia se
# entregan al arrancar (--env-file / -e), nunca se guardan en la imagen.
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

COPY --from=vendor --chown=www-data:www-data /app /app

# Directorios en los que Laravel escribe y una base SQLite vacía para el
# laboratorio. Los datos reales viven fuera del contenedor (PostgreSQL).
RUN mkdir -p storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache \
 && touch database/database.sqlite \
 && chown -R www-data:www-data storage bootstrap/cache database

# Sin privilegios de root dentro del contenedor.
USER www-data

# Puerto interno de la API; en el anfitrión cada contenedor lo publica en otro.
EXPOSE 8000

# Docker consulta /api/health y marca el contenedor como healthy/unhealthy.
HEALTHCHECK --interval=10s --timeout=3s --start-period=10s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1:8000/api/health") === false ? 1 : 0);'

# Servidor integrado de Laravel: solo para laboratorio. En producción se usaría
# PHP-FPM detrás de NGINX. 0.0.0.0 acepta conexiones que llegan desde fuera.
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
