<?php
/**
 * Service catalog: the single source for the booking form dropdown, the price estimate, the
 * "From $…" prices on cards, service pages and the Pricing page ([akd_price]).
 *
 * Every service is a published Service post (CPT akd_service): the title is the name, the post meta
 * `akd_price_from` the starting price, `akd_price_items` the other prices of that service, and
 * `akd_detail_page` whether it has its own page. Order = the "Order" field (menu_order). Adding,
 * unpublishing or re-ordering a service in wp-admin updates the booking form at once.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Catalog key of a Service post: the `akd_service_key` meta, else the post slug.
 *
 * @param WP_Post $post Service.
 * @return string
 */
function akd_core_service_key_of( $post ) {
	if ( ! $post instanceof WP_Post ) {
		return '';
	}
	$key = get_post_meta( $post->ID, 'akd_service_key', true );
	$key = is_string( $key ) && '' !== $key ? $key : $post->post_name;

	return sanitize_key( $key );
}

/**
 * Parse the "Other prices" text of a service: one "Label | amount" per line.
 *
 * @param mixed $text Meta value.
 * @return array<string, array{label: string, price: int}> Keyed by sanitize_title( label ).
 */
function akd_core_parse_price_items( $text ) {
	$items = array();
	if ( ! is_string( $text ) || '' === trim( $text ) ) {
		return $items;
	}
	foreach ( preg_split( '/\R/', $text ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( 2 !== count( $parts ) || '' === $parts[0] ) {
			continue;
		}
		$amount = (int) preg_replace( '/[^\d]/', '', $parts[1] );
		if ( $amount > 0 ) {
			$items[ sanitize_title( $parts[0] ) ] = array(
				'label' => $parts[0],
				'price' => $amount,
			);
		}
	}
	return $items;
}

/**
 * All services offered by the clinic, keyed by a stable service key, in the admin order.
 *
 * Call on or after `init` (the post type is registered there).
 *
 * @return array<string, array{label: string, price_from: int, has_page: bool, post_id: int, items: array}>
 */
function akd_core_service_catalog() {
	$catalog = wp_cache_get( 'catalog', 'akd_core' );

	if ( ! is_array( $catalog ) ) {
		$catalog = array();
		$posts   = get_posts(
			array(
				'post_type'        => 'akd_service',
				'post_status'      => 'publish',
				'posts_per_page'   => 100,
				'orderby'          => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
				'no_found_rows'    => true,
				'suppress_filters' => true,
			)
		);
		foreach ( $posts as $post ) {
			$key = akd_core_service_key_of( $post );
			if ( '' === $key || isset( $catalog[ $key ] ) ) {
				continue;
			}
			$catalog[ $key ] = array(
				'label'      => $post->post_title,
				'price_from' => (int) get_post_meta( $post->ID, 'akd_price_from', true ),
				'has_page'   => '1' === get_post_meta( $post->ID, 'akd_detail_page', true ),
				'post_id'    => (int) $post->ID,
				'items'      => akd_core_parse_price_items( get_post_meta( $post->ID, 'akd_price_items', true ) ),
			);
		}
		wp_cache_set( 'catalog', $catalog, 'akd_core' );
	}

	/**
	 * Filter the service catalog.
	 *
	 * @param array $catalog Services keyed by service key.
	 */
	return (array) apply_filters( 'akd_core_service_catalog', $catalog );
}

/**
 * Forget the cached catalog when a service or one of its catalog fields changes.
 *
 * @return void
 */
function akd_core_flush_catalog() {
	wp_cache_delete( 'catalog', 'akd_core' );
}

/**
 * Meta changes on a service flush the catalog (the seed and the REST API write meta directly).
 *
 * @param int    $meta_id   Meta ID (unused).
 * @param int    $object_id Post ID.
 * @param string $meta_key  Meta key.
 * @return void
 */
function akd_core_flush_catalog_on_meta( $meta_id, $object_id, $meta_key ) {
	if ( in_array( $meta_key, array( 'akd_service_key', 'akd_price_from', 'akd_price_items', 'akd_detail_page' ), true ) ) {
		akd_core_flush_catalog();
	}
}
add_action( 'added_post_meta', 'akd_core_flush_catalog_on_meta', 10, 3 );
add_action( 'updated_post_meta', 'akd_core_flush_catalog_on_meta', 10, 3 );
add_action( 'deleted_post_meta', 'akd_core_flush_catalog_on_meta', 10, 3 );

/**
 * A saved, trashed or deleted service changes the catalog and the prices printed on cached pages
 * (Home, Services, Pricing): flush the catalog and purge the page cache.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function akd_core_service_changed( $post_id ) {
	if ( 'akd_service' !== get_post_type( $post_id ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	akd_core_purge_page_cache();
}
add_action( 'save_post_akd_service', 'akd_core_service_changed', 20 );
add_action( 'trashed_post', 'akd_core_service_changed' );
add_action( 'untrashed_post', 'akd_core_service_changed' );
add_action( 'delete_post', 'akd_core_service_changed' );

/**
 * One service from the catalog.
 *
 * @param mixed $key Service key (anything else returns null).
 * @return array{label: string, price_from: int, has_page: bool, post_id: int, items: array}|null
 */
function akd_core_get_service( $key ) {
	if ( ! is_string( $key ) || '' === $key ) {
		return null;
	}
	$catalog = akd_core_service_catalog();
	return isset( $catalog[ $key ] ) ? $catalog[ $key ] : null;
}

/**
 * Price of an "Other prices" line, searched in every service (first match in catalog order).
 *
 * @param string $item Item key, e.g. "clear-aligners" (sanitize_title of its label).
 * @return int 0 when unknown.
 */
function akd_core_get_price_item( $item ) {
	$item = sanitize_title( (string) $item );
	foreach ( akd_core_service_catalog() as $service ) {
		if ( isset( $service['items'][ $item ] ) ) {
			return (int) $service['items'][ $item ]['price'];
		}
	}
	return 0;
}

/**
 * Sanitize a service key: only keys that exist in the catalog are kept.
 *
 * @param mixed $key Raw value.
 * @return string Valid key or ''.
 */
function akd_core_sanitize_service_key( $key ) {
	if ( ! is_string( $key ) ) {
		return '';
	}
	$key = sanitize_key( $key );
	return null === akd_core_get_service( $key ) ? '' : $key;
}

/**
 * Format a whole-dollar USD price, e.g. 3200 -> "$3,200".
 *
 * @param int $amount Amount in US dollars.
 * @return string
 */
function akd_core_format_price( $amount ) {
	return '$' . number_format( (int) $amount );
}
