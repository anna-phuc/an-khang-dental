<?php
/**
 * R5 – Book an appointment (/book-appointment/): page hero; the booking form ([akd_booking_form], at
 * #book, service preselected by ?service=<key>) next to the clinic details and a "Questions first?"
 * card that leads to the Contact page. Every "Book …" button, card link, menu item and the header
 * "Book now" point here (book_url in Settings → An Khang Dental settings).
 * Idempotent: matched by the seed key `page/book-appointment`, updated in place.
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/elementor/pages/book-appointment.php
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
		'book/page-hero',
		'Book an appointment',
		'Book an appointment',
		'Choose a service and a day. We will contact you to confirm your time, usually within one business day.'
	),
	akd_c_section(
		'book/main',
		array(
			akd_c_form_grid(
				'book/grid',
				akd_c_box(
					'book/form',
					array( akd_c_shortcode( 'book/form/shortcode', '[akd_booking_form]' ) ),
					array( '_element_id' => 'book' )
				),
				akd_c_box(
					'book/aside',
					array(
						akd_c_clinic_details( 'book/details' ),
						akd_c_static_card(
							'book/questions',
							array(
								akd_c_heading( 'book/questions/h2', 'Questions first?', 'h2', 'akd-h3', 'text' ),
								akd_c_text( 'book/questions/text', '<p>Ask about insurance, prices or a treatment before you book. We reply within one business day.</p>', 'akd-body', 'akd-muted' ),
								akd_seed_widget(
									'book/questions/link',
									'akd-arrow-link',
									array(
										'text'   => 'Send us a message',
										'link'   => akd_c_link( '/contact/' ),
										'reveal' => '',
									)
								),
							),
							'akd-tint',
							'akd-border'
						),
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
		'seed_key'      => 'page/book-appointment',
		'post_type'     => 'page',
		'title'         => 'Book an appointment',
		'slug'          => 'book-appointment',
		'status'        => 'publish',
		'author'        => $akd_author ? $akd_author->ID : 0,
		'content'       => '[akd_booking_form]',
		'elements'      => $akd_elements,
		'template_type' => 'wp-page',
		'page_template' => 'elementor_header_footer',
	)
);
if ( ! $akd_id ) {
	WP_CLI::error( 'Booking page could not be saved.' );
}
update_post_meta( $akd_id, 'akd_meta_description', 'Book an appointment at An Khang Dental in San Jose: choose a service and a day, see the starting price, and we call you to confirm. Or call [akd_phone].' );
