<?php
/**
 * Hardening: comments are switched off site-wide, and author archives never reveal
 * the administrator's login name.
 *
 * Nothing is deleted: comments already in the database stay in the admin, they are
 * simply no longer accepted or shown on the front end.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/*
 * Comments and pings: closed everywhere, no comment feed links, no X-Pingback header.
 */
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );
add_filter( 'feed_links_show_comments_feed', '__return_false' );

/**
 * Drop the X-Pingback response header.
 *
 * @param array $headers Response headers.
 * @return array
 */
function akd_core_remove_pingback_header( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
}
add_filter( 'wp_headers', 'akd_core_remove_pingback_header' );

/**
 * Never print existing comments through a theme's comments template.
 *
 * @return array
 */
function akd_core_hide_comments() {
	return array();
}
add_filter( 'comments_array', 'akd_core_hide_comments', 20 );

/**
 * Report zero comments on the front end so no "N comments" link or count is printed.
 *
 * @param int|string $count Comment count.
 * @return int|string
 */
function akd_core_zero_comment_count( $count ) {
	return is_admin() ? $count : 0;
}
add_filter( 'get_comments_number', 'akd_core_zero_comment_count', 20 );

/**
 * Post types that count as public authorship.
 *
 * @return string[]
 */
function akd_core_author_post_types() {
	return array( 'post', 'page', 'akd_service' );
}

/**
 * Send a 404 for author archives that should not exist.
 *
 * - /?author=N (query string): always 404, so the canonical redirect to
 *   /author/<login>/ never runs and user IDs cannot be enumerated.
 * - /author/<slug>/: 404 when the user has no published post, page or service
 *   (for example the administrator account).
 *
 * Runs before redirect_canonical() (priority 10 on the same hook).
 *
 * @return void
 */
function akd_core_author_archive_404() {
	if ( is_admin() || ! is_author() ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of a public query var.
	$by_id = isset( $_GET['author'] );

	$author = get_queried_object();
	$hide   = $by_id || ! ( $author instanceof WP_User );

	if ( ! $hide ) {
		$hide = 0 === (int) count_user_posts( $author->ID, akd_core_author_post_types(), true );
	}

	if ( ! $hide ) {
		return;
	}

	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
	remove_action( 'template_redirect', 'redirect_canonical' );
}
add_action( 'template_redirect', 'akd_core_author_archive_404', 1 );

/*
 * XML-RPC is off (QC r1 BUG-007): the site has no app, Jetpack or remote publishing that needs it,
 * and it is a common brute-force and pingback target. No method is offered, the RSD link is gone
 * from <head>, and any request to xmlrpc.php gets a plain 403 before the server starts.
 */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array', 99 );
remove_action( 'wp_head', 'rsd_link' );

/**
 * Answer every xmlrpc.php request (GET, POST, ?rsd) with 403 (on init, so the message can be translated;
 * xmlrpc.php starts its server only after WordPress has loaded).
 *
 * @return void
 */
function akd_core_block_xmlrpc() {
	if ( ! defined( 'XMLRPC_REQUEST' ) || ! XMLRPC_REQUEST ) {
		return;
	}
	status_header( 403 );
	nocache_headers();
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo esc_html__( 'XML-RPC is disabled on this site.', 'akd' );
	exit;
}
add_action( 'init', 'akd_core_block_xmlrpc', 1 );
