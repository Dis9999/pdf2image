FROM php:8.2-cli

# ---- System deps ----
RUN apt-get update && apt-get install -y \
    ghostscript \
    libmagickwand-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libfreetype6-dev \
    fonts-dejavu-core \
    && rm -rf /var/lib/apt/lists/*

# ---- Imagick ----
RUN pecl install imagick \
    && docker-php-ext-enable imagick

# ---- ImageMagick policy (ALLOW PDF) ----
RUN sed -i 's/rights="none" pattern="PDF"/rights="read|write" pattern="PDF"/' \
    /etc/ImageMagick-7/policy.xml

# ---- Workdir ----
WORKDIR /app

# ---- Copy script ----
COPY convert.php /app/convert.php
COPY fonts /app/fonts

ENTRYPOINT ["php", "/app/convert.php"]

