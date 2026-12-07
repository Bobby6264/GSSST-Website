#!/bin/sh
set -eu

cd /var/www/html
attempt=0
until [ -s wp-config.php ] && wp core version >/dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 60 ]; then
        echo 'WordPress files did not become ready.' >&2
        exit 1
    fi
    sleep 1
done

if ! wp core is-installed; then
    wp core install --url=http://localhost:8000 \
        --title='GS Sanyal School of Technology' \
        --admin_user=admin --admin_password=admin --admin_email=admin@example.com
    wp theme activate cic-theme
fi

for plugin in redis-cache user-role-editor; do
    if ! wp plugin is-installed "$plugin"; then
        wp plugin install "$plugin"
    fi
    if ! wp plugin is-active "$plugin"; then
        wp plugin activate "$plugin"
    fi
done

# WordPress ships these optional plugins on fresh installs.
for plugin in akismet hello; do
    if wp plugin is-installed "$plugin" && ! wp plugin is-active "$plugin"; then
        wp plugin delete "$plugin"
    fi
done

if [ -e wp-content/object-cache.php ] || [ -L wp-content/object-cache.php ]; then
    # Keep any existing drop-in intact. The status check below verifies its owner and connection.
    echo 'An object-cache drop-in is already installed.'
else
    wp redis enable
fi
wp redis status
wp eval '
    $cache = $GLOBALS["wp_object_cache"];
    if (!wp_using_ext_object_cache() || !is_callable([$cache, "redis_status"]) || !$cache->redis_status()) {
        WP_CLI::error("WordPress is not connected to Redis.");
    }
'
