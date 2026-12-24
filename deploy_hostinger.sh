#!/bin/bash
set -e

if [ -z "${DEPLOY_SSH_PASSWORD:-}" ]; then
    read -r -s -p "SSH password: " DEPLOY_SSH_PASSWORD
    printf '\n'
fi
if [ -z "${DEPLOY_SSH_PASSWORD:-}" ]; then
    echo "SSH password is required."
    exit 1
fi
export SSHPASS="$DEPLOY_SSH_PASSWORD"
unset DEPLOY_SSH_PASSWORD

sshpass -e ssh -p 65002 u346640129@147.93.54.167 << 'REMOTE'
set -Eeuo pipefail
echo "🚀 Starting deployment..."
cd domains/zintoop.com/public_html
if [ -e public/view.php ]; then
    echo "Refusing deployment: public/view.php is present and needs investigation."
    exit 1
fi
if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
    echo "Refusing deployment: tracked server files contain local changes."
    exit 1
fi

PREVIOUS_COMMIT="$(git rev-parse HEAD)"
WAS_DOWN=0
if [ -f storage/framework/down ]; then WAS_DOWN=1; fi
BACKUP_DIR="$HOME/.deploy-backups/zintoop-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BACKUP_DIR"
printf '%s\n' "$PREVIOUS_COMMIT" > "$BACKUP_DIR/previous-commit"
if [ -d public/build ]; then cp -a public/build "$BACKUP_DIR/build"; fi
DEPLOYMENT_ACTIVE=0

rollback_deployment() {
    exit_code=$?
    trap - ERR
    if [ "$DEPLOYMENT_ACTIVE" -eq 1 ]; then
        echo "❌ Deployment failed. Restoring previous code and assets..."
        git reset --hard "$PREVIOUS_COMMIT" || echo "Code restore failed; backup remains at $BACKUP_DIR"
        rm -rf public/build
        if [ -d "$BACKUP_DIR/build" ]; then cp -a "$BACKUP_DIR/build" public/build; fi
        php artisan view:clear || true
        php artisan config:clear || true
        php artisan route:clear || true
        php artisan cache:clear || true
        if [ "$WAS_DOWN" -eq 0 ]; then php artisan up || true; fi
        echo "Previous code is restored. Backup retained at $BACKUP_DIR"
    else
        rm -rf "$BACKUP_DIR"
    fi
    exit "$exit_code"
}
trap rollback_deployment ERR

DEPLOYMENT_ACTIVE=1
php artisan down --retry=60
echo "📦 Pulling latest code..."
git pull --ff-only origin main
echo "🎨 Installing the prebuilt release assets..."
rm -rf public/build
mkdir -p public/build
cp -a release-assets/. public/build/
if [ ! -s public/build/manifest.json ]; then
    echo "Deployment assets are missing from the release."
    exit 1
fi
echo "🗄️ Running database migrations..."
php artisan migrate --force
echo "🧹 Clearing caches..."
php artisan view:clear
php artisan config:clear
php artisan route:clear
php artisan cache:clear
if [ "$WAS_DOWN" -eq 0 ]; then php artisan up; fi
curl -fsSL --max-time 20 https://zintoop.com/ -o /dev/null
trap - ERR
rm -rf "$BACKUP_DIR"
echo "✅ Deployment completed successfully"
REMOTE
