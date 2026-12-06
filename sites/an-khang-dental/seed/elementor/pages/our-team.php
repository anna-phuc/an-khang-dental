<?php
/**
 * T13 – Our Team (/our-team/): page hero, three expanded doctor cards (illustration | name, role,
 * bio, focus tags, facts, years, "Book with Dr. …"), Book CTA band. Doctors are fictional.
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/elementor/pages/our-team.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/components.php';

if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active – run seed/setup.sh first.' );
}

$akd_author = get_user_by( 'login', 'linh.nguyen' );

$akd_rows = array();
foreach ( akd_c_doctors() as $akd_slug => $akd_doc ) {
	$akd_k    = 'team/' . $akd_slug;
	$akd_tags = array();
	foreach ( $akd_doc['tags'] as $akd_t => $akd_tag ) {
		$akd_tags[] = array(
			'_id'  => akd_c_item_id( $akd_k . '/tags/' . $akd_t ),
			'text' => $akd_tag,
		);
	}
	$akd_fact_rows = array();
	foreach ( array( 'Education' => $akd_doc['education'], 'Special training' => $akd_doc['training'], 'Languages' => $akd_doc['languages'] ) as $akd_label => $akd_value ) {
		$akd_fact_rows[] = array(
			'_id'   => akd_c_item_id( $akd_k . '/facts/' . sanitize_title( $akd_label ) ),
			'label' => $akd_label,
			'value' => $akd_value,
		);
	}
	// Doctor details widget (akd-core): chips, facts and the experience line, edited in place.
	$akd_facts = akd_seed_widget(
		$akd_k . '/facts',
		'akd-doctor-details',
		array(
			'tags'       => $akd_tags,
			'tags_label' => 'Focus areas',
			'facts'      => $akd_fact_rows,
			'lines'      => array(
				array(
					'_id'  => akd_c_item_id( $akd_k . '/meta/0' ),
					'icon' => 'award',
					'text' => sprintf( '%d years of experience', (int) $akd_doc['years'] ),
				),
			),
		)
	);

	$akd_rows[] = akd_seed_container(
		$akd_k,
		array(
			'flex_direction'        => 'row',
			'flex_direction_mobile' => 'column',
			'flex_align_items'      => 'stretch',
			'flex_gap'              => akd_seed_gap( 0 ),
			'html_tag'              => 'article',
			'css_classes'           => 'akd-card akd-team-row akd-reveal',
			'background_background' => 'classic',
			'border_border'         => 'solid',
			'border_width'          => akd_seed_dims( 1 ),
			'border_radius'         => akd_seed_dims( 16 ),
			'overflow'              => 'hidden',
			'__globals__'           => array(
				'background_color' => akd_seed_color( 'akd-white' ),
				'border_color'     => akd_seed_color( 'akd-border' ),
			),
		),
		array(
			akd_c_doctor_photo(
				$akd_k . '/img',
				$akd_doc,
				'row',
				array(
					'_element_width'        => 'initial',
					'_element_custom_width' => akd_seed_size( 36, '%' ),
					'_element_custom_width_mobile' => akd_seed_size( 100, '%' ),
				)
			),
			akd_c_box(
				$akd_k . '/body',
				array(
					akd_c_heading( $akd_k . '/name', $akd_doc['name'], 'h2', 'akd-h3', 'text' ),
					akd_c_heading( $akd_k . '/role', $akd_doc['role'], 'p', 'secondary', 'secondary', array( '_css_classes' => 'akd-doctor-role' ) ),
					akd_c_text( $akd_k . '/bio', '<p>' . $akd_doc['bio'] . '</p>', 'akd-body', 'text' ),
					$akd_facts,
					akd_c_buttons(
						$akd_k . '/buttons',
						array( akd_c_button( $akd_k . '/btn', 'Book with ' . $akd_doc['short'], akd_c_url( 'contact/?service=' . $akd_doc['service'] . '#book' ), 'primary' ) )
					),
				),
				array(
					'flex_gap'       => akd_seed_gap( 12 ),
					'padding'        => akd_seed_dims( 32 ),
					'padding_mobile' => akd_seed_dims( 20 ),
					'flex_justify_content' => 'center',
					'css_classes'    => 'akd-team-row__body',
				)
			),
		),
		true
	);
}

$akd_elements = array(
	akd_c_page_hero(
		'team/hero',
		'Our Team',
		'Meet your dentists',
		'Three dentists, one shared approach: listen first, explain clearly, and never rush you.'
	),
	akd_c_section(
		'team/list',
		array(
			akd_c_box( 'team/rows', $akd_rows, array( 'flex_gap' => akd_seed_gap( 32 ) ) ),
			akd_c_text( 'team/note', '<p>The dentists, their biographies and the illustrations are fictional, created for this demo site. An Khang Dental is not a real clinic.</p>', 'akd-body', 'akd-muted' ),
		),
		array( 'pad' => array( 56, 96 ) )
	),
	akd_tpl_book_cta( 'team/cta', array( 'image' => akd_c_image( 'clinic-blue-chair' ) ) ),
);

$akd_problems = akd_seed_audit( $akd_elements );
if ( $akd_problems ) {
	WP_CLI::error( implode( '; ', $akd_problems ) );
}

$akd_id = akd_seed_upsert(
	array(
		'seed_key'      => 'page/our-team',
		'post_type'     => 'page',
		'title'         => 'Our Team',
		'slug'          => 'our-team',
		'status'        => 'publish',
		'author'        => $akd_author ? $akd_author->ID : 0,
		'elements'      => $akd_elements,
		'template_type' => 'wp-page',
		'page_template' => 'elementor_header_footer',
	)
);
if ( ! $akd_id ) {
	WP_CLI::error( 'Our Team page could not be saved.' );
}
update_post_meta( $akd_id, 'akd_meta_description', 'Meet Dr. Linh Nguyen, Dr. Marcus Tran and Dr. Emily Hoang: general and cosmetic dentistry, orthodontics, and implant and restorative care in San Jose.' );
