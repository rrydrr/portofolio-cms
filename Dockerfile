# Stage 1: Sumber binary Node 24
FROM node:24-slim AS node

# Stage 2: Build Composer + Frontend (PHP & Node tersedia bersamaan untuk Wayfinder)
FROM shinsenter/laravel:php8.3 AS builder

COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

WORKDIR /var/www/html

COPY . /var/www/html

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && npm install \
    && npm run build

# Stage 3: Runtime Laravel bersih tanpa Node & node_modules
FROM shinsenter/laravel:php8.3

WORKDIR /var/www/html

COPY --from=builder /var/www/html /var/www/html

RUN rm -rf /var/www/html/node_modules \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
