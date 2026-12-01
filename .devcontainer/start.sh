#!/usr/bin/env bash
# Runs every time the codespace starts: database and the site on port 8080.
sudo service mariadb start >/dev/null
pkill -f "php -S 0.0.0.0:8080" 2>/dev/null || true
setsid nohup php -S 0.0.0.0:8080 -t /srv/wp > /tmp/site.log 2>&1 < /dev/null &
echo "The site is running on port 8080 (admin / admin)."
