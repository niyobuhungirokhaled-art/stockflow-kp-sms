#!/usr/bin/env bash
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REMOTE_USER="stockflow"
REMOTE_HOST="169.58.74.71"
REMOTE_PATH="/var/www/dukalangu"
BACKUP_ROOT="/home/stockflow/dukalangu_backups"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"

cd "$APP_DIR"

echo "==> Building stockflowkp-ecommerce"
npm run build

if [ ! -f "$APP_DIR/dist/index.html" ]; then
  echo "Build failed: dist/index.html was not created." >&2
  exit 1
fi

echo "==> Preparing remote backup"
ssh "${REMOTE_USER}@${REMOTE_HOST}" \
  "mkdir -p '${BACKUP_ROOT}' && if [ -d '${REMOTE_PATH}' ]; then cp -a '${REMOTE_PATH}' '${BACKUP_ROOT}/dukalangu_${TIMESTAMP}'; fi && mkdir -p '${REMOTE_PATH}'"

echo "==> Syncing dist/ to ${REMOTE_USER}@${REMOTE_HOST}:${REMOTE_PATH}/"
rsync -az --delete --progress \
  "$APP_DIR/dist/" \
  "${REMOTE_USER}@${REMOTE_HOST}:${REMOTE_PATH}/"

echo "==> Deployment complete"
echo "Backup saved at ${BACKUP_ROOT}/dukalangu_${TIMESTAMP}"
