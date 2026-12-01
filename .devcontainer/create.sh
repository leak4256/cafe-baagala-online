#!/usr/bin/env bash
# Runs once when a codespace is created: PHP, MariaDB, then the dev site (scripts/setup-dev.sh).
set -euo pipefail
cd "$(dirname "$0")/.."
export DEBIAN_FRONTEND=noninteractive
apt-get update -q
apt-get install -yq mariadb-server php8.3-cli php8.3-mysql php8.3-xml php8.3-mbstring php8.3-curl php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath unzip curl python3
bash scripts/setup-dev.sh /srv/wp
# The web server runs as the codespace user, which must be able to write uploads and logs.
chown -R "${SUDO_USER:-vscode}" /srv/wp
