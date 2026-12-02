#!/usr/bin/env bash
# Runs ON the Lightsail server (Bitnami WordPress), called by .github/workflows/deploy.yml.
# Expects the release unpacked next to it: ./cafe-baagala (theme) and ./cafe-baagala-core (plugin with data/).
# Usage: remote.sh <run-import: yes|no>
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
RUN_IMPORT="${1:-no}"
WP_PATH="${WP_PATH:-/opt/bitnami/wordpress}"
OWNER="${WP_OWNER:-bitnami:daemon}"
SUDO=""; [ "$(id -u)" -ne 0 ] && SUDO="sudo"

[ -f "$WP_PATH/wp-config.php" ] || { echo "WordPress not found at $WP_PATH"; exit 1; }
WPC="$(readlink -f "$WP_PATH/wp-content")"
WP_BIN="$(command -v wp || true)"
[ -n "$WP_BIN" ] || WP_BIN=/opt/bitnami/wp-cli/bin/wp
wpcli() { $SUDO env PATH="$PATH:/opt/bitnami/php/bin" "$WP_BIN" --allow-root --path="$WP_PATH" "$@"; }

# Replace the theme and the plugin as whole folders, so files deleted in the repo go away too.
for pair in "themes/cafe-baagala:cafe-baagala" "plugins/cafe-baagala-core:cafe-baagala-core"; do
	dest="$WPC/${pair%%:*}"; src="$HERE/${pair##*:}"
	$SUDO rm -rf "$dest.new"
	$SUDO cp -r "$src" "$dest.new"
	$SUDO chown -R "$OWNER" "$dest.new"
	$SUDO rm -rf "$dest.old"
	[ -d "$dest" ] && $SUDO mv "$dest" "$dest.old"
	$SUDO mv "$dest.new" "$dest"
	$SUDO rm -rf "$dest.old"
	echo "Updated $dest"
done

wpcli plugin is-active woocommerce || { echo "WooCommerce is not active. Install it once in the admin (see the guide)."; exit 1; }
wpcli plugin activate cafe-baagala-core >/dev/null
wpcli theme activate cafe-baagala >/dev/null

if [ "$RUN_IMPORT" = "yes" ]; then
	wpcli cafe import
	$SUDO chown -R "$OWNER" "$WPC/uploads"
fi

# PHP may keep the old code in its cache; restart it (a second or two).
if [ -x /opt/bitnami/ctlscript.sh ]; then
	$SUDO /opt/bitnami/ctlscript.sh restart php-fpm >/dev/null 2>&1 || $SUDO /opt/bitnami/ctlscript.sh restart apache >/dev/null 2>&1 || true
fi
echo "Deploy finished."
