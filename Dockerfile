# syntax=docker/dockerfile:1

# Stage 1: Build Vite/Tailwind/Alpine/uPlot frontend assets
FROM node:22-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json vite.config.mjs ./
COPY resources ./resources
COPY html ./html
RUN npm ci --no-audit --no-fund && npm run build

# Stage 2: Install PHP production dependencies
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --ignore-platform-reqs \
    --prefer-dist \
    --no-interaction

# Stage 3: PHP 8.4 FPM + Nginx + RRDtool + SNMP + Queue Runtime
FROM php:8.4-fpm-bookworm AS runtime

LABEL org.opencontainers.image.title="LibreNMS Chinese Enhanced" \
      org.opencontainers.image.description="LibreNMS with zh-CN localization, left sidebar layout, dynamic cockpit, report center, and batch device import"

ENV APP_LOCALE=zh-CN \
    LIBRENMS_ROLE=all \
    AUTO_MIGRATE=false \
    PATH="/opt/librenms:${PATH}"

# Install runtime dependencies (RRDtool, SNMP, fping, Nginx, Supervisor) and PHP extension build deps
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    curl \
    default-mysql-client \
    fping \
    git \
    iputils-ping \
    libfreetype6 \
    libjpeg62-turbo \
    libpng16-16 \
    libwebp7 \
    libzip4 \
    mtr-tiny \
    nginx \
    python3 \
    python3-dotenv \
    python3-psutil \
    python3-pymysql \
    python3-redis \
    rrdtool \
    snmp \
    supervisor \
    unzip \
    whois \
    libcurl4-openssl-dev \
    libfreetype6-dev \
    libgmp-dev \
    libjpeg62-turbo-dev \
    libldap2-dev \
    libonig-dev \
    libpng-dev \
    libsnmp-dev \
    libssl-dev \
    libwebp-dev \
    libxml2-dev \
    libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        curl \
        gd \
        gmp \
        ldap \
        mbstring \
        opcache \
        pcntl \
        pdo_mysql \
        snmp \
        sockets \
        xml \
        zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get purge -y --auto-remove \
        libcurl4-openssl-dev \
        libfreetype6-dev \
        libgmp-dev \
        libjpeg62-turbo-dev \
        libldap2-dev \
        libonig-dev \
        libpng-dev \
        libsnmp-dev \
        libssl-dev \
        libwebp-dev \
        libxml2-dev \
        libzip-dev \
    && rm -rf /var/lib/apt/lists/*

# Create non-root librenms user and align PHP-FPM pool user
RUN useradd -r -M -d /opt/librenms -s /bin/bash librenms \
    && sed -i 's/user = www-data/user = librenms/g; s/group = www-data/group = librenms/g' /usr/local/etc/php-fpm.d/www.conf

WORKDIR /opt/librenms

# Copy application source, Composer vendor, and built Vite assets
COPY . /opt/librenms
COPY --from=vendor /app/vendor /opt/librenms/vendor
COPY --from=frontend /app/html/build /opt/librenms/html/build
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Generate optimized autoloader (skipping post-install scripts that need a live DB)
RUN composer dump-autoload --optimize --no-dev --no-scripts \
    && rm -f /usr/local/bin/composer \
    && rm -f /etc/nginx/sites-enabled/default

COPY docker/nginx.conf /etc/nginx/conf.d/librenms.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/librenms.conf
COPY docker/entrypoint.sh /usr/local/bin/docker-entrypoint.sh

RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh /opt/librenms/lnms \
    && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache rrd logs \
    && chown -R librenms:librenms /opt/librenms

EXPOSE 8000

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
