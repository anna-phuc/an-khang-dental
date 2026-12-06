<?php
/**
 * Content types: the Service post type (`akd_service`) and its meta.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the Service post type.
 *
 * URLs: /services/<slug>/ (the /services/ list itself is an Elementor page, so no archive).
 *
 * @return void
 */
function akd_core_register_post_types() {
	$labels = array(
		'name'                  => _x( 'Services', 'post type general name', 'akd' ),
		'singular_name'         => _x( 'Service', 'post type singular name', 'akd' ),
		'menu_name'             => _x( 'Services', 'admin menu', 'akd' ),
		'add_new'               => __( 'Add New', 'akd' ),
		'add_new_item'          => __( 'Add New Service', 'akd' ),
		'edit_item'             => __( 'Edit Service', 'akd' ),
		'new_item'              => __( 'New Service', 'akd' ),
		'view_item'             => __( 'View Service', 'akd' ),
		'view_items'            => __( 'View Services', 'akd' ),
		'search_items'          => __( 'Search Services', 'akd' ),
		'not_found'             => __( 'No services found.', 'akd' ),
		'not_found_in_trash'    => __( 'No services found in Trash.', 'akd' ),
		'all_items'             => __( 'All Services', 'akd' ),
		'featured_image'        => __( 'Service image', 'akd' ),
		'set_featured_image'    => __( 'Set service image', 'akd' ),
		'remove_featured_image' => __( 'Remove service image', 'akd' ),
		'use_featured_image'    => __( 'Use as service image', 'akd' ),
		'item_published'        => __( 'Service published.', 'akd' ),
		'item_updated'          => __( 'Service updated.', 'akd' ),
	);

	register_post_type(
		'akd_service',
		array(
			'labels'          => $labels,
			'description'     => __( 'Dental services with their own detail page and booking form.', 'akd' ),
			'public'          => true,
			'has_archive'     => false,
			'rewrite'         => array(
				'slug'       => 'services',
				'with_front' => false,
			),
			'show_in_rest'    => true,
			'menu_position'   => 20,
			'menu_icon'       => 'dashicons-heart',
			'capability_type' => 'post',
			'map_meta_cap'    => true,
			// `custom-fields` is required for registered meta to appear in the REST API (block editor);
			// `page-attributes` gives the "Order" field that sets the order of the service catalog.
			'supports'        => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'custom-fields', 'page-attributes' ),
		)
	);
}
add_action( 'init', 'akd_core_register_post_types' );

/**
 * Meta fields of a Service (and the SEO description shared with pages and posts).
 *
 * @return array<string, array{post_types: string[], sanitize: callable, type?: string}>
 */
function akd_core_service_meta_fields() {
	return array(
		'akd_service_key'      => array(
			'post_types' => array( 'akd_service' ),
			'sanitize'   => 'akd_core_sanitize_new_service_key',
		),
		'akd_price_from'       => array(
			'post_types' => array( 'akd_service' ),
			'sanitize'   => 'akd_core_sanitize_price',
			'type'       => 'integer',
		),
		'akd_price_items'      => array(
			'post_types' => array( 'akd_service' ),
			'sanitize'   => 'akd_core_sanitize_price_items',
		),
		'akd_detail_page'      => array(
			'post_types' => array( 'akd_service' ),
			'sanitize'   => 'akd_core_sanitize_flag',
		),
		'akd_card_link'        => array(
			'post_types' => array( 'akd_service' ),
			'sanitize'   => 'akd_core_sanitize_short_text',
		),
		'akd_icon'             => array(
			'post_types' => array( 'akd_service' ),
			'sanitize'   => 'akd_core_sanitize_icon',
		),
		'akd_duration'         => array(
			'post_types' => array( 'akd_service' ),
			'sanitize'   => 'akd_core_sanitize_short_text',
		),
		'akd_price_note'       => array(
			'post_types' => array( 'akd_service' ),
			'sanitize'   => 'akd_core_sanitize_long_text',
		),
		'akd_service_faq'      => array(
			'post_types' => array( 'akd_service' ),
			'sanitize'   => 'akd_core_sanitize_faq_text',
		),
		'akd_meta_description' => array(
			'post_types' => array( 'akd_service', 'page', 'post' ),
			'sanitize'   => 'akd_core_sanitize_meta_description',
		),
	);
}

/**
 * Service FAQ as plain text: blocks separated by an empty line; in each block the first line is the
 * question and the following lines are the answer. At most 3000 characters.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function akd_core_sanitize_faq_text( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	$text = str_replace( array( "\r\n", "\r" ), "\n", sanitize_textarea_field( (string) $value ) );
	return mb_substr( trim( $text ), 0, 3000 );
}

/**
 * FAQ items of a Service, parsed from the `akd_service_faq` meta.
 *
 * @param int $post_id Service ID.
 * @return array<int, array{question: string, answer: string}>
 */
function akd_core_service_faq( $post_id ) {
	$text = get_post_meta( (int) $post_id, 'akd_service_faq', true );
	if ( ! is_string( $text ) || '' === trim( $text ) ) {
		return array();
	}

	$items = array();
	foreach ( preg_split( '/\n\s*\n/', trim( $text ) ) as $block ) {
		$lines    = array_map( 'trim', explode( "\n", trim( $block ) ) );
		$question = (string) array_shift( $lines );
		$answer   = trim( implode( ' ', $lines ) );
		if ( '' !== $question && '' !== $answer ) {
			$items[] = array(
				'question' => akd_core_expand_text( $question ),
				'answer'   => akd_core_expand_text( $answer ),
			);
		}
	}

	return $items;
}

/**
 * Single-line text, at most 200 characters.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function akd_core_sanitize_short_text( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	return mb_substr( sanitize_text_field( (string) $value ), 0, 200 );
}

/**
 * Single-line text that may hold shortcodes such as [akd_price …], at most 400 characters.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function akd_core_sanitize_long_text( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	return mb_substr( sanitize_text_field( (string) $value ), 0, 400 );
}

/**
 * Meta description: single line. The stored text may hold shortcodes such as [akd_price …]
 * (up to 300 characters); the printed description is cut to 155 characters after they are
 * replaced (seo.php).
 *
 * @param mixed $value Raw value.
 * @return string
 */
function akd_core_sanitize_meta_description( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	return mb_substr( sanitize_text_field( (string) $value ), 0, 300 );
}

/**
 * Catalog key of a service: lowercase letters, digits, dashes and underscores, at most 60.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function akd_core_sanitize_new_service_key( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}
	return substr( sanitize_key( $value ), 0, 60 );
}

/**
 * Whole-dollar price, 0 to 1,000,000 ("$3,200" and "3200" are both accepted).
 *
 * @param mixed $value Raw value.
 * @return int
 */
function akd_core_sanitize_price( $value ) {
	if ( ! is_scalar( $value ) ) {
		return 0;
	}
	$amount = (int) preg_replace( '/[^\d]/', '', (string) preg_replace( '/[.,]\d{1,2}$/', '', trim( (string) $value ) ) );
	return min( max( 0, $amount ), 1000000 );
}

/**
 * "Other prices" of a service: lines "Label | amount", cleaned and rewritten in that form; lines
 * that do not parse are dropped. At most 30 lines.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function akd_core_sanitize_price_items( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	$lines = array();
	foreach ( akd_core_parse_price_items( sanitize_textarea_field( (string) $value ) ) as $item ) {
		$lines[] = mb_substr( str_replace( '|', '', $item['label'] ), 0, 100 ) . ' | ' . min( $item['price'], 1000000 );
	}
	return implode( "\n", array_slice( $lines, 0, 30 ) );
}

/**
 * Checkbox: '1' or ''.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function akd_core_sanitize_flag( $value ) {
	return ( is_scalar( $value ) && '1' === (string) $value ) ? '1' : '';
}

/**
 * Icons a service card can use (drawn in the child theme's icon set).
 *
 * @return array<string, string> Icon name => label.
 */
function akd_core_service_icons() {
	return array(
		'tooth'        => __( 'Tooth', 'akd' ),
		'sparkles'     => __( 'Sparkles', 'akd' ),
		'braces'       => __( 'Braces', 'akd' ),
		'implant'      => __( 'Implant', 'akd' ),
		'shield-check' => __( 'Shield', 'akd' ),
		'emergency'    => __( 'Emergency', 'akd' ),
		'heart'        => __( 'Heart', 'akd' ),
		'scan'         => __( 'Scan', 'akd' ),
		'award'        => __( 'Award', 'akd' ),
	);
}

/**
 * Icon name of a service card: one of akd_core_service_icons().
 *
 * @param mixed $value Raw value.
 * @return string
 */
function akd_core_sanitize_icon( $value ) {
	return ( is_string( $value ) && isset( akd_core_service_icons()[ $value ] ) ) ? $value : '';
}

/**
 * Whether a service has its own page (/services/<slug>/). Services without one are listed in the
 * catalog only (booking form, prices); their URL returns 404 and they stay out of the sitemap and
 * the site search.
 *
 * @param int $post_id Service ID.
 * @return bool
 */
function akd_core_service_has_page( $post_id ) {
	return '1' === get_post_meta( (int) $post_id, 'akd_detail_page', true );
}

/**
 * IDs of published services that have no page of their own.
 *
 * @return int[]
 */
function akd_core_catalog_only_ids() {
	$ids = array();
	foreach ( akd_core_service_catalog() as $service ) {
		if ( empty( $service['has_page'] ) ) {
			$ids[] = (int) $service['post_id'];
		}
	}
	return $ids;
}

/**
 * The URL of a catalog-only service is a 404 (previews by editors still work).
 *
 * @return void
 */
function akd_core_catalog_only_404() {
	if ( ! is_singular( 'akd_service' ) || is_preview() ) {
		return;
	}
	$post = get_queried_object();
	if ( $post instanceof WP_Post && ! akd_core_service_has_page( $post->ID ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}
add_action( 'template_redirect', 'akd_core_catalog_only_404', 1 );

/**
 * Keep catalog-only services out of the site search.
 *
 * @param WP_Query $query Query.
 * @return void
 */
function akd_core_search_skip_catalog_only( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
		return;
	}
	$ids = akd_core_catalog_only_ids();
	if ( $ids ) {
		$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), $ids ) );
	}
}
add_action( 'pre_get_posts', 'akd_core_search_skip_catalog_only' );

/**
 * Only users who can edit the post may change its meta through the REST API.
 *
 * @param bool   $allowed  Whether the user can add the meta. Default false.
 * @param string $meta_key Meta key.
 * @param int    $post_id  Post ID.
 * @return bool
 */
function akd_core_meta_auth( $allowed, $meta_key, $post_id ) {
	return current_user_can( 'edit_post', (int) $post_id );
}

/**
 * Register the meta fields (single string values, exposed in REST for the editor).
 *
 * @return void
 */
function akd_core_register_meta() {
	foreach ( akd_core_service_meta_fields() as $key => $field ) {
		foreach ( $field['post_types'] as $post_type ) {
			register_post_meta(
				$post_type,
				$key,
				array(
					'type'              => isset( $field['type'] ) ? $field['type'] : 'string',
					'single'            => true,
					'default'           => ( isset( $field['type'] ) && 'integer' === $field['type'] ) ? 0 : '',
					'show_in_rest'      => true,
					'sanitize_callback' => $field['sanitize'],
					'auth_callback'     => 'akd_core_meta_auth',
				)
			);
		}
	}
}
add_action( 'init', 'akd_core_register_meta' );
