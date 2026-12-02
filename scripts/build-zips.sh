#!/usr/bin/env bash
# Builds the two files to upload to any WordPress site (Plugins → Add New → Upload, Appearance → Themes → Upload):
#   dist/cafe-baagala-core.zip  the plugin, with the data folder inside (for "ייבוא נתונים")
#   dist/cafe-baagala.zip       the theme
set -euo pipefail
REPO="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$REPO/dist"
TMP="$(mktemp -d)"
mkdir -p "$OUT"
cp -r "$REPO/wp-content/plugins/cafe-baagala-core" "$TMP/"
cp -r "$REPO/data" "$TMP/cafe-baagala-core/data"
cp -r "$REPO/wp-content/themes/cafe-baagala" "$TMP/"
rm -f "$OUT/cafe-baagala-core.zip" "$OUT/cafe-baagala.zip"
(cd "$TMP" && zip -qr "$OUT/cafe-baagala-core.zip" cafe-baagala-core && zip -qr "$OUT/cafe-baagala.zip" cafe-baagala)
rm -r "$TMP"
ls -lh "$OUT"
