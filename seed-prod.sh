#!/bin/bash
# Ejecuta seeders en producción (solo una vez, después del primer deploy)
set -e
cd "$(dirname "$0")"
docker compose -f docker-compose.prod.yml exec -T backend php artisan db:seed --force
echo "✅ Seeders ejecutados"
