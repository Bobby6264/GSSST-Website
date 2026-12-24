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

php /usr/local/bin/normalize-redis-config.php
if ! wp core is-installed; then
    if [ "${WP_ENVIRONMENT_TYPE:-}" = production ]; then
        IFS= read -r WP_ADMIN_PASSWORD
    fi
    : "${WP_ADMIN_USER:?Set WP_ADMIN_USER in .env for first installation}"
    : "${WP_ADMIN_EMAIL:?Set WP_ADMIN_EMAIL in .env for first installation}"
    : "${WP_ADMIN_PASSWORD:?Set WP_ADMIN_PASSWORD in .env for first installation}"
    printf '%s\n' "$WP_ADMIN_PASSWORD" | wp core install --url="${SITE_URL:-http://localhost:8000}" --skip-email \
        --title='G.S. Sanyal School of Telecommunications' \
        --admin_user="$WP_ADMIN_USER" --admin_email="$WP_ADMIN_EMAIL" \
        --prompt=admin_password >/dev/null 2>&1 || { echo "WordPress installation failed." >&2; exit 1; }
    unset WP_ADMIN_PASSWORD
    wp theme activate cic-theme
fi

for plugin in redis-cache user-role-editor; do
    case "$plugin" in
        redis-cache) version=2.8.0 ;;
        user-role-editor) version=4.66.2 ;;
    esac
    if ! wp plugin is-installed "$plugin"; then
        wp plugin install "$plugin" --version="$version"
    elif [ "${WP_ENVIRONMENT_TYPE:-}" = production ] && [ "$(wp plugin get "$plugin" --field=version)" != "$version" ]; then
        echo "Expected $plugin $version. Review the installed version before proceeding." >&2
        exit 1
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
php /usr/local/bin/normalize-redis-config.php
wp redis status
wp eval '
    $cache = $GLOBALS["wp_object_cache"];
    if (!wp_using_ext_object_cache() || !is_callable([$cache, "redis_status"]) || !$cache->redis_status()) {
        WP_CLI::error("WordPress is not connected to Redis.");
    }
'
