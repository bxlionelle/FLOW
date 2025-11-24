FROM bxlionelle/dockerized-laravel:latest
RUN apt-get update && apt-get install -y \
    vim \
    git \
    nano \
    zip \
    unzip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html