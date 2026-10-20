#!/bin/sh
set -e
cd /var/www/html

# storage/ may be an empty mount; always recreate the subtree.
mkdir -p \
    storage/app/public \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/cache/data \
    storage/logs \
    bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache || true

render_nginx_conf() {
    # Substitute only the storage-proxy vars so nginx's own $vars survive.
    envsubst '${STORAGE_PROXY_URL} ${STORAGE_PROXY_HOST}' \
        < /etc/nginx/nginx.conf.template > /etc/nginx/nginx.conf
}

case "$1" in
    web)
        render_nginx_conf
        php artisan config:cache
        php artisan route:cache
        exec /usr/bin/supervisord -c /etc/supervisord.conf
        ;;
    queue)
        php artisan config:cache
        exec php artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
        ;;
    scheduler)
        php artisan config:cache
        exec php artisan schedule:work
        ;;
    migrate)
        exec php artisan migrate --force --isolated
        ;;
    seed)
        exec php artisan db:seed --force
        ;;
    artisan)
        shift
        exec php artisan "$@"
        ;;
    *)
        exec "$@"
        ;;
esac
