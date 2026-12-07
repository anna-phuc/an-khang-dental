<?php
/**
 * Contact page (/contact/): page hero; a short "Book a visit" card that leads to the booking page,
 * the contact form, and next to it the clinic details (address, phone, opening hours) and the
 * click-to-load map.
 * R5: the booking form moved to its own page (/book-appointment/, seed pages/book-appointment.php);
 * old links to /contact/#book and /contact/?service=<key> are forwarded there by akd-core
 * (includes/form-booking.php). Same seed key as before, updated in place.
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

// Short card above the form: people who came to book find the booking page at once.
$akd_book_card = akd_seed_container(
	'contact/book-cta',
	array(
		'content_width'         => 'full',
		'flex_direction'        => 'row',
		'flex_direction_mobile' => 'column',
		'flex_wrap'             => 'wrap',
		'flex_align_items'      => 'center',
		'flex_justify_content'  => 'space-between',
		'flex_gap'              => akd_seed_gap( 16, 24 ),
		'padding'               => akd_seed_dims( 20, 24 ),
		'css_classes'           => 'akd-book-note',
		'background_background' => 'classic',
		'border_border'         => 'solid',
		'border_width'          => akd_seed_dims( 1 ),
		'border_radius'         => akd_seed_dims( 16 ),
		'__globals__'           => array(
			'background_color' => akd_seed_color( 'akd-tint' ),
			'border_color'     => akd_seed_color( 'akd-border' ),
		),
	),
	array(
		akd_c_box(
			'contact/book-cta/copy',
			array(
				akd_c_heading( 'contact/book-cta/h2', 'Want to book a visit?', 'h2', 'akd-h3', 'text' ),
				akd_c_text( 'contact/book-cta/text', '<p>Choose a service and a day on our booking page. We call you to confirm your time.</p>', 'akd-body', 'akd-muted' ),
			),
			array(
				'flex_gap'    => akd_seed_gap( 4 ),
				'css_classes' => 'akd-book-note__copy',
			)
		),
		akd_c_buttons( 'contact/book-cta/buttons', array( akd_c_button( 'contact/book-cta/btn', 'Book an appointment', akd_c_book_url(), 'primary' ) ) ),
	),
	true
);

$akd_elements = array(
	akd_c_page_hero(
		'contact/page-hero',
		'Contact',
		'Contact us',
		'Questions about treatment, insurance or an appointment you already have? Send us a message and we will reply within one business day.'
	),
	akd_c_section(
		'contact/main',
		array(
			akd_c_form_grid(
				'contact/grid',
				akd_c_box(
					'contact/message',
					array(
						$akd_book_card,
						akd_c_shortcode( 'contact/message/form', '[akd_contact_form]' ),
					),
					array(
						'flex_gap'    => akd_seed_gap( 24 ),
						'_element_id' => 'message',
					)
				),
				akd_c_box(
					'contact/aside',
					array(
						akd_c_clinic_details( 'contact/details' ),
						akd_c_shortcode( 'contact/map', '[akd_map]' ),
					),
					array(
						'flex_gap'    => akd_seed_gap( 24 ),
						'html_tag'    => 'aside',
						'css_classes' => 'akd-contact-aside',
					)
				)
			),
		),
		array( 'pad' => array( 48, 72 ) )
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
		'content'       => '[akd_contact_form]',
		'elements'      => $akd_elements,
		'template_type' => 'wp-page',
		'page_template' => 'elementor_header_footer',
	)
);
if ( ! $akd_id ) {
	WP_CLI::error( 'Contact page could not be saved.' );
}
update_post_meta( $akd_id, 'akd_meta_description', 'Contact An Khang Dental in San Jose: send us a message about treatment, insurance or an appointment. Open [akd_open_days]; call [akd_phone].' );
