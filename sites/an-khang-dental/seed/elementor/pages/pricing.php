<?php
/**
 * T11 – Pricing page (/pricing/): page hero, Elementor (nested) Tabs with four service groups
 * (each panel holds a price table; Tabs turn into an accordion on mobile), a note about how prices
 * work, and a Book CTA band.
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/elementor/pages/pricing.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/components.php';

if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active – run seed/setup.sh first.' );
}

$akd_author = get_user_by( 'login', 'linh.nguyen' );

// Group => rows [label, source (service|item), key, is "from" price]. Prices live on the services
// (Services → Service details: starting price and "Other prices"); the Price table widget only
// prints them. The row names are typed in the widget (editable in place).
$akd_groups = array(
	'Preventive'               => array(
		array( 'Exam + cleaning', 'service', 'check-up-cleaning', false ),
		array( 'Digital X-rays (full set)', 'item', 'digital-x-rays-full-set', false ),
		array( 'Child exam', 'item', 'child-exam', false ),
		array( 'Fluoride treatment', 'item', 'fluoride-treatment', false ),
	),
	'Cosmetic'                 => array(
		array( 'In-office whitening', 'service', 'teeth-whitening', false ),
		array( 'Take-home whitening kit', 'item', 'take-home-whitening-kit', false ),
		array( 'Bonding', 'item', 'bonding', true ),
		array( 'Porcelain veneer', 'item', 'porcelain-veneer', true ),
	),
	'Orthodontics'             => array(
		array( 'Metal braces', 'service', 'braces-aligners', true ),
		array( 'Ceramic braces', 'item', 'ceramic-braces', true ),
		array( 'Clear aligners', 'item', 'clear-aligners', true ),
		array( 'Retainer set', 'item', 'retainer-set', false ),
	),
	'Implants &amp; Restorative' => array(
		array( 'Dental implant', 'service', 'dental-implants', true ),
		array( 'Crown', 'item', 'crown', true ),
		array( 'Filling', 'service', 'fillings-crowns', true ),
		array( 'Emergency visit', 'service', 'emergency-care', false ),
	),
);

$akd_tabs   = array();
$akd_panels = array();
$akd_i      = 0;
foreach ( $akd_groups as $akd_group => $akd_rows ) {
	$akd_table_rows = array();
	foreach ( $akd_rows as $akd_r => $akd_row ) {
		$akd_table_rows[] = array(
			'_id'     => akd_c_item_id( 'pricing/tabs/table-' . $akd_i . '/' . $akd_r ),
			'label'   => $akd_row[0],
			'source'  => $akd_row[1],
			'service' => 'service' === $akd_row[1] ? $akd_row[2] : 'check-up-cleaning',
			'item'    => 'item' === $akd_row[1] ? $akd_row[2] : 'clear-aligners',
			'from'    => $akd_row[3] ? 'yes' : '',
		);
	}
	$akd_table = akd_seed_widget(
		'pricing/tabs/table-' . $akd_i,
		'akd-price-table',
		array(
			'rows'         => $akd_table_rows,
			'head_service' => 'Service',
			'head_price'   => 'Price',
			'from_label'   => 'From',
			'caption'      => $akd_group . ' prices',
			'reveal'       => '',
		)
	);

	$akd_tabs[]   = array(
		'tab_title' => $akd_group,
		'_id'       => akd_seed_id( 'pricing/tabs/tab-' . $akd_i ),
	);
	$akd_panels[] = akd_c_box(
		'pricing/tabs/panel-' . $akd_i,
		array( $akd_table ),
		array( 'css_classes' => 'akd-tabs__panel' )
	);
	++$akd_i;
}

$akd_tabs_widget             = akd_seed_widget(
	'pricing/tabs',
	'nested-tabs',
	array(
		'tabs'                => $akd_tabs,
		'tabs_justify_horizontal' => 'start',
		'breakpoint_selector' => 'mobile',
		'horizontal_scroll'   => 'disable',
		'_css_classes'        => 'akd-tabs',
	)
);
$akd_tabs_widget['elements'] = $akd_panels;

$akd_elements = array(
	akd_c_page_hero(
		'pricing/hero',
		'Pricing',
		'Clear pricing, before you commit',
		'Prices start at the amounts below. After your exam we give you a written estimate, so there are no surprises.'
	),
	akd_c_section(
		'pricing/table',
		array(
			akd_c_box(
				'pricing/table/wrap',
				array(
					$akd_tabs_widget,
					akd_c_text(
						'pricing/note',
						'<p><b>About these prices.</b> Prices start at the amounts shown and are in US dollars. We confirm your final price after your exam, and we check insurance benefits before treatment. We accept most PPO plans and HSA/FSA cards, and offer monthly payment plans for treatment over $1,000.</p>',
						'akd-body',
						'text',
						array( '_css_classes' => 'akd-note' )
					),
				),
				array(
					'flex_gap'    => akd_seed_gap( 32 ),
					'css_classes' => 'akd-pricing-wrap',
				)
			),
		),
		array( 'pad' => array( 56, 96 ) )
	),
	akd_tpl_book_cta(
		'pricing/cta',
		array(
			'title' => 'Questions about cost? Ask us.',
			'text'  => 'We will walk through your estimate and your insurance benefits, with no pressure.',
			'image' => akd_c_image( 'clinic-orange-chair' ),
		)
	),
);

$akd_problems = akd_seed_audit( $akd_elements );
if ( $akd_problems ) {
	WP_CLI::error( implode( '; ', $akd_problems ) );
}

$akd_id = akd_seed_upsert(
	array(
		'seed_key'      => 'page/pricing',
		'post_type'     => 'page',
		'title'         => 'Pricing',
		'slug'          => 'pricing',
		'status'        => 'publish',
		'author'        => $akd_author ? $akd_author->ID : 0,
		'elements'      => $akd_elements,
		'template_type' => 'wp-page',
		'page_template' => 'elementor_header_footer',
	)
);
if ( ! $akd_id ) {
	WP_CLI::error( 'Pricing page could not be saved.' );
}
update_post_meta( $akd_id, 'akd_meta_description', 'Starting prices in US dollars: exam and cleaning ' . akd_c_price( 'check-up-cleaning' ) . ', in-office whitening ' . akd_c_price( 'teeth-whitening' ) . ', implants from ' . akd_c_price( 'dental-implants' ) . ', braces from ' . akd_c_price( 'braces-aligners' ) . '. Final price after your exam.' );
