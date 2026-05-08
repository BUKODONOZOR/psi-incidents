#!/bin/bash
# ===================================================================
# Script de deploy — Psicol Incidents
# Usar desde el server después de hacer git pull o subir cambios
# ===================================================================

set -e

cd "$(dirname "$0")"

echo "==> 1/5 Verificando .env..."
if [ ! -f ".env" ]; then
  echo "ERROR: No existe .env. Copia .env.production.example a .env y configura los valores."
  exit 1
fi

echo "==> 2/5 Construyendo/actualizando contenedores..."
docker compose -f docker-compose.prod.yml --env-file .env up -d --build

echo "==> 3/5 Esperando a que el backend instale dependencias..."
sleep 10

echo "==> 4/5 Aplicando migraciones..."
docker compose -f docker-compose.prod.yml exec -T backend php artisan migrate --force

echo "==> 5/5 Optimizando Laravel..."
docker compose -f docker-compose.prod.yml exec -T backend php artisan config:cache
docker compose -f docker-compose.prod.yml exec -T backend php artisan route:cache
docker compose -f docker-compose.prod.yml exec -T backend php artisan view:cache
docker compose -f docker-compose.prod.yml exec -T backend php artisan permission:cache-reset

echo
echo "✅ Deploy completo. App disponible en: https://${APP_DOMAIN:-tu-dominio}"
echo
docker compose -f docker-compose.prod.yml ps
