#!/usr/bin/env bash
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REMOTE="stockflow@169.58.74.71"
REMOTE_PATH="/var/www/stockflowkp"

cd "$APP_DIR"

echo "Deploying updates to server..."
rsync -avz --relative --progress \
  app routes resources config database lang deployment scripts \
  public/css public/js public/manifest.json public/service-worker.js public/icons public/favicon.ico public/favicon.png \
  "${REMOTE}:${REMOTE_PATH}/"

ssh "$REMOTE" "bash -s -- '${REMOTE_PATH}'" <<'REMOTE_SCRIPT'
set -euo pipefail

REMOTE_PATH="$1"
cd "$REMOTE_PATH"

mkdir -p storage/app/bg-remover storage/app/public/products storage/app/models/.u2net
chmod +x scripts/bg_remover_worker.py deployment/install-queue-worker.sh

sudo chown -R stockflow:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod g+s {} +
umask 0002

php artisan optimize:clear
php artisan migrate --force
php artisan db:seed --class=EnterpriseAccountingPermissionSeeder --force
php artisan db:seed --class=RoleDefaultPermissionsSeeder --force
php artisan db:seed --class=BgRemovalPlanSeeder --force

if [[ -L public/storage ]]; then
  if [[ "$(readlink -f public/storage)" != "$(readlink -f storage/app/public)" ]]; then
    echo "public/storage already exists but points to the wrong target." >&2
    exit 1
  fi
elif [[ -e public/storage ]]; then
  echo "public/storage already exists and is not a symbolic link; refusing to replace it." >&2
  exit 1
else
  php artisan storage:link
fi

php artisan config:cache
sudo -u www-data php artisan view:cache
sudo chown -R stockflow:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod g+s {} +
sudo bash deployment/install-queue-worker.sh "$REMOTE_PATH"
REMOTE_SCRIPT
echo "Deployment complete."
