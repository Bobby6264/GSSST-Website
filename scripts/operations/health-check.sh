#!/usr/bin/env bash
source "$(dirname "$0")/stack.sh"
case "${1:-}" in ''|--public) ;; *) echo 'Usage: health-check.sh [--public]' >&2; exit 2;; esac
dc config -q
[[ $(dbtool mysql -Nse 'SELECT 1') == 1 ]]
[[ $(dc exec -T redis redis-cli ping) == PONG ]]
echo 'PASS MySQL and Redis'
dc exec -T --user www-data wordpress php <<'PHP'
<?php
require '/var/www/html/wp-load.php';
function check_site($condition, $label) {
    if (!$condition) {
        file_put_contents('php://stderr', "FAIL $label\n");
        exit(1);
    }
    echo "PASS $label\n";
}
global $wp_db_version, $wp_version, $wpdb;
check_site(is_blog_installed() && get_stylesheet() === 'cic-theme', 'WordPress and CIC theme');
check_site((int) get_option('db_version') === (int) $wp_db_version, 'WordPress database schema');
check_site(wp_using_ext_object_cache() && is_callable([$GLOBALS['wp_object_cache'], 'redis_status'])
    && $GLOBALS['wp_object_cache']->redis_status(), 'Redis object cache');
$origin = getenv('SITE_URL') ?: home_url();
check_site(home_url() === $origin && site_url() === $origin && is_ssl() === str_starts_with($origin, 'https://'), 'site URL and HTTPS mode');
if (getenv('WP_ENVIRONMENT_TYPE') === 'production') {
    check_site($wp_version === '7.2' && PHP_VERSION === '8.3.38', 'production core and PHP versions');
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    foreach (['redis-cache/redis-cache.php'=>'2.8.0','user-role-editor/user-role-editor.php'=>'4.66.2'] as $file=>$version) {
        check_site(is_plugin_active($file) && get_plugins()[$file]['Version'] === $version, $file);
    }
}
check_site(is_writable(wp_upload_dir()['basedir']), 'writable uploads');
$hero = cic_get_hero_settings();
foreach (['light','dark'] as $mode) {
    $id = (int) $hero[$mode . '_image_id'];
    check_site($id && is_readable(get_attached_file($id)) && str_starts_with(wp_get_attachment_url($id), $origin . '/'), "$mode homepage image");
}
$table = \GSSST\Review\table();
check_site($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table, 'academic review table');
foreach (['/','/login/','/faculty/','/research/','/academics/','/academics/statistics/'] as $path) {
    $ch = curl_init('http://127.0.0.1'.$path);
    curl_setopt_array($ch, [CURLOPT_HTTPHEADER=>['Host: '.explode('://',$origin)[1]], CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>15]);
    $html = curl_exec($ch);
    check_site(curl_getinfo($ch, CURLINFO_RESPONSE_CODE) === 200 && str_contains((string)$html, '</html>') &&
        ($path !== '/academics/statistics/' || str_contains($html, 'school-stat-grid')), "HTTP $path");
}
PHP
if [[ $GSSST_ENV != .env ]]; then
    status=$(scripts/operations/migrate.sh status)
    printf '%s\n' "$status"
    if grep -q ' pending$' <<< "$status"; then echo 'Pending migrations' >&2; exit 1; fi
fi
if [[ ${1:-} == --public ]]; then
    origin=$(dc exec -T wordpress printenv SITE_URL)
    [[ $origin == https://* ]] || { echo 'Expected HTTPS' >&2; exit 1; }
    for path in / /login/ /academics/statistics/; do
        code=$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' "$origin$path")
        [[ $code == 200 ]] || { echo "FAIL $path returned $code" >&2; exit 1; }
    done
    echo 'PASS public HTTPS endpoints'
fi
echo 'Deployment checks passed'
