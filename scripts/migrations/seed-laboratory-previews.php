<?php
/** Run with docker compose exec -T -u www-data wordpress php < scripts/migrations/seed-laboratory-previews.php */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require '/var/www/html/wp-load.php';

$gallery_files = [];
foreach (cic_get_gallery_settings()['images'] ?? [] as $item) {
    $file = wp_basename((string) wp_parse_url($item['image_url'] ?? '', PHP_URL_PATH));
    if (($item['type'] ?? 'image') === 'image' && preg_match('/^[a-j]\.jpg$/i', $file)) {
        $gallery_files[strtolower($file)] = true;
    }
}
$photos = [];
foreach (get_posts([
    'post_type' => 'attachment',
    'post_status' => 'inherit',
    'post_mime_type' => 'image',
    'numberposts' => -1,
]) as $attachment) {
    $file = strtolower(wp_basename((string) get_post_meta($attachment->ID, '_wp_attached_file', true)));
    $file = preg_replace('/-webp\.webp$/', '.jpg', $file);
    if (isset($gallery_files[$file])) {
        $photos[$file] = $attachment->ID;
    }
}
$photos = array_values($photos);
$students = array_keys(cic_laboratory_students());
$faculty = get_users(['role' => 'faculty', 'fields' => 'ID', 'orderby' => 'display_name']);
if (count($photos) < 4 || count($students) < 4 || count($faculty) < 2) {
    fwrite(STDERR, "The preview needs four department gallery photos, four active directory students and two faculty records.\n");
    exit(1);
}

$previews = [
    'hardware-laboratory' => ['H-101', '09:00', '17:00', 'Build and measure RF circuits, antenna prototypes, and communication links.', 'RF measurement bench, antenna test fixtures, signal generators', 'Book an instrument bench before bringing a prototype.'],
    'mspc-lab' => ['S-204', '10:00', '18:00', 'Explore signal processing workflows from waveform capture through algorithm evaluation.', 'Signal analysis workstations, waveform capture, playback tools', 'Reserve a workstation for larger simulations.'],
    'network-lab' => ['N-203', '09:30', '17:30', 'Set up repeatable network experiments and measure performance under changing traffic conditions.', 'Switching racks, packet capture workstations, traffic test setups', 'Use the training network for traffic and packet-capture exercises.'],
    'project-lab' => ['P-105', '10:00', '18:30', 'Bring embedded and telecom prototypes together for integration, debugging, and demonstrations.', 'Prototyping stations, embedded boards, sensor integration benches', 'Coordinate bench access before setting up a demonstration.'],
];
$offset = 0;
foreach ($previews as $slug => [$room, $opens, $closes, $description, $facilities, $access]) {
    $lab = get_page_by_path($slug, OBJECT, 'cic_lab');
    if (!$lab) {
        fwrite(STDERR, "Missing laboratory $slug\n");
        exit(1);
    }
    $record = (array) get_post_meta($lab->ID, 'cic_directory_record', true);
    if (!empty($record['description'])) {
        echo "$slug already has administrator-entered details\n";
        continue;
    }
    $take = static fn ($items, $count) => array_slice(array_merge($items, $items), $offset % count($items), $count);
    $data = compact('room', 'opens', 'closes', 'description', 'facilities', 'access');
    $data['photos'] = $take($photos, 4);
    $data['student_ids'] = $take($students, 4);
    $data['supervisors'] = $take($faculty, 2);
    update_post_meta($lab->ID, '_cic_laboratory_preview', wp_slash($data));
    $offset += 3;
    echo "$slug preview saved using existing gallery and directory records\n";
}
