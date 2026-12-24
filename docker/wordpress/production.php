<?php
// Override the image's automatic forwarded-proto detection with operator policy.
// Only the TLS gateway should be allowed to reach the production backend.
$origin = getenv('SITE_URL');
$proxy = getenv('TLS_PROXY');
if (!filter_var($origin, FILTER_VALIDATE_URL) ||
    !preg_match('~^https?://[a-zA-Z0-9.-]+(:[0-9]+)?$~D', $origin) ||
    !in_array($proxy, ['0', '1'], true) ||
    ($proxy === '1') !== str_starts_with($origin, 'https://') ||
    parse_url($origin, PHP_URL_HOST) === 'replace-me.invalid') {
    throw new RuntimeException('Configure a valid SITE_URL and matching TLS_PROXY.');
}
unset($_SERVER['HTTP_X_FORWARDED_PROTO']);
$_SERVER['HTTPS'] = $proxy === '1' ? 'on' : 'off';
define('WP_HOME', $origin);
define('WP_SITEURL', $origin);
define('FORCE_SSL_ADMIN', $proxy === '1');
define('DISALLOW_FILE_EDIT', true);
define('AUTOMATIC_UPDATER_DISABLED', true);
define('WP_ENVIRONMENT_TYPE', 'production');
define('WP_REDIS_HOST', 'redis');
define('WP_REDIS_PORT', 6379);
define('WP_REDIS_PREFIX', 'gssst:');
define('WP_REDIS_TIMEOUT', 1);
define('WP_REDIS_READ_TIMEOUT', 1);
