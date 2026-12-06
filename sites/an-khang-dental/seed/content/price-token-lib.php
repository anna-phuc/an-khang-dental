<?php
/**
 * Seed helper (BE-AKD-R3-02): turn [akd_price service=…] / [akd_price item=…] in block HTML into the
 * price token of akd-core (includes/price-tokens.php), which the block editor shows as the price itself:
 *   <span class="akd-token" data-akd-service="check-up-cleaning">$95</span>
 * Only the HTML between block comments is changed; block comments (JSON attributes) and Shortcode blocks
 * are left as they are. Used by content/posts.php (articles written by the seed) and content/price-tokens.php
 * (every other block-editor post or page).
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

/**
 * Replace the price shortcodes of block HTML by price tokens.
 *
 * @param string $html    Block markup (post content) or an HTML fragment.
 * @param array  $unknown Filled with shortcodes left as they are (unknown service or line).
 * @return string
 */
function akd_seed_price_shortcodes_to_tokens( $html, &$unknown = array() ) {
	if ( ! is_string( $html ) || false === strpos( $html, '[akd_price' ) || ! function_exists( 'akd_core_price_token_html' ) ) {
		return is_string( $html ) ? $html : '';
	}
	$parts     = preg_split( '/(<!--.*?-->)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	$shortcode = false;
	foreach ( $parts as $i => $part ) {
		if ( 0 === strpos( $part, '<!--' ) ) {
			if ( preg_match( '#^<!--\s*wp:shortcode\b#', $part ) ) {
				$shortcode = true;
			} elseif ( preg_match( '#^<!--\s*/wp:shortcode\b#', $part ) ) {
				$shortcode = false;
			}
			continue;
		}
		if ( $shortcode ) {
			continue;
		}
		$parts[ $i ] = preg_replace_callback(
			'/\[akd_price\s+(service|item)=(?:"|\'|&quot;|&#039;)?([a-z0-9_\-]+)(?:"|\'|&quot;|&#039;)?\s*\/?\]/',
			static function ( $m ) use ( &$unknown ) {
				$token = akd_core_price_token_html( $m[1], $m[2] );
				if ( '' === $token ) {
					$unknown[] = $m[0];
					return $m[0];
				}
				return $token;
			},
			$part
		);
	}
	return implode( '', $parts );
}
