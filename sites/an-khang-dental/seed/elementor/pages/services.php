<?php
/**
 * T11 – Services page (/services/): page hero, six service cards (AKD Service Card; three link to
 * their detail page, three to the booking form with the service preselected), Book CTA band.
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/elementor/pages/services.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/components.php';

if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active – run seed/setup.sh first.' );
}

$akd_author = get_user_by( 'login', 'linh.nguyen' );

$akd_cards = array();
foreach ( akd_c_service_cards() as $akd_key => $akd_card ) {
	$akd_cards[] = akd_tpl_service_card( 'services/cards/' . $akd_key, $akd_card );
}

$akd_elements = array(
	akd_c_page_hero(
		'services/hero',
		'Services',
		'Our dental services',
		'Everyday care, cosmetic treatments and orthodontics under one roof. Every card shows the starting price, and your final price is confirmed after your exam.'
	),
	akd_c_section(
		'services/list',
		array(
			akd_c_grid( 'services/grid', $akd_cards, array( 3, 2, 1 ), 24, 'akd-grid--services' ),
			akd_c_text(
				'services/note',
				'<p>Not sure which service you need? Choose “Check-up &amp; Cleaning” in the booking form and tell us what is bothering you. We will plan the next step together.</p>',
				'akd-body',
				'akd-muted',
				array( '_css_classes' => 'akd-note akd-reveal' )
			),
		),
		array( 'pad' => array( 56, 96 ) )
	),
	akd_tpl_book_cta( 'services/cta', array( 'image' => akd_c_image( 'clinic-blue-chair' ) ) ),
);

$akd_problems = akd_seed_audit( $akd_elements );
if ( $akd_problems ) {
	WP_CLI::error( implode( '; ', $akd_problems ) );
}

$akd_id = akd_seed_upsert(
	array(
		'seed_key'      => 'page/services',
		'post_type'     => 'page',
		'title'         => 'Services',
		'slug'          => 'services',
		'status'        => 'publish',
		'author'        => $akd_author ? $akd_author->ID : 0,
		'elements'      => $akd_elements,
		'template_type' => 'wp-page',
		'page_template' => 'elementor_header_footer',
	)
);
if ( ! $akd_id ) {
	WP_CLI::error( 'Services page could not be saved.' );
}
update_post_meta( $akd_id, 'akd_meta_description', 'Check-ups, whitening, braces and aligners, implants, fillings and emergency care in San Jose, with starting prices shown up front.' );
