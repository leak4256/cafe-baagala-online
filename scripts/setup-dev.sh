#!/usr/bin/env bash
# Local development site for Cafe Baagala: WordPress + WooCommerce + this repo's theme and plugin.
# Usage: [DB_NAME=cafe] scripts/setup-dev.sh [wp-dir]   (default /srv/wp). Needs PHP 8.1+, MariaDB/MySQL, unzip, curl.
# Then: php -S 127.0.0.1:8080 -t /srv/wp   → http://localhost:8080  (admin / admin)
set -euo pipefail
REPO="$(cd "$(dirname "$0")/.." && pwd)"
WP_DIR="${1:-/srv/wp}"
WP="wp --allow-root --path=$WP_DIR"
DB_NAME="${DB_NAME:-cafe}"
command -v wp >/dev/null || { curl -sSL -o /usr/local/bin/wp https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar; chmod +x /usr/local/bin/wp; }

service mariadb start >/dev/null 2>&1 || true
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS $DB_NAME CHARACTER SET utf8mb4; CREATE USER IF NOT EXISTS 'cafe'@'localhost' IDENTIFIED BY 'cafe'; GRANT ALL ON $DB_NAME.* TO 'cafe'@'localhost'; FLUSH PRIVILEGES;"

mkdir -p "$WP_DIR"
if [ ! -f "$WP_DIR/wp-load.php" ]; then $WP core download; fi
if [ ! -f "$WP_DIR/wp-config.php" ]; then
  $WP config create --dbname=$DB_NAME --dbuser=cafe --dbpass=cafe --dbhost=127.0.0.1
  # Cloud sessions reach the internet only through a local proxy.
  if [ -n "${HTTPS_PROXY:-}" ]; then
    $WP config set WP_PROXY_HOST "$(echo "$HTTPS_PROXY" | sed -E 's#https?://##; s#:.*##')"
    $WP config set WP_PROXY_PORT "$(echo "$HTTPS_PROXY" | sed -E 's#.*:##; s#/.*##')" --raw
    [ -f /root/.ccr/ca-bundle.crt ] && cat /root/.ccr/ca-bundle.crt >> "$WP_DIR/wp-includes/certificates/ca-bundle.crt"
  fi
fi
# GitHub Codespaces: the site is opened at https://<codespace>-8080.app.github.dev, not localhost.
if ! grep -q CB_CODESPACES "$WP_DIR/wp-config.php"; then
  python3 - "$WP_DIR/wp-config.php" <<'PY'
import sys
p = sys.argv[1]; s = open(p).read()
block = """
/* CB_CODESPACES: use the address the browser came from (dev only). */
if ( getenv( 'CODESPACES' ) && ! empty( $_SERVER['HTTP_X_FORWARDED_HOST'] ) ) {
	$cb_host = preg_replace( '/[^A-Za-z0-9.:-]/', '', $_SERVER['HTTP_X_FORWARDED_HOST'] );
	define( 'WP_HOME', 'https://' . $cb_host );
	define( 'WP_SITEURL', 'https://' . $cb_host );
	$_SERVER['HTTP_HOST'] = $cb_host;
	$_SERVER['HTTPS']     = 'on';
}
"""
mark = "/* That's all, stop editing!"
s = s.replace(mark, block + "\n" + mark, 1) if mark in s else s + block
open(p, 'w').write(s)
PY
fi
$WP core is-installed 2>/dev/null || $WP core install --url=http://localhost:8080 --title="קפה בעגלא" --admin_user=admin --admin_password=admin --admin_email=admin@example.com --skip-email

if [ ! -d "$WP_DIR/wp-content/plugins/woocommerce" ]; then
  curl -sSL -o /tmp/woocommerce.zip https://downloads.wordpress.org/plugin/woocommerce.latest-stable.zip
  $WP plugin install /tmp/woocommerce.zip
fi
$WP plugin activate woocommerce

# Hebrew for WordPress and WooCommerce (fetched directly; WordPress's own downloader can't use the proxy CA everywhere)
python3 - "$WP_DIR" "$($WP core version)" "$($WP plugin get woocommerce --field=version)" <<'PY'
import json, subprocess, sys, os
wp, core, woo = sys.argv[1:4]
def get(api, dest):
    data = json.loads(subprocess.run(['curl', '-sS', api], capture_output=True, text=True).stdout or '{}')
    for t in data.get('translations', []):
        if t['language'] == 'he_IL':
            os.makedirs(dest, exist_ok=True)
            subprocess.run(['curl', '-sS', '-o', '/tmp/he.zip', t['package']], check=True)
            subprocess.run(['unzip', '-oq', '/tmp/he.zip', '-d', dest], check=True)
            return
get(f'https://api.wordpress.org/translations/core/1.0/?version={core}', f'{wp}/wp-content/languages')
get(f'https://api.wordpress.org/translations/plugins/1.0/?slug=woocommerce&version={woo}', f'{wp}/wp-content/languages/plugins')
PY
$WP site switch-language he_IL || true

ln -sfn "$REPO/wp-content/themes/cafe-baagala" "$WP_DIR/wp-content/themes/cafe-baagala"
ln -sfn "$REPO/wp-content/plugins/cafe-baagala-core" "$WP_DIR/wp-content/plugins/cafe-baagala-core"
mkdir -p "$WP_DIR/wp-content/mu-plugins"
ln -sfn "$REPO/scripts/dev/dev-mail-log.php" "$WP_DIR/wp-content/mu-plugins/dev-mail-log.php"
$WP theme activate cafe-baagala
$WP plugin activate cafe-baagala-core
$WP cafe import --data="$REPO/data"
$WP rewrite structure '/%postname%/' --hard >/dev/null
echo "Ready. Run: php -S 127.0.0.1:8080 -t $WP_DIR  → http://localhost:8080 (admin/admin). Emails go to $REPO/dev-mail.log"
