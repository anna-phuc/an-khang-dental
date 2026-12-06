<?php
/**
 * Service prices inside text typed in the block editor (QC-BACKEND BE-AKD-R3-02, minor-fix brief A5).
 *
 * Paragraphs, headings, list items… of articles and pages can hold a price "token": an inline price that
 * always follows its service (Services → the service → "Service details"):
 * - starting price of a service (meta `akd_price_from`):
 *   `<span class="akd-token" data-akd-service="check-up-cleaning">$95</span>`;
 * - a line of a service's "Other prices" (meta `akd_price_items`):
 *   `<span class="akd-token" data-akd-item="clear-aligners">$5,500</span>`.
 *
 * Editor: the format "Service price" (assets/js/price-token.js) adds the toolbar button "Insert service price";
 * the token shows the price itself on a light background with a tooltip, never a code, and the price is
 * refreshed each time the editor loads the post (REST, context=edit).
 * Front end: every token is replaced by the CURRENT price, escaped, with no span – the same text the
 * [akd_price] shortcode prints ("$95"; nothing for a service or line that no longer exists). The shortcode
 * keeps working for older content and Elementor.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Current price of a token.
 *
 * @param string $type service|item.
 * @param string $key  Service key or "Other prices" line key.
 * @return string Price text ("$95"), '' when the service or line does not exist.
 */
function akd_core_price_token_value( $type, $key ) {
	if ( ! is_string( $key ) || '' === $key ) {
		return '';
	}
	if ( 'item' === $type ) {
		$amount = akd_core_get_price_item( $key );
	} else {
		$service = akd_core_get_service( sanitize_key( $key ) );
		$amount  = $service ? (int) $service['price_from'] : 0;
	}
	return $amount > 0 ? akd_core_format_price( $amount ) : '';
}

/**
 * Token markup with the current price, as the editor saves it (used by the seed).
 *
 * @param string $type service|item.
 * @param string $key  Key.
 * @return string HTML ('' when the price is unknown).
 */
function akd_core_price_token_html( $type, $key ) {
	$type  = 'item' === $type ? 'item' : 'service';
	$value = akd_core_price_token_value( $type, $key );
	if ( '' === $value ) {
		return '';
	}
	return sprintf( '<span class="akd-token" data-akd-%1$s="%2$s">%3$s</span>', $type, esc_attr( $key ), esc_html( $value ) );
}

/**
 * Regex of a token in HTML. Groups: 1 = attributes, 2 = shown text.
 *
 * @return string
 */
function akd_core_price_token_regex() {
	return '#<span\b([^>]*\bdata-akd-(?:service|item)="[^"]*"[^>]*)>(.*?)</span>#s';
}

/**
 * Type and key of a token from its attributes (HTML or JSON-escaped quotes).
 *
 * @param string $attrs Attributes of the span.
 * @return array{0: string, 1: string}|null [type, key], null when it is not a token.
 */
function akd_core_price_token_parse( $attrs ) {
	$q = '(?:"|\\\\u0022)';
	if ( ! preg_match( '/\bclass=' . $q . '(?:[^"\\\\]*\s)?akd-token(?=[\s"\\\\])/', $attrs ) ) {
		return null;
	}
	if ( ! preg_match( '/data-akd-(service|item)=' . $q . '([a-z0-9_\-]+)' . $q . '/', $attrs, $m ) ) {
		return null;
	}
	return array( $m[1], $m[2] );
}

/**
 * Front end: every token becomes its current price (escaped text, no span).
 *
 * @param mixed $html HTML.
 * @return string
 */
function akd_core_render_price_tokens( $html ) {
	if ( ! is_string( $html ) ) {
		return '';
	}
	if ( false === strpos( $html, 'akd-token' ) ) {
		return $html;
	}
	return (string) preg_replace_callback(
		akd_core_price_token_regex(),
		static function ( $m ) {
			$token = akd_core_price_token_parse( $m[1] );
			return null === $token ? $m[0] : esc_html( akd_core_price_token_value( $token[0], $token[1] ) );
		},
		$html
	);
}

/**
 * Front end: tokens in any block (paragraph, heading, list item, table…).
 *
 * @param string $block_content Rendered block.
 * @return string
 */
function akd_core_render_block_price_tokens( $block_content ) {
	return akd_core_render_price_tokens( $block_content );
}
add_filter( 'render_block', 'akd_core_render_block_price_tokens', 10, 1 );

/**
 * Editor: the text inside every token is set to the current price; everything else stays byte for byte.
 * Handles tokens in block HTML and inside the JSON attributes of the akd/* blocks.
 *
 * @param mixed $content Post content.
 * @return string
 */
function akd_core_refresh_price_tokens( $content ) {
	if ( ! is_string( $content ) ) {
		return '';
	}
	if ( false === strpos( $content, 'akd-token' ) ) {
		return $content;
	}
	$content = (string) preg_replace_callback(
		akd_core_price_token_regex(),
		static function ( $m ) {
			$token = akd_core_price_token_parse( $m[1] );
			$value = null === $token ? '' : akd_core_price_token_value( $token[0], $token[1] );
			return '' === $value ? $m[0] : '<span' . $m[1] . '>' . esc_html( $value ) . '</span>';
		},
		$content
	);
	return (string) preg_replace_callback(
		'#\\\\u003cspan\b((?:(?!\\\\u003e).)*?data-akd-(?:service|item)=\\\\u0022[a-z0-9_\-]+\\\\u0022(?:(?!\\\\u003e).)*?)\\\\u003e(.*?)\\\\u003c/span\\\\u003e#s',
		static function ( $m ) {
			$token = akd_core_price_token_parse( $m[1] );
			$value = null === $token ? '' : akd_core_price_token_value( $token[0], $token[1] );
			if ( '' === $value ) {
				return $m[0];
			}
			// Same escaping as serialize_block_attributes(): {"v":"…"} → the part between the quotes.
			$json = serialize_block_attributes( array( 'v' => esc_html( $value ) ) );
			return '\\u003cspan' . $m[1] . '\\u003e' . substr( $json, 6, -2 ) . '\\u003c/span\\u003e';
		},
		$content
	);
}

/**
 * Editor: the post content sent to the block editor shows the current prices (REST, context=edit).
 *
 * @param WP_REST_Response $response Response.
 * @param WP_Post          $post     Post.
 * @param WP_REST_Request  $request  Request.
 * @return WP_REST_Response
 */
function akd_core_rest_refresh_price_tokens( $response, $post, $request ) {
	unset( $post );
	if ( ! $response instanceof WP_REST_Response || ! $request instanceof WP_REST_Request || 'edit' !== $request->get_param( 'context' ) ) {
		return $response;
	}
	$data = $response->get_data();
	if ( is_array( $data ) && isset( $data['content']['raw'] ) && is_string( $data['content']['raw'] ) && false !== strpos( $data['content']['raw'], 'akd-token' ) ) {
		$data['content']['raw'] = akd_core_refresh_price_tokens( $data['content']['raw'] );
		$response->set_data( $data );
	}
	return $response;
}
foreach ( array( 'post', 'page', 'wp_block' ) as $akd_core_token_type ) {
	add_filter( 'rest_prepare_' . $akd_core_token_type, 'akd_core_rest_refresh_price_tokens', 10, 3 );
}
unset( $akd_core_token_type );

/**
 * Prices offered by the toolbar button: every service (starting price) and every "Other prices" line.
 *
 * @return array<int, array{type: string, key: string, label: string, value: string, url: string}>
 */
function akd_core_price_token_choices() {
	$choices = array();
	foreach ( akd_core_service_catalog() as $key => $service ) {
		$url       = (string) get_edit_post_link( $service['post_id'], 'raw' );
		$choices[] = array(
			'type'  => 'service',
			'key'   => (string) $key,
			/* translators: %s: service name. */
			'label' => sprintf( __( '%s – starting price', 'akd' ), $service['label'] ),
			'value' => akd_core_price_token_value( 'service', (string) $key ),
			'url'   => $url,
		);
		foreach ( $service['items'] as $item_key => $item ) {
			$choices[] = array(
				'type'  => 'item',
				'key'   => (string) $item_key,
				/* translators: 1: service name, 2: price line, e.g. Clear aligners. */
				'label' => sprintf( __( '%1$s – %2$s', 'akd' ), $service['label'], $item['label'] ),
				'value' => akd_core_format_price( (int) $item['price'] ),
				'url'   => $url,
			);
		}
	}
	return $choices;
}

/**
 * Editor script of the format "Service price" + the list of current prices.
 *
 * @return void
 */
function akd_core_price_token_editor_assets() {
	$file = AKD_CORE_DIR . 'assets/js/price-token.js';
	wp_enqueue_script(
		'akd-core-price-token',
		plugins_url( 'assets/js/price-token.js', AKD_CORE_FILE ),
		array( 'wp-rich-text', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		AKD_CORE_VERSION . '.' . (string) filemtime( $file ),
		true
	);
	wp_add_inline_script( 'akd-core-price-token', 'window.akdPriceTokens = ' . wp_json_encode( akd_core_price_token_choices() ) . ';', 'before' );
	wp_set_script_translations( 'akd-core-price-token', 'akd', AKD_CORE_DIR . 'languages' );
}
add_action( 'enqueue_block_editor_assets', 'akd_core_price_token_editor_assets' );

/**
 * Editor canvas (iframe): light background + tooltip of the tokens. Not loaded on the front end.
 *
 * @return void
 */
function akd_core_price_token_canvas_style() {
	if ( ! is_admin() ) {
		return;
	}
	$file = AKD_CORE_DIR . 'assets/css/price-token-editor.css';
	wp_enqueue_style( 'akd-core-price-token', plugins_url( 'assets/css/price-token-editor.css', AKD_CORE_FILE ), array(), AKD_CORE_VERSION . '.' . (string) filemtime( $file ) );
	$tip = wp_strip_all_tags( __( 'Updates automatically from the service price', 'akd' ) );
	wp_add_inline_style( 'akd-core-price-token', ':root{--akd-token-tip:"' . addcslashes( $tip, "\"\\\n\r" ) . '";}' );
}
add_action( 'enqueue_block_assets', 'akd_core_price_token_canvas_style' );
