#!/usr/bin/env bash
# Production deploy, run by .github/workflows/deploy.yml as /home/dlinic/deploy.sh.
# The server copy is installed by hand from this file: keep them in sync.
#
# Why it looks like this:
# - One deploy at a time (flock): two pushes close together used to run two
#   deploys at once, and one deleted node_modules under the other's build.
# - Assets are built into public/build-next and swapped in only when the build
#   succeeded, so the live site never runs without public/build/manifest.json
#   (that gap caused 500s during every deploy), and a failed build leaves the
#   previous assets in place.
# - The previous build's recent asset files are kept for two days, so pages
#   already open in the app don't 404 on their old JS/CSS after a deploy.
set -euo pipefail

export NVM_DIR="$HOME/.nvm"
[ -s "$NVM_DIR/nvm.sh" ] && . "$NVM_DIR/nvm.sh"

APP_DIR=/home/dlinic/htdocs/dlinic.tech
PHP=/usr/bin/php8.3

exec 9>"$HOME/.dlinic-deploy.lock"
if ! flock -w 900 9; then
    echo "Another deploy is still running after 15 minutes; giving up." >&2
    exit 1
fi

cd "$APP_DIR"

git fetch origin main
git reset --hard origin/main

$PHP "$(which composer)" install --no-dev --optimize-autoloader --no-interaction

npm ci || { echo "npm ci failed, retrying once" >&2; sleep 5; npm ci; }

rm -rf public/build-next
npx vite build --outDir public/build-next --emptyOutDir
test -s public/build-next/manifest.json

if [ -d public/build/assets ]; then
    find public/build/assets -type f -mtime -2 -exec cp -np {} public/build-next/assets/ \;
fi

rm -rf public/build-old
if [ -d public/build ]; then
    mv public/build public/build-old
fi
mv public/build-next public/build
rm -rf public/build-old

$PHP artisan migrate --force
$PHP artisan tenants:migrate
$PHP artisan optimize:clear
$PHP artisan route:trans:clear
$PHP artisan config:cache
$PHP artisan event:cache
$PHP artisan view:cache
$PHP artisan route:trans:cache
$PHP artisan queue:restart

# Production settings check. Only a warning while the platform is still in development
# (APP_DEBUG stays on until launch); set DEPLOY_STRICT_CONFIG=1 at launch to stop a deploy on it.
if ! $PHP artisan platform:check-production-config; then
    if [ "${DEPLOY_STRICT_CONFIG:-0}" = "1" ]; then
        echo "Production settings check failed; deploy stopped." >&2
        exit 1
    fi
    echo "WARNING: production settings check found problems (see above)." >&2
fi

sudo /usr/bin/supervisorctl restart dlinic-reverb dlinic-queue:*
