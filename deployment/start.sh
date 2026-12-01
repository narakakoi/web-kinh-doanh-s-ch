#!/bin/sh
set -eu
: "${PORT:=3000}"
: "${DATA_DIR:=/data}"
mkdir -p "$DATA_DIR/uploaded_img" "$DATA_DIR/sessions"
if [ ! -f "$DATA_DIR/.images-initialized" ]; then
    cp -rn /opt/bookstory-images/. "$DATA_DIR/uploaded_img/"
    touch "$DATA_DIR/.images-initialized"
fi
ln -sfn "$DATA_DIR/uploaded_img" /var/www/html/uploaded_img
chown -R www-data:www-data "$DATA_DIR/uploaded_img" "$DATA_DIR/sessions"
printf 'session.save_path="%s/sessions"\ndisplay_errors=Off\nlog_errors=On\nsession.cookie_httponly=1\nsession.cookie_secure=1\nsession.cookie_samesite=Lax\n' "$DATA_DIR" > /usr/local/etc/php/conf.d/production.ini
sed -i "s/^Listen 80$/Listen 0.0.0.0:${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
php /var/www/html/deployment/migrate.php
exec apache2-foreground
