#!/usr/bin/env bash
set -euo pipefail

# Provisions Python venv with rembg + Pillow + onnxruntime and pre-caches u2net model for www-data
APP_DIR="${1:-/var/www/stockflowkp}"
VENV_DIR="${APP_DIR}/.venv-bg-remover"
MODEL_DIR="${APP_DIR}/storage/app/models/.u2net"

if [[ "$EUID" -ne 0 ]]; then
    echo "Run this script with sudo." >&2
    exit 1
fi

apt-get update -qq
apt-get install -y -qq python3 python3-venv python3-pip libgl1 libglib2.0-0

if [[ ! -d "$VENV_DIR" ]]; then
    python3 -m venv "$VENV_DIR"
fi

"$VENV_DIR/bin/pip" install --upgrade pip wheel
"$VENV_DIR/bin/pip" install "rembg[cpu]" pillow onnxruntime

mkdir -p "$MODEL_DIR"
U2NET_HOME="$MODEL_DIR" "$VENV_DIR/bin/python" -c "from rembg import new_session; new_session('u2net')"

chown -R stockflow:www-data "$VENV_DIR" "$MODEL_DIR"
chmod -R ug+rwX "$MODEL_DIR"
chmod +x "$APP_DIR/scripts/bg_remover_worker.py"

echo "AI Background Remover Python environment and u2net model are ready."

