#!/usr/bin/env bash
# =============================================================================
# deploy.sh — Production deployment script for Sistema de Farmacia (Laravel 11)
# Usage: bash deploy.sh [--fresh-migrate]
# Run as the web user (e.g. www-data) from the project root.
# =============================================================================

set -euo pipefail

APP_DIR="/var/www/sistema-farmacia"
PHP_BIN="php8.2"
ARTISAN="${PHP_BIN} ${APP_DIR}/artisan"

echo "=== [1/8] Pulling latest code ==="
git -C "$APP_DIR" pull origin main

echo "=== [2/8] Installing Composer dependencies (no-dev) ==="
composer install --no-dev --optimize-autoloader --no-interaction --working-dir="$APP_DIR"

echo "=== [3/8] Installing NPM dependencies & building assets ==="
cd "$APP_DIR"
npm ci --silent
npm run build

echo "=== [4/8] Caching config / routes / views ==="
$ARTISAN config:cache
$ARTISAN route:cache
$ARTISAN view:cache
$ARTISAN event:cache

echo "=== [5/8] Running database migrations ==="
if [[ "${1:-}" == "--fresh-migrate" ]]; then
    echo "  WARNING: --fresh-migrate will drop all data!"
    read -p "  Type 'yes' to confirm: " confirm
    [[ "$confirm" == "yes" ]] || { echo "Aborted."; exit 1; }
    $ARTISAN migrate:fresh --force
else
    $ARTISAN migrate --force
fi

echo "=== [6/8] Migrating legacy data (if needed) ==="
# Comment this line out after the first successful migration
# $ARTISAN migrate:old-data

echo "=== [7/8] Restarting queue workers ==="
$ARTISAN queue:restart
# If using Supervisor, also run:
# sudo supervisorctl restart farmacia-worker:*

echo "=== [8/8] Clearing any stale caches ==="
$ARTISAN cache:clear
$ARTISAN filament:optimize

echo ""
echo "Deployment complete."
