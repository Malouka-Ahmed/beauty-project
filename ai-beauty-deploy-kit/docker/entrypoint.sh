#!/bin/sh
set -e
cd /var/www/html

# Listen on the platform's $PORT (Render/Railway/Fly set it); default 80
PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Persistent folder: database + uploaded photos live in /data (mount a volume here to keep them)
mkdir -p /data/uploads/analysis
rm -rf /var/www/html/public/uploads
ln -s /data/uploads /var/www/html/public/uploads

# App key: use APP_KEY if given, otherwise create one once and remember it
if [ -z "$APP_KEY" ]; then
  if [ ! -s /data/.app_key ]; then
    php artisan key:generate --show | tail -n 1 > /data/.app_key
  fi
  export APP_KEY="$(cat /data/.app_key)"
fi

# SQLite database (default). Skipped automatically when DB_CONNECTION=mysql
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
  export DB_DATABASE="${DB_DATABASE:-/data/database.sqlite}"
  touch "$DB_DATABASE"
fi

chown -R www-data:www-data /data storage bootstrap/cache

# Tables, then demo data the first time only
php artisan migrate --force
if [ ! -f /data/.seeded ]; then
  php artisan db:seed --force && touch /data/.seeded
fi

# Privacy: face photos older than a day are removed on every start
find /data/uploads/analysis -type f -mtime +1 -delete 2>/dev/null || true

# Speed up boot (route cache is skipped on purpose: routes/web.php uses a closure)
php artisan config:cache
php artisan view:cache
php artisan storage:link >/dev/null 2>&1 || true

chown -R www-data:www-data /data storage bootstrap/cache

exec "$@"
