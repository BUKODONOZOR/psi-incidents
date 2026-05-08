#!/bin/sh
set -e

cd /var/www/html

if [ ! -d "vendor" ] || [ ! -f "vendor/autoload.php" ]; then
  echo "==> Installing composer dependencies..."
  composer install --no-interaction --prefer-dist --optimize-autoloader
fi

if [ ! -f ".env" ]; then
  echo "==> Creating .env from .env.example"
  cp .env.example .env
fi

if [ -z "$(grep '^APP_KEY=base64' .env || true)" ]; then
  echo "==> Generating APP_KEY"
  php artisan key:generate --force
fi

echo "==> Waiting for MySQL..."
until php -r "try { new PDO('mysql:host=mysql;port=3306;dbname=${DB_DATABASE}','${DB_USERNAME}','${DB_PASSWORD}'); echo 'ok'; } catch (Exception \$e) { exit(1); }" >/dev/null 2>&1; do
  sleep 2
done
echo "==> MySQL ready"

echo "==> Running migrations..."
php artisan migrate --force

if [ ! -f "storage/.seeded" ]; then
  echo "==> Seeding database..."
  php artisan db:seed --force
  touch storage/.seeded
fi

php artisan storage:link || true
php artisan config:clear || true
php artisan route:clear || true

if [ "$CONTAINER_ROLE" = "reverb" ]; then
  echo "==> Starting Reverb (websockets)..."
  exec php artisan reverb:start --host=0.0.0.0 --port=8080
fi

echo "==> Starting PHP-FPM..."
exec php-fpm
