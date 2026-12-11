<?php
/** Run explicitly through the WordPress container, never on a public request. */
if (PHP_SAPI !== 'cli') {
    exit();
}
require_once '/var/www/html/wp-load.php';
$result = cic_install_recovery_pages();
if (is_wp_error($result)) {
    throw new RuntimeException($result->get_error_message());
}
echo "Recovery pages ready.\n";
