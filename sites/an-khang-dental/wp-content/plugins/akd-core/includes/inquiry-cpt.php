<?php
/**
 * Inquiries: private records created by the booking, contact and newsletter forms.
 *
 * - Post type `akd_inquiry`: not public, no REST, no sitemap, cannot be created by hand.
 * - Every primitive capability maps to `manage_options` (personal data, RV-203).
 * - Meta `akd_inquiry_type` = booking | contact | newsletter, plus `akd_<field>` per form
 *   (akd_name, akd_email, akd_phone, akd_service_key, akd_preferred_date, akd_message, akd_est_price, akd_ref…).
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inquiry types and their admin labels.
 *
 * @return array<string,string>
 */
function akd_core_inquiry_types() {
	return array(
		'booking'    => __( 'Booking', 'akd' ),
		'contact'    => __( 'Contact', 'akd' ),
		'newsletter' => __( 'Newsletter', 'akd' ),
	);
}

/**
 * Capabilities of `akd_inquiry`. Only administrators (manage_options) can list, read, edit or delete;
 * nobody can create one by hand – records come from the site forms only.
 *
 * @return array<string,string>
 */
function akd_core_inquiry_caps() {
	$admin = 'manage_options';

	return array(
		'edit_posts'             => $admin,
		'edit_others_posts'      => $admin,
		'edit_private_posts'     => $admin,
		'edit_published_posts'   => $admin,
		'publish_posts'          => $admin,
		'read_private_posts'     => $admin,
		'read'                   => $admin,
		'delete_posts'           => $admin,
		'delete_private_posts'   => $admin,
		'delete_published_posts' => $admin,
		'delete_others_posts'    => $admin,
		'create_posts'           => 'do_not_allow',
	);
}

/**
 * Register the `akd_inquiry` post type.
 *
 * @return void
 */
function akd_core_register_inquiry_type() {
	register_post_type(
		'akd_inquiry',
		array(
			'labels'              => array(
				'name'               => __( 'Inquiries', 'akd' ),
				'singular_name'      => __( 'Inquiry', 'akd' ),
				'menu_name'          => __( 'Inquiries', 'akd' ),
				'all_items'          => __( 'All inquiries', 'akd' ),
				'edit_item'          => __( 'Inquiry details', 'akd' ),
				'view_item'          => __( 'View inquiry', 'akd' ),
				'search_items'       => __( 'Search inquiries', 'akd' ),
				'not_found'          => __( 'No inquiries yet.', 'akd' ),
				'not_found_in_trash' => __( 'No inquiries in the trash.', 'akd' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => false,
			'show_in_admin_bar'   => false,
			'show_in_rest'        => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'can_export'          => true,
			'menu_position'       => 26,
			'menu_icon'           => 'dashicons-email-alt',
			'supports'            => false,
			'capability_type'     => array( 'akd_inquiry', 'akd_inquiries' ),
			'capabilities'        => akd_core_inquiry_caps(),
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'akd_core_register_inquiry_type' );

// Inquiries are kept out of the core sitemap by akd_core_sitemap_post_types() in includes/seo.php.

/**
 * T17: a new inquiry is private data and changes no public page, so saving one must not empty the
 * WP Super Cache (with "clear cache on post edit" every stored form submission would wipe it).
 * The filter is only applied when WP Super Cache is active.
 *
 * @param bool    $clear Whether WP Super Cache may clear the cache for this post.
 * @param WP_Post $post  Post being saved.
 * @return bool
 */
function akd_core_inquiry_keep_page_cache( $clear, $post ) {
	if ( $post instanceof WP_Post && 'akd_inquiry' === $post->post_type ) {
		return false;
	}
	return $clear;
}
add_filter( 'wp_super_cache_clear_post_cache', 'akd_core_inquiry_keep_page_cache', 10, 2 );

/**
 * Human labels of every stored field, in display order (meta key = `akd_<key>`).
 *
 * @return array<string,string>
 */
function akd_core_inquiry_fields() {
	return array(
		'ref'            => __( 'Reference', 'akd' ),
		'name'           => __( 'Name', 'akd' ),
		'email'          => __( 'Email', 'akd' ),
		'phone'          => __( 'Phone', 'akd' ),
		'service_key'    => __( 'Service', 'akd' ),
		'preferred_date' => __( 'Preferred date', 'akd' ),
		'est_price'      => __( 'Starting price (USD)', 'akd' ),
		'topic'          => __( 'Topic', 'akd' ),
		'message'        => __( 'Message / notes', 'akd' ),
		'consent'        => __( 'Consent given', 'akd' ),
		'source'         => __( 'Sent from', 'akd' ),
		'no_js'          => __( 'Time check', 'akd' ),
	);
}

/**
 * Create one private inquiry and store its fields as `akd_<key>` meta.
 *
 * @param string $type   booking|contact|newsletter.
 * @param string $title  Admin title.
 * @param array  $fields Sanitized values keyed like akd_core_inquiry_fields().
 * @return int Post ID, 0 on failure.
 */
function akd_core_create_inquiry( $type, $title, $fields ) {
	if ( ! isset( akd_core_inquiry_types()[ $type ] ) ) {
		return 0;
	}

	$id = wp_insert_post(
		array(
			'post_type'      => 'akd_inquiry',
			'post_status'    => 'private',
			'post_title'     => $title,
			'post_author'    => 0,
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		),
		true
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}

	update_post_meta( $id, 'akd_inquiry_type', $type );
	$known = akd_core_inquiry_fields();
	foreach ( $fields as $key => $value ) {
		if ( ! isset( $known[ $key ] ) || ! is_scalar( $value ) || '' === (string) $value ) {
			continue;
		}
		update_post_meta( $id, 'akd_' . $key, $value );
	}
	// Sent without the JavaScript time stamp (QC-LK-005): kept, but flagged for the clinic.
	if ( function_exists( 'akd_core_form_no_js' ) && akd_core_form_no_js() ) {
		update_post_meta( $id, 'akd_no_js', 1 );
	}

	return (int) $id;
}

/**
 * Display value of one stored field (plain text; the caller escapes).
 *
 * @param int    $post_id Inquiry ID.
 * @param string $key     Field key, or 'type'.
 * @return string
 */
function akd_core_inquiry_value( $post_id, $key ) {
	$meta  = 'type' === $key ? 'akd_inquiry_type' : 'akd_' . $key;
	$value = get_post_meta( $post_id, $meta, true );
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	$value = (string) $value;

	switch ( $key ) {
		case 'type':
			$types = akd_core_inquiry_types();
			return isset( $types[ $value ] ) ? $types[ $value ] : $value;
		case 'service_key':
			$service = function_exists( 'akd_core_get_service' ) ? akd_core_get_service( $value ) : null;
			return $service ? $service['label'] : $value;
		case 'est_price':
			return '' !== $value ? akd_core_format_price( (int) $value ) : '';
		case 'consent':
			return ctype_digit( $value ) ? wp_date( 'Y-m-d H:i', (int) $value ) : '';
		case 'no_js':
			return '1' === $value ? __( 'Sent without JavaScript (no time stamp)', 'akd' ) : '';
		default:
			return $value;
	}
}
