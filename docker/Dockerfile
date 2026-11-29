# A local copy of the maze site, to look at before anything goes to the server.
# PHP 8.6 because the site refuses to run on anything older (Version\Php).
FROM php:8.6-apache

# mbstring is what Auth\PasswordPolicy counts a password's characters with.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql mbstring \
    && echo 'ServerName localhost' > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername \
    && a2enmod rewrite headers ssl \
    && openssl req -x509 -nodes -newkey rsa:2048 -days 3650 \
        -subj "/CN=localhost" -addext "subjectAltName=DNS:localhost" \
        -keyout /etc/ssl/private/maze-local.key -out /etc/ssl/certs/maze-local.crt

COPY apache-site.conf /etc/apache2/sites-available/000-default.conf
COPY start.sh /usr/local/bin/maze-start
RUN chmod 755 /usr/local/bin/maze-start

CMD ["maze-start"]
