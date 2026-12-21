# PHP 8.4 (come il gestionale) con pcov per la coverage e Ghostscript per la conversione dei PDF.
FROM php:8.4-cli

RUN apt-get update && apt-get install -y --no-install-recommends git unzip libzip-dev ghostscript && \
    docker-php-ext-install zip && \
    pecl install pcov && docker-php-ext-enable pcov && \
    apt-get clean && rm -rf /var/lib/apt/lists/* && \
    echo 'memory_limit=-1' > /usr/local/etc/php/conf.d/memory.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /package
