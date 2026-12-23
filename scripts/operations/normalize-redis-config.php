<?php
/** CLI-only cleanup of duplicate Redis defines left by wp redis enable. */
if (PHP_SAPI !== 'cli') {
    exit();
}
$file = '/var/www/html/wp-config.php';
$original = file_get_contents($file);
$updated = preg_replace(
    "/^define\\(\\s*'WP_REDIS_HOST'\\s*,\\s*'redis'\\s*\\);[ \\t]*$/m",
    "if (!defined('WP_REDIS_HOST')) { define('WP_REDIS_HOST', 'redis'); }",
    $original,
);
$updated = preg_replace(
    "/^define\\(\\s*'WP_REDIS_PORT'\\s*,\\s*(?:6379|'6379')\\s*\\);[ \\t]*$/m",
    "if (!defined('WP_REDIS_PORT')) { define('WP_REDIS_PORT', 6379); }",
    $updated,
);
if ($updated !== $original && file_put_contents($file, $updated, LOCK_EX) === false) {
    throw new RuntimeException('Could not normalize Redis configuration.');
}
echo "Redis definitions are guarded; other configuration is preserved.\n";
