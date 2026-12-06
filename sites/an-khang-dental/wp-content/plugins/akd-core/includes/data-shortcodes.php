<?php
/**
 * Data shortcodes: print the clinic details (Settings → An Khang Dental settings) and the service
 * prices (Services) inside page content, so nothing is typed twice:
 *
 *   [akd_phone] [akd_address] [akd_clinic_name] [akd_open_days] [akd_open_time day="monday"]
 *   [akd_close_time day="saturday"] [akd_price service="teeth-whitening"] [akd_price item="clear-aligners"]
 *
 * They work in the block editor (Shortcode block or inside a paragraph) and in every Elementor
 * widget: Elementor's Heading, HTML and Button widgets do not run shortcodes themselves, so the
 * builder output is expanded here (data shortcodes only), after Elementor's element cache, so a
 * new value shows without clearing that cache. Meta descriptions, price notes and FAQ answers are
 * expanded as plain text (akd_core_expand_text()).
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode tags handled by the expansion below.
 *
 * @return string[]
 */
function akd_core_data_shortcode_tags() {
	return array( 'akd_phone', 'akd_address', 'akd_clinic_name', 'akd_open_days', 'akd_open_time', 'akd_close_time', 'akd_price' );
}

/**
 * Plain-text mode flag: while true, [akd_phone] prints text instead of a link.
 *
 * @param bool|null $set New value (null = read only).
 * @return bool
 */
function akd_core_shortcode_plain( $set = null ) {
	static $plain = false;
	if ( null !== $set ) {
		$plain = (bool) $set;
	}
	return $plain;
}

/**
 * Expand only the data shortcodes in a string (HTML or text). Other shortcodes are left alone.
 *
 * @param mixed $content Content.
 * @param bool  $plain   Plain-text mode (no links).
 * @return mixed Same type as given; strings expanded.
 */
function akd_core_expand_data_shortcodes( $content, $plain = false ) {
	if ( ! is_string( $content ) || false === strpos( $content, '[akd_' ) ) {
		return $content;
	}
	$tags = array_values( array_filter( akd_core_data_shortcode_tags(), 'shortcode_exists' ) );
	if ( ! $tags ) {
		return $content;
	}

	$was = akd_core_shortcode_plain();
	akd_core_shortcode_plain( $plain );
	$out = preg_replace_callback( '/' . get_shortcode_regex( $tags ) . '/', 'do_shortcode_tag', $content );
	akd_core_shortcode_plain( $was );

	return is_string( $out ) ? $out : $content;
}

/**
 * Plain text with the data shortcodes replaced (for meta descriptions, price notes, FAQ answers and
 * JSON-LD). Escape on output.
 *
 * @param mixed $text Text.
 * @return string
 */
function akd_core_expand_text( $text ) {
	if ( ! is_scalar( $text ) ) {
		return '';
	}
	return wp_specialchars_decode( (string) akd_core_expand_data_shortcodes( (string) $text, true ), ENT_QUOTES );
}

/**
 * Elementor builder output (pages, services, templates): expand the data shortcodes.
 *
 * @param string $content Builder HTML.
 * @return string
 */
function akd_core_expand_builder_content( $content ) {
	return (string) akd_core_expand_data_shortcodes( $content );
}
add_filter( 'elementor/frontend/the_content', 'akd_core_expand_builder_content' );

/**
 * [akd_phone link="yes|no" format="display|tel|e164" text="Call {phone}" class=""]
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function akd_core_phone_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'link'   => 'yes',
			'format' => 'display',
			'text'   => '{phone}',
			'class'  => '',
		),
		is_array( $atts ) ? $atts : array(),
		'akd_phone'
	);
	$info = akd_core_business_info();
	$tel  = '' !== $info['phone_e164'] ? 'tel:' . $info['phone_e164'] : '';

	if ( 'tel' === $atts['format'] ) {
		return esc_url( $tel );
	}
	if ( 'e164' === $atts['format'] ) {
		return esc_html( $info['phone_e164'] );
	}

	$label = str_replace( '{phone}', $info['phone_display'], (string) $atts['text'] );
	if ( akd_core_shortcode_plain() || 'no' === $atts['link'] || '' === $tel ) {
		return esc_html( $label );
	}

	return sprintf(
		'<a%1$s href="%2$s">%3$s</a>',
		'' !== $atts['class'] ? ' class="' . esc_attr( (string) $atts['class'] ) . '"' : '',
		esc_url( $tel ),
		esc_html( $label )
	);
}
add_shortcode( 'akd_phone', 'akd_core_phone_shortcode' );

/**
 * [akd_address part="full|street|city"]
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function akd_core_address_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'part' => 'full' ), is_array( $atts ) ? $atts : array(), 'akd_address' );
	$info = akd_core_business_info();
	$city = trim( sprintf( '%1$s, %2$s %3$s', $info['city'], $info['region'], $info['postal_code'] ), ' ,' );

	switch ( $atts['part'] ) {
		case 'street':
			return esc_html( $info['street'] );
		case 'city':
			return esc_html( $city );
		default:
			return esc_html( $info['street'] . ', ' . $city );
	}
}
add_shortcode( 'akd_address', 'akd_core_address_shortcode' );

/**
 * [akd_clinic_name]
 *
 * @return string
 */
function akd_core_clinic_name_shortcode() {
	return esc_html( akd_core_business_info()['name'] );
}
add_shortcode( 'akd_clinic_name', 'akd_core_clinic_name_shortcode' );

/**
 * [akd_open_days] – e.g. "Monday to Saturday".
 *
 * @return string
 */
function akd_core_open_days_shortcode() {
	return esc_html( akd_core_open_days_text() );
}
add_shortcode( 'akd_open_days', 'akd_core_open_days_shortcode' );

/**
 * Opening or closing time of one day ('' when closed or unknown).
 *
 * @param array|string $atts Attributes: day (monday…sunday).
 * @param string       $part opens|closes.
 * @param string       $tag  Shortcode tag.
 * @return string
 */
function akd_core_day_time( $atts, $part, $tag ) {
	$atts  = shortcode_atts( array( 'day' => 'monday' ), is_array( $atts ) ? $atts : array(), $tag );
	$day   = sanitize_key( (string) $atts['day'] );
	$hours = akd_core_settings()['hours'];

	return isset( $hours[ $day ][ $part ] ) ? esc_html( akd_core_time_text( $hours[ $day ][ $part ] ) ) : '';
}

/**
 * [akd_open_time day="monday"] – e.g. "8:00 AM".
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function akd_core_open_time_shortcode( $atts ) {
	return akd_core_day_time( $atts, 'opens', 'akd_open_time' );
}
add_shortcode( 'akd_open_time', 'akd_core_open_time_shortcode' );

/**
 * [akd_close_time day="saturday"] – e.g. "2:00 PM".
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function akd_core_close_time_shortcode( $atts ) {
	return akd_core_day_time( $atts, 'closes', 'akd_close_time' );
}
add_shortcode( 'akd_close_time', 'akd_core_close_time_shortcode' );

/**
 * [akd_price service="teeth-whitening"] (starting price of a service) or
 * [akd_price item="clear-aligners"] (a line of a service's "Other prices") – e.g. "$350".
 * Prints nothing for an unknown service or item.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function akd_core_price_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'service' => '',
			'item'    => '',
		),
		is_array( $atts ) ? $atts : array(),
		'akd_price'
	);

	$amount = 0;
	if ( '' !== $atts['item'] ) {
		$amount = akd_core_get_price_item( (string) $atts['item'] );
	} elseif ( '' !== $atts['service'] ) {
		$service = akd_core_get_service( sanitize_key( (string) $atts['service'] ) );
		$amount  = $service ? (int) $service['price_from'] : 0;
	}

	return $amount > 0 ? esc_html( akd_core_format_price( $amount ) ) : '';
}
add_shortcode( 'akd_price', 'akd_core_price_shortcode' );
