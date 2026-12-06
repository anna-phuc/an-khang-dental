<?php
/**
 * X * the click-to-load map. All clinic details come from akd_core_business_info() (one source shared
 * with the footer, the forms and the schema); nothing is typed twice.
 *
 * @package Akd_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Opening hours table.
 *
 * @param array $atts Shortcode attributes: `caption` (screen-reader caption).
 * @return string
 */
function akd_child_hours_shortcode( $atts ) {
	$info = akd_child_business();
	if ( ! $info || ! function_exists( 'akd_core_hours_text' ) ) {
		return '';
	}
	$atts = shortcode_atts( array( 'caption' => __( 'Opening hours', 'akd' ) ), $atts, 'akd_hours' );

	$rows = '';
	foreach ( $info['hours'] as $row ) {
		$rows .= sprintf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html( $row['label'] ),
			esc_html( akd_core_hours_text( $row ) )
		);
	}

	return sprintf(
		'<table class="akd-hours akd-hours--light"><caption class="akd-sr-only">%1$s</caption><tbody>%2$s</tbody></table>',
		esc_html( (string) $atts['caption'] ),
		$rows
	);
}
add_shortcode( 'akd_hours', 'akd_child_hours_shortcode' );

/**
 * Address + phone as an icon list.
 *
 * @return string
 */
function akd_child_clinic_info_shortcode() {
	$info = akd_child_business();
	if ( ! $info ) {
		return '';
	}

	return sprintf(
		'<ul class="akd-info-list"><li>%1$s<span><b>%2$s</b>%3$s</span></li><li>%4$s<span><b>%5$s</b><a href="%6$s">%7$s</a></span></li></ul>',
		akd_child_icon( 'map-pin' ),
		esc_html( $info['street'] ),
		esc_html( sprintf( '%1$s, %2$s %3$s', $info['city'], $info['region'], $info['postal_code'] ) ),
		akd_child_icon( 'phone' ),
		esc_html__( 'Call us', 'akd' ),
		esc_url( 'tel:' . $info['phone_e164'] ),
		esc_html( $info['phone_display'] )
	);
}
add_shortcode( 'akd_clinic_info', 'akd_child_clinic_info_shortcode' );

/**
 * Map facade: a drawn map and a "Load map" button. The Google Maps iframe is only created after
 * the click (assets/js/map-facade.js), so no request goes to Google before that. Without JS the
 * "Open in Google Maps" link still works.
 *
 * @return string
 */
function akd_child_map_shortcode() {
	$info = akd_child_business();
	if ( ! $info ) {
		return '';
	}

	$address = sprintf( '%1$s, %2$s, %3$s %4$s', $info['street'], $info['city'], $info['region'], $info['postal_code'] );
	$embed   = add_query_arg(
		array(
			'q'      => rawurlencode( $address ),
			'output' => 'embed',
		),
		'https://www.google.com/maps'
	);
	$open    = add_query_arg(
		array(
			'api'   => '1',
			'query' => rawurlencode( $address ),
		),
		'https://www.google.com/maps/search/'
	);

	wp_enqueue_script( 'akd-child-map' );

	ob_start();
	?>
	<div class="akd-map" data-akd-map data-src="<?php echo esc_url( $embed ); ?>" data-title="<?php echo esc_attr( sprintf( /* translators: 1: clinic name, 2: clinic address. */ __( 'Map showing %1$s at %2$s', 'akd' ), $info['name'], $address ) ); ?>">
		<svg class="akd-map__bg" viewBox="0 0 600 360" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
			<rect class="akd-map__land" width="600" height="360"/>
			<g class="akd-map__roads" fill="none">
				<path d="M-10 260 C120 220 200 300 330 250 S520 190 620 220" stroke-width="22"/>
				<path d="M180 -10 C200 90 160 180 220 370" stroke-width="16"/>
				<path d="M400 -10 L440 370" stroke-width="12"/>
				<path d="M-10 110 L620 80" stroke-width="10"/>
			</g>
			<g class="akd-map__blocks">
				<rect x="250" y="130" width="70" height="46" rx="8"/>
				<rect x="60" y="150" width="90" height="60" rx="8"/>
				<rect x="470" y="240" width="80" height="60" rx="8"/>
			</g>
		</svg>
		<div class="akd-map__ui">
			<?php akd_child_the_icon( 'map-pin', 'akd-map__pin' ); ?>
			<p><?php echo esc_html( $info['street'] . ', ' . $info['city'] ); ?></p>
			<button class="akd-btn" type="button" data-akd-map-load><?php esc_html_e( 'Load map', 'akd' ); ?></button>
			<a class="akd-link-arrow" href="<?php echo esc_url( $open ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open in Google Maps', 'akd' ); ?><span class="akd-sr-only"><?php esc_html_e( '(opens in a new tab)', 'akd' ); ?></span></a>
		</div>
		<p class="akd-map__note"><?php esc_html_e( 'Loading the map connects to Google Maps.', 'akd' ); ?></p>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'akd_map', 'akd_child_map_shortcode' );
