<?php
/**
 * Run inside the app container (stdin or mounted path):
 *   docker compose exec -T app php < docker/regenerate-elementor-css.php
 *
 * Clears Elementor file cache so CSS is regenerated on next page load.
 */
require '/var/www/html/wp-load.php';

if (! class_exists('\Elementor\Plugin')) {
    fwrite(STDERR, "Elementor is not loaded. Activate the plugin.\n");
    exit(1);
}

$plugin = \Elementor\Plugin::instance();

if ($plugin->files_manager && method_exists($plugin->files_manager, 'clear_cache')) {
    $plugin->files_manager->clear_cache();
    echo "Elementor file cache cleared.\n";
} else {
    fwrite(STDERR, "Elementor API missing clear_cache(); use WP Admin → Elementor → Tools → Regenerate CSS & Data.\n");
    exit(1);
}

echo "Reload https://elementor.test/ (hard refresh). If styles are still missing, run Regenerate CSS & Data in Elementor → Tools.\n";
