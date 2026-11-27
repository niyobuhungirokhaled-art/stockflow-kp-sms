#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

APP_ID="stockflow-kp"
APP_NAME="StockFlow KP"
BINARY_NAME="stockflow_kp"
ARCH="amd64"
VERSION="$(awk '/^version:/ {print $2; exit}' pubspec.yaml | cut -d+ -f1)"
BUILD_DIR="$ROOT_DIR/build/linux/x64/release/bundle"
PACKAGE_ROOT="$ROOT_DIR/build/installer/linux/${APP_ID}_${VERSION}_${ARCH}"
OUTPUT_DIR="$ROOT_DIR/build/installer/linux"

if ! command -v flutter >/dev/null 2>&1; then
  echo "Flutter haijapatikana kwenye PATH."
  exit 1
fi

if ! command -v dpkg-deb >/dev/null 2>&1; then
  echo "dpkg-deb haijapatikana. Install: sudo apt install dpkg-dev"
  exit 1
fi

echo "Building Flutter Linux release..."
flutter pub get
flutter build linux --release

rm -rf "$PACKAGE_ROOT"
mkdir -p "$PACKAGE_ROOT/DEBIAN"
mkdir -p "$PACKAGE_ROOT/opt/$APP_ID"
mkdir -p "$PACKAGE_ROOT/usr/bin"
mkdir -p "$PACKAGE_ROOT/usr/share/applications"
mkdir -p "$PACKAGE_ROOT/usr/share/icons/hicolor/256x256/apps"

cp -a "$BUILD_DIR/." "$PACKAGE_ROOT/opt/$APP_ID/"
install -m 0644 "$ROOT_DIR/assets/favicon.png" "$PACKAGE_ROOT/usr/share/icons/hicolor/256x256/apps/$APP_ID.png"

cat > "$PACKAGE_ROOT/usr/bin/$APP_ID" <<EOF
#!/usr/bin/env bash
cd /opt/$APP_ID
exec /opt/$APP_ID/$BINARY_NAME "\$@"
EOF
chmod 0755 "$PACKAGE_ROOT/usr/bin/$APP_ID"

cat > "$PACKAGE_ROOT/usr/share/applications/$APP_ID.desktop" <<EOF
[Desktop Entry]
Type=Application
Name=$APP_NAME
Comment=StockFlow KP desktop application
Exec=$APP_ID
Icon=$APP_ID
Terminal=false
Categories=Office;Finance;
StartupWMClass=$BINARY_NAME
EOF

cat > "$PACKAGE_ROOT/DEBIAN/control" <<EOF
Package: $APP_ID
Version: $VERSION
Section: utils
Priority: optional
Architecture: $ARCH
Maintainer: StockFlow KP <support@stockflowkp.com>
Depends: libgtk-3-0, libblkid1, liblzma5, libsqlite3-0, libcups2
Description: StockFlow KP desktop application
 Point of sale and business management desktop application.
EOF

dpkg-deb --build "$PACKAGE_ROOT" "$OUTPUT_DIR/${APP_ID}_${VERSION}_${ARCH}.deb"

echo "Done: $OUTPUT_DIR/${APP_ID}_${VERSION}_${ARCH}.deb"
