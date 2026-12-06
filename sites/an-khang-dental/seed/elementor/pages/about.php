<?php
/**
 * T13 – About (/about/): page hero, mission (text + photo), four figures (marked as illustrative),
 * technology and comfort, Book CTA with "Meet the team".
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/elementor/pages/about.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/components.php';

if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active – run seed/setup.sh first.' );
}

$akd_author = get_user_by( 'login', 'linh.nguyen' );

$akd_stats = array(
	array( '12 years', 'caring for families in San Jose' ),
	array( '9,000 patients', 'welcomed since we opened' ),
	array( '3 dentists', 'general, orthodontic and implant care' ),
	array( '4.9 demo rating', 'average from sample reviews' ),
);
$akd_stat_boxes = array();
foreach ( $akd_stats as $akd_i => $akd_stat ) {
	$akd_stat_boxes[] = akd_c_box(
		'about/stats/' . $akd_i,
		array(
			akd_c_heading( 'about/stats/' . $akd_i . '/n', $akd_stat[0], 'p', 'akd-h2', 'secondary' ),
			akd_c_text( 'about/stats/' . $akd_i . '/l', '<p>' . $akd_stat[1] . '</p>', 'akd-body', 'akd-muted' ),
		),
		array(
			'flex_gap'              => akd_seed_gap( 4 ),
			'padding'               => akd_seed_dims( 24 ),
			'css_classes'           => 'akd-stat akd-reveal',
			'background_background' => 'classic',
			'border_radius'         => akd_seed_dims( 16 ),
			'__globals__'           => array( 'background_color' => akd_seed_color( 'akd-white' ) ),
		)
	);
}

$akd_features = array(
	array( 'scan', 'Low-dose 3D imaging', 'We see bone, roots and nerves in 3D, so implants and orthodontics are planned precisely and you can see what we see.' ),
	array( 'shield-check', 'Hospital-grade sterilization', 'Every instrument is cleaned, sealed and sterilized after each patient, with a logged cycle you can ask to see.' ),
	array( 'heart', 'Comfort first', 'Noise-cancelling headphones, warm blankets and a "pause" signal you agree on before treatment starts.' ),
	array( 'calendar-check', 'Early and Saturday hours', 'Appointments from [akd_open_time day="monday"] on weekdays and until [akd_close_time day="saturday"] on Saturdays, so care fits around work and school.' ),
);
$akd_feature_boxes = array();
foreach ( $akd_features as $akd_i => $akd_f ) {
	$akd_feature_boxes[] = akd_c_box(
		'about/features/' . $akd_i,
		array(
			akd_c_card_icon( 'about/features/' . $akd_i . '/icon', $akd_f[0] ),
			akd_c_heading( 'about/features/' . $akd_i . '/h3', $akd_f[1], 'h3', 'akd-h3', 'text' ),
			akd_c_text( 'about/features/' . $akd_i . '/text', '<p>' . $akd_f[2] . '</p>', 'akd-body', 'akd-muted' ),
		),
		array(
			'flex_gap'    => akd_seed_gap( 12 ),
			'css_classes' => 'akd-reveal',
		)
	);
}

$akd_elements = array(
	akd_c_page_hero(
		'about/hero',
		'About',
		'About An Khang Dental',
		'A neighbourhood clinic built on one simple idea: dental care should be gentle, clearly explained and fairly priced.'
	),
	akd_c_section(
		'about/mission',
		array(
			akd_c_grid(
				'about/mission/grid',
				array(
					akd_c_box(
						'about/mission/copy',
						array(
							akd_c_eyebrow( 'about/mission/eyebrow', 'Our mission' ),
							akd_c_heading( 'about/mission/h2', 'Care you understand, at a pace that suits you', 'h2', 'akd-h2', 'text' ),
							akd_c_text(
								'about/mission/text',
								'<p>An Khang means "peace and good health". We opened the clinic for people who had put off the dentist because of past pain, rushed appointments or surprise bills.</p><p>So we do things a little differently. Every visit starts with a conversation. We show you your X-rays and photos, explain the options in plain language and give you a written estimate before treatment. You decide, with no pressure.</p>',
								'akd-body',
								'text'
							),
						),
						array(
							'flex_gap'             => akd_seed_gap( 16 ),
							'flex_justify_content' => 'center',
						)
					),
					akd_seed_widget(
						'about/mission/img',
						'image',
						array(
							'image'        => akd_seed_media( akd_c_image( 'clinic-orange-chair' ) ),
							'image_size'   => 'large',
							'_css_classes' => 'akd-about-img',
						)
					),
				),
				array( 2, 1, 1 ),
				56,
				'akd-about-split'
			),
		)
	),
	akd_c_section(
		'about/stats',
		array(
			akd_c_head( 'about/stats/head', 'In numbers', 'A small clinic with a big focus on you', 'Illustrative figures for this demo website.' ),
			akd_c_grid( 'about/stats/grid', $akd_stat_boxes, array( 4, 2, 1 ), 24, 'akd-grid--stats' ),
		),
		array( 'bg' => 'akd-surface-alt' )
	),
	akd_c_section(
		'about/tech',
		array(
			akd_c_head( 'about/tech/head', 'Technology and comfort', 'Modern tools, calm rooms' ),
			akd_c_grid( 'about/tech/grid', $akd_feature_boxes, array( 4, 2, 1 ), 32, 'akd-grid--features' ),
		)
	),
	akd_tpl_book_cta(
		'about/cta',
		array(
			'title'  => 'Meet the people behind the clinic',
			'text'   => 'Three dentists who take time to listen. Read about their training and focus areas before your first visit.',
			'button' => 'Meet the team',
			'url'    => akd_c_url( 'our-team/' ),
			'image'  => akd_c_image( 'clinic-blue-chair' ),
		)
	),
);

$akd_problems = akd_seed_audit( $akd_elements );
if ( $akd_problems ) {
	WP_CLI::error( implode( '; ', $akd_problems ) );
}

$akd_id = akd_seed_upsert(
	array(
		'seed_key'      => 'page/about',
		'post_type'     => 'page',
		'title'         => 'About',
		'slug'          => 'about',
		'status'        => 'publish',
		'author'        => $akd_author ? $akd_author->ID : 0,
		'elements'      => $akd_elements,
		'template_type' => 'wp-page',
		'page_template' => 'elementor_header_footer',
	)
);
if ( ! $akd_id ) {
	WP_CLI::error( 'About page could not be saved.' );
}
update_post_meta( $akd_id, 'akd_meta_description', 'An Khang Dental is a gentle, transparent family dental clinic in San Jose: our mission, our team, 3D imaging and comfort-first care.' );
