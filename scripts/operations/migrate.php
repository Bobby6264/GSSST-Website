<?php
// Only explicitly registered, rerunnable migrations belong here. Never glob legacy scripts.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require_once '/var/www/html/wp-load.php';
global $wpdb;
$steps = [
    '001_review_schema' => static function () use ($wpdb) {
        \GSSST\Review\install();
        $table = \GSSST\Review\table();
        $columns = $wpdb->get_col("SHOW COLUMNS FROM `$table`");
        if (array_diff(['id','owner','kind','activity','added','updated','details','fingerprint'], $columns)) {
            throw new RuntimeException('Academic review schema incomplete.');
        }
    },
    '002_academic_statistics' => static function () {
        require __DIR__ . '/../migrations/create-academic-statistics.php';
    },
];
$lock = 'gssst_migrations_' . md5(DB_NAME . $wpdb->prefix);
if ((int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $lock)) !== 1) {
    throw new RuntimeException('Migration lock unavailable.');
}
try {
    foreach ($steps as $key => $run) {
        $option = 'gssst_migration_' . $key;
        $applied = get_option($option);
        if (!$applied && ($argv[1] ?? '') === 'apply') {
            try {
                $run();
                $applied = gmdate('c');
                if (!add_option($option, $applied, '', false)) {
                    throw new RuntimeException('Unable to record completion.');
                }
            } catch (Throwable $error) {
                fwrite(STDERR, $key . ' failed: ' . $error->getMessage() . PHP_EOL);
                exit(1);
            }
        }
        echo $key . ' ' . ($applied ?: 'pending') . PHP_EOL;
    }
} finally {
    $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
}
