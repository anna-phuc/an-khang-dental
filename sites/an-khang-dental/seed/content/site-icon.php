<?php
/**
 * Site Icon (favicon) for An Khang Dental: imports seed/images/site-icon-512.png once (512 × 512,
 * square tooth mark drawn for this site) with the Site Icon sizes WordPress makes in
 * Settings > General (512, 270, 192, 180, 32) and sets the `site_icon` option.
 * Core then prints the icon links and redirects /favicon.ico to the 32 px file.
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/content/site-icon.php
 * Idempotent: the attachment is found again by the meta `akd_seed_key` = site-icon; nothing is deleted.
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

$akd_icon_file = dirname( __DIR__ ) . '/images/site-icon-512.png';
$akd_icon_key  = 'site-icon';

$akd_icon_id = (int) current(
	get_posts(
		array(
			'post_type'        => 'attachment',
			'post_status'      => 'inherit',
			'meta_key'         => 'akd_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Seed script, runs from WP-CLI only.
			'meta_value'       => $akd_icon_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Seed script, runs from WP-CLI only.
			'fields'           => 'ids',
			'posts_per_page'   => 1,
			'suppress_filters' => true,
		)
	)
);

if ( ! $akd_icon_id ) {
	if ( ! is_readable( $akd_icon_file ) ) {
		WP_CLI::error( 'Missing seed/images/site-icon-512.png' );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-site-icon.php';

	$akd_tmp = wp_tempnam( 'site-icon-512.png' );
	if ( ! $akd_tmp || ! copy( $akd_icon_file, $akd_tmp ) ) {
		WP_CLI::error( 'Could not copy the site icon to a temporary file.' );
	}

	// Same sizes as a Site Icon chosen in the admin.
	$akd_site_icon = new WP_Site_Icon();
	add_filter( 'intermediate_image_sizes_advanced', array( $akd_site_icon, 'additional_sizes' ) );
	$akd_icon_id = media_handle_sideload(
		array(
			'name'     => 'akd-site-icon.png',
			'tmp_name' => $akd_tmp,
		),
		0,
		'An Khang Dental site icon'
	);
	remove_filter( 'intermediate_image_sizes_advanced', array( $akd_site_icon, 'additional_sizes' ) );

	if ( is_wp_error( $akd_icon_id ) ) {
		WP_CLI::error( $akd_icon_id->get_error_message() );
	}
	$akd_icon_id = (int) $akd_icon_id;
	update_post_meta( $akd_icon_id, 'akd_seed_key', $akd_icon_key );
	update_post_meta( $akd_icon_id, '_wp_attachment_context', 'site-icon' );
	update_post_meta( $akd_icon_id, '_wp_attachment_image_alt', '' );
	WP_CLI::log( sprintf( '• site icon attachment created (#%d)', $akd_icon_id ) );
}

// Repair: if the Site Icon sizes are missing from the attachment metadata (for example after a plain
// `wp media regenerate`, which only knows the registered sizes), rebuild them the way the admin does.
// Existing files of the same name are rewritten; nothing is deleted. Theme sizes are not made for the icon.
$akd_icon_meta = wp_get_attachment_metadata( $akd_icon_id );
if ( ! is_array( $akd_icon_meta ) || empty( $akd_icon_meta['sizes']['site_icon-32'] ) ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-site-icon.php';
	$akd_site_icon  = new WP_Site_Icon();
	$akd_icon_sizes = static function ( $sizes ) {
		unset( $sizes['akd-hero'] );
		return $sizes;
	};
	add_filter( 'intermediate_image_sizes_advanced', array( $akd_site_icon, 'additional_sizes' ) );
	add_filter( 'intermediate_image_sizes_advanced', $akd_icon_sizes, 20 );
	$akd_icon_meta = wp_generate_attachment_metadata( $akd_icon_id, (string) get_attached_file( $akd_icon_id ) );
	remove_filter( 'intermediate_image_sizes_advanced', $akd_icon_sizes, 20 );
	remove_filter( 'intermediate_image_sizes_advanced', array( $akd_site_icon, 'additional_sizes' ) );
	if ( is_array( $akd_icon_meta ) && ! empty( $akd_icon_meta['sizes']['site_icon-32'] ) ) {
		wp_update_attachment_metadata( $akd_icon_id, $akd_icon_meta );
		WP_CLI::log( sprintf( '• site icon sizes rebuilt (#%d)', $akd_icon_id ) );
	} else {
		WP_CLI::warning( 'Could not rebuild the Site Icon sizes.' );
	}
}

if ( (int) get_option( 'site_icon' ) !== $akd_icon_id ) {
	update_option( 'site_icon', $akd_icon_id );
	WP_CLI::log( sprintf( '• site_icon set to #%d', $akd_icon_id ) );
}

// Elementor's Kit (Site Settings > Site Identity) keeps its own copy of the favicon and writes it back
// to `site_icon` every time the Kit is saved (kit.php, the editor, seed/tools/set-kit-color.php).
// Store the same icon there, so a Kit save never clears the Site Icon.
$akd_kit_id = (int) get_option( 'elementor_active_kit' );
$akd_kit_ps = $akd_kit_id ? get_post_meta( $akd_kit_id, '_elementor_page_settings', true ) : '';
if ( is_array( $akd_kit_ps ) ) {
	$akd_favicon = array(
		'url'  => (string) wp_get_attachment_url( $akd_icon_id ),
		'id'   => (string) $akd_icon_id,
		'size' => '',
	);
	if ( ! isset( $akd_kit_ps['site_favicon'] ) || $akd_kit_ps['site_favicon'] !== $akd_favicon ) {
		$akd_kit_ps['site_favicon'] = $akd_favicon;
		update_post_meta( $akd_kit_id, '_elementor_page_settings', wp_slash( $akd_kit_ps ) );
		WP_CLI::log( sprintf( '• Elementor Kit #%d Site Identity favicon = #%d', $akd_kit_id, $akd_icon_id ) );
	}
}

WP_CLI::success( sprintf( 'Site icon #%d: %s', $akd_icon_id, (string) get_site_icon_url( 32 ) ) );
