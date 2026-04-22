#!/bin/sh
set -e

# First run: copy WordPress into web root when it is empty (named volume or bind mount)
if [ ! -f /var/www/html/wp-includes/version.php ]; then
  echo "Populating /var/www/html from /usr/src/wordpress ..."
  tar cf - --one-file-system -C /usr/src/wordpress . | tar xf - -C /var/www/html
  chown -R www:www /var/www/html 2>/dev/null || true
fi

# Create wp-config.php from sample if missing
if [ ! -s /var/www/html/wp-config.php ] && [ -s /var/www/html/wp-config-sample.php ]; then
  WP_DB_HOST="${WORDPRESS_DB_HOST:-db}"
  WP_DB_NAME="${WORDPRESS_DB_NAME:-wordpress}"
  WP_DB_USER="${WORDPRESS_DB_USER:-wordpress}"
  WP_DB_PASS="${WORDPRESS_DB_PASSWORD:-wordpress}"
  WP_TABLE_PREFIX="${WORDPRESS_TABLE_PREFIX:-wp_}"
  sed -e "s/database_name_here/$WP_DB_NAME/" \
      -e "s/username_here/$WP_DB_USER/" \
      -e "s/password_here/$WP_DB_PASS/" \
      -e "s/localhost/$WP_DB_HOST/" \
      -e "s/\$table_prefix = 'wp_';/\$table_prefix = '$WP_TABLE_PREFIX';/" \
      /var/www/html/wp-config-sample.php > /var/www/html/wp-config.php
  chown www:www /var/www/html/wp-config.php 2>/dev/null || true
  echo "Created wp-config.php from wp-config-sample.php (table_prefix=$WP_TABLE_PREFIX)"
fi

# Plugin/theme installs: avoid "FTP credentials" prompt (use direct writes; must be before wp-settings.php)
if [ -s /var/www/html/wp-config.php ] && ! grep -qF "FS_METHOD" /var/www/html/wp-config.php; then
  sed -i "/wp-settings\\.php/i define('FS_METHOD', 'direct');" /var/www/html/wp-config.php
  chown www:www /var/www/html/wp-config.php 2>/dev/null || true
fi

if [ -d /var/www/html ]; then
  find /var/www/html -type d -exec chmod 755 {} \; 2>/dev/null || true
  find /var/www/html -type f -exec chmod 644 {} \; 2>/dev/null || true
  find /var/www/html/wp-content -type d ! -path '*wp-content/cache*' -exec chmod 775 {} \; 2>/dev/null || true
  find /var/www/html/wp-content -type f ! -path '*wp-content/cache*' -exec chmod 664 {} \; 2>/dev/null || true
  chmod 755 /var/www/html
  chmod 644 /var/www/html/index.php 2>/dev/null || true
  chown -R www:www /var/www/html/wp-content 2>/dev/null || true
fi

CACHE_ROOT="/var/www/html/wp-content/cache"
for dir in "$CACHE_ROOT" "$CACHE_ROOT/wpo-minify" "$CACHE_ROOT/wpo-minify/tmp"; do
  [ -d "$dir" ] || mkdir -p "$dir"
  chown www:www "$dir" 2>/dev/null || true
  chmod 777 "$dir" 2>/dev/null || true
done
find "$CACHE_ROOT" -type d -exec chmod 777 {} \; 2>/dev/null || true
find "$CACHE_ROOT" -type f -exec chmod 666 {} \; 2>/dev/null || true

if [ -s /run/certs/cert.pem ] && [ -s /run/certs/key.pem ]; then
  cp /run/certs/cert.pem /etc/ssl/certs/elementor-selfsigned.crt
  cp /run/certs/key.pem /etc/ssl/private/elementor-selfsigned.key
  echo "Using certificate from ssl/ (mount)"
elif [ -s /opt/certs/cert.pem ] && [ -s /opt/certs/key.pem ]; then
  cp /opt/certs/cert.pem /etc/ssl/certs/elementor-selfsigned.crt
  cp /opt/certs/key.pem /etc/ssl/private/elementor-selfsigned.key
  echo "Using certificate from image /opt/certs"
else
  cp /etc/ssl/certs/elementor-default.crt /etc/ssl/certs/elementor-selfsigned.crt
  cp /etc/ssl/private/elementor-default.key /etc/ssl/private/elementor-selfsigned.key
  echo "Using built-in self-signed certificate (run ssl/create-cert.ps1 for mkcert)"
fi

if [ -n "$APACHE_RUN_USER" ]; then export APACHE_RUN_USER; fi
if [ -n "$APACHE_RUN_GROUP" ]; then export APACHE_RUN_GROUP; fi
exec apache2-foreground
