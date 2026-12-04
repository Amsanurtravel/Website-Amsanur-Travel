#!/bin/bash
# Deploys main on Hostinger. Cron runs it every few minutes; it does nothing
# unless GitHub has a newer commit. Run "bash deploy.sh --force" to redeploy.
#
# Layout on the server:
#   ~/domains/amsanurtravel.com/laravel      this repository (.env and the SQLite database live here)
#   ~/domains/amsanurtravel.com/public_html  symlink to laravel/public
set -euo pipefail
export PATH="/usr/local/bin:/usr/bin:/bin:${PATH:-}"
cd "$(dirname "$0")"

PHP="${PHP_BIN:-php}"
exec 9> storage/framework/deploy.lock
flock -n 9 || exit 0

git fetch -q origin main
if [ "${1:-}" != "--force" ] && [ "$(git rev-parse HEAD)" = "$(git rev-parse origin/main)" ]; then
    exit 0
fi

echo "$(date '+%F %T') deploy $(git rev-parse --short origin/main)"

# A copy of the database before migrations touch it; the last 30 are kept.
mkdir -p storage/app/backups
if [ -f database/database.sqlite ]; then
    cp database/database.sqlite "storage/app/backups/database-$(date +%Y%m%d-%H%M%S).sqlite"
    ls -1t storage/app/backups/database-*.sqlite | tail -n +31 | xargs -r rm --
fi

git reset -q --hard origin/main
"$PHP" "$(command -v composer)" install --no-dev --no-interaction --prefer-dist --optimize-autoloader --quiet
"$PHP" artisan migrate --force
"$PHP" artisan storage:link --quiet 2>/dev/null || true
"$PHP" artisan filament:assets --quiet
"$PHP" artisan optimize

echo "$(date '+%F %T') selesai $(git rev-parse --short HEAD)"
