<?php
/**
 * T09 – five reusable Elementor templates (Templates > Saved Templates, type "container"):
 * AKD Hero, AKD Service Card, AKD Book CTA, AKD Doctor Card, AKD FAQ.
 *
 * Each template is built by the same function the pages use (components.php), saved as an
 * `elementor_library` post (matched by `akd_seed_key`, updated in place) and exported to
 * seed/elementor/templates/<slug>.json in Elementor's import format (Templates > Import).
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/elementor/templates.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/components.php';

if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active – run seed/setup.sh first.' );
}

$akd_cards   = akd_c_service_cards();
$akd_doctors = akd_c_doctors();

$akd_templates = array(
	'akd-hero'         => array(
		'title'    => 'AKD Hero',
		'elements' => array(
			akd_tpl_hero(
				'tpl/hero',
				array(
					'eyebrow'        => 'Family &amp; cosmetic dentistry · San Jose, CA',
					'eyebrow_mobile' => 'Family dentistry · San Jose',
					'title'          => 'Gentle dental care you can feel good about.',
					'lead'           => 'Same-week appointments, clear prices before treatment, and a team that explains every step in plain language.',
					'buttons'        => array(
						array( 'Book an appointment', akd_c_url( 'contact/#book' ), 'primary' ),
						array( 'View all services', akd_c_url( 'services/' ), 'secondary' ),
					),
					'trust'          => array(
						array( 'star', '4.9 demo rating' ),
						array( 'calendar-check', 'Same-week visits' ),
						array( 'shield-check', 'Most PPO plans accepted' ),
					),
					'image'          => akd_c_image( 'clinic-treatment-room' ),
				)
			),
		),
	),
	'akd-service-card' => array(
		'title'    => 'AKD Service Card',
		'elements' => array(
			akd_seed_container(
				'tpl/service-card/wrap',
				array(
					'flex_direction' => 'column',
					'padding'        => akd_seed_dims( 24 ),
				),
				array( akd_tpl_service_card( 'tpl/service-card', $akd_cards['check-up-cleaning'] ) )
			),
		),
	),
	'akd-book-cta'     => array(
		'title'    => 'AKD Book CTA',
		'elements' => array( akd_tpl_book_cta( 'tpl/book-cta', array( 'image' => akd_c_image( 'clinic-blue-chair' ) ) ) ),
	),
	'akd-doctor-card'  => array(
		'title'    => 'AKD Doctor Card',
		'elements' => array(
			akd_seed_container(
				'tpl/doctor-card/wrap',
				array(
					'flex_direction' => 'column',
					'padding'        => akd_seed_dims( 24 ),
				),
				array( akd_tpl_doctor_card( 'tpl/doctor-card', $akd_doctors['linh-nguyen'] ) )
			),
		),
	),
	'akd-faq'          => array(
		'title'    => 'AKD FAQ',
		'elements' => array(
			akd_seed_container(
				'tpl/faq/wrap',
				array(
					'flex_direction' => 'column',
					'padding'        => akd_seed_dims( 24 ),
				),
				array( akd_tpl_faq( 'tpl/faq', akd_c_home_faq() ) )
			),
		),
	),
);

// Template category (Elementor's taxonomy), created once.
$akd_tpl_cat = 0;
if ( taxonomy_exists( 'elementor_library_category' ) ) {
	$akd_term = term_exists( 'an-khang-dental', 'elementor_library_category' );
	if ( ! $akd_term ) {
		$akd_term = wp_insert_term( 'An Khang Dental', 'elementor_library_category', array( 'slug' => 'an-khang-dental' ) );
	}
	$akd_tpl_cat = is_wp_error( $akd_term ) ? 0 : ( is_array( $akd_term ) ? (int) $akd_term['term_id'] : (int) $akd_term );
}

$akd_export_dir = __DIR__ . '/templates';
if ( ! is_dir( $akd_export_dir ) ) {
	wp_mkdir_p( $akd_export_dir );
}

foreach ( $akd_templates as $akd_slug => $akd_tpl ) {
	$akd_problems = akd_seed_audit( $akd_tpl['elements'] );
	if ( $akd_problems ) {
		WP_CLI::error( $akd_tpl['title'] . ': ' . implode( '; ', $akd_problems ) );
	}

	$akd_id = akd_seed_upsert(
		array(
			'seed_key'      => 'template/' . $akd_slug,
			'post_type'     => 'elementor_library',
			'title'         => $akd_tpl['title'],
			'slug'          => $akd_slug,
			'status'        => 'publish',
			'elements'      => $akd_tpl['elements'],
			'template_type' => 'container',
			'page_template' => 'default',
			'library_type'  => 'container',
		)
	);
	if ( ! $akd_id ) {
		WP_CLI::error( 'Template could not be saved: ' . $akd_tpl['title'] );
	}
	// Category "An Khang Dental" (Templates → Categories), so the five templates are grouped and
	// easy to find in Templates → Saved Templates. Added once; other categories set by hand are kept.
	if ( $akd_tpl_cat && ! has_term( $akd_tpl_cat, 'elementor_library_category', $akd_id ) ) {
		wp_set_object_terms( $akd_id, array( $akd_tpl_cat ), 'elementor_library_category', true );
	}

	// Elementor's export format (Templates > Import accepts this file).
	$akd_json = wp_json_encode(
		array(
			'content'       => $akd_tpl['elements'],
			'page_settings' => array(),
			'version'       => '0.4',
			'title'         => $akd_tpl['title'],
			'type'          => 'container',
		),
		JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
	);
	file_put_contents( $akd_export_dir . '/' . $akd_slug . '.json', $akd_json . "\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Seed script writing its own export file from WP-CLI.
}

WP_CLI::success( sprintf( '%d Elementor templates saved and exported to seed/elementor/templates/.', count( $akd_templates ) ) );
