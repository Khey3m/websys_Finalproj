FROM php:8.4-apache-bookworm
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql mysqli \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html
COPY *.php style.css ./
COPY lib/ ./lib/
COPY assets/ ./assets/
COPY deploy/apache.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/php.ini /usr/local/etc/php/conf.d/portfolio.ini
ENV STUDENT_TRACK_DB_DRIVER=pgsql STUDENT_TRACK_TRUST_PROXY=1 STUDENT_TRACK_DEMO=1 STUDENT_TRACK_PUBLIC_DEMO=1
EXPOSE 80
