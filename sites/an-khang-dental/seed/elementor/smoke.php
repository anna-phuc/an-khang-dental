<?php
/**
 * T03 smoke test: one draft page built with Elementor data (1 Container + Heading + Button,
 * colors and fonts only through `__globals__`). Proves that Elementor reads and renders data
 * written by the seed on the SQLite database. The page stays a draft and is kept (never deleted).
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/elementor/smoke.php
 * Idempotent: matched by `akd_seed_key` = page/elementor-smoke and updated in place.
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/lib.php';

if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active – run seed/setup.sh first.' );
}

$akd_elements = array(
	akd_seed_container(
		'smoke/hero',
		array(
			'flex_direction' => 'column',
			'flex_gap'       => akd_seed_gap( 24 ),
			'padding'        => akd_seed_dims( 64, 40 ),
			'__globals__'    => array(
				'background_color' => akd_seed_color( 'akd-surface-alt' ),
			),
			'background_background' => 'classic',
		),
		array(
			akd_seed_widget(
				'smoke/hero/heading',
				'heading',
				array(
					'title'       => 'Elementor smoke test',
					'header_size' => 'h1',
					'__globals__' => array(
						'title_color'           => akd_seed_color( 'primary' ),
						'typography_typography' => akd_seed_font( 'akd-hero' ),
					),
				)
			),
			akd_seed_widget(
				'smoke/hero/button',
				'button',
				array(
					'text'        => 'Book an appointment',
					'link'        => array(
						'url'         => '/book-appointment/',
						'is_external' => '',
						'nofollow'    => '',
					),
					'__globals__' => array(
						'background_color'      => akd_seed_color( 'primary' ),
						'button_text_color'     => akd_seed_color( 'akd-white' ),
						'typography_typography' => akd_seed_font( 'accent' ),
					),
				)
			),
		)
	),
);

$akd_problems = akd_seed_audit( $akd_elements );
if ( $akd_problems ) {
	WP_CLI::error( implode( '; ', $akd_problems ) );
}

$akd_id = akd_seed_upsert(
	array(
		'seed_key'      => 'page/elementor-smoke',
		'post_type'     => 'page',
		'title'         => 'Elementor Smoke',
		'slug'          => 'elementor-smoke',
		'status'        => 'draft',
		'elements'      => $akd_elements,
		'template_type' => 'wp-page',
		'page_template' => 'elementor_header_footer',
	)
);
if ( ! $akd_id ) {
	WP_CLI::error( 'Smoke page could not be saved.' );
}

// Read back through Elementor: document must be built with Elementor and render the heading.
$akd_doc = \Elementor\Plugin::$instance->documents->get( $akd_id, false );
if ( ! $akd_doc || ! $akd_doc->is_built_with_elementor() ) {
	WP_CLI::error( 'Elementor does not see the smoke page as built with Elementor.' );
}
$akd_data = $akd_doc->get_elements_data();
if ( count( $akd_data ) !== 1 || 'container' !== $akd_data[0]['elType'] ) {
	WP_CLI::error( 'Elementor data did not round-trip through the database.' );
}

$akd_html = \Elementor\Plugin::$instance->frontend->get_builder_content( $akd_id, false );
$akd_ok   = false !== strpos( $akd_html, 'elementor-heading-title' )
	&& false !== strpos( $akd_html, 'e-con' )
	&& false !== strpos( $akd_html, 'Book an appointment' );
if ( ! $akd_ok ) {
	WP_CLI::error( 'Elementor did not render the smoke page content.' );
}

WP_CLI::success( sprintf( 'Smoke page #%d rendered by Elementor (%d bytes of HTML, heading + container + button found).', $akd_id, strlen( $akd_html ) ) );
