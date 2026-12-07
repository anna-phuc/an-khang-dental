<?php
/**
 * Block editor blocks of the site (category "An Khang Dental"), edited in place on the canvas:
 *
 * - akd/post-cta  "Booking call-to-action": box at the end of an article. Its defaults are the
 *   Settings values (Settings → An Khang Dental settings → "Articles: call-to-action"), so an
 *   untouched box follows the settings; text typed in the editor applies to that article only.
 * - akd/faq + akd/faq-item "FAQ" / "FAQ question": parent + child blocks (InnerBlocks).
 *
 * Dynamic blocks: PHP prints the front markup (same classes as the theme templates); `save` is
 * null (or the inner blocks for the FAQ), so a later markup change never invalidates saved posts.
 * Block files: akd-core/blocks/<name>/ (block.json apiVersion 3, plain JS, no build step).
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Blocks of the plugin: folder => render callback.
 *
 * @return array<string, string>
 */
function akd_core_blocks() {
	return array(
		'post-cta' => 'akd_core_render_post_cta_block',
		'faq'      => 'akd_core_render_faq_block',
		'faq-item' => 'akd_core_render_faq_item_block',
	);
}

/**
 * Register the blocks, the shared editor data script and the script translations.
 *
 * @return void
 */
function akd_core_register_blocks() {
	// Data shared by the editor scripts (theme icons). Every block script depends on this handle.
	wp_register_script( 'akd-core-block-data', false, array(), AKD_CORE_VERSION, false );

	foreach ( akd_core_blocks() as $akd_folder => $akd_callback ) {
		$akd_type = register_block_type(
			AKD_CORE_DIR . 'blocks/' . $akd_folder,
			array( 'render_callback' => $akd_callback )
		);
		if ( $akd_type ) {
			foreach ( (array) $akd_type->editor_script_handles as $akd_handle ) {
				wp_set_script_translations( $akd_handle, 'akd', AKD_CORE_DIR . 'languages' );
			}
		}
	}
}
add_action( 'init', 'akd_core_register_blocks' );

/**
 * Defaults of the "Booking call-to-action" block = the Settings values, so a box nobody retyped
 * follows Settings, and a newly inserted box starts with the current site-wide text.
 *
 * @param array $metadata block.json data.
 * @return array
 */
function akd_core_post_cta_defaults( $metadata ) {
	if ( empty( $metadata['name'] ) || 'akd/post-cta' !== $metadata['name'] || ! function_exists( 'akd_core_setting' ) ) {
		return $metadata;
	}
	$map = array(
		'title'  => 'post_cta_title',
		'text'   => 'post_cta_text',
		'button' => 'post_cta_button',
		'url'    => 'post_cta_url',
	);
	foreach ( $map as $attribute => $setting ) {
		$value = (string) akd_core_setting( $setting );
		// Rich text attributes hold HTML: the plain settings text is stored escaped.
		$metadata['attributes'][ $attribute ]['default'] = 'url' === $attribute ? $value : esc_html( $value );
	}
	return $metadata;
}
add_filter( 'block_type_metadata', 'akd_core_post_cta_defaults' );

/**
 * Block category "An Khang Dental", first in the inserter.
 *
 * @param array $categories Categories.
 * @return array
 */
function akd_core_block_category( $categories ) {
	array_unshift(
		$categories,
		array(
			'slug'  => 'akd',
			'title' => __( 'An Khang Dental', 'akd' ),
			'icon'  => null,
		)
	);
	return $categories;
}
add_filter( 'block_categories_all', 'akd_core_block_category' );

/**
 * Theme icons used by the block editor scripts (same SVG as the front).
 *
 * @return void
 */
function akd_core_block_editor_data() {
	$data = array(
		'icons' => array(
			'calendar-check' => akd_core_theme_icon( 'calendar-check' ),
			'chevron-down'   => akd_core_theme_icon( 'chevron-down', 'akd-qa__icon' ),
		),
	);
	wp_add_inline_script( 'akd-core-block-data', 'window.akdBlocks = ' . wp_json_encode( $data ) . ';' );
}
add_action( 'enqueue_block_editor_assets', 'akd_core_block_editor_data' );

/**
 * Allowed inline HTML of the block text fields.
 *
 * @param bool $links Allow links.
 * @return array
 */
function akd_core_block_kses( $links = false ) {
	$tags = array(
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'br'     => array(),
	);
	if ( $links ) {
		$tags['a'] = array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		);
	}
	return $tags;
}

/**
 * Sanitized inline HTML of a text attribute ('' when it has no visible text).
 *
 * @param mixed $value Attribute value.
 * @param bool  $links Allow links.
 * @return string
 */
function akd_core_block_text( $value, $links = false ) {
	// Service price tokens (includes/price-tokens.php) become the current price before the span is filtered out.
	$html = wp_kses( akd_core_render_price_tokens( is_scalar( $value ) ? (string) $value : '' ), akd_core_block_kses( $links ) );
	return '' === trim( wp_strip_all_tags( $html ) ) ? '' : trim( $html );
}

/**
 * Site path ("/book-appointment/") → absolute URL; other URLs unchanged.
 *
 * @param string $url URL or path.
 * @return string
 */
function akd_core_block_url( $url ) {
	$url = trim( (string) $url );
	return ( 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ) ? home_url( $url ) : $url;
}

/**
 * Front of "Booking call-to-action": div.akd-cta-card > h2, p, a.akd-btn (empty parts are left out).
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function akd_core_render_post_cta_block( $attributes ) {
	$title  = akd_core_block_text( isset( $attributes['title'] ) ? $attributes['title'] : '' );
	$text   = akd_core_block_text( isset( $attributes['text'] ) ? $attributes['text'] : '' );
	$button = akd_core_block_text( isset( $attributes['button'] ) ? $attributes['button'] : '' );
	$url    = akd_core_block_url( isset( $attributes['url'] ) ? $attributes['url'] : '' );
	if ( '' === $title && '' === $text && ( '' === $button || '' === $url ) ) {
		return '';
	}

	$html = '';
	if ( '' !== $title ) {
		$html .= sprintf( '<h2 id="%1$s">%2$s</h2>', esc_attr( wp_unique_id( 'akd-cta-' ) ), $title );
	}
	if ( '' !== $text ) {
		$html .= "\n" . '<p>' . $text . '</p>';
	}
	if ( '' !== $button && '' !== $url ) {
		$html .= "\n" . sprintf( '<a class="akd-btn" href="%1$s">%2$s%3$s</a>', esc_url( $url ), akd_core_theme_icon( 'calendar-check' ), $button );
	}

	return sprintf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes( array( 'class' => 'akd-cta-card' ) ), $html );
}

/**
 * Front of "FAQ": optional h2 + div.akd-qa with the questions.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Rendered "FAQ question" blocks.
 * @return string
 */
function akd_core_render_faq_block( $attributes, $content ) {
	if ( '' === trim( (string) $content ) ) {
		return '';
	}
	$title = akd_core_block_text( isset( $attributes['title'] ) ? $attributes['title'] : '' );
	$head  = '' === $title ? '' : sprintf( '<h2 id="%1$s">%2$s</h2>', esc_attr( wp_unique_id( 'akd-faq-' ) ), $title );

	return sprintf(
		'<div %1$s>%2$s<div class="akd-qa">%3$s</div></div>',
		get_block_wrapper_attributes( array( 'class' => 'akd-faq' ) ),
		$head,
		$content
	);
}

/**
 * Front of "FAQ question": details > summary > h3 + chevron, div.akd-qa__answer > p
 * (same markup as the service pages). A question without text is left out.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function akd_core_render_faq_item_block( $attributes ) {
	$question = akd_core_block_text( isset( $attributes['question'] ) ? $attributes['question'] : '' );
	if ( '' === $question ) {
		return '';
	}
	$answer = akd_core_block_text( isset( $attributes['answer'] ) ? $attributes['answer'] : '', true );

	return sprintf(
		'<details %1$s%2$s><summary><h3>%3$s</h3>%4$s</summary>%5$s</details>',
		get_block_wrapper_attributes(),
		empty( $attributes['open'] ) ? '' : ' open',
		$question,
		akd_core_theme_icon( 'chevron-down', 'akd-qa__icon' ),
		'' === $answer ? '' : '<div class="akd-qa__answer"><p>' . $answer . '</p></div>'
	);
}
