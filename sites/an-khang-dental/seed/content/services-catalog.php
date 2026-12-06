<?php
/**
 * BE-AKD-02 – the service catalog as Service posts (CPT akd_service): one post per service with
 * its starting price (`akd_price_from`), other prices (`akd_price_items`), own page or not
 * (`akd_detail_page`), card icon and link text, and the catalog order (menu_order).
 *
 * The three services with a page are created by seed/elementor/pages/services-detail.php (run
 * before this file); the other three (Check-up & Cleaning, Fillings & Crowns, Emergency Care) are
 * created here without a page of their own. Catalog fields are written ONCE per service (marker
 * meta `akd_seed_catalog`), so prices and settings edited later in wp-admin are never overwritten.
 *
 *   bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/content/services-catalog.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/elementor/lib.php';

if ( ! post_type_exists( 'akd_service' ) ) {
	WP_CLI::error( 'akd-core is not active: the Service post type is missing.' );
}

// Key => [title, starting price, other prices, own page, icon, card link text, short description].
$akd_catalog = array(
	'check-up-cleaning' => array( 'Check-up & Cleaning', 95, "Digital X-rays (full set) | 45\nChild exam | 65\nFluoride treatment | 30", false, 'tooth', 'Book a check-up', 'A thorough exam, digital X-rays when needed, and a gentle professional cleaning.' ),
	'teeth-whitening'   => array( 'Teeth Whitening', 350, 'Take-home whitening kit | 199', true, 'sparkles', 'Whitening details', '' ),
	'braces-aligners'   => array( 'Braces & Aligners', 4800, "Ceramic braces | 5400\nClear aligners | 5500\nRetainer set | 350", true, 'braces', 'Braces details', '' ),
	'dental-implants'   => array( 'Dental Implants', 3200, '', true, 'implant', 'Implant details', '' ),
	'fillings-crowns'   => array( 'Fillings & Crowns', 180, "Bonding | 220\nPorcelain veneer | 950\nCrown | 1100", false, 'shield-check', 'Book fillings & crowns', 'Tooth-coloured fillings and custom crowns that restore strength and shape.' ),
	'emergency-care'    => array( 'Emergency Care', 120, '', false, 'emergency', 'Request an emergency visit', 'Toothache, chipped or knocked-out tooth? Call us and we will see you quickly.' ),
);

$akd_author  = get_user_by( 'login', 'linh.nguyen' );
$akd_order   = 0;
$akd_created = 0;
$akd_filled  = 0;

foreach ( $akd_catalog as $akd_key => $akd_row ) {
	++$akd_order;
	list( $akd_title, $akd_price, $akd_items, $akd_has_page, $akd_icon, $akd_link, $akd_excerpt ) = $akd_row;

	$akd_id = akd_seed_find( 'service/' . $akd_key, 'akd_service' );
	if ( ! $akd_id && $akd_has_page ) {
		WP_CLI::warning( sprintf( 'Service %s not found – run seed/elementor/pages/services-detail.php first.', $akd_key ) );
		continue;
	}
	if ( ! $akd_id ) {
		$akd_id = (int) wp_insert_post(
			wp_slash(
				array(
					'post_type'      => 'akd_service',
					'post_status'    => 'publish',
					'post_title'     => $akd_title,
					'post_name'      => $akd_key,
					'post_excerpt'   => $akd_excerpt,
					'post_author'    => $akd_author ? $akd_author->ID : 0,
					'menu_order'     => $akd_order,
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
				)
			)
		);
		if ( ! $akd_id ) {
			WP_CLI::warning( sprintf( 'Service %s could not be created.', $akd_key ) );
			continue;
		}
		update_post_meta( $akd_id, 'akd_seed_key', 'service/' . $akd_key );
		update_post_meta( $akd_id, 'akd_service_key', $akd_key );
		++$akd_created;
		WP_CLI::log( sprintf( '• akd_service created "%s" (#%d, catalog only)', $akd_title, $akd_id ) );
	}

	if ( get_post_meta( $akd_id, 'akd_seed_catalog', true ) ) {
		continue; // Catalog fields already written once; wp-admin owns them now.
	}

	update_post_meta( $akd_id, 'akd_price_from', $akd_price );
	if ( '' !== $akd_items ) {
		update_post_meta( $akd_id, 'akd_price_items', $akd_items );
	}
	if ( $akd_has_page ) {
		update_post_meta( $akd_id, 'akd_detail_page', '1' );
	}
	update_post_meta( $akd_id, 'akd_icon', $akd_icon );
	update_post_meta( $akd_id, 'akd_card_link', $akd_link );
	if ( 0 === (int) get_post_field( 'menu_order', $akd_id ) ) {
		wp_update_post(
			array(
				'ID'         => $akd_id,
				'menu_order' => $akd_order,
			)
		);
	}
	update_post_meta( $akd_id, 'akd_seed_catalog', '1' );
	++$akd_filled;
}

if ( function_exists( 'akd_core_flush_catalog' ) ) {
	akd_core_flush_catalog();
}
$akd_check = function_exists( 'akd_core_service_catalog' ) ? akd_core_service_catalog() : array();
WP_CLI::success(
	sprintf(
		'Catalog: %d services (%s); created %d, catalog fields written %d.',
		count( $akd_check ),
		implode( ', ', array_keys( $akd_check ) ),
		$akd_created,
		$akd_filled
	)
);
