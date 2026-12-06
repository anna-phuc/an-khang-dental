<?php
/**
 * Test helper for S2-AC1 ("change one Global Color and the whole site follows"): set the Primary
 * Global Color of the Elementor Kit to a test value, then back to the approved value
 * (design/elementor-kit.json → kit.system_colors, `primary`, #0A7C88; the test reads it from that file).
 * Saves through Elementor's document API (same as Site Settings),
 * then clears Elementor's CSS cache (= `wp elementor flush-css`) and the WP Super Cache page cache,
 * so the next page view uses the new colour.
 *
 *   wp eval-file sites/an-khang-dental/seed/tools/set-kit-color.php set 8A2BE2
 *   wp eval-file sites/an-khang-dental/seed/tools/set-kit-color.php set 0A7C88   (approved value)
 *   wp eval-file sites/an-khang-dental/seed/tools/set-kit-color.php get
 *
 * Prints one line: "primary=#RRGGBB". Only the Primary colour changes; nothing is deleted.
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active.' );
}

$akd_args   = isset( $args ) && is_array( $args ) ? array_values( $args ) : array();
$akd_action = isset( $akd_args[0] ) ? (string) $akd_args[0] : 'get';

$akd_kit_id = (int) \Elementor\Plugin::$instance->kits_manager->get_active_id();
$akd_kit    = $akd_kit_id ? \Elementor\Plugin::$instance->documents->get( $akd_kit_id, false ) : null;
if ( ! $akd_kit ) {
	WP_CLI::error( 'Could not load the active Kit.' );
}

/**
 * Primary colour currently stored in the Kit.
 *
 * @param int $kit_id Kit post ID.
 * @return string
 */
$akd_current_primary = static function ( $kit_id ) {
	$settings = get_post_meta( $kit_id, '_elementor_page_settings', true );
	foreach ( ( is_array( $settings ) && isset( $settings['system_colors'] ) ? $settings['system_colors'] : array() ) as $color ) {
		if ( isset( $color['_id'], $color['color'] ) && 'primary' === $color['_id'] ) {
			return strtoupper( (string) $color['color'] );
		}
	}
	return '';
};

if ( 'get' === $akd_action ) {
	WP_CLI::log( 'primary=' . $akd_current_primary( $akd_kit_id ) );
	return;
}

if ( 'set' === $akd_action ) {
	$akd_hex = strtoupper( ltrim( isset( $akd_args[1] ) ? (string) $akd_args[1] : '', '#' ) );
	if ( ! preg_match( '/^[0-9A-F]{6}$/', $akd_hex ) ) {
		WP_CLI::error( 'Usage: set RRGGBB' );
	}
	$akd_hex = '#' . $akd_hex;
} else {
	WP_CLI::error( 'Usage: set RRGGBB | get' );
}

// Elementor checks the current user's capabilities when saving a document.
if ( ! current_user_can( 'manage_options' ) ) {
	$akd_admins = get_users(
		array(
			'role'   => 'administrator',
			'number' => 1,
			'fields' => 'ID',
		)
	);
	if ( ! $akd_admins ) {
		WP_CLI::error( 'No administrator account found.' );
	}
	wp_set_current_user( (int) $akd_admins[0] );
}

if ( $akd_current_primary( $akd_kit_id ) !== $akd_hex ) {
	$akd_settings = $akd_kit->get_settings();
	$akd_settings = is_array( $akd_settings ) ? $akd_settings : array();
	foreach ( $akd_settings['system_colors'] as $akd_i => $akd_color ) {
		if ( isset( $akd_color['_id'] ) && 'primary' === $akd_color['_id'] ) {
			$akd_settings['system_colors'][ $akd_i ]['color'] = $akd_hex;
		}
	}
	$akd_settings['post_status'] = 'publish';
	if ( ! $akd_kit->save( array( 'settings' => $akd_settings ) ) ) {
		WP_CLI::error( 'Elementor could not save the Kit.' );
	}
}

// Same as `wp elementor flush-css`, then the page cache (cached HTML embeds the Kit CSS).
\Elementor\Plugin::$instance->files_manager->clear_cache();
if ( function_exists( 'wp_cache_clear_cache' ) ) {
	wp_cache_clear_cache();
}

WP_CLI::log( 'primary=' . $akd_current_primary( $akd_kit_id ) );
