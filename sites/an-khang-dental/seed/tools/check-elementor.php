<?php
/**
 * Read-only check of the Elementor data (T09–T13, S2-AC5/6/7):
 * - Saved templates of type "container" (expected 5, by title) – the Default Kit is also an
 *   `elementor_library` post, so it is reported separately;
 * - every published page/service/template: 0 `section`/`column` elements, 0 hex colours, 0
 *   hard-coded `font_family` (fonts only through __globals__).
 * Prints PASS/FAIL lines and "ok" at the end when everything passes.
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/tools/check-elementor.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

$akd_fail = 0;
$akd_line = function ( $ok, $msg ) use ( &$akd_fail ) {
	if ( ! $ok ) {
		++$akd_fail;
	}
	WP_CLI::log( ( $ok ? 'PASS ' : 'FAIL ' ) . $msg );
};

$akd_library = get_posts(
	array(
		'post_type'      => 'elementor_library',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'no_found_rows'  => true,
	)
);
$akd_templates = array();
$akd_kits      = 0;
foreach ( $akd_library as $akd_p ) {
	$akd_type = (string) get_post_meta( $akd_p->ID, '_elementor_template_type', true );
	if ( 'kit' === $akd_type ) {
		++$akd_kits;
	} elseif ( 'container' === $akd_type ) {
		$akd_templates[] = $akd_p->post_title;
	}
}
sort( $akd_templates );
$akd_line( array( 'AKD Book CTA', 'AKD Doctor Card', 'AKD FAQ', 'AKD Hero', 'AKD Service Card' ) === $akd_templates, sprintf( 'container templates: %d (%s); kit posts: %d', count( $akd_templates ), implode( ', ', $akd_templates ), $akd_kits ) );

/**
 * Walk elements and count problems.
 *
 * @param array $els   Elements.
 * @param array $stats Counters (by reference).
 * @return void
 */
function akd_check_walk( array $els, array &$stats ) {
	foreach ( $els as $el ) {
		$type = isset( $el['elType'] ) ? $el['elType'] : '';
		if ( 'section' === $type || 'column' === $type ) {
			++$stats['legacy'];
		}
		if ( 'container' === $type ) {
			++$stats['containers'];
		}
		$settings = isset( $el['settings'] ) ? $el['settings'] : array();
		$json     = (string) wp_json_encode( $settings );
		$stats['hex'] += preg_match_all( '/#[0-9a-fA-F]{3,8}\b/', $json );
		foreach ( $settings as $k => $v ) {
			if ( false !== strpos( (string) $k, 'font_family' ) && '' !== $v ) {
				++$stats['fonts'];
			}
		}
		if ( ! empty( $el['elements'] ) ) {
			akd_check_walk( $el['elements'], $stats );
		}
	}
}

$akd_docs = get_posts(
	array(
		'post_type'      => array( 'page', 'akd_service', 'elementor_library' ),
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'meta_key'       => '_elementor_data', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key -- WP-CLI check script.
		'no_found_rows'  => true,
	)
);
foreach ( $akd_docs as $akd_doc ) {
	$akd_data = json_decode( (string) get_post_meta( $akd_doc->ID, '_elementor_data', true ), true );
	if ( ! is_array( $akd_data ) || ! $akd_data ) {
		continue;
	}
	$akd_stats = array(
		'legacy'     => 0,
		'hex'        => 0,
		'fonts'      => 0,
		'containers' => 0,
	);
	akd_check_walk( $akd_data, $akd_stats );
	$akd_line(
		0 === $akd_stats['legacy'] + $akd_stats['hex'] + $akd_stats['fonts'],
		sprintf( '%s #%d "%s": %d containers, %d section/column, %d hex, %d font_family', $akd_doc->post_type, $akd_doc->ID, $akd_doc->post_title, $akd_stats['containers'], $akd_stats['legacy'], $akd_stats['hex'], $akd_stats['fonts'] )
	);
}

if ( $akd_fail ) {
	WP_CLI::error( sprintf( '%d check(s) failed.', $akd_fail ) );
}
WP_CLI::log( 'ok' );
