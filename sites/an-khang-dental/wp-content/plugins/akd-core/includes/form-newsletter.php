<?php
/**
 * One-row newsletter sign-up: shortcode [akd_newsletter_form] / akd_core_newsletter_form() for the
 * theme footer + admin-post handler. One `akd_inquiry` (type newsletter) per email address.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Render the sign-up form. Each call on the same page gets its own instance number, so ids and
 * the #anchor stay unique (e.g. the News page band plus the footer).
 *
 * @param array $args {
 *     Optional.
 *
 *     @type string $variant 'light' (default) or 'dark' (footer).
 * }
 * @return string
 */
function akd_core_newsletter_form( $args = array() ) {
	static $instance = 0;
	++$instance;
	if ( $instance > 9 ) {
		return '';
	}

	$args    = wp_parse_args( is_array( $args ) ? $args : array(), array( 'variant' => 'light' ) );
	$variant = 'dark' === $args['variant'] ? 'dark' : 'light';
	$state   = akd_core_form_state( 'newsletter', $instance );

	$view = array(
		'instance' => $instance,
		'variant'  => $variant,
		'state'    => $state,
		'value'    => ( 'error' === $state['status'] && isset( $state['values']['email'] ) && is_scalar( $state['values']['email'] ) ) ? (string) $state['values']['email'] : '',
		'error'    => isset( $state['errors']['email'] ) ? (string) $state['errors']['email'] : '',
		'success'  => akd_core_setting( 'newsletter_success' ),
	);

	akd_core_form_enqueue_style();

	ob_start();
	akd_core_load_template( 'newsletter-form.php', $view );
	return (string) ob_get_clean();
}

/**
 * Shortcode wrapper.
 *
 * @param array|string $atts variant = light|dark.
 * @return string
 */
function akd_core_newsletter_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'variant' => 'light' ), is_array( $atts ) ? $atts : array(), 'akd_newsletter_form' );
	return akd_core_newsletter_form( array( 'variant' => (string) $atts['variant'] ) );
}
add_shortcode( 'akd_newsletter_form', 'akd_core_newsletter_shortcode' );

/**
 * Existing newsletter inquiry for an email address.
 *
 * @param string $email Lower-case email.
 * @return int Post ID or 0.
 */
function akd_core_find_subscriber( $email ) {
	$ids = get_posts(
		array(
			'post_type'        => 'akd_inquiry',
			'post_status'      => array( 'private', 'publish', 'draft', 'pending', 'trash' ),
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One lookup per accepted sign-up (after the rate limit) on the small private akd_inquiry type; prevents duplicates.
			'meta_query'       => array(
				'relation' => 'AND',
				array(
					'key'   => 'akd_inquiry_type',
					'value' => 'newsletter',
				),
				array(
					'key'   => 'akd_email',
					'value' => $email,
				),
			),
		)
	);

	return $ids ? (int) $ids[0] : 0;
}

/**
 * Handle a sign-up.
 *
 * @return void
 */
function akd_core_newsletter_handle() {
	$raw    = trim( akd_core_post( 'email' ) );
	$email  = strtolower( sanitize_email( $raw ) );
	$values = array( 'email' => $raw );

	akd_core_form_guard( 'newsletter' );

	if ( '' === $raw ) {
		akd_core_form_fail( 'newsletter', $values, array( 'email' => __( 'Please enter your email address.', 'akd' ) ) );
	}
	if ( ! is_email( $email ) || strtolower( $raw ) !== $email || strlen( $email ) > 100 ) {
		akd_core_form_fail( 'newsletter', $values, array( 'email' => __( 'Please enter a valid email address, for example name@example.com.', 'akd' ) ) );
	}

	// Rate limit before the duplicate lookup, so a blocked visitor cannot probe which addresses are on the list.
	akd_core_form_check_rate( 'newsletter', $values );

	// Already on the list: same friendly answer, no second record, no second email.
	if ( akd_core_find_subscriber( $email ) ) {
		akd_core_form_redirect( 'newsletter', 'sent' );
	}

	$id = akd_core_create_inquiry(
		'newsletter',
		/* translators: %s: email address. */
		sprintf( __( 'Subscriber %s', 'akd' ), $email ),
		array(
			'email'   => $email,
			'consent' => time(),
			'source'  => akd_core_form_return_url(),
		)
	);
	if ( ! $id ) {
		akd_core_form_fail( 'newsletter', $values, array( '_form' => __( 'Sorry, we could not save your sign-up. Please try again later.', 'akd' ) ) );
	}
	akd_core_rate_hit();

	akd_core_send_admin_mail(
		'newsletter',
		__( 'New subscriber', 'akd' ),
		array(
			__( 'Email', 'akd' ) => $email,
			__( 'Admin', 'akd' ) => admin_url( 'post.php?post=' . $id . '&action=edit' ),
		),
		$email
	);

	akd_core_form_redirect( 'newsletter', 'sent' );
}
add_action( 'admin_post_nopriv_akd_core_subscribe', 'akd_core_newsletter_handle' );
add_action( 'admin_post_akd_core_subscribe', 'akd_core_newsletter_handle' );
