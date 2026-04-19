# WordPress with Apache and HTTPS for https://elementor.test (same pattern as cogitastest)
FROM php:8.3-apache

RUN a2enmod rewrite headers ssl

RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

RUN apt-get update && apt-get install -y --no-install-recommends \
    libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) gd \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# mysqli (MySQL); zip — required by WordPress for plugin/theme ZIP uploads & updates
RUN apt-get update && apt-get install -y --no-install-recommends libzip-dev \
    && docker-php-ext-install -j$(nproc) mysqli zip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

RUN groupadd -g 1000 www && useradd -u 1000 -g www -m -s /bin/bash www

# WordPress core under /usr/src (copied into the volume on first start if empty)
RUN set -ex \
    && curl -o /tmp/wordpress.tar.gz -fsSL https://wordpress.org/latest.tar.gz \
    && tar -xzf /tmp/wordpress.tar.gz -C /usr/src \
    && rm /tmp/wordpress.tar.gz \
    && chown -R www:www /usr/src/wordpress

RUN chown -R www:www /var/www/html || true

ENV APACHE_RUN_USER=www
ENV APACHE_RUN_GROUP=www

RUN echo "<Directory /var/www/html>\n    DirectoryIndex index.php\n    Options -Indexes +FollowSymLinks\n    AllowOverride All\n    Require all granted\n</Directory>" >> /etc/apache2/apache2.conf

RUN openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
    -keyout /etc/ssl/private/elementor-default.key \
    -out /etc/ssl/certs/elementor-default.crt \
    -subj "/O=Local Dev/CN=elementor.test"

RUN printf '%s\n' \
  '<VirtualHost *:80>' \
  '  ServerName elementor.test' \
  '  Redirect permanent / https://elementor.test/' \
  '</VirtualHost>' \
  > /etc/apache2/sites-available/elementor-redirect.conf \
  && a2ensite elementor-redirect.conf

RUN printf '%s\n' \
  '<IfModule mod_ssl.c>' \
  '  <VirtualHost *:443>' \
  '    ServerName elementor.test' \
  '    DocumentRoot /var/www/html' \
  '    DirectoryIndex index.php' \
  '    SSLEngine on' \
  '    SSLCertificateFile /etc/ssl/certs/elementor-selfsigned.crt' \
  '    SSLCertificateKeyFile /etc/ssl/private/elementor-selfsigned.key' \
  '    <Directory /var/www/html>' \
  '      Options -Indexes +FollowSymLinks' \
  '      AllowOverride All' \
  '      Require all granted' \
  '    </Directory>' \
  '  </VirtualHost>' \
  '</IfModule>' \
  > /etc/apache2/sites-available/default-ssl.conf \
  && a2ensite default-ssl.conf

RUN mkdir -p /opt/certs \
  && openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
    -keyout /opt/certs/key.pem -out /opt/certs/cert.pem \
    -subj "/O=Local Dev/CN=elementor.test"

COPY docker/entrypoint.sh /entrypoint.sh
# Windows checkouts often use CRLF; a bad shebang (\r) yields: exec /entrypoint.sh: no such file or directory
RUN sed -i 's/\r$//' /entrypoint.sh && chmod +x /entrypoint.sh
ENTRYPOINT ["/entrypoint.sh"]

EXPOSE 80 443
