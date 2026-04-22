<?php
/**
 * Remove Elementor-related rows from the WordPress database (plugin should be deactivated/deleted).
 * Run in the app container from the project root:
 *   docker compose exec -T app php < docker/clean-elementor-db.php
 *
 * Optional: rm -rf wordpress/wp-content/uploads/elementor
 */
require '/var/www/html/wp-load.php';

if (php_sapi_name() !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

global $wpdb;

$p = $wpdb->posts;
$pm = $wpdb->postmeta;
$tm = $wpdb->term_taxonomy;
$t = $wpdb->terms;
$tr = $wpdb->term_relationships;
$termmeta = $wpdb->termmeta;
$o = $wpdb->options;
$um = $wpdb->usermeta;

echo "Elementor DB cleanup (prefix {$wpdb->prefix})\n";

// --- Custom post types (Elementor & common Pro CPT slugs)
$known_types = [
    'elementor_library',
    'elementor_font',
    'elementor_snippet',
    'e-floating-buttons',
    'e-floating-elements',
];

$types_from_db = $wpdb->get_col(
    "SELECT DISTINCT post_type FROM {$p} WHERE post_type LIKE 'elementor%'"
);
$post_types = array_unique(array_merge($known_types, $types_from_db));

$deleted_posts = 0;
foreach ($post_types as $pt) {
    $ids = $wpdb->get_col($wpdb->prepare("SELECT ID FROM {$p} WHERE post_type = %s", $pt));
    foreach ($ids as $id) {
        if (wp_delete_post((int) $id, true)) {
            ++$deleted_posts;
        }
    }
    if (count($ids) > 0) {
        echo "Deleted " . count($ids) . " posts of type \"{$pt}\"\n";
    }
}

// --- Taxonomies (plugin inactive: use SQL, not wp_delete_term)
$taxonomies = $wpdb->get_col(
    "SELECT DISTINCT taxonomy FROM {$tm} WHERE taxonomy LIKE 'elementor%'"
);
$elementor_term_ids = $wpdb->get_col(
    "SELECT DISTINCT term_id FROM {$tm} WHERE taxonomy LIKE 'elementor%'"
);

foreach ($taxonomies as $taxonomy) {
    $tt_ids = $wpdb->get_col($wpdb->prepare(
        "SELECT term_taxonomy_id FROM {$tm} WHERE taxonomy = %s",
        $taxonomy
    ));
    foreach ($tt_ids as $tt_id) {
        $wpdb->delete($tr, ['term_taxonomy_id' => (int) $tt_id], ['%d']);
        $wpdb->delete($tm, ['term_taxonomy_id' => (int) $tt_id], ['%d']);
    }
    echo "Removed taxonomy \"{$taxonomy}\" (term_taxonomy rows)\n";
}

foreach (array_unique($elementor_term_ids) as $tid) {
    $tid = (int) $tid;
    if ($tid < 1) {
        continue;
    }
    $remaining = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$tm} WHERE term_id = %d",
        $tid
    ));
    if ($remaining === 0) {
        $wpdb->delete($termmeta, ['term_id' => $tid], ['%d']);
        $wpdb->delete($t, ['term_id' => $tid], ['%d']);
    }
}
echo "Cleaned terms that only belonged to Elementor taxonomies\n";

// --- Post meta (builder data on pages, etc.)
$like_elementor_meta = $wpdb->esc_like('_elementor') . '%';
$n1 = (int) $wpdb->query($wpdb->prepare(
    "DELETE FROM {$pm} WHERE meta_key LIKE %s",
    $like_elementor_meta
));
echo "Deleted postmeta rows (meta_key LIKE _elementor%%): {$n1}\n";

$like_elementor_pub = $wpdb->esc_like('elementor') . '%';
$n2 = (int) $wpdb->query($wpdb->prepare(
    "DELETE FROM {$pm} WHERE meta_key LIKE %s AND meta_key NOT LIKE %s",
    $like_elementor_pub,
    $like_elementor_meta
));
echo "Deleted postmeta rows (meta_key LIKE elementor%% excluding _elementor): {$n2}\n";

// --- Options
$n3 = (int) $wpdb->query(
    "DELETE FROM {$o} WHERE option_name LIKE 'elementor%' OR option_name LIKE '\_elementor%' ESCAPE '\\\\'"
);
echo "Deleted options rows: {$n3}\n";

// --- Transients
$n4 = (int) $wpdb->query(
    "DELETE FROM {$o} WHERE option_name LIKE '\_transient\_elementor%' ESCAPE '\\\\'
        OR option_name LIKE '\_transient\_timeout\_elementor%' ESCAPE '\\\\'
        OR option_name LIKE '\_site\_transient\_elementor%' ESCAPE '\\\\'
        OR option_name LIKE '\_site\_transient\_timeout\_elementor%' ESCAPE '\\\\'"
);
echo "Deleted transient option rows (elementor): {$n4}\n";

// --- User meta
$n5 = (int) $wpdb->query(
    "DELETE FROM {$um} WHERE meta_key LIKE 'elementor%' OR meta_key LIKE '\_elementor%' ESCAPE '\\\\'"
);
echo "Deleted usermeta rows: {$n5}\n";

// --- Term meta left on remaining terms (elementor-specific keys only)
$n6 = (int) $wpdb->query($wpdb->prepare(
    "DELETE FROM {$termmeta} WHERE meta_key LIKE %s OR meta_key LIKE %s",
    $like_elementor_meta,
    $like_elementor_pub
));
echo "Deleted termmeta rows (elementor keys): {$n6}\n";

flush_rewrite_rules(true);
delete_option('rewrite_rules');

echo "\nDone. Install Elementor again from WP Admin, Plugins, Add New.\n";
echo "Optional: remove generated files: rm -rf wordpress/wp-content/uploads/elementor\n";

exit(0);
