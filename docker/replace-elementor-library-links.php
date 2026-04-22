<?php
/**
 * Replace imported Elementor demo links (library.elementor.com) with your local site.
 *
 * Run (from repo root):
 *   docker compose exec -T app php < docker/replace-elementor-library-links.php
 *
 * This updates:
 * - wp_posts.post_content (published pages only)
 * - wp_postmeta for _elementor_data and _elementor_element_cache (published pages only)
 *
 * NOTE: This is destructive. Make a DB backup if needed.
 */
require '/var/www/html/wp-load.php';

if (php_sapi_name() !== 'cli') {
	fwrite(STDERR, "CLI only.\n");
	exit(1);
}

global $wpdb;

$to_host = parse_url(home_url('/'), PHP_URL_HOST) ?: 'elementor.test';
$to = 'https://' . $to_host;

echo "Replacing any occurrence of:\n  FROM HOST: library.elementor.com\n  TO HOST:   {$to_host}\n\n";

// Only published pages (skip revisions).
$page_ids = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT ID FROM {$wpdb->posts}
		 WHERE post_type = 'page'
		   AND post_status = 'publish'
		   AND post_content LIKE %s",
		'%' . $wpdb->esc_like('library.elementor.com') . '%'
	)
);

$page_ids = array_map('intval', $page_ids);
sort($page_ids);

if (!$page_ids) {
	echo "No published pages contain library.elementor.com in post_content.\n";
}

$updated_posts = 0;
foreach ($page_ids as $id) {
	$post = get_post($id);
	if (!$post) {
		continue;
	}
	$new = str_replace('library.elementor.com', $to_host, $post->post_content);
	if ($new !== $post->post_content) {
		$ok = wp_update_post(
			[
				'ID' => $id,
				'post_content' => $new,
			],
			true
		);
		if (!is_wp_error($ok)) {
			++$updated_posts;
			echo "Updated post_content for page #{$id} ({$post->post_title})\n";
		} else {
			fwrite(STDERR, "Failed updating page #{$id}: " . $ok->get_error_message() . "\n");
		}
	}
}

// Elementor meta keys often contain JSON/serialized content; we only do a simple string replace of the URL prefix.
// Elementor meta values are typically JSON; replacing the hostname is safe. Avoid doing this via raw SQL on serialized blobs.
$meta_keys = ['_elementor_data', '_elementor_element_cache'];
$updated_meta = 0;

foreach ($page_ids as $id) {
	foreach ($meta_keys as $key) {
		$meta_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT meta_id
				 FROM {$wpdb->postmeta}
				 WHERE post_id = %d
				   AND meta_key = %s
				   AND meta_value LIKE %s",
				$id,
				$key,
				'%' . $wpdb->esc_like('library.elementor.com') . '%'
			)
		);

		foreach ($meta_ids as $meta_id) {
			$meta_id = (int) $meta_id;
			$val = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_id = %d",
					$meta_id
				)
			);
			if (!is_string($val) || $val === '') {
				continue;
			}
			$new = str_replace('library.elementor.com', $to_host, $val);
			if ($new !== $val) {
				$wpdb->update(
					$wpdb->postmeta,
					['meta_value' => $new],
					['meta_id' => $meta_id],
					['%s'],
					['%d']
				);
				++$updated_meta;
				echo "Updated {$key} meta_id={$meta_id} for page #{$id}\n";
			}
		}
	}
}

// Also catch published pages that only have the URL in Elementor meta (not in post_content).
$extra_meta_ids = $wpdb->get_col(
	"SELECT DISTINCT post_id
	 FROM {$wpdb->postmeta}
	 WHERE meta_key IN ('_elementor_data','_elementor_element_cache')
	   AND meta_value LIKE '%library.elementor.com%'"
);
$extra_meta_ids = array_values(array_diff(array_map('intval', $extra_meta_ids), $page_ids));
sort($extra_meta_ids);

foreach ($extra_meta_ids as $id) {
	$post = get_post($id);
	if (!$post || $post->post_type !== 'page' || $post->post_status !== 'publish') {
		continue;
	}
	foreach ($meta_keys as $key) {
		$meta_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT meta_id
				 FROM {$wpdb->postmeta}
				 WHERE post_id = %d
				   AND meta_key = %s
				   AND meta_value LIKE %s",
				$id,
				$key,
				'%' . $wpdb->esc_like('library.elementor.com') . '%'
			)
		);

		foreach ($meta_ids as $meta_id) {
			$meta_id = (int) $meta_id;
			$val = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_id = %d",
					$meta_id
				)
			);
			if (!is_string($val) || $val === '') {
				continue;
			}
			$new = str_replace('library.elementor.com', $to_host, $val);
			if ($new !== $val) {
				$wpdb->update(
					$wpdb->postmeta,
					['meta_value' => $new],
					['meta_id' => $meta_id],
					['%s'],
					['%d']
				);
				++$updated_meta;
				echo "Updated {$key} meta_id={$meta_id} for page #{$id} ({$post->post_title})\n";
			}
		}
	}
}

// Clear Elementor generated CSS so links/styles refresh.
if (class_exists('\\Elementor\\Plugin')) {
	$plugin = \Elementor\Plugin::instance();
	if ($plugin->files_manager && method_exists($plugin->files_manager, 'clear_cache')) {
		$plugin->files_manager->clear_cache();
		echo "\nElementor file cache cleared.\n";
	}
}

echo "\nDone.\n";
echo "Updated pages (post_content): {$updated_posts}\n";
echo "Updated page meta rows: {$updated_meta}\n";

exit(0);

