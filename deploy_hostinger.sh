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
set -e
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
echo "📦 Pulling latest code..."
git pull --ff-only origin main
echo "🗄️ Running database migrations..."
php artisan migrate --force
echo "🔨 Building assets..."
npm run build
echo "🧹 Clearing caches..."
php artisan view:clear
php artisan config:clear
php artisan route:clear
php artisan cache:clear
echo "♻️ Restarting PHP..."
echo "PHP workers will recycle through the hosting platform."
echo "✅ Deployment completed successfully"
REMOTE
