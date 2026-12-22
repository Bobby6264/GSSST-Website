<?php
// Run once from the repository: docker compose exec -T -u www-data wordpress php < scripts/migrations/convert-library-photos-to-webp.php
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require getcwd() . '/wp-load.php';

if (!wp_image_editor_supports(['mime_type' => 'image/webp'])) {
    fwrite(STDERR, "WebP encoding is unavailable.\n");
    exit(1);
}

/** Save a sibling file so the old URLs and cropped files remain valid. */
function cic_migrate_library_photo_file($file, &$created)
{
    $editor = wp_get_image_editor($file);
    if (is_wp_error($editor)) {
        throw new RuntimeException($editor->get_error_message());
    }

    $directory = dirname($file);
    $name = pathinfo($file, PATHINFO_FILENAME);
    $new_file = trailingslashit($directory) . wp_unique_filename($directory, $name . '-webp.webp');
    $saved = $editor->save($new_file, 'image/webp');
    if (is_wp_error($saved)) {
        throw new RuntimeException($saved->get_error_message());
    }
    $created[] = $saved['path'];
    return $saved;
}

$ids = get_posts([
    'post_type' => 'attachment',
    'post_status' => 'inherit',
    'post_mime_type' => ['image/jpeg', 'image/png'],
    'fields' => 'ids',
    'posts_per_page' => -1,
]);
$failures = 0;

foreach ($ids as $id) {
    $original = get_attached_file($id);
    $metadata = wp_get_attachment_metadata($id);
    $created = [];
    $converted_sizes = [];

    if ($original && get_post_mime_type($id) === 'image/png' && !cic_is_static_png($original)) {
        echo "Skipped PNG $id because it is animated or could not be read.\n";
        continue;
    }

    try {
        if (!$original || empty($metadata['file'])) {
            throw new RuntimeException('Missing attachment file or metadata.');
        }

        $full = cic_migrate_library_photo_file($original, $created);
        foreach ($metadata['sizes'] ?? [] as $name => $size) {
            $source = trailingslashit(dirname($original)) . $size['file'];
            if (empty($converted_sizes[$source])) {
                $converted_sizes[$source] = cic_migrate_library_photo_file($source, $created);
            }
            $converted = $converted_sizes[$source];
            $metadata['sizes'][$name]['file'] = $converted['file'];
            $metadata['sizes'][$name]['mime-type'] = $converted['mime-type'];
            $metadata['sizes'][$name]['filesize'] = $converted['filesize'];
        }

        $metadata['original_image'] ??= wp_basename($original);
        $metadata['file'] = _wp_relative_upload_path($full['path']);
        $metadata['filesize'] = $full['filesize'];
    } catch (RuntimeException $error) {
        foreach ($created as $file) {
            wp_delete_file($file);
        }
        fwrite(STDERR, "Skipped attachment $id: {$error->getMessage()}\n");
        $failures++;
        continue;
    }

    // Update the existing attachment so saved selections and IDs remain valid.
    update_attached_file($id, $full['path']);
    wp_update_attachment_metadata($id, $metadata);
    $result = wp_update_post(['ID' => $id, 'post_mime_type' => 'image/webp'], true);
    if (is_wp_error($result) || get_attached_file($id) !== $full['path']
        || (wp_get_attachment_metadata($id)['file'] ?? '') !== $metadata['file']) {
        fwrite(STDERR, "Could not verify the saved update for attachment $id.\n");
        $failures++;
        continue;
    }
    echo "Converted attachment $id and " . count($converted_sizes) . " existing sizes.\n";
}

exit($failures > 0 ? 1 : 0);
