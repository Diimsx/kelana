#!/bin/bash
set -e

# 1. Resolve Apache MPM configuration conflict
a2dismod -f mpm_event mpm_worker 2>/dev/null || true
a2enmod mpm_prefork 2>/dev/null || true

# 2. Bind Apache to Railway dynamic $PORT
PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost \*:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# 3. Ensure writable permissions for uploads and cache
chmod -R 777 /var/www/html/writable

# 4. Run database migrations
echo "▶ Running CodeIgniter database migrations..."
php spark migrate --all 2>&1 || echo "⚠ Migrations notice"

# 5. Run dummy feed seeder if database is fresh
echo "▶ Checking and seeding dummy feed data..."
php spark db:seed DummyFeedSeeder 2>&1 || echo "⚠ Seeder notice"

echo "✅ Kelana is ready! Starting Apache on port ${PORT}..."
exec "$@"
