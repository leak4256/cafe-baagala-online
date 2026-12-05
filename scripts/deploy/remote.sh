#!/usr/bin/env bash
# Runs ON the Lightsail server, called by .github/workflows/deploy.yml.
# Lightsail's WordPress blueprint (Debian 12, user admin): WordPress in /var/www/html, wp-config.php
# one level up, WP-CLI in /usr/local/bin. Older Bitnami servers (/opt/bitnami/wordpress) work too.
# Expects the release unpacked next to it: ./cafe-baagala (theme) and ./cafe-baagala-core (plugin with data/).
# Usage: remote.sh <run-import: yes|no>
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
RUN_IMPORT="${1:-no}"
SUDO=""; [ "$(id -u)" -ne 0 ] && SUDO="sudo"
if [ -z "${WP_PATH:-}" ]; then
	for d in /var/www/html /opt/bitnami/wordpress; do [ -f "$d/wp-load.php" ] && { WP_PATH="$d"; break; }; done
fi
[ -n "${WP_PATH:-}" ] && [ -f "$WP_PATH/wp-load.php" ] || { echo "WordPress not found (looked in /var/www/html and /opt/bitnami/wordpress)"; exit 1; }
[ -f "$WP_PATH/wp-config.php" ] || [ -f "$WP_PATH/../wp-config.php" ] || { echo "wp-config.php not found next to $WP_PATH"; exit 1; }
WPC="$(readlink -f "$WP_PATH/wp-content")"
# files keep the owner the server already uses for wp-content (www-data on Lightsail, bitnami:daemon on Bitnami)
OWNER="${WP_OWNER:-$(stat -c '%U:%G' "$WPC")}"
WP_BIN="$(command -v wp || true)"
[ -n "$WP_BIN" ] || WP_BIN=/opt/bitnami/wp-cli/bin/wp
wpcli() { $SUDO env PATH="$PATH:/opt/bitnami/php/bin" "$WP_BIN" --allow-root --path="$WP_PATH" "$@"; }
echo "WordPress: $WP_PATH · files owned by $OWNER"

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
else
	for svc in $(systemctl list-units --type=service --no-legend --plain 2>/dev/null | awk '{print $1}' | grep -E '^(php[0-9.]*-fpm|apache2|nginx)\.service$'); do
		$SUDO systemctl reload "$svc" 2>/dev/null || $SUDO systemctl restart "$svc" || true
	done
fi
echo "Deploy finished."
