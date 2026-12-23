#!/usr/bin/env bash
#
# Universe Tech — production deploy script (Plesk / AlmaLinux)
#
#   bash /var/www/vhosts/universetech.com.bd/deploy.sh
#
# Pulls the latest main from GitHub, installs Composer dependencies when
# needed, runs database migrations and rebuilds Laravel's caches.

set -euo pipefail

APP_DIR="/var/www/vhosts/universetech.com.bd/httpdocs"
APP_USER="universetech.com.bd_0zcth1urvbj"
PHP="/opt/plesk/php/8.4/bin/php"
COMPOSER="/usr/local/psa/var/modules/composer/composer.phar"
BRANCH="main"

# When run as root, continue as the subscription user so file ownership stays correct.
if [ "$(id -u)" -eq 0 ]; then
  exec /usr/sbin/runuser -u "$APP_USER" -- /bin/bash "$0" "$@"
fi

cd "$APP_DIR"

echo "==> [1/5] Pulling origin/$BRANCH"
BEFORE="$(git rev-parse --short HEAD)"
git fetch --prune origin
git pull --ff-only origin "$BRANCH"
AFTER="$(git rev-parse --short HEAD)"
echo "    $BEFORE -> $AFTER  $(git log -1 --pretty=%s)"

echo "==> [2/5] Composer dependencies"
COMPOSER_ALLOW_SUPERUSER=1 "$PHP" "$COMPOSER" install \
  --no-dev --optimize-autoloader --no-interaction --no-progress --quiet

echo "==> [3/5] Database migrations"
"$PHP" artisan migrate --force

echo "==> [4/5] Storage link"
[ -L public/storage ] || "$PHP" artisan storage:link

echo "==> [5/5] Rebuilding caches (config + events + routes + views)"
"$PHP" artisan optimize

echo "==> Deployed: $(git log -1 --oneline)"
