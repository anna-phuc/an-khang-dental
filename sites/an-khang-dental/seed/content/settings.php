<?php
/**
 * BE-AKD-01/03 – Settings → An Khang Dental settings (option `akd_site_settings`): written once
 * with the default clinic details and wording. Never overwrites values saved in wp-admin.
 *
 *   bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/content/settings.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'akd_core_settings_defaults' ) ) {
	WP_CLI::error( 'akd-core is not active (or too old): akd_core_settings_defaults() is missing.' );
}

if ( false === get_option( 'akd_site_settings', false ) ) {
	add_option( 'akd_site_settings', akd_core_settings_defaults(), '', true );
	WP_CLI::log( '• option akd_site_settings created with the default clinic details' );
} else {
	WP_CLI::log( '• option akd_site_settings exists – kept as saved in wp-admin' );
}
