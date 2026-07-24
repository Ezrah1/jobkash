#!/bin/bash
# Deployment script for Jobkash
# Usage: ./github/scripts/deploy.sh [environment]

set -e

ENVIRONMENT=${1:-production}
PROJECT_DIR="/var/www/jobkash"
BACKUP_DIR="/var/backups/jobkash"
TIMESTAMP=$(date +%Y%m%d_%H%M%S)

echo "🚀 Starting deployment to $ENVIRONMENT..."

# Create backup
if [ -d "$PROJECT_DIR" ]; then
    echo "📦 Creating backup..."
    mkdir -p "$BACKUP_DIR"
    tar -czf "$BACKUP_DIR/backup_$TIMESTAMP.tar.gz" -C "$PROJECT_DIR" .
fi

# Pull latest code
echo "📥 Pulling latest code..."
cd "$PROJECT_DIR"
git pull origin main

# Install dependencies
echo "📚 Installing dependencies..."
composer install --no-dev --optimize-autoloader --no-interaction

# Run migrations (if any)
echo "🗄️  Running database migrations..."
php database/setup.php --migrate || echo "⚠️  No migrations or migration script not found"

# Clear cache
echo "🧹 Clearing cache..."
rm -rf storage/cache/*
rm -rf storage/logs/*.log

# Set permissions
echo "🔐 Setting permissions..."
chmod -R 755 storage/
chmod -R 755 public/uploads/

# Restart services (if needed)
echo "🔄 Restarting services..."
# Uncomment if using systemd/PM2/etc
# systemctl restart php-fpm
# systemctl restart apache2

echo "✅ Deployment completed successfully!"
echo "📊 Backup saved to: $BACKUP_DIR/backup_$TIMESTAMP.tar.gz"

