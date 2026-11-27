#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

# Keep both deploy entry points on the same migrations, permissions and queue setup.
exec bash "${SCRIPT_DIR}/webapplication_laravel/deploy.sh" "$@"
