#!/bin/sh
set -e
cd /var/www/html
mkdir -p var/cache var/log

echo "[entrypoint] Application des migrations..."
i=0
until php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration; do
  i=$((i+1))
  if [ "$i" -ge 30 ]; then
    echo "[entrypoint] Base de données indisponible, abandon."
    exit 1
  fi
  echo "[entrypoint] Nouvelle tentative dans 2 s..."
  sleep 2
done

echo "[entrypoint] Données de démonstration (si base vide)..."
php bin/console app:demo:init --no-interaction

chown -R www-data:www-data var
echo "[entrypoint] Prêt : http://localhost:8080"
exec "$@"
