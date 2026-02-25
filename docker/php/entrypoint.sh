#!/bin/bash
# BNB Billing Notify Bima - Container Entrypoint

echo "[entrypoint] Setting up directories..."

# Pastikan direktori ada dan writable
mkdir -p /var/www/html/logs
mkdir -p /var/www/html/public/uploads/payment-proofs
mkdir -p /var/www/html/public/uploads/backups

chown -R www-data:www-data /var/www/html/logs 2>/dev/null || true
chown -R www-data:www-data /var/www/html/public/uploads 2>/dev/null || true
chmod -R 777 /var/www/html/logs
chmod -R 777 /var/www/html/public/uploads

echo "[entrypoint] Running admin init..."
php /var/www/html/docker/init-admin.php 2>/dev/null || true

echo "[entrypoint] Starting Apache..."
exec apache2-foreground
