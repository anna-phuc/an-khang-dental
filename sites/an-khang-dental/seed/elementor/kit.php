<?php
/**
 * Elementor Kit (Site Settings): Global Colors, Global Fonts, layout, breakpoints and
 * theme styles for buttons, body text, links and headings.
 *
 * Source of truth: design/elementor-kit.json (approved design). Every theme style refers to
 * the globals through `__globals__`, so changing one Global Color changes the whole site.
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/elementor/kit.php
 * Idempotent: the same settings are written on every run (existing unrelated Kit settings are kept).
 * The Kit is saved through Elementor's own document API so its save hooks run (breakpoint CSS
 * templates are recompiled, the CSS cache is cleared).
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active – run seed/setup.sh first.' );
}

require_once __DIR__ . '/lib.php';

$akd_design_file = dirname( __DIR__, 2 ) . '/design/elementor-kit.json';
if ( ! is_readable( $akd_design_file ) ) {
	WP_CLI::error( 'Missing design/elementor-kit.json' );
}
$akd_design = json_decode( (string) file_get_contents( $akd_design_file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
if ( ! is_array( $akd_design ) || empty( $akd_design['kit'] ) ) {
	WP_CLI::error( 'design/elementor-kit.json is not valid JSON' );
}
$akd_kit_design = $akd_design['kit'];

// Elementor checks the current user's capabilities when saving a document.
if ( ! current_user_can( 'manage_options' ) ) {
	$akd_admins = get_users(
		array(
			'role'   => 'administrator',
			'number' => 1,
			'fields' => 'ID',
		)
	);
	if ( ! $akd_admins ) {
		WP_CLI::error( 'No administrator account found.' );
	}
	wp_set_current_user( (int) $akd_admins[0] );
}

$akd_kits_manager = \Elementor\Plugin::$instance->kits_manager;
$akd_kit_id       = (int) $akd_kits_manager->get_active_id();
if ( ! $akd_kit_id || 'publish' !== get_post_status( $akd_kit_id ) ) {
	$akd_kit_id = (int) $akd_kits_manager->create_default();
	update_option( 'elementor_active_kit', $akd_kit_id );
	WP_CLI::log( sprintf( '• created a new Kit (#%d)', $akd_kit_id ) );
}
$akd_kit = \Elementor\Plugin::$instance->documents->get( $akd_kit_id, false );
if ( ! $akd_kit ) {
	WP_CLI::error( 'Could not load the active Kit.' );
}

/**
 * Normalise one typography entry from the design file into Kit format.
 *
 * @param array $item Design entry.
 * @return array
 */
$akd_typo = static function ( array $item ) {
	$item['typography_typography'] = 'custom';
	foreach ( $item as $k => $v ) {
		if ( is_array( $v ) && isset( $v['size'] ) && ! isset( $v['sizes'] ) ) {
			$item[ $k ]['sizes'] = array();
		}
	}
	return $item;
};

$akd_layout   = $akd_kit_design['layout'];
$akd_bp       = $akd_layout['breakpoints'];
$akd_gutter   = static function ( $side ) {
	return array(
		'unit'     => 'px',
		'top'      => '0',
		'right'    => (string) $side,
		'bottom'   => '0',
		'left'     => (string) $side,
		'isLinked' => false,
	);
};
$akd_radius   = (string) $akd_kit_design['buttons']['border_radius'];
$akd_settings = array(
	// Global Colors.
	'system_colors'                         => $akd_kit_design['system_colors'],
	'custom_colors'                         => $akd_kit_design['custom_colors'],
	// Global Fonts.
	'system_typography'                     => array_map( $akd_typo, $akd_kit_design['system_typography'] ),
	'custom_typography'                     => array_map( $akd_typo, $akd_kit_design['custom_typography'] ),
	'default_generic_fonts'                 => 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif',
	// Layout: container 1240 = content 1160 + gutter 2 × 40 (design.md), page gutter 40/32/20, default gap 24.
	// Elementor's "Content Width" is the width INSIDE the container padding, so the Kit gets 1160:
	// Elementor pages then line up with the theme header/footer (.akd-wrap, 60→1220 at 1280 px; QC r1 BUG-004).
	'container_width'                       => array(
		'unit'  => 'px',
		'size'  => (int) $akd_layout['container_width']['size'] - 2 * (int) $akd_layout['container_padding']['size'],
		'sizes' => array(),
	),
	'container_padding'                     => $akd_gutter( $akd_layout['container_padding']['size'] ),
	'container_padding_tablet'              => $akd_gutter( $akd_layout['container_padding_tablet']['size'] ),
	'container_padding_mobile'              => $akd_gutter( $akd_layout['container_padding_mobile']['size'] ),
	'space_between_widgets'                 => array(
		'unit'     => 'px',
		'row'      => (string) $akd_layout['default_gap']['size'],
		'column'   => (string) $akd_layout['default_gap']['size'],
		'isLinked' => true,
	),
	// Breakpoints: Mobile <= 767, Tablet 768–1023, Desktop >= 1024 (DR-10).
	'active_breakpoints'                    => array( 'viewport_mobile', 'viewport_tablet' ),
	'viewport_mobile'                       => (int) $akd_bp['mobile'],
	'viewport_tablet'                       => (int) $akd_bp['tablet'],
	// Theme style – body, links, headings.
	'body_typography_typography'            => 'custom',
	'button_typography_typography'          => 'custom',
	'button_background_background'          => 'classic',
	'button_hover_background_background'    => 'classic',
	'button_border_radius'                  => array(
		'unit'     => 'px',
		'top'      => $akd_radius,
		'right'    => $akd_radius,
		'bottom'   => $akd_radius,
		'left'     => $akd_radius,
		'isLinked' => true,
	),
	'button_padding'                        => array(
		'unit'     => 'px',
		'top'      => '12',
		'right'    => '28',
		'bottom'   => '12',
		'left'     => '28',
		'isLinked' => false,
	),
	'__globals__'                           => array(
		'body_color'                        => akd_seed_color( 'text' ),
		'body_typography_typography'        => akd_seed_font( 'text' ),
		'link_normal_color'                 => akd_seed_color( 'primary' ),
		'link_hover_color'                  => akd_seed_color( 'secondary' ),
		'h1_color'                          => akd_seed_color( 'text' ),
		'h1_typography_typography'          => akd_seed_font( 'primary' ),
		'h2_color'                          => akd_seed_color( 'text' ),
		'h2_typography_typography'          => akd_seed_font( 'akd-h2' ),
		'h3_color'                          => akd_seed_color( 'text' ),
		'h3_typography_typography'          => akd_seed_font( 'akd-h3' ),
		'h4_color'                          => akd_seed_color( 'text' ),
		'h4_typography_typography'          => akd_seed_font( 'secondary' ),
		'button_typography_typography'      => akd_seed_font( 'accent' ),
		'button_text_color'                 => akd_seed_color( 'akd-white' ),
		'button_background_color'           => akd_seed_color( 'primary' ),
		'button_hover_text_color'           => akd_seed_color( 'akd-white' ),
		'button_hover_background_color'     => akd_seed_color( 'secondary' ),
	),
);

// Keep unrelated settings (site name/description…), replace ours.
$akd_current = $akd_kit->get_settings();
$akd_current = is_array( $akd_current ) ? $akd_current : array();
unset( $akd_current['__globals__'] );
$akd_new                = array_merge( $akd_current, $akd_settings );
$akd_new['post_status'] = 'publish';

$akd_saved = $akd_kit->save( array( 'settings' => $akd_new ) );
if ( ! $akd_saved ) {
	WP_CLI::error( 'Elementor could not save the Kit settings.' );
}

// Read back from the database to prove the meta round-trips through SQLite.
$akd_stored = get_post_meta( $akd_kit_id, '_elementor_page_settings', true );
$akd_ok     = is_array( $akd_stored )
	&& isset( $akd_stored['system_colors'][0]['color'] )
	&& strtoupper( $akd_kit_design['system_colors'][0]['color'] ) === strtoupper( $akd_stored['system_colors'][0]['color'] )
	&& count( $akd_stored['custom_colors'] ) === count( $akd_kit_design['custom_colors'] )
	&& count( $akd_stored['custom_typography'] ) === count( $akd_kit_design['custom_typography'] )
	&& isset( $akd_stored['__globals__']['button_background_color'] );
if ( ! $akd_ok ) {
	WP_CLI::error( 'Kit settings did not round-trip through the database.' );
}

WP_CLI::success(
	sprintf(
		'Kit #%d saved: %d system + %d custom colors, %d system + %d custom fonts, breakpoints mobile %d / tablet %d.',
		$akd_kit_id,
		count( $akd_stored['system_colors'] ),
		count( $akd_stored['custom_colors'] ),
		count( $akd_stored['system_typography'] ),
		count( $akd_stored['custom_typography'] ),
		(int) $akd_stored['viewport_mobile'],
		(int) $akd_stored['viewport_tablet']
	)
);
