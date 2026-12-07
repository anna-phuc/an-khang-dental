<?php
/**
 * Contact form: shortcode [akd_contact_form] + admin-post handler (on /contact/; the booking form has
 * its own page, see form-booking.php). Markup: templates/contact-form.php. Shared plumbing: forms.php.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Topic choices: Settings → An Khang Dental settings → Forms → "Contact form: topics".
 *
 * @return array<string,string> Key => label.
 */
function akd_core_contact_topics() {
	$topics = akd_core_parse_topics( akd_core_setting( 'contact_topics' ) );
	return $topics ? $topics : akd_core_parse_topics( akd_core_settings_defaults()['contact_topics'] );
}

/**
 * Field labels (form, error summary, email).
 *
 * @return array<string,string>
 */
function akd_core_contact_labels() {
	return array(
		'name'    => __( 'Name', 'akd' ),
		'email'   => __( 'Email', 'akd' ),
		'topic'   => __( 'Topic', 'akd' ),
		'message' => __( 'Message', 'akd' ),
		'consent' => __( 'Consent', 'akd' ),
	);
}

/**
 * Shortcode output.
 *
 * @param array|string $atts Shortcode attributes: title, intro.
 * @return string
 */
function akd_core_contact_shortcode( $atts ) {
	$atts  = shortcode_atts(
		array(
			'title' => akd_core_setting( 'contact_title' ),
			'intro' => akd_core_setting( 'contact_intro' ),
		),
		is_array( $atts ) ? $atts : array(),
		'akd_contact_form'
	);
	$state = akd_core_form_state( 'contact' );

	$view = array(
		'state'   => $state,
		'values'  => 'error' === $state['status'] ? $state['values'] : array(),
		'errors'  => $state['errors'],
		'labels'  => akd_core_contact_labels(),
		'topics'  => akd_core_contact_topics(),
		'title'   => (string) $atts['title'],
		'intro'   => (string) $atts['intro'],
		'success' => akd_core_setting( 'contact_success' ),
		'next'    => akd_core_setting( 'contact_next' ),
	);

	akd_core_form_enqueue_style();

	ob_start();
	akd_core_load_template( 'contact-form.php', $view );
	return (string) ob_get_clean();
}
add_shortcode( 'akd_contact_form', 'akd_core_contact_shortcode' );

/**
 * Handle a contact message (logged in or not).
 *
 * @return void
 */
function akd_core_contact_handle() {
	$topics    = akd_core_contact_topics();
	$raw_email = trim( akd_core_post( 'email' ) );
	$values    = array(
		'name'    => trim( akd_core_post( 'name' ) ),
		'email'   => $raw_email,
		'topic'   => akd_core_post( 'topic', 'sanitize_key' ),
		'message' => trim( akd_core_post( 'message', 'sanitize_textarea_field' ) ),
		'consent' => '1' === akd_core_post( 'consent' ) ? '1' : '',
	);

	akd_core_form_guard( 'contact' );
	akd_core_form_check_content( 'contact', array( 'name' ), array( 'message' ) );

	$errors = array();
	$len    = akd_core_strlen( $values['name'] );
	if ( 0 === $len ) {
		$errors['name'] = __( 'Please enter your name.', 'akd' );
	} elseif ( $len < 2 || $len > 80 ) {
		$errors['name'] = __( 'Your name should be between 2 and 80 characters.', 'akd' );
	}

	$email = sanitize_email( $raw_email );
	if ( '' === $raw_email ) {
		$errors['email'] = __( 'Please enter your email address.', 'akd' );
	} elseif ( ! is_email( $email ) || $email !== $raw_email || strlen( $email ) > 100 ) {
		$errors['email'] = __( 'Please enter a valid email address, for example name@example.com.', 'akd' );
	}

	if ( ! isset( $topics[ $values['topic'] ] ) ) {
		$values['topic'] = 'general';
	}

	$len = akd_core_strlen( $values['message'] );
	if ( 0 === $len ) {
		$errors['message'] = __( 'Please write a message.', 'akd' );
	} elseif ( $len < 20 ) {
		$errors['message'] = __( 'Your message is a little short – please use at least 20 characters.', 'akd' );
	} elseif ( $len > 2000 ) {
		$errors['message'] = __( 'Your message is too long – please keep it under 2,000 characters.', 'akd' );
	}

	if ( '1' !== $values['consent'] ) {
		$errors['consent'] = __( 'Please confirm that we may reply to your message.', 'akd' );
	}

	if ( $errors ) {
		akd_core_form_fail( 'contact', $values, $errors );
	}

	akd_core_form_check_rate( 'contact', $values );

	$topic = $topics[ $values['topic'] ];
	$id    = akd_core_create_inquiry(
		'contact',
		/* translators: %s: sender name. */
		sprintf( __( 'Contact message from %s', 'akd' ), $values['name'] ),
		array(
			'name'    => $values['name'],
			'email'   => $email,
			'topic'   => $topic,
			'message' => $values['message'],
			'consent' => time(),
			'source'  => akd_core_form_return_url(),
		)
	);
	if ( ! $id ) {
		akd_core_form_fail( 'contact', $values, array( '_form' => __( 'Sorry, your message could not be saved. Please try again later or call us.', 'akd' ) ) );
	}
	akd_core_rate_hit();

	akd_core_send_admin_mail(
		'contact',
		/* translators: %s: sender name. */
		sprintf( __( 'New contact message from %s', 'akd' ), $values['name'] ),
		array(
			__( 'Name', 'akd' )    => $values['name'],
			__( 'Email', 'akd' )   => $email,
			__( 'Topic', 'akd' )   => $topic,
			__( 'Message', 'akd' ) => "\n" . $values['message'] . "\n",
			__( 'Admin', 'akd' )   => admin_url( 'post.php?post=' . $id . '&action=edit' ),
		),
		$email
	);

	akd_core_form_redirect( 'contact', 'sent' );
}
add_action( 'admin_post_nopriv_akd_core_contact', 'akd_core_contact_handle' );
add_action( 'admin_post_akd_core_contact', 'akd_core_contact_handle' );
