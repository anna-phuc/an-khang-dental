<?php
/**
 * T10 – Home page (static front page), nine sections built with the T09 templates:
 * 1 Hero, 2 Services (6 cards), 3 Why choose us (parallax), 4 Dentists (3 cards), 5 Pricing summary,
 * 6 Reviews (3), 7 FAQ (6), 8 Visit us (map facade + hours), 9 Book CTA band (parallax).
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/elementor/pages/home.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/components.php';

if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active – run seed/setup.sh first.' );
}

$akd_author = get_user_by( 'login', 'linh.nguyen' );

// 2) Service cards.
$akd_cards = array();
foreach ( akd_c_service_cards() as $akd_key => $akd_card ) {
	$akd_cards[] = akd_tpl_service_card( 'home/services/' . $akd_key, $akd_card );
}

// 3) Why choose us.
$akd_why = array(
	array( 'heart', 'Gentle, pain-conscious care', 'We go at your pace, numb thoroughly and check in with you often.' ),
	array( 'calendar-check', 'Same-week appointments', 'Time is held every week for new patients and urgent visits.' ),
	array( 'tag', 'Transparent pricing before treatment', 'You see a written estimate before any treatment begins.' ),
	array( 'scan', 'Modern 3D imaging and sterilization', 'Low-dose 3D imaging and hospital-grade sterilization in every room.' ),
);
$akd_why_items = array();
foreach ( $akd_why as $akd_i => $akd_item ) {
	$akd_why_items[] = akd_c_box(
		'home/why/item-' . $akd_i,
		array(
			akd_c_card_icon( 'home/why/item-' . $akd_i . '/icon', $akd_item[0], true ),
			akd_c_heading( 'home/why/item-' . $akd_i . '/h3', $akd_item[1], 'h3', 'akd-h3', 'akd-white' ),
			akd_c_text( 'home/why/item-' . $akd_i . '/text', '<p>' . $akd_item[2] . '</p>', 'akd-body', 'akd-on-dark' ),
		),
		array(
			'flex_gap'    => akd_seed_gap( 12 ),
			'css_classes' => 'akd-why-item akd-reveal',
		)
	);
}

// 4) Doctor cards.
$akd_doctor_cards = array();
foreach ( akd_c_doctors() as $akd_key => $akd_doc ) {
	$akd_doctor_cards[] = akd_tpl_doctor_card( 'home/doctors/' . $akd_key, $akd_doc );
}

// 6) Reviews (fictional, written for the demo).
$akd_reviews = array(
	array( 'No judgment and no surprise bill. They showed me my X-rays and explained everything before the cleaning.', 'Karen M.', 'Cleaning and exam' ),
	array( 'I was nervous about getting an implant. Dr. Hoang walked me through each step and I never felt rushed.', 'Daniel P.', 'Dental implant' ),
	array( 'The 3D preview of my smile made the decision easy, and the aligner check-ins fit around my work schedule.', 'Priya S.', 'Clear aligners' ),
);
$akd_review_html = array();
foreach ( $akd_reviews as $akd_i => $akd_r ) {
	// Review card widget (akd-core): text, name and treatment edited in place.
	$akd_review_html[] = akd_seed_widget(
		'home/reviews/' . $akd_i,
		'akd-review-card',
		array(
			'rating' => 5,
			'quote'  => $akd_r[0],
			'name'   => $akd_r[1],
			'detail' => $akd_r[2],
			'reveal' => 'yes',
		)
	);
}

// Price table widget (akd-core): row names typed, prices read from Services.
$akd_price_rows  = array(
	array( 'Exam + cleaning', 'service', 'check-up-cleaning', '' ),
	array( 'In-office teeth whitening', 'service', 'teeth-whitening', '' ),
	array( 'Dental implant', 'service', 'dental-implants', 'yes' ),
	array( 'Clear aligners', 'item', 'clear-aligners', 'yes' ),
);
$akd_price_table = array();
foreach ( $akd_price_rows as $akd_i => $akd_row ) {
	$akd_price_table[] = array(
		'_id'     => akd_c_item_id( 'home/pricing/table/' . $akd_i ),
		'label'   => $akd_row[0],
		'source'  => $akd_row[1],
		'service' => 'service' === $akd_row[1] ? $akd_row[2] : 'check-up-cleaning',
		'item'    => 'item' === $akd_row[1] ? $akd_row[2] : 'clear-aligners',
		'from'    => $akd_row[3],
	);
}

$akd_elements = array(
	// 1) Hero (AKD Hero) – no reveal, LCP image eager + fetchpriority high.
	akd_tpl_hero(
		'home/hero',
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

	// 2) Services.
	akd_c_section(
		'home/services',
		array(
			akd_c_head( 'home/services/head', 'Our services', 'Dental care for every stage', 'From your first check-up to a full smile makeover, with the price shown before you commit.' ),
			akd_c_grid( 'home/services/grid', $akd_cards, array( 3, 2, 1 ), 24, 'akd-grid--services' ),
			akd_c_buttons( 'home/services/more', array( akd_c_button( 'home/services/more/btn', 'View all services', akd_c_url( 'services/' ), 'secondary' ) ) ),
		),
		array( 'pad' => array( 96, 96 ) )
	),

	// 3) Why choose us (parallax band).
	akd_seed_container(
		'home/why',
		array_merge(
			array(
				'flex_direction' => 'column',
				'flex_gap'       => akd_seed_gap( 40 ),
				'html_tag'       => 'section',
				'css_classes'    => 'akd-section akd-parallax akd-why',
				'overflow'       => 'hidden',
			),
			akd_c_pad( 88, 88 )
		),
		array(
			akd_c_parallax_bg( 'home/why/bg', akd_c_image( 'clinic-orange-chair' ) ),
			akd_c_head( 'home/why/head', 'Why An Khang', 'Care that is easy to say yes to', '', array( 'dark' => true ) ),
			akd_c_grid( 'home/why/grid', $akd_why_items, array( 4, 2, 1 ), 32, 'akd-grid--why' ),
		)
	),

	// 4) Dentists.
	akd_c_section(
		'home/doctors',
		array(
			akd_c_head( 'home/doctors/head', 'Meet your dentists', 'A small team that knows your name' ),
			akd_c_grid( 'home/doctors/grid', $akd_doctor_cards, array( 3, 2, 1 ), 24, 'akd-grid--doctors' ),
			akd_seed_widget(
				'home/doctors/more',
				'akd-arrow-link',
				array(
					'text'   => 'Meet the full team',
					'link'   => akd_c_link( '/our-team/' ),
					'reveal' => 'yes',
				)
			),
		)
	),

	// 5) Pricing summary.
	akd_c_section(
		'home/pricing',
		array(
			akd_seed_container(
				'home/pricing/split',
				array(
					'container_type'           => 'grid',
					'grid_columns_grid'        => array( 'unit' => 'custom', 'size' => '5fr 6fr', 'sizes' => array() ),
					'grid_columns_grid_tablet' => array( 'unit' => 'fr', 'size' => 1, 'sizes' => array() ),
					'grid_columns_grid_mobile' => array( 'unit' => 'fr', 'size' => 1, 'sizes' => array() ),
					'grid_rows_grid'           => array( 'unit' => 'custom', 'size' => 'auto', 'sizes' => array() ),
					'grid_gaps'                => array( 'unit' => 'px', 'column' => '64', 'row' => '32', 'isLinked' => false ),
					'grid_align_items'         => 'center',
					'css_classes'              => 'akd-grid akd-price-split',
				),
				array(
					akd_c_box(
						'home/pricing/copy',
						array(
							akd_c_eyebrow( 'home/pricing/eyebrow', 'Pricing' ),
							akd_c_heading( 'home/pricing/h2', 'Know the cost before you sit down', 'h2', 'akd-h2', 'text' ),
							akd_c_text( 'home/pricing/lead', '<p>Typical starting prices for our most common visits. Your final price is confirmed after your exam.</p>', 'akd-lead', 'akd-muted' ),
							akd_c_buttons( 'home/pricing/buttons', array( akd_c_button( 'home/pricing/btn', 'See full pricing', akd_c_url( 'pricing/' ), 'primary' ) ) ),
						),
						array(
							'flex_gap'    => akd_seed_gap( 16 ),
							'css_classes' => 'akd-reveal',
						)
					),
					akd_seed_widget(
						'home/pricing/table',
						'akd-price-table',
						array(
							'rows'         => $akd_price_table,
							'head_service' => 'Service',
							'head_price'   => 'Price',
							'from_label'   => 'From',
							'caption'      => 'Starting prices for common services',
							'reveal'       => 'yes',
						)
					),
				),
				true
			),
		),
		array( 'bg' => 'akd-surface-alt' )
	),

	// 6) Reviews.
	akd_c_section(
		'home/reviews',
		array(
			akd_c_head( 'home/reviews/head', 'Patient stories', 'What patients say', 'Sample reviews written for this demo.' ),
			akd_c_grid( 'home/reviews/grid', $akd_review_html, array( 3, 1, 1 ), 24, 'akd-grid--reviews' ),
		)
	),

	// 7) FAQ (AKD FAQ).
	akd_c_section(
		'home/faq',
		array(
			akd_c_head( 'home/faq/head', 'Questions', 'Frequently asked questions', '', array( 'center' => true ) ),
			akd_c_box( 'home/faq/wrap', array( akd_tpl_faq( 'home/faq/accordion', akd_c_home_faq() ) ), array( 'css_classes' => 'akd-faq-wrap' ) ),
		),
		array( 'bg' => 'akd-surface-alt' )
	),

	// 8) Visit us: map facade + address + hours.
	akd_c_section(
		'home/visit',
		array(
			akd_c_grid(
				'home/visit/grid',
				array(
					akd_c_box( 'home/visit/map', array( akd_c_shortcode( 'home/visit/map/sc', '[akd_map]' ) ), array( 'css_classes' => 'akd-reveal' ) ),
					akd_c_box(
						'home/visit/info',
						array(
							akd_c_eyebrow( 'home/visit/eyebrow', 'Visit us' ),
							akd_c_heading( 'home/visit/h2', 'Find the clinic', 'h2', 'akd-h2', 'text' ),
							akd_c_shortcode( 'home/visit/info/sc', '[akd_clinic_info]' ),
							akd_c_heading( 'home/visit/hours-h', 'Opening hours', 'h3', 'akd-h3', 'text' ),
							akd_c_shortcode( 'home/visit/hours', '[akd_hours]' ),
						),
						array(
							'flex_gap'    => akd_seed_gap( 16 ),
							'css_classes' => 'akd-reveal',
						)
					),
				),
				array( 2, 1, 1 ),
				48,
				'akd-visit-grid'
			),
		)
	),

	// 9) Book CTA band (AKD Book CTA).
	akd_tpl_book_cta( 'home/cta', array( 'image' => akd_c_image( 'clinic-blue-chair' ) ) ),
);

// The hero photo is the LCP element: flagged for akd-child (eager, fetchpriority high, sizes).
update_post_meta( akd_c_image( 'clinic-treatment-room' ), 'akd_lcp', '1' );

$akd_problems = akd_seed_audit( $akd_elements );
if ( $akd_problems ) {
	WP_CLI::error( implode( '; ', $akd_problems ) );
}

$akd_id = akd_seed_upsert(
	array(
		'seed_key'      => 'page/home',
		'post_type'     => 'page',
		'title'         => 'Home',
		'slug'          => 'home',
		'status'        => 'publish',
		'author'        => $akd_author ? $akd_author->ID : 0,
		'excerpt'       => 'Gentle family and cosmetic dentistry in San Jose with same-week appointments and clear prices before treatment.',
		'elements'      => $akd_elements,
		'template_type' => 'wp-page',
		'page_template' => 'elementor_header_footer',
	)
);
if ( ! $akd_id ) {
	WP_CLI::error( 'Home page could not be saved.' );
}

update_post_meta( $akd_id, 'akd_meta_description', 'Gentle family and cosmetic dentistry in San Jose. Same-week appointments, clear prices before treatment, and a team that explains every step.' );

if ( 'page' !== get_option( 'show_on_front' ) ) {
	update_option( 'show_on_front', 'page' );
}
if ( (int) get_option( 'page_on_front' ) !== $akd_id ) {
	update_option( 'page_on_front', $akd_id );
}
