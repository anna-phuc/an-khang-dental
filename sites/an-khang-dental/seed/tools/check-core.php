<?php
/**
 * Read-only check of akd-core (T04): the Service post type, the 6-key catalog,
 * meta sanitizing and comment hardening. Prints "ok" when everything passes.
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/tools/check-core.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

$akd_fail = array();

if ( ! post_type_exists( 'akd_service' ) ) {
	$akd_fail[] = 'post type akd_service missing';
}

$akd_obj = get_post_type_object( 'akd_service' );
if ( $akd_obj && ( ! $akd_obj->public || $akd_obj->has_archive || 'services' !== $akd_obj->rewrite['slug'] || $akd_obj->rewrite['with_front'] || ! $akd_obj->show_in_rest ) ) {
	$akd_fail[] = 'akd_service arguments differ from the plan';
}

$akd_expected = array( 'check-up-cleaning', 'teeth-whitening', 'braces-aligners', 'dental-implants', 'fillings-crowns', 'emergency-care' );
$akd_catalog  = function_exists( 'akd_core_service_catalog' ) ? akd_core_service_catalog() : array();
if ( array_keys( $akd_catalog ) !== $akd_expected ) {
	$akd_fail[] = 'catalog keys: ' . implode( ',', array_keys( $akd_catalog ) );
}
if ( 3200 !== ( $akd_catalog['dental-implants']['price_from'] ?? 0 ) || 95 !== ( $akd_catalog['check-up-cleaning']['price_from'] ?? 0 ) ) {
	$akd_fail[] = 'catalog prices';
}
if ( 3 !== count( array_filter( wp_list_pluck( $akd_catalog, 'has_page' ) ) ) ) {
	$akd_fail[] = 'catalog: 3 services must have a detail page';
}

// Sanitizers (non-string input must not raise warnings or type errors).
$akd_cases = array(
	array( akd_core_sanitize_service_key( 'dental-implants' ), 'dental-implants' ),
	array( akd_core_sanitize_service_key( 'bogus' ), '' ),
	array( akd_core_sanitize_service_key( array( 'x' ) ), '' ),
	array( akd_core_sanitize_short_text( '<b>60</b> minutes' ), '60 minutes' ),
	array( akd_core_sanitize_short_text( array( 'x' ) ), '' ),
	array( mb_strlen( akd_core_sanitize_meta_description( str_repeat( 'a', 400 ) ) ), 300 ),
	array( akd_core_sanitize_price( '$3,200' ), 3200 ),
	array( akd_core_sanitize_price( array( 'x' ) ), 0 ),
	array( akd_core_sanitize_price_items( "Clear aligners | 5,500\nbroken line\n | 9" ), 'Clear aligners | 5500' ),
	array( akd_core_sanitize_flag( '1' ), '1' ),
	array( akd_core_sanitize_flag( array( '1' ) ), '' ),
	array( akd_core_sanitize_icon( 'implant' ), 'implant' ),
	array( akd_core_sanitize_icon( 'bogus' ), '' ),
	array( akd_core_sanitize_new_service_key( 'Teeth Whitening!' ), 'teethwhitening' ),
	array( akd_core_get_price_item( 'clear-aligners' ), 5500 ),
	array( akd_core_format_price( 3200 ), '$3,200' ),
);
foreach ( $akd_cases as $akd_i => $akd_case ) {
	if ( $akd_case[0] !== $akd_case[1] ) {
		$akd_fail[] = 'sanitize case ' . $akd_i;
	}
}

// Settings (BE-AKD-01): defaults reproduce the clinic details the site shipped with.
$akd_info = akd_core_business_info();
if ( '+14085550142' !== $akd_info['phone_e164'] || 'https://wa.me/14085550142' !== $akd_info['whatsapp_url'] || 3 !== count( $akd_info['hours'] ) ) {
	$akd_fail[] = 'business info from settings';
}
if ( 'Mon–Fri' !== $akd_info['hours'][0]['short'] || 'Monday–Friday' !== $akd_info['hours'][0]['label'] || array( 'Saturday' ) !== $akd_info['hours'][1]['days'] ) {
	$akd_fail[] = 'opening hours grouping';
}
if ( 'Monday to Saturday' !== akd_core_open_days_text() || 'Sundays' !== akd_core_closed_days_text() ) {
	$akd_fail[] = 'open/closed days text';
}
$akd_bad = akd_core_sanitize_settings(
	array(
		'phone' => '12345',
		'hours' => array(
			'monday' => array(
				'opens'  => '18:00',
				'closes' => '08:00',
			),
		),
		'name'  => array( 'x' ),
	)
);
if ( akd_core_settings()['phone'] !== $akd_bad['phone'] || akd_core_settings()['hours']['monday'] !== $akd_bad['hours']['monday'] || akd_core_settings()['name'] !== $akd_bad['name'] ) {
	$akd_fail[] = 'settings sanitize keeps previous values on bad input';
}
if ( '$3,200' !== do_shortcode( '[akd_price service="dental-implants"]' ) || '(408) 555-0142' !== akd_core_expand_text( '[akd_phone]' ) ) {
	$akd_fail[] = 'data shortcodes';
}

// Registered meta.
$akd_meta = get_registered_meta_keys( 'post', 'akd_service' );
foreach ( array( 'akd_service_key', 'akd_price_from', 'akd_price_items', 'akd_detail_page', 'akd_duration', 'akd_price_note', 'akd_meta_description' ) as $akd_key ) {
	if ( empty( $akd_meta[ $akd_key ]['show_in_rest'] ) || empty( $akd_meta[ $akd_key ]['auth_callback'] ) ) {
		$akd_fail[] = 'meta ' . $akd_key . ' not registered for REST with auth_callback';
	}
}

// Comments.
if ( apply_filters( 'comments_open', true, 0 ) || apply_filters( 'pings_open', true, 0 ) ) {
	$akd_fail[] = 'comments or pings still open';
}

echo $akd_fail ? 'FAIL: ' . implode( '; ', $akd_fail ) . "\n" : "ok\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI output.
