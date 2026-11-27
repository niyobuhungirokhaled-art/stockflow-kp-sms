#!/usr/bin/env bash
set -euo pipefail

# Called with sudo by deploy.sh after migrations and application caches are ready.
DEPLOYMENT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
QUEUE_APP_DIR="${1:-/var/www/stockflowkp}"
SERVICE_NAME="stockflow-bulk-product-images.service"

if [[ "$EUID" -ne 0 ]]; then
    echo "Queue service installation requires sudo." >&2
    exit 1
fi
if [[ ! "$QUEUE_APP_DIR" =~ ^/[a-zA-Z0-9_./-]+$ ]]; then
    echo "Invalid application directory: $QUEUE_APP_DIR" >&2
    exit 1
fi
if [[ ! -f "$QUEUE_APP_DIR/artisan" || ! -x /usr/bin/php ]]; then
    echo "Laravel artisan or /usr/bin/php is missing." >&2
    exit 1
fi
if [[ ! -d /run/systemd/system ]]; then
    echo "This deployment requires systemd to manage the image queue worker." >&2
    exit 1
fi
id www-data >/dev/null

# Ensure AI Background Remover & Product Image storage directories and worker script permissions are ready
mkdir -p "$QUEUE_APP_DIR/storage/app/bg-remover" \
         "$QUEUE_APP_DIR/storage/app/public/products" \
         "$QUEUE_APP_DIR/storage/app/models/.u2net"
if [[ -f "$QUEUE_APP_DIR/scripts/bg_remover_worker.py" ]]; then
    chmod +x "$QUEUE_APP_DIR/scripts/bg_remover_worker.py"
fi
chown -R stockflow:www-data "$QUEUE_APP_DIR/storage" "$QUEUE_APP_DIR/bootstrap/cache" 2>/dev/null || chown -R www-data:www-data "$QUEUE_APP_DIR/storage" "$QUEUE_APP_DIR/bootstrap/cache"
chmod -R ug+rwX "$QUEUE_APP_DIR/storage" "$QUEUE_APP_DIR/bootstrap/cache"

# Ensure Ubuntu Python image libraries (Pillow, NumPy, SciPy) are available for fast AI segmentation
if command -v python3 >/dev/null 2>&1; then
    if ! python3 -c "import PIL, numpy, scipy" >/dev/null 2>&1; then
        echo "Installing Python image segmentation packages (python3-pil, python3-numpy, python3-scipy)..."
        DEBIAN_FRONTEND=noninteractive apt-get update -qq || true
        DEBIAN_FRONTEND=noninteractive apt-get install -y -qq python3-pil python3-numpy python3-scipy || true
    fi
fi

QUEUE_UNIT_FILE="$(mktemp)"
trap 'rm -f "$QUEUE_UNIT_FILE"' EXIT

for UNIT in "$SERVICE_NAME" "stockflow-bg-remover.service"; do
    if [[ -f "$DEPLOYMENT_DIR/$UNIT" ]]; then
        sed "s|@APP_DIR@|$QUEUE_APP_DIR|g" \
            "$DEPLOYMENT_DIR/$UNIT" > "$QUEUE_UNIT_FILE"
        install -m 0644 "$QUEUE_UNIT_FILE" "/etc/systemd/system/$UNIT"
    fi
done

systemctl daemon-reload
for UNIT in "$SERVICE_NAME" "stockflow-bg-remover.service"; do
    if [[ -f "/etc/systemd/system/$UNIT" ]]; then
        systemctl enable "$UNIT"
        echo "Restarting $UNIT..."
        systemctl restart "$UNIT"
        systemctl is-active --quiet "$UNIT"
        echo "$UNIT is active and enabled at boot."
    fi
done
