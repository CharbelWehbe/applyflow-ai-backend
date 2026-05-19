# FROM php:8.3-cli

# # Install system dependencies
# RUN apt-get update && apt-get install -y \
#     git curl unzip zip \
#     libpng-dev libjpeg-dev libfreetype6-dev \
#     libonig-dev libxml2-dev \
#     libpq-dev

# # Install PHP extensions
# RUN docker-php-ext-install \
#     pdo \
#     pdo_mysql \
#     pdo_pgsql \
#     pgsql \
#     mbstring

# # GD config
# RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
#     && docker-php-ext-install gd exif

# # Composer
# COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# WORKDIR /app

# # Copy project
# COPY . .

# # Install dependencies
# RUN composer install --no-dev --optimize-autoloader

# EXPOSE 10000

# # Start Laravel (Render production style)
# CMD php artisan config:clear && \
#     php artisan migrate --force && \
#     php artisan serve --host=0.0.0.0 --port=10000















FROM php:8.3-cli

RUN apt-get update && apt-get install -y \
    git curl unzip libpng-dev libjpeg-dev libfreetype6-dev \
    libonig-dev libxml2-dev zip libssl-dev \
    libpq-dev

RUN docker-php-ext-install pdo pdo_pgsql pdo_mysql mbstring

RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd exif

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY . .

RUN composer install --no-dev --optimize-autoloader

EXPOSE 10000

CMD php artisan config:clear && \
    php artisan migrate --force && \
    php artisan serve --host=0.0.0.0 --port=10000