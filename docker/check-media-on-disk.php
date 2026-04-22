<?php
/**
 * Compare attachment metadata to files on disk (run in app container):
 *   docker compose exec -T app php < docker/check-media-on-disk.php
 */
require '/var/www/html/wp-load.php';

$upload_dir = wp_upload_dir();
if (! empty($upload_dir['error'])) {
    fwrite(STDERR, $upload_dir['error'] . "\n");
    exit(1);
}

$base = trailingslashit($upload_dir['basedir']);
$q = new WP_Query([
    'post_type'      => 'attachment',
    'post_status'    => 'inherit',
    'posts_per_page' => -1,
    'fields'         => 'ids',
]);

$missing = [];
foreach ($q->posts as $id) {
    $file = get_attached_file($id);
    if (! $file) {
        $missing[] = [ 'id' => $id, 'path' => '(no attached file meta)' ];
        continue;
    }
    if (! is_file($file)) {
        $missing[] = [ 'id' => $id, 'path' => $file ];
    }
}

echo 'Upload base: ' . $base . "\n";
echo 'Attachments in DB: ' . count($q->posts) . "\n";
echo 'Missing on disk: ' . count($missing) . "\n";

foreach (array_slice($missing, 0, 15) as $row) {
    echo '  #' . $row['id'] . ' ' . $row['path'] . "\n";
}
if (count($missing) > 15) {
    echo '  ... and ' . (count($missing) - 15) . " more\n";
}

exit(count($missing) > 0 ? 2 : 0);
