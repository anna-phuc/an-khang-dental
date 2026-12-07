<?php
/**
 * Template helpers for the hand-coded header, footer, action bar and 404 page.
 *
 * Clinic details come from akd-core (akd_core_business_info(), one source shared with the forms and
 * the schema); the theme only prints them and hides the block when the plugin is inactive.
 *
 * @package Akd_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Clinic details from akd-core, or null when the plugin is not active.
 *
 * @return array|null
 */
function akd_child_business() {
	return function_exists( 'akd_core_business_info' ) ? akd_core_business_info() : null;
}

/**
 * Business wording from Settings → An Khang Dental settings (akd-core). The fallback is only used
 * while akd-core is inactive.
 *
 * @param string $key      Setting key.
 * @param string $fallback Text when akd-core is inactive.
 * @return string Raw text (escape on output).
 */
function akd_child_setting( $key, $fallback = '' ) {
	return function_exists( 'akd_core_setting' ) ? akd_core_setting( $key ) : $fallback;
}

/**
 * Link from Settings → An Khang Dental settings, as an absolute URL.
 *
 * @param string $key           Setting key (book_url, post_cta_url).
 * @param string $fallback_path Site path used while akd-core is inactive.
 * @return string Raw URL (escape on output).
 */
function akd_child_setting_url( $key, $fallback_path = '/book-appointment/' ) {
	return function_exists( 'akd_core_setting_url' ) ? akd_core_setting_url( $key ) : home_url( $fallback_path );
}

/**
 * Render saved page content (blocks or classic HTML) like `the_content`, for a page printed
 * outside the loop (the News page heading on the posts page). Not run through the `the_content`
 * filter on purpose: page builders hook it and would use the global post (the first article).
 *
 * @param mixed $content Post content.
 * @return string HTML ('' when empty).
 */
function akd_child_render_page_content( $content ) {
	if ( ! is_string( $content ) || '' === trim( $content ) ) {
		return '';
	}
	$html = has_blocks( $content ) ? do_blocks( $content ) : wpautop( $content );
	$html = do_shortcode( shortcode_unautop( wptexturize( $html ) ) );

	return trim( wp_filter_content_tags( $html ) );
}

/**
 * Tags allowed in the footer introduction (same list as the settings field).
 *
 * @return array
 */
function akd_child_footer_kses() {
	return array(
		'a'      => array( 'href' => true ),
		'strong' => array(),
		'em'     => array(),
		'br'     => array(),
	);
}

/**
 * Opening hours as text, e.g. "Mon–Fri 8:00 AM–6:00 PM · Sat 9:00 AM–2:00 PM" (open days only).
 *
 * @return string
 */
function akd_child_hours_summary() {
	$info = akd_child_business();
	if ( ! $info || ! function_exists( 'akd_core_hours_text' ) ) {
		return '';
	}
	$parts = array();
	foreach ( $info['hours'] as $row ) {
		if ( ! empty( $row['opens'] ) ) {
			$parts[] = $row['short'] . ' ' . akd_core_hours_text( $row );
		}
	}
	return implode( ' · ', $parts );
}

/**
 * Pages used when no menu is assigned yet (only published pages are listed, so no dead links).
 *
 * @param string $set 'main' or 'footer'.
 * @return array<int,array{url:string,label:string,current:bool}>
 */
function akd_child_fallback_links( $set ) {
	$pages = 'footer' === $set
		? array(
			'about-this-project' => __( 'About this project', 'akd' ),
			'privacy-policy'     => __( 'Privacy Policy', 'akd' ),
			'contact'            => __( 'Contact', 'akd' ),
		)
		: array(
			''         => __( 'Home', 'akd' ),
			'services' => __( 'Services', 'akd' ),
			'pricing'  => __( 'Pricing', 'akd' ),
			'our-team' => __( 'Our Team', 'akd' ),
			'about'    => __( 'About', 'akd' ),
			'news'     => __( 'News', 'akd' ),
			'contact'  => __( 'Contact', 'akd' ),
		);

	$links   = array();
	$current = get_queried_object_id();
	foreach ( $pages as $path => $label ) {
		if ( '' === $path ) {
			$links[] = array(
				'url'     => home_url( '/' ),
				'label'   => $label,
				'current' => is_front_page(),
			);
			continue;
		}
		$page = get_page_by_path( $path );
		if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
			$links[] = array(
				'url'     => get_permalink( $page ),
				'label'   => $label,
				'current' => $current === $page->ID,
			);
		}
	}

	return $links;
}

/**
 * Fallback for wp_nav_menu() when the location has no menu: same <ul> markup, existing pages only.
 *
 * @param array $args wp_nav_menu() arguments.
 * @return string
 */
function akd_child_menu_fallback( $args ) {
	$args  = (array) $args;
	$set   = isset( $args['akd_set'] ) ? (string) $args['akd_set'] : 'main';
	$class = isset( $args['menu_class'] ) ? (string) $args['menu_class'] : 'menu';
	$html  = '';
	foreach ( akd_child_fallback_links( $set ) as $link ) {
		$html .= sprintf(
			'<li class="menu-item%1$s"><a href="%2$s"%3$s>%4$s</a></li>',
			$link['current'] ? ' current-menu-item' : '',
			esc_url( $link['url'] ),
			$link['current'] ? ' aria-current="page"' : '',
			esc_html( $link['label'] )
		);
	}
	$out = '<ul class="' . esc_attr( $class ) . '">' . $html . '</ul>';

	if ( ! empty( $args['echo'] ) ) {
		echo $out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_url()/esc_html()/esc_attr() above.
	}
	return $out;
}

/**
 * Print a menu location (or the fallback list).
 *
 * @param string $location  Theme location.
 * @param string $css_class <ul> class.
 * @param int    $depth     Depth.
 * @param string $context   'desktop', 'mobile', 'explore' or 'footer' (non-desktop copies get no item ids).
 * @param string $set       Fallback set: 'main' or 'footer'.
 * @return void
 */
function akd_child_menu( $location, $css_class, $depth, $context, $set = 'main' ) {
	wp_nav_menu(
		array(
			'theme_location' => $location,
			'container'      => false,
			'menu_class'     => $css_class,
			'menu_id'        => 'akd-menu-' . $context,
			'depth'          => $depth,
			'fallback_cb'    => 'akd_child_menu_fallback',
			'akd_set'        => $set,
			'akd_context'    => $context,
		)
	);
}

/**
 * Menus printed more than once per page (desktop + mobile panel + footer) must not repeat
 * the `menu-item-N` ids: only the desktop copy keeps them.
 *
 * @param string   $id   Item id.
 * @param WP_Post  $item Menu item.
 * @param stdClass $args wp_nav_menu() arguments.
 * @return string
 */
function akd_child_menu_item_id( $id, $item, $args ) {
	if ( is_object( $args ) && isset( $args->akd_context ) && 'desktop' !== $args->akd_context ) {
		return '';
	}
	return $id;
}
add_filter( 'nav_menu_item_id', 'akd_child_menu_item_id', 10, 3 );

/**
 * Third button of the mobile action bar: depends on the page (design DR-01).
 *
 * @return array{label:string,url:string,icon:string}
 */
function akd_child_actionbar_cta() {
	$info = akd_child_business();

	if ( is_singular( 'akd_service' ) ) {
		return array(
			'label' => __( 'Book this service', 'akd' ),
			'url'   => '#book',
			'icon'  => 'calendar-check',
		);
	}
	// On the booking page the form is the page itself: offer a call instead.
	$booking_path = function_exists( 'akd_core_booking_page_path' ) ? akd_core_booking_page_path() : 'book-appointment';
	if ( is_page( $booking_path ) && $info ) {
		return array(
			'label' => __( 'Call us', 'akd' ),
			'url'   => 'tel:' . $info['phone_e164'],
			'icon'  => 'phone',
		);
	}

	return array(
		'label' => akd_child_setting( 'book_label', __( 'Book now', 'akd' ) ),
		'url'   => akd_child_setting_url( 'book_url' ),
		'icon'  => 'calendar-check',
	);
}

/**
 * Icon and link label of a service card printed by the theme (related services), from the
 * service's "Card icon" and "Card link text" fields (Services → edit → Service details).
 *
 * @param int $post_id Service ID.
 * @return array{icon:string,link:string}
 */
function akd_child_service_card_meta( $post_id ) {
	$icon = (string) get_post_meta( (int) $post_id, 'akd_icon', true );
	$link = (string) get_post_meta( (int) $post_id, 'akd_card_link', true );

	return array(
		'icon' => '' !== $icon ? $icon : 'tooth',
		'link' => '' !== $link ? $link : __( 'Learn more', 'akd' ),
	);
}

/**
 * Two other published services that have their own page, for the "Related services" block of a
 * service page (alphabetical).
 *
 * @param int $post_id Current service.
 * @return WP_Post[]
 */
function akd_child_related_services( $post_id ) {
	return get_posts(
		array(
			'post_type'      => 'akd_service',
			'post_status'    => 'publish',
			'posts_per_page' => 2,
			'post__not_in'   => array( (int) $post_id ),
			'meta_key'       => 'akd_detail_page', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- At most a handful of services.
			'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- At most a handful of services.
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		)
	);
}

/**
 * Reading time of a post, e.g. "5 min read" (220 words per minute, at least 1).
 *
 * @param int|WP_Post|null $post Post.
 * @return string
 */
function akd_child_reading_time( $post = null ) {
	$post = get_post( $post );
	if ( ! $post instanceof WP_Post ) {
		return '';
	}
	$minutes = max( 1, (int) ceil( str_word_count( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) ) / 220 ) );

	/* translators: %d: minutes. */
	return sprintf( _n( '%d min read', '%d min read', $minutes, 'akd' ), $minutes );
}

/**
 * The "Booking call-to-action" block (akd-core) that closes an article, if the article ends with
 * one: single.php prints it in the article footer, next to the author box, where the theme box
 * used to be (same layout). A call-to-action placed higher up stays in the text.
 *
 * @param int|WP_Post|null $post Post.
 * @return array|null Parsed block.
 */
function akd_child_closing_cta_block( $post = null ) {
	$post = get_post( $post );
	if ( ! $post instanceof WP_Post || ! has_block( 'akd/post-cta', $post ) ) {
		return null;
	}
	$last = null;
	foreach ( parse_blocks( $post->post_content ) as $block ) {
		if ( empty( $block['blockName'] ) && '' === trim( (string) $block['innerHTML'] ) ) {
			continue; // Whitespace between blocks.
		}
		$last = $block;
	}
	return ( $last && 'akd/post-cta' === $last['blockName'] ) ? $last : null;
}

/**
 * Leave the closing call-to-action block out of the_content() (it is printed in the footer).
 * Skips the last top-level akd/post-cta block only.
 *
 * @param WP_Post $post Post.
 * @return callable Filter to remove after the_content().
 */
function akd_child_hold_back_closing_cta( WP_Post $post ) {
	$total = 0;
	foreach ( parse_blocks( $post->post_content ) as $block ) {
		$total += 'akd/post-cta' === $block['blockName'] ? 1 : 0;
	}
	$seen   = 0;
	$filter = static function ( $pre, $parsed, $parent_block = null ) use ( &$seen, $total ) {
		if ( null !== $parent_block || ! isset( $parsed['blockName'] ) || 'akd/post-cta' !== $parsed['blockName'] ) {
			return $pre;
		}
		++$seen;
		return $seen === $total ? '' : $pre;
	};
	add_filter( 'pre_render_block', $filter, 10, 3 );
	return $filter;
}
