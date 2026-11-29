# Local or container-host image for the archive API.
# Build from the repo root so schema.sql and the HTML site are both in the image:
#   docker build -f archive-api/Dockerfile -t madrid-archive .
# Official PHP image: https://hub.docker.com/_/php
# The command inside is PHP's built-in server, which the manual limits to
# development and controlled demos:
# https://www.php.net/manual/en/features.commandline.webserver.php

FROM php:8.3-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libsqlite3-dev \
        libjpeg62-turbo-dev \
        libwebp-dev \
        libpng-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_sqlite gd \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /srv
COPY . /srv
EXPOSE 8000
CMD ["php", "-S", "0.0.0.0:8000", "archive-api/router.php"]
