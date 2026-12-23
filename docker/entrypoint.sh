#!/usr/bin/env bash
set -euo pipefail

cd /opt/librenms

# Ensure writable runtime directories exist
mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache rrd logs
chown -R librenms:librenms storage bootstrap/cache rrd logs

if [ "${AUTO_MIGRATE:-false}" = "true" ]; then
    su -s /bin/bash librenms -c "php artisan migrate --force"
fi

ROLE="${LIBRENMS_ROLE:-all}"

case "$ROLE" in
    web)
        exec /usr/bin/supervisord -c /etc/supervisor/conf.d/librenms.conf --nodaemon
        ;;
    worker)
        exec su -s /bin/bash librenms -c "php artisan queue:work --sleep=3 --tries=1 --max-time=3600"
        ;;
    scheduler)
        exec su -s /bin/bash librenms -c "php artisan schedule:work"
        ;;
    all)
        exec /usr/bin/supervisord -c /etc/supervisor/conf.d/librenms.conf
        ;;
    *)
        exec "$@"
        ;;
esac
