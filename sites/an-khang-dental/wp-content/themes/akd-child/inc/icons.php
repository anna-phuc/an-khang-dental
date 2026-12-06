<?php
/**
 * Inline SVG icons (hand-drawn Lucide-style set from design/icons, 24×24, stroke = currentColor)
 * and the logo mark. Decorative: aria-hidden; the link or button around them carries the label.
 *
 * @package Akd_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inline icon.
 *
 * @param string $name      Icon name.
 * @param string $css_class Extra class.
 * @return string Static SVG markup (safe to print).
 */
function akd_child_icon( $name, $css_class = '' ) {
	$paths = array(
		'clock'          => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'phone'          => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
		'message-circle' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22z"/>',
		'chevron-down'   => '<path d="m6 9 6 6 6-6"/>',
		'menu'           => '<path d="M4 6h16M4 12h16M4 18h16"/>',
		'close'          => '<path d="M18 6 6 18M6 6l12 12"/>',
		'map-pin'        => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
		'calendar-check' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="m9 16 2 2 4-4"/>',
		'search'         => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
		'arrow-right'    => '<path d="M5 12h14M12 5l7 7-7 7"/>',
		'arrow-up'       => '<path d="M12 19V5M5 12l7-7 7 7"/>',
		'tooth'          => '<path d="M7.5 3C5 3 3.5 5 3.5 7.3c0 2 1 3.4 1.6 5.2.6 1.9.9 4.6 1.6 7.1.3 1.1 1.8 1.2 2.2.1l1.2-3.7c.3-.9 1.5-.9 1.8 0l1.2 3.7c.4 1.1 1.9 1 2.2-.1.7-2.5 1-5.2 1.6-7.1.6-1.8 1.6-3.2 1.6-5.2C20.5 5 19 3 16.5 3c-1.6 0-2.6.7-4.5.7S9.1 3 7.5 3z"/>',
		'sparkles'       => '<path d="m12 3 1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 3v4M17 5h4M5 17v4M3 19h4"/>',
		'braces'         => '<path d="M3 12h18"/><rect x="3.5" y="8.5" width="4" height="7" rx="1.5"/><rect x="10" y="8.5" width="4" height="7" rx="1.5"/><rect x="16.5" y="8.5" width="4" height="7" rx="1.5"/>',
		'implant'        => '<path d="M7 3h10l-1.5 5h-7z"/><path d="M9.5 8.5v1M8.5 11.5h7M9 14.5h6M9.5 17.5h5M11 20.5h2"/>',
		'shield-check'   => '<path d="M20 13c0 5-3.5 7.5-7.7 8.970a1 1 0 0 1-.6 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.240-2.720a1.170 1.170 0 0 1 1.520 0C14.510 3.810 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
		'emergency'      => '<rect x="3" y="3" width="18" height="18" rx="4"/><path d="M12 8v8M8 12h8"/>',
		'check'          => '<path d="M20 6 9 17l-5-5"/>',
		'award'          => '<circle cx="12" cy="8" r="6"/><path d="M15.5 13.9 17 22l-5-3-5 3 1.5-8.1"/>',
		'tag'            => '<path d="M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.7 8.7a2.4 2.4 0 0 0 3.4 0l6.6-6.6a2.4 2.4 0 0 0 0-3.4z"/><circle cx="7.5" cy="7.5" r=".5"/>',
		'star'           => '<path d="m12 2 3.090 6.260L22 9.270l-5 4.870 1.180 6.880L12 17.770l-6.180 3.250L7 14.140 2 9.270l6.910-1.010z"/>',
		'heart'          => '<path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/>',
		'scan'           => '<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 12h10"/>',
		'info'           => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
		'user'           => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
		'mail'           => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.970 5.7a1.940 1.940 0 0 1-2.060 0L2 7"/>',
		'calendar'       => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}

	return '<svg class="' . esc_attr( trim( 'akd-icon ' . $css_class ) ) . '" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Print an icon.
 *
 * @param string $name      Icon name.
 * @param string $css_class Extra class.
 * @return void
 */
function akd_child_the_icon( $name, $css_class = '' ) {
	echo akd_child_icon( $name, $css_class ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG, class escaped in akd_child_icon().
}

/**
 * Logo, linking home. With a logo chosen in Appearance → Customize → Site Identity: that image
 * (alt = site name; eager in the header, lazy in the footer). Otherwise the tooth mark (SVG) +
 * the site title as a wordmark, its last word in the accent colour ("An Khang <span>Dental</span>").
 *
 * @param string $context header|footer.
 * @return void
 */
function akd_child_the_brand( $context = 'header' ) {
	$name = get_bloginfo( 'name' );

	if ( has_custom_logo() ) {
		$akd_logo_attrs = static function ( $attrs ) use ( $name, $context ) {
			$attrs['alt']      = $name;
			$attrs['class']    = trim( ( isset( $attrs['class'] ) ? $attrs['class'] : '' ) . ' akd-brand__logo' );
			$attrs['loading']  = 'footer' === $context ? 'lazy' : 'eager';
			$attrs['decoding'] = 'async';
			// The logo is small: it must not take the high fetch priority of the page's hero image (LCP).
			$attrs['fetchpriority'] = 'auto';
			return $attrs;
		};
		add_filter( 'get_custom_logo_image_attributes', $akd_logo_attrs );
		$html = get_custom_logo();
		remove_filter( 'get_custom_logo_image_attributes', $akd_logo_attrs );
		echo str_replace( 'class="custom-logo-link"', 'class="custom-logo-link akd-brand akd-brand--logo"', $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup (get_custom_logo escapes its attributes).
		return;
	}

	$pos  = strrpos( $name, ' ' );
	$head = false === $pos ? $name : substr( $name, 0, $pos );
	$tail = false === $pos ? '' : substr( $name, $pos + 1 );
	?>
	<a class="akd-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php /* translators: %s: site title. */ echo esc_attr( sprintf( __( '%s, home', 'akd' ), $name ) ); ?>"<?php echo is_front_page() ? ' aria-current="page"' : ''; ?>>
		<svg class="akd-brand__mark" viewBox="0 0 44 44" width="40" height="40" aria-hidden="true" focusable="false"><rect width="44" height="44" rx="12" fill="#0A7C88"/><g transform="translate(-0.4 -1.2) scale(1.05)"><path d="M14.5 6C10.4 6 7.5 9.1 7.5 13.2c0 3.3 1.6 5.5 2.6 8.5 1 3.1 1.5 7.5 2.6 11.5.5 1.8 3 1.9 3.7.1l2-6c.5-1.4 2.4-1.4 2.9 0l2 6c.7 1.8 3.2 1.7 3.7-.1 1.1-4 1.6-8.4 2.6-11.5 1-3 2.6-5.2 2.6-8.5C34.5 9.1 31.6 6 27.5 6c-2.6 0-4.2 1.1-7 1.1S17.1 6 14.5 6z" fill="#fff" transform="translate(-2 2) scale(.9)"/></g></svg>
		<b class="akd-brand__text"><?php echo esc_html( $head ) . ( '' !== $tail ? ' <span>' . esc_html( $tail ) . '</span>' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- both parts escaped. ?></b>
	</a>
	<?php
}
