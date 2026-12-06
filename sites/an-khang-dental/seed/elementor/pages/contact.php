<?php
/**
 * Contact & Book page (/contact/): page hero; booking form at #book next to the clinic details
 * (address, phone, opening hours) and the click-to-load map; contact form below.
 * T06/T07 created the page to host the forms; T13 completes it (same seed key, updated in place).
 * The form shortcodes live in the page's Elementor data, so re-running keeps exactly one of each.
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/elementor/pages/contact.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/components.php';

if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active – run seed/setup.sh first.' );
}

$akd_author = get_user_by( 'login', 'linh.nguyen' );

$akd_elements = array(
	akd_c_page_hero(
		'contact/page-hero',
		'Contact',
		'Book an appointment',
		'Choose a service and a day. We will contact you to confirm your time, usually within one business day.'
	),
	akd_c_section(
		'contact/main',
		array(
			akd_seed_container(
				'contact/grid',
				array(
					'container_type'           => 'grid',
					'grid_columns_grid'        => array( 'unit' => 'custom', 'size' => 'minmax(0, 1fr) 380px', 'sizes' => array() ),
					'grid_columns_grid_tablet' => array( 'unit' => 'fr', 'size' => 1, 'sizes' => array() ),
					'grid_columns_grid_mobile' => array( 'unit' => 'fr', 'size' => 1, 'sizes' => array() ),
					'grid_rows_grid'           => array( 'unit' => 'custom', 'size' => 'auto', 'sizes' => array() ),
					'grid_gaps'                => array( 'unit' => 'px', 'column' => '48', 'row' => '32', 'isLinked' => false ),
					'grid_align_items'         => 'start',
					'css_classes'              => 'akd-grid akd-contact-grid',
				),
				array(
					akd_c_box(
						'contact/book',
						array( akd_c_shortcode( 'contact/book/form', '[akd_booking_form]' ) ),
						array( '_element_id' => 'book' )
					),
					akd_c_box(
						'contact/aside',
						array(
							akd_c_box(
								'contact/details',
								array(
									akd_c_heading( 'contact/details/h2', 'Clinic details', 'h2', 'akd-h3', 'text' ),
									akd_c_shortcode( 'contact/details/info', '[akd_clinic_info]' ),
									akd_c_heading( 'contact/details/hours-h', 'Opening hours', 'h3', 'secondary', 'text', array( '_css_classes' => 'akd-h-sm' ) ),
									akd_c_shortcode( 'contact/details/hours', '[akd_hours]' ),
								),
								array(
									'flex_gap'              => akd_seed_gap( 16 ),
									'padding'               => akd_seed_dims( 28 ),
									'padding_mobile'        => akd_seed_dims( 20 ),
									'css_classes'           => 'akd-card akd-card--static',
									'background_background' => 'classic',
									'border_border'         => 'solid',
									'border_width'          => akd_seed_dims( 1 ),
									'border_radius'         => akd_seed_dims( 16 ),
									'__globals__'           => array(
										'background_color' => akd_seed_color( 'akd-white' ),
										'border_color'     => akd_seed_color( 'akd-border' ),
									),
								)
							),
							akd_c_shortcode( 'contact/map', '[akd_map]' ),
						),
						array(
							'flex_gap'     => akd_seed_gap( 24 ),
							'html_tag'     => 'aside',
							'css_classes'  => 'akd-contact-aside',
						)
					),
				),
				true
			),
		),
		array( 'pad' => array( 48, 72 ) )
	),
	akd_c_section(
		'contact/message',
		array(
			akd_c_box(
				'contact/message/wrap',
				array( akd_c_shortcode( 'contact/message/form', '[akd_contact_form]' ) ),
				array( 'css_classes' => 'akd-contact-message' )
			),
		),
		array(
			'bg'  => 'akd-surface-alt',
			'pad' => array( 72, 96 ),
		)
	),
);

$akd_problems = akd_seed_audit( $akd_elements );
if ( $akd_problems ) {
	WP_CLI::error( implode( '; ', $akd_problems ) );
}

$akd_id = akd_seed_upsert(
	array(
		'seed_key'      => 'page/contact',
		'post_type'     => 'page',
		'title'         => 'Contact',
		'slug'          => 'contact',
		'status'        => 'publish',
		'author'        => $akd_author ? $akd_author->ID : 0,
		'content'       => '[akd_booking_form] [akd_contact_form]',
		'elements'      => $akd_elements,
		'template_type' => 'wp-page',
		'page_template' => 'elementor_header_footer',
	)
);
if ( ! $akd_id ) {
	WP_CLI::error( 'Contact page could not be saved.' );
}
update_post_meta( $akd_id, 'akd_meta_description', 'Request an appointment at An Khang Dental in San Jose, or send us a message. Open [akd_open_days]; call [akd_phone].' );
