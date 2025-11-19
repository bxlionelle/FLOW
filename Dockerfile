FROM bxlionelle/dockerized-laravel:latest

# Install additional packages you need
RUN apt-get update && apt-get install -y \
    vim \
    git \
    nano \
    zip \
    unzip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install any additional PHP extensions if needed
# RUN docker-php-ext-install pdo_mysql gd

# Set working directory
WORKDIR /var/www/html