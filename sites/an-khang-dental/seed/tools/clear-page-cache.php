<?php
/**
 * Purge the WP Super Cache page cache (the same action as "Delete Cache" in Settings > WP Super Cache).
 * Only regenerable cached HTML is removed; no content or settings. Needed after seed.sh, because
 * `wp elementor flush-css` regenerates Elementor CSS and cached pages would still point at the old
 * files. Does nothing when WP Super Cache is not active.
 *   wp eval-file sites/an-khang-dental/seed/tools/clear-page-cache.php
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wp_cache_clear_cache' ) ) {
	WP_CLI::log( 'wp-super-cache: not active, nothing to purge' );
	return;
}

wp_cache_clear_cache();
WP_CLI::log( 'wp-super-cache: page cache purged (pages are cached again on the next visit)' );
