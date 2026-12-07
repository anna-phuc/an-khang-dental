<?php
/**
 * Shared form plumbing for the booking, contact and newsletter forms (each form has its own file:
 * includes/form-booking.php + templates/booking-form.php, includes/form-contact.php +
 * templates/contact-form.php, includes/form-newsletter.php + templates/newsletter-form.php).
 *
 * Flow: the form posts to admin-post.php → akd_core_form_guard() checks, in this order, the nonce,
 * the honeypot, line breaks in one-line fields (header injection), the HMAC-signed time stamp
 * (forged / older than 2 h / sent in under 3 s) – nothing is stored for a request that fails any of
 * these (RV-202). The stamp field is printed empty (pages come from the page cache) and filled by
 * assets/js/form-stamp.js from an uncached endpoint (QC-LK-005) → akd_core_form_check_content()
 * drops messages with many links or odd characters → the handler validates → on errors the entered
 * values travel in a short-lived, read-once transient (size- and count-limited) → on success the
 * rate limit (hashed IP, transient) is checked, one private `akd_inquiry` is stored, the admin is
 * emailed with wp_mail() and the counter is bumped → Post/Redirect/Get back to the page with
 * `akd_status=sent|error` and the form's #anchor.
 * A request that looks like a bot (honeypot, forged stamp, too fast, header injection, spam content)
 * gets the same generic thank-you as a real one and is written to the internal block log
 * (akd_core_form_log_block(), Inquiries → Blocked submissions); nothing else is stored.
 * Every POST/GET value is type-checked before it is sanitized (akd_core_post(), akd_core_get(), RV-201).
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Per form: admin-post action, page anchor, DOM id prefix and form id.
 *
 * @param string $type     booking|contact|newsletter.
 * @param int    $instance Instance number on the page (1–9; only the newsletter appears twice).
 * @return array{action:string,anchor:string,prefix:string,id:string}
 */
function akd_core_form_config( $type, $instance = 1 ) {
	$forms  = array(
		'booking'    => array(
			'action' => 'akd_core_booking',
			'anchor' => 'akd-booking',
			'prefix' => 'akd-book',
			'id'     => 'akd-booking-form',
		),
		'contact'    => array(
			'action' => 'akd_core_contact',
			'anchor' => 'akd-contact',
			'prefix' => 'akd-contact',
			'id'     => 'akd-contact-form',
		),
		'newsletter' => array(
			'action' => 'akd_core_subscribe',
			'anchor' => 'akd-newsletter',
			'prefix' => 'akd-nl',
			'id'     => 'akd-newsletter-form',
		),
	);
	$config = isset( $forms[ $type ] ) ? $forms[ $type ] : $forms['contact'];

	$instance = (int) $instance;
	if ( $instance > 1 ) {
		foreach ( array( 'anchor', 'prefix', 'id' ) as $key ) {
			$config[ $key ] .= '-' . $instance;
		}
	}

	return $config;
}

/*
 * Keys and signatures.
 */

/**
 * Site secret for the HMAC signatures and the hashed rate-limit keys. Generated once and stored
 * in the option `akd_core_form_key` (not autoloaded, never printed).
 *
 * @return string
 */
function akd_core_form_key() {
	$key = get_option( 'akd_core_form_key' );
	if ( ! is_string( $key ) || strlen( $key ) < 32 ) {
		$key = wp_generate_password( 64, true, true );
		update_option( 'akd_core_form_key', $key, false );
	}

	return $key;
}

/**
 * Short HMAC-SHA256 signature.
 *
 * @param string $data Data to sign.
 * @return string 32 hex characters.
 */
function akd_core_hmac( $data ) {
	return substr( hash_hmac( 'sha256', $data, akd_core_form_key() ), 0, 32 );
}

/**
 * Lifetime of a time-trap stamp in seconds (2 hours, QC-LK-005).
 */
if ( ! defined( 'AKD_CORE_STAMP_TTL' ) ) {
	define( 'AKD_CORE_STAMP_TTL', 2 * HOUR_IN_SECONDS );
}

/**
 * Signed time stamp for the time trap: "<unix time>.<signature>".
 *
 * @return string
 */
function akd_core_form_timestamp() {
	$now = time();
	return $now . '.' . akd_core_hmac( 'akd_ts|' . $now );
}

/**
 * Signature of a booking reference shown on the thank-you message (RV-209).
 *
 * @param string $ref Reference such as AKD-2026114.
 * @return string
 */
function akd_core_form_ref_sig( $ref ) {
	return akd_core_hmac( 'akd_ref|' . $ref );
}

/*
 * Request helpers (type check first, then sanitize – RV-201).
 */

/**
 * One single-value POST field, unslashed and run through a sanitizer.
 *
 * Only a scalar is accepted: a missing field or an array (`name[]=x`) counts as empty, so it fails
 * validation like an empty field instead of reaching the sanitizer.
 *
 * @param string   $key      Field name.
 * @param callable $sanitize Sanitizer (receives a string).
 * @return string
 */
function akd_core_post( $key, $sanitize = 'sanitize_text_field' ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in akd_core_form_guard(); this only reads.
	if ( ! isset( $_POST[ $key ] ) || ! is_scalar( $_POST[ $key ] ) ) {
		return '';
	}

	// Longer than any field allows: cut before sanitizing so a huge value costs nothing (validation then rejects it).
	// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- see above; sanitized by $sanitize.
	return (string) call_user_func( $sanitize, akd_core_cut( wp_unslash( (string) $_POST[ $key ] ), 20000 ) );
}

/**
 * One single-value POST field as sent (unslashed, cut to 20,000 bytes), for the bot checks only:
 * line breaks in one-line fields, links and odd characters are looked for before sanitizing removes
 * them. The value is never stored, printed or emailed.
 *
 * @param string $key Field name.
 * @return string '' when missing or not a scalar.
 */
function akd_core_post_raw( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in akd_core_form_guard(); this only reads.
	if ( ! isset( $_POST[ $key ] ) || ! is_scalar( $_POST[ $key ] ) ) {
		return '';
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- pattern checks only (see above), never output or stored.
	return substr( wp_unslash( (string) $_POST[ $key ] ), 0, 20000 );
}

/**
 * Whether a POST field was sent with any content (a non-empty string, or any non-scalar value).
 * Used for the honeypot: a bot that fills it, even as `akd_website[]=x`, is caught.
 *
 * @param string $key Field name.
 * @return bool
 */
function akd_core_post_filled( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- presence check only, nonce checked first.
	if ( ! isset( $_POST[ $key ] ) ) {
		return false;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only compared with ''.
	return ! is_scalar( $_POST[ $key ] ) || '' !== trim( wp_unslash( (string) $_POST[ $key ] ) );
}

/**
 * One GET query arg as a sanitized string ('' when missing or not a string, e.g. `akd_ref[]=x`).
 *
 * @param string $key Query arg.
 * @return string
 */
function akd_core_get( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only args.
	if ( ! isset( $_GET[ $key ] ) || ! is_string( $_GET[ $key ] ) ) {
		return '';
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- see above.
	return sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
}

/**
 * Length of a string in characters.
 *
 * @param string $text Text.
 * @return int
 */
function akd_core_strlen( $text ) {
	return function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
}

/**
 * Cut a string to a number of characters.
 *
 * @param string $text  Text.
 * @param int    $limit Characters.
 * @return string
 */
function akd_core_cut( $text, $limit ) {
	return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $limit ) : substr( $text, 0, $limit );
}

/**
 * Instance number sent with the form (1–9).
 *
 * @return int
 */
function akd_core_form_posted_instance() {
	$inst = akd_core_post( 'akd_inst' );
	return preg_match( '/^[1-9]$/', $inst ) ? (int) $inst : 1;
}

/*
 * Rendering helpers.
 */

/**
 * Query args the forms add to the return URL (stripped before the next redirect).
 *
 * @return string[]
 */
function akd_core_form_query_keys() {
	return array( 'akd_status', 'akd_form', 'akd_inst', 'akd_token', 'akd_ref', 'akd_sig', 'akd_err' );
}

/**
 * URL of the page being rendered, without our status query args.
 *
 * @return string
 */
function akd_core_form_current_url() {
	global $wp;

	$path = ( $wp instanceof WP && '' !== $wp->request ) ? user_trailingslashit( $wp->request ) : '/';
	$url  = home_url( $path );

	// Keep a preselected service (?service=…) on the way back.
	$service = function_exists( 'akd_core_sanitize_service_key' ) ? akd_core_sanitize_service_key( akd_core_get( 'service' ) ) : '';
	if ( '' !== $service ) {
		$url = add_query_arg( 'service', $service, $url );
	}

	return remove_query_arg( akd_core_form_query_keys(), $url );
}

/**
 * Include a template from akd-core/templates with $view in scope.
 *
 * @param string $file Template file name.
 * @param array  $view Variables for the template.
 * @return void
 */
function akd_core_load_template( $file, $view ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $view is read by the included template.
	$path = AKD_CORE_DIR . 'templates/' . basename( $file );
	if ( is_readable( $path ) ) {
		include $path;
	}
}

/**
 * Small inline icon (decorative, stroke = currentColor).
 *
 * @param string $name alert|check|tag|calendar-check|info.
 * @return string SVG markup (static, safe).
 */
function akd_core_icon( $name ) {
	$paths = array(
		'alert'          => '<circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5h.01"/>',
		'check'          => '<path d="M20 6 9 17l-5-5"/>',
		'tag'            => '<path d="M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.7 8.7a2.4 2.4 0 0 0 3.4 0l6.6-6.6a2.4 2.4 0 0 0 0-3.4z"/><circle cx="7.5" cy="7.5" r=".5"/>',
		'calendar-check' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="m9 16 2 2 4-4"/>',
		'info'           => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
		'mail'           => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-9 5.7a2 2 0 0 1-2 0L2 7"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}

	return '<svg class="akd-icon" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Allowed tags for akd_core_icon() output in wp_kses().
 *
 * @return array
 */
function akd_core_icon_kses() {
	return array(
		'svg'    => array(
			'class'       => true,
			'viewbox'     => true,
			'width'       => true,
			'height'      => true,
			'aria-hidden' => true,
			'focusable'   => true,
		),
		'path'   => array( 'd' => true ),
		'circle' => array(
			'cx' => true,
			'cy' => true,
			'r'  => true,
		),
		'rect'   => array(
			'x'      => true,
			'y'      => true,
			'width'  => true,
			'height' => true,
			'rx'     => true,
		),
	);
}

/**
 * Print the hidden fields every form needs: action, nonce, return URL, instance, time stamp and honeypot.
 *
 * @param string $type     Form type.
 * @param int    $instance Instance number.
 * @return void
 */
function akd_core_form_hidden_fields( $type, $instance = 1 ) {
	$config = akd_core_form_config( $type, $instance );

	printf( '<input type="hidden" name="action" value="%s">', esc_attr( $config['action'] ) );
	wp_nonce_field( 'akd_core_form_' . $type, '_akd_nonce', false );
	printf( '<input type="hidden" name="akd_return" value="%s">', esc_url( akd_core_form_current_url() ) );
	printf( '<input type="hidden" name="akd_inst" value="%d">', (int) $instance );
	// Empty on purpose: a value printed here would be frozen in the page cache (QC-LK-005). form-stamp.js
	// fills it from akd_core_ajax_stamp() once the page has loaded.
	echo '<input type="hidden" name="akd_ts" value="">';

	// Honeypot: off-screen (forms.css .akd-hp), hidden from screen readers (aria-hidden), out of the tab order
	// (tabindex -1, and `inert` where supported), no autofill; bots tend to fill it. Still submitted with the form.
	printf(
		'<div class="akd-hp" aria-hidden="true" inert><label for="%1$s-website">%2$s</label><input type="text" id="%1$s-website" name="akd_website" value="" tabindex="-1" autocomplete="off"></div>',
		esc_attr( $config['prefix'] ),
		esc_html__( 'Leave this field empty', 'akd' )
	);

	// Static copy (no PHP): remember the form so the footer prints its demo templates (includes/static-demo.php).
	if ( function_exists( 'wpp_is_static_export' ) && wpp_is_static_export() ) {
		akd_core_static_demo_mark( $type, $instance );
	}
}

/**
 * State of a form for the current request (after the redirect back from the handler).
 *
 * @param string $type     Form type.
 * @param int    $instance Instance number.
 * @return array{status:string,values:array,errors:array,ref:string}
 */
function akd_core_form_state( $type, $instance = 1 ) {
	$state = array(
		'status' => '',
		'values' => array(),
		'errors' => array(),
		'ref'    => '',
	);

	if ( sanitize_key( akd_core_get( 'akd_form' ) ) !== $type ) {
		return $state;
	}
	$inst      = akd_core_get( 'akd_inst' );
	$requested = preg_match( '/^[1-9]$/', $inst ) ? (int) $inst : 1;
	if ( $requested !== (int) $instance ) {
		return $state;
	}
	$status = sanitize_key( akd_core_get( 'akd_status' ) );
	if ( ! in_array( $status, array( 'sent', 'error' ), true ) ) {
		return $state;
	}
	$state['status'] = $status;

	if ( 'sent' === $status ) {
		// Only a reference signed by the handler is shown; a hand-made URL gets the generic thank-you.
		$ref = akd_core_get( 'akd_ref' );
		if ( preg_match( '/^AKD-\d{5,}$/', $ref ) && hash_equals( akd_core_form_ref_sig( $ref ), akd_core_get( 'akd_sig' ) ) ) {
			$state['ref'] = $ref;
		}
		return $state;
	}

	$messages = akd_core_form_error_codes();
	$code     = sanitize_key( akd_core_get( 'akd_err' ) );
	if ( isset( $messages[ $code ] ) ) {
		$state['errors'] = array( '_form' => $messages[ $code ] );
	}

	$token = preg_replace( '/[^A-Za-z0-9]/', '', akd_core_get( 'akd_token' ) );
	$saved = '' !== $token ? akd_core_form_take_state( $token ) : false;
	if ( is_array( $saved ) && isset( $saved['type'] ) && $saved['type'] === $type ) {
		$state['values'] = isset( $saved['values'] ) && is_array( $saved['values'] ) ? $saved['values'] : array();
		$state['errors'] = isset( $saved['errors'] ) && is_array( $saved['errors'] ) ? $saved['errors'] : array();
	}

	return $state;
}

/**
 * Read the saved state of a failed submission once: the transient is deleted on the first read
 * (cached for the rest of the request in case the form is rendered twice).
 *
 * @param string $token Token from the URL (letters and digits only).
 * @return array|false
 */
function akd_core_form_take_state( $token ) {
	static $cache = array();

	if ( ! array_key_exists( $token, $cache ) ) {
		$cache[ $token ] = get_transient( 'akd_fs_' . $token );
		if ( false !== $cache[ $token ] ) {
			delete_transient( 'akd_fs_' . $token );
		}
	}

	return $cache[ $token ];
}

/**
 * Whole-form messages that travel as a short code in the URL (nothing is stored for them).
 *
 * @return array<string,string>
 */
function akd_core_form_error_codes() {
	return array(
		'expired' => __( 'Your session has expired. Please reload the page and send the form again.', 'akd' ),
		'limit'   => __( 'Too many attempts from your connection. Please wait ten minutes and try again, or call us.', 'akd' ),
		'busy'    => __( 'The form is very busy right now. Please try again in a few minutes, or call us.', 'akd' ),
	);
}

/**
 * The live region above a form: success text, or an error message with links to the fields.
 *
 * @param string $type     Form type.
 * @param int    $instance Instance number.
 * @param array  $state    From akd_core_form_state().
 * @param string $success  Success headline (plain text).
 * @param string $next     Optional second success line (plain text).
 * @param array  $labels   Field name => label, for the error summary links.
 * @return void
 */
function akd_core_form_status( $type, $instance, $state, $success, $next = '', $labels = array() ) {
	$config = akd_core_form_config( $type, $instance );
	$class  = 'akd-status';
	$inner  = '';

	if ( 'sent' === $state['status'] ) {
		$class .= ' akd-status--ok';
		// The reference (AKD-<digits>) is wrapped so it never breaks at its hyphen on narrow screens.
		$headline = preg_replace( '/\bAKD-\d+\b/', '<span class="akd-ref">$0</span>', esc_html( $success ) );
		$inner    = akd_core_icon( 'check' ) . '<span><b>' . $headline . '</b>' . ( $next ? ' ' . esc_html( $next ) : '' ) . '</span>';
	} elseif ( 'error' === $state['status'] ) {
		$class     .= ' akd-status--err';
		$field_errs = array_diff_key( $state['errors'], array( '_form' => true ) );
		if ( isset( $state['errors']['_form'] ) ) {
			$headline = (string) $state['errors']['_form'];
		} elseif ( count( $field_errs ) > 0 ) {
			/* translators: %d: number of fields with an error. */
			$headline = sprintf( _n( 'Please fix %d field:', 'Please fix %d fields:', count( $field_errs ), 'akd' ), count( $field_errs ) );
		} else {
			$headline = __( 'Please check the form and try again.', 'akd' );
		}

		$list = '';
		foreach ( $field_errs as $field => $message ) {
			$label = isset( $labels[ $field ] ) ? $labels[ $field ] : '';
			$list .= sprintf(
				'<li><a href="#%1$s">%2$s</a></li>',
				esc_attr( $config['prefix'] . '-' . str_replace( '_', '-', (string) $field ) ),
				esc_html( ( '' !== $label ? $label . ': ' : '' ) . (string) $message )
			);
		}
		$inner = akd_core_icon( 'alert' ) . '<span><b>' . esc_html( $headline ) . '</b>' . ( $list ? '<ul>' . $list . '</ul>' : '' ) . '</span>';
	}

	// $inner is built from esc_html()/esc_attr() and the static icon markup above.
	printf(
		'<div id="%1$s-status" class="%2$s" role="status" aria-live="polite" tabindex="-1">%3$s</div>',
		esc_attr( $config['prefix'] ),
		esc_attr( $class ),
		wp_kses(
			$inner,
			array_merge(
				akd_core_icon_kses(),
				array(
					'span' => array( 'class' => true ),
					'b'    => array(),
					'ul'   => array(),
					'li'   => array(),
					'a'    => array( 'href' => true ),
				)
			)
		)
	);
}

/**
 * Print one labelled field with its hint and error (aria-describedby, aria-invalid).
 *
 * @param array $args {
 *     Field settings.
 *
 *     @type string $form         Form type (for the id prefix).
 *     @type int    $instance     Instance number.
 *     @type string $name         Field name.
 *     @type string $label        Visible label (for checkboxes: limited HTML, only <a href>).
 *     @type string $type         text|email|tel|date|select|textarea|checkbox.
 *     @type bool   $required     Required (adds "required" and a visible "(required)").
 *     @type mixed  $value        Current value.
 *     @type string $error        Error message.
 *     @type string $hint         Hint under the label.
 *     @type array  $attrs        Extra attributes (min, max, maxlength, autocomplete, inputmode…).
 *     @type array  $options      Select options value => label.
 *     @type array  $option_attrs Select options value => extra attributes (e.g. data-price).
 *     @type string $class        Extra wrapper class.
 * }
 * @return void
 */
function akd_core_form_field( $args ) {
	$args   = wp_parse_args(
		$args,
		array(
			'form'         => '',
			'instance'     => 1,
			'name'         => '',
			'label'        => '',
			'type'         => 'text',
			'required'     => false,
			'value'        => '',
			'error'        => '',
			'hint'         => '',
			'attrs'        => array(),
			'options'      => array(),
			'option_attrs' => array(),
			'class'        => '',
		)
	);
	$config = akd_core_form_config( $args['form'], $args['instance'] );
	$id     = $config['prefix'] . '-' . str_replace( '_', '-', $args['name'] );
	$value  = is_scalar( $args['value'] ) ? (string) $args['value'] : '';

	// Themed select / date picker on desktop (progressive enhancement, see akd_core_register_form_controls()).
	if ( in_array( $args['type'], array( 'select', 'date' ), true ) ) {
		akd_core_form_controls_enqueue();
	}

	$described = array();
	if ( $args['error'] ) {
		$described[] = $id . '-err';
	}
	if ( $args['hint'] ) {
		$described[] = $id . '-hint';
	}

	$attrs = (array) $args['attrs'];
	if ( $args['required'] ) {
		$attrs['required'] = true;
	}
	if ( $args['error'] ) {
		$attrs['aria-invalid'] = 'true';
	}
	if ( $described ) {
		$attrs['aria-describedby'] = implode( ' ', $described );
	}
	$attr_html = akd_core_attr_html( $attrs );

	$req = '<span class="akd-req">' . ( $args['required'] ? esc_html__( '(required)', 'akd' ) : esc_html__( '(optional)', 'akd' ) ) . '</span>';

	$wrap = 'akd-field';
	if ( 'checkbox' === $args['type'] ) {
		$wrap .= ' akd-field--check';
	}
	if ( $args['error'] ) {
		$wrap .= ' akd-field--invalid';
	}
	if ( $args['class'] ) {
		$wrap .= ' ' . $args['class'];
	}
	echo '<div class="' . esc_attr( $wrap ) . '">';

	if ( 'checkbox' === $args['type'] ) {
		printf(
			'<div class="akd-check"><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s%4$s><label for="%1$s">%5$s %6$s</label></div>',
			esc_attr( $id ),
			esc_attr( $args['name'] ),
			checked( '' !== $value, true, false ),
			$attr_html, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr() in akd_core_attr_html().
			wp_kses( $args['label'], array( 'a' => array( 'href' => true ) ) ),
			$req // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup with esc_html__().
		);
	} else {
		printf( '<label for="%1$s">%2$s %3$s</label>', esc_attr( $id ), esc_html( $args['label'] ), $req ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $req is static markup.

		if ( 'textarea' === $args['type'] ) {
			printf( '<textarea class="akd-input" id="%1$s" name="%2$s"%3$s>%4$s</textarea>', esc_attr( $id ), esc_attr( $args['name'] ), $attr_html, esc_textarea( $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attr_html escaped in akd_core_attr_html().
		} elseif ( 'select' === $args['type'] ) {
			printf( '<select class="akd-input" id="%1$s" name="%2$s"%3$s>', esc_attr( $id ), esc_attr( $args['name'] ), $attr_html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attr_html escaped in akd_core_attr_html().
			foreach ( (array) $args['options'] as $opt_value => $opt_label ) {
				$extra = isset( $args['option_attrs'][ $opt_value ] ) ? akd_core_attr_html( (array) $args['option_attrs'][ $opt_value ] ) : '';
				printf(
					'<option value="%1$s"%2$s%3$s>%4$s</option>',
					esc_attr( (string) $opt_value ),
					selected( $value, (string) $opt_value, false ),
					$extra, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in akd_core_attr_html().
					esc_html( $opt_label )
				);
			}
			echo '</select>';
		} else {
			printf(
				'<input class="akd-input" type="%1$s" id="%2$s" name="%3$s" value="%4$s"%5$s>',
				esc_attr( $args['type'] ),
				esc_attr( $id ),
				esc_attr( $args['name'] ),
				esc_attr( $value ),
				$attr_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in akd_core_attr_html().
			);
		}
	}

	if ( $args['error'] ) {
		echo akd_core_form_error_html( $id . '-err', $args['error'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in akd_core_form_error_html().
	}
	if ( $args['hint'] && 'checkbox' !== $args['type'] ) {
		printf( '<p class="akd-hint" id="%1$s">%2$s</p>', esc_attr( $id . '-hint' ), esc_html( $args['hint'] ) );
	}
	echo '</div>';
}

/**
 * One field error line (also the template of the static copy's demo forms, see includes/static-demo.php).
 *
 * @param string $id      Element id ("<field id>-err").
 * @param string $message Error message (plain text).
 * @return string HTML.
 */
function akd_core_form_error_html( $id, $message ) {
	return sprintf(
		'<p class="akd-field-error" id="%1$s">%2$s<span>%3$s</span></p>',
		esc_attr( $id ),
		wp_kses( akd_core_icon( 'alert' ), akd_core_icon_kses() ),
		esc_html( $message )
	);
}

/**
 * Attribute string from an array (true = boolean attribute), every name and value escaped.
 *
 * @param array $attrs Attributes.
 * @return string Leading space included.
 */
function akd_core_attr_html( $attrs ) {
	$html = '';
	foreach ( $attrs as $key => $val ) {
		if ( false === $val || null === $val ) {
			continue;
		}
		$html .= true === $val ? ' ' . esc_attr( $key ) : sprintf( ' %s="%s"', esc_attr( $key ), esc_attr( (string) $val ) );
	}
	return $html;
}

/**
 * Consent checkbox label with a link to the privacy policy (when one is set).
 *
 * @param string $text Sentence.
 * @return string Limited HTML (only <a href>).
 */
function akd_core_consent_label( $text ) {
	$privacy = get_privacy_policy_url();
	if ( ! $privacy ) {
		return esc_html( $text );
	}

	/* translators: %s: link to the privacy policy. */
	return esc_html( $text ) . ' ' . sprintf( esc_html__( 'See our %s.', 'akd' ), '<a href="' . esc_url( $privacy ) . '">' . esc_html__( 'Privacy Policy', 'akd' ) . '</a>' );
}

/*
 * Submission helpers.
 */

/**
 * Safe page to come back to (same site only).
 *
 * @return string
 */
function akd_core_form_return_url() {
	$url = esc_url_raw( akd_core_post( 'akd_return', 'trim' ) );
	$url = '' !== $url ? wp_validate_redirect( $url, home_url( '/' ) ) : '';
	$url = '' !== $url ? $url : home_url( '/' );

	return remove_query_arg( akd_core_form_query_keys(), $url );
}

/**
 * Redirect (303, Post/Redirect/Get) back to the form and stop.
 *
 * @param string $type   Form type.
 * @param string $status sent|error.
 * @param array  $extra  Extra query args.
 * @return never
 */
function akd_core_form_redirect( $type, $status, $extra = array() ) {
	$instance = akd_core_form_posted_instance();
	$config   = akd_core_form_config( $type, $instance );
	$args     = array(
		'akd_status' => $status,
		'akd_form'   => $type,
	);
	if ( $instance > 1 ) {
		$args['akd_inst'] = $instance;
	}
	$url = add_query_arg( array_merge( $args, $extra ), akd_core_form_return_url() );

	wp_safe_redirect( $url . '#' . $config['anchor'], 303 );
	exit;
}

/**
 * Most characters kept per field when a failed submission is saved for redisplay (= maxlength);
 * unknown keys are not kept.
 *
 * @return array<string,int>
 */
function akd_core_form_value_limits() {
	return array(
		'name'           => 80,
		'email'          => 100,
		'phone'          => 25,
		'service'        => 40,
		'preferred_date' => 10,
		'notes'          => 1000,
		'topic'          => 20,
		'message'        => 2000,
		'consent'        => 1,
	);
}

/**
 * Values that may be saved for redisplay: known fields only, each cut to its limit.
 *
 * @param array $values Entered (sanitized) values.
 * @return array<string,string>
 */
function akd_core_form_trim_values( $values ) {
	$limits = akd_core_form_value_limits();
	$kept   = array();

	foreach ( (array) $values as $key => $value ) {
		if ( isset( $limits[ $key ] ) && is_scalar( $value ) ) {
			$kept[ $key ] = akd_core_cut( (string) $value, $limits[ $key ] );
		}
	}

	return $kept;
}

/**
 * Whether the request passed the nonce, the honeypot and the signed time trap
 * (set by akd_core_form_guard(); nothing is ever saved for a request that did not).
 *
 * @param bool|null $passed Set the flag (internal use by the guard).
 * @return bool
 */
function akd_core_form_trusted( $passed = null ) {
	static $trusted = false;

	if ( null !== $passed ) {
		$trusted = (bool) $passed;
	}

	return $trusted;
}

/**
 * Whether the request came without a time stamp (JavaScript off or blocked); set by akd_core_form_guard().
 * Such an inquiry is still stored, with the meta flag `akd_no_js` = 1 for the clinic to see.
 *
 * @param bool|null $flag Set the flag (internal use by the guard).
 * @return bool
 */
function akd_core_form_no_js( $flag = null ) {
	static $no_js = false;

	if ( null !== $flag ) {
		$no_js = (bool) $flag;
	}

	return $no_js;
}

/**
 * Redirect with status=error and a whole-form message code; nothing is stored.
 *
 * @param string $type Form type.
 * @param string $code Key of akd_core_form_error_codes().
 * @return never
 */
function akd_core_form_fail_code( $type, $code ) {
	akd_core_form_redirect( $type, 'error', array( 'akd_err' => $code ) );
}

/**
 * A submission that passed the guard but has errors: keep the entered values and the errors for
 * 10 minutes (read once), then redirect with status=error.
 *
 * Limits so the options table cannot be filled from outside:
 * - only after akd_core_form_guard() passed (nonce, honeypot, signed time trap);
 * - every value cut to its field limit, the whole payload at most 8 KB;
 * - at most 20 saved states per hashed visitor key per 10 minutes (filter `akd_core_form_fail_limit`)
 *   and 500 for the whole site (filter `akd_core_form_state_site_limit`); above either only a message
 *   code is sent and nothing is stored.
 *
 * @param string $type   Form type.
 * @param array  $values Entered (sanitized) values.
 * @param array  $errors Field => message ('_form' for a message about the whole form).
 * @return never
 */
function akd_core_form_fail( $type, $values, $errors ) {
	if ( ! akd_core_form_trusted() ) {
		akd_core_form_fail_code( $type, 'expired' );
	}

	$blocked = akd_core_form_state_blocked();
	if ( '' !== $blocked ) {
		akd_core_form_fail_code( $type, $blocked );
	}

	$clean = array();
	foreach ( (array) $errors as $field => $message ) {
		$clean[ '_form' === $field ? '_form' : sanitize_key( $field ) ] = akd_core_cut( (string) $message, 300 );
	}

	$payload = array(
		'type'   => $type,
		'values' => akd_core_form_trim_values( $values ),
		'errors' => $clean,
	);

	// At most 8 KB per saved state: drop the long free-text fields first, then every value.
	foreach ( array( 'notes', 'message', '*' ) as $drop ) {
		if ( strlen( maybe_serialize( $payload ) ) <= 8 * KB_IN_BYTES ) {
			break;
		}
		if ( '*' === $drop ) {
			$payload['values'] = array();
		} else {
			unset( $payload['values'][ $drop ] );
		}
	}

	$token = wp_generate_password( 20, false, false );
	set_transient( 'akd_fs_' . $token, $payload, 10 * MINUTE_IN_SECONDS );

	akd_core_form_redirect( $type, 'error', array( 'akd_token' => $token ) );
}

/**
 * Visitor IP used for the limits. Only REMOTE_ADDR by default (X-Forwarded-For can be forged).
 * Behind a trusted reverse proxy/CDN, return the real client IP through `akd_core_form_client_ip`.
 *
 * @return string Valid IP or ''.
 */
function akd_core_client_ip() {
	$remote = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ip     = apply_filters( 'akd_core_form_client_ip', $remote );

	return is_string( $ip ) && filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

/**
 * The part of the IP the limits count: a whole IPv4 address, or the /64 network of an IPv6 address
 * (IPv4-mapped IPv6 addresses count as IPv4).
 *
 * @param string $ip Valid IP address or ''.
 * @return string
 */
function akd_core_client_network( $ip ) {
	if ( '' === $ip || ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
		return $ip;
	}

	$packed = inet_pton( $ip );
	if ( false === $packed || 16 !== strlen( $packed ) ) {
		return $ip;
	}
	if ( str_repeat( "\0", 10 ) . "\xff\xff" === substr( $packed, 0, 12 ) ) {
		return (string) inet_ntop( substr( $packed, 12 ) );
	}

	return inet_ntop( substr( $packed, 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
}

/**
 * Transient name of a limit bucket. Per-visitor buckets use an HMAC of the visitor network
 * (the raw IP is never stored); the site bucket is one shared counter.
 *
 * @param string $bucket 'sent' (accepted submissions), 'fail' (saved error states) or 'site'.
 * @return string
 */
function akd_core_rate_key( $bucket = 'sent' ) {
	if ( 'site' === $bucket ) {
		return 'akd_core_states_site';
	}

	$prefix = 'fail' === $bucket ? 'akd_fl_' : 'akd_rl_';

	return $prefix . akd_core_hmac( 'akd_ip|' . akd_core_client_network( akd_core_client_ip() ) );
}

/**
 * Whether one more error state may be saved, counting it when yes.
 *
 * @return string '' when allowed, otherwise the message code ('limit' or 'busy').
 */
function akd_core_form_state_blocked() {
	if ( akd_core_rate_limited( 'fail', (int) apply_filters( 'akd_core_form_fail_limit', 20 ) ) ) {
		return 'limit';
	}
	if ( akd_core_rate_limited( 'site', (int) apply_filters( 'akd_core_form_state_site_limit', 500 ) ) ) {
		return 'busy';
	}

	akd_core_rate_hit( 'fail' );
	akd_core_rate_hit( 'site' );

	return '';
}

/**
 * Accepted submissions allowed per visitor per 10 minutes (option `akd_core_rate_limit`,
 * default 5, filter `akd_core_form_rate_limit`).
 *
 * @return int
 */
function akd_core_rate_limit() {
	$option = (int) get_option( 'akd_core_rate_limit', 5 );
	return max( 1, (int) apply_filters( 'akd_core_form_rate_limit', $option > 0 ? $option : 5 ) );
}

/**
 * Whether this visitor reached the limit of a bucket in the 10-minute window.
 *
 * @param string   $bucket 'sent', 'fail' or 'site'.
 * @param int|null $max    Limit (null = accepted-submission limit).
 * @return bool
 */
function akd_core_rate_limited( $bucket = 'sent', $max = null ) {
	$max  = null === $max ? akd_core_rate_limit() : (int) $max;
	$data = get_transient( akd_core_rate_key( $bucket ) );

	return is_array( $data ) && isset( $data['count'] ) && (int) $data['count'] >= $max;
}

/**
 * Count one submission in a bucket.
 *
 * @param string $bucket 'sent', 'fail' or 'site'.
 * @return void
 */
function akd_core_rate_hit( $bucket = 'sent' ) {
	$key    = akd_core_rate_key( $bucket );
	$window = 10 * MINUTE_IN_SECONDS;
	$data   = get_transient( $key );
	$now    = time();

	if ( ! is_array( $data ) || ! isset( $data['count'], $data['start'] ) || $now - (int) $data['start'] >= $window ) {
		$data = array(
			'count' => 0,
			'start' => $now,
		);
	}
	++$data['count'];

	set_transient( $key, $data, max( 1, $window - ( $now - (int) $data['start'] ) ) );
}

/*
 * Bot defence: block log, silent block, content checks.
 */

/**
 * Most entries kept in the block log (newest first).
 */
if ( ! defined( 'AKD_CORE_BLOCK_LOG_SIZE' ) ) {
	define( 'AKD_CORE_BLOCK_LOG_SIZE', 100 );
}

/**
 * Reasons a submission can be blocked, with an admin label.
 *
 * @return array<string,string>
 */
function akd_core_form_block_reasons() {
	return array(
		'honeypot'   => __( 'Hidden field filled (honeypot)', 'akd' ),
		'stamp'      => __( 'Forged time stamp', 'akd' ),
		'too-fast'   => __( 'Sent too fast after the page loaded', 'akd' ),
		'header'     => __( 'Line break in a one-line field (email header injection)', 'akd' ),
		'links'      => __( 'Too many links', 'akd' ),
		'characters' => __( 'Unusual characters', 'akd' ),
		'nonce'      => __( 'Invalid security token (shown: session expired)', 'akd' ),
		'expired'    => __( 'Time stamp older than 2 hours (shown: session expired)', 'akd' ),
		'rate'       => __( 'Too many submissions from one connection (shown: try again later)', 'akd' ),
	);
}

/**
 * Internal block log: option `akd_core_form_blocked` (not autoloaded, at most AKD_CORE_BLOCK_LOG_SIZE
 * entries, oldest dropped). Each entry: time, form, reason and a 10-character hash of the visitor
 * network – never the IP or anything the visitor typed. Shown in Inquiries → Blocked submissions.
 *
 * @param string $type   Form type.
 * @param string $reason Key of akd_core_form_block_reasons().
 * @return void
 */
function akd_core_form_log_block( $type, $reason ) {
	$log = get_option( 'akd_core_form_blocked', array() );
	$log = is_array( $log ) ? $log : array();

	array_unshift(
		$log,
		array(
			'time'   => time(),
			'form'   => sanitize_key( $type ),
			'reason' => sanitize_key( $reason ),
			'net'    => substr( akd_core_hmac( 'akd_ip|' . akd_core_client_network( akd_core_client_ip() ) ), 0, 10 ),
		)
	);
	update_option( 'akd_core_form_blocked', array_slice( $log, 0, AKD_CORE_BLOCK_LOG_SIZE ), false );

	/**
	 * Fires after a form submission was blocked (for a site's own monitoring).
	 *
	 * @param string $type   Form type.
	 * @param string $reason Reason key.
	 */
	do_action( 'akd_core_form_blocked', $type, $reason );
}

/**
 * Silent block: log the reason, then answer exactly like an accepted submission without a reference
 * (Post/Redirect/Get to `akd_status=sent`), so a bot learns nothing. Nothing is stored or emailed.
 *
 * @param string $type   Form type.
 * @param string $reason Key of akd_core_form_block_reasons().
 * @return never
 */
function akd_core_form_block( $type, $reason ) {
	akd_core_form_log_block( $type, $reason );
	akd_core_form_redirect( $type, 'sent' );
}

/**
 * One-line fields of each form: a line break in any of them can only come from a crafted request
 * (browsers remove line breaks from single-line inputs) and is the classic email header injection.
 *
 * @param string $type Form type.
 * @return string[]
 */
function akd_core_form_line_fields( $type ) {
	$fields = array(
		'booking'    => array( 'name', 'email', 'phone', 'preferred_date', 'service' ),
		'contact'    => array( 'name', 'email', 'topic' ),
		'newsletter' => array( 'email' ),
	);
	return isset( $fields[ $type ] ) ? $fields[ $type ] : array( 'name', 'email' );
}

/**
 * Number of links in a text: http(s)/ftp URLs, "www." addresses, HTML links and BBCode links.
 *
 * @param string $text Raw text.
 * @return int
 */
function akd_core_count_links( $text ) {
	$count = preg_match_all( '~(?:\b(?:https?|ftp)://|\bwww\.[a-z0-9-]|<a[\s>]|\[url\b|\[link\b)~i', (string) $text );
	return false === $count ? 0 : (int) $count;
}

/**
 * Whether a text holds characters a person does not type into a clinic form: invalid UTF-8, control
 * characters (other than line breaks and tabs), invisible format characters (except the soft hyphen
 * and the emoji joiner), private-use code points, stacks of 4+ combining marks ("Zalgo" text), or –
 * for texts of 20+ visible characters – fewer than 20 % letters (symbol/number noise). Accented and
 * non-Latin letters (Vietnamese, Spanish, Chinese…) are fine.
 *
 * @param string $text Raw text.
 * @return bool
 */
function akd_core_has_odd_characters( $text ) {
	$text = (string) $text;
	if ( '' === $text ) {
		return false;
	}
	if ( '' === wp_check_invalid_utf8( $text ) ) {
		return true;
	}
	// Unassigned code points are not tested: new emoji would count as unassigned in an older PCRE.
	if ( preg_match( '/[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}]|[^\P{Cf}\x{00AD}\x{200D}]|\p{Co}|\p{Mn}{4,}/u', $text ) ) {
		return true;
	}

	$visible = preg_replace( '/\s+/u', '', $text );
	$total   = is_string( $visible ) ? akd_core_strlen( $visible ) : 0;
	if ( $total >= 20 ) {
		$letters = preg_match_all( '/\p{L}/u', $visible );
		if ( false !== $letters && $letters / $total < 0.2 ) {
			return true;
		}
	}

	return false;
}

/**
 * Content checks, after the guard and before validation; a spam-looking request is blocked silently.
 *
 * - any link in a one-line field (a name with a URL);
 * - more than 2 links in a free-text field (notes, message) – none at all when the request came
 *   without the time stamp (JavaScript off), because the time trap could not run for it;
 * - odd characters (akd_core_has_odd_characters()) in any text field.
 *
 * @param string   $type  Form type.
 * @param string[] $lines One-line text fields to look at (name).
 * @param string[] $texts Free-text fields to look at (notes, message).
 * @return void
 */
function akd_core_form_check_content( $type, $lines = array(), $texts = array() ) {
	$max_links = akd_core_form_no_js() ? 0 : (int) apply_filters( 'akd_core_form_max_links', 2, $type );

	foreach ( (array) $lines as $key ) {
		$raw = akd_core_post_raw( $key );
		if ( akd_core_count_links( $raw ) > 0 ) {
			akd_core_form_block( $type, 'links' );
		}
		if ( akd_core_has_odd_characters( $raw ) ) {
			akd_core_form_block( $type, 'characters' );
		}
	}
	foreach ( (array) $texts as $key ) {
		$raw = akd_core_post_raw( $key );
		if ( akd_core_count_links( $raw ) > $max_links ) {
			akd_core_form_block( $type, 'links' );
		}
		if ( akd_core_has_odd_characters( $raw ) ) {
			akd_core_form_block( $type, 'characters' );
		}
	}
}

/**
 * Minimum seconds between the time stamp (page load) and the submit (filter `akd_core_form_min_seconds`).
 *
 * @param string $type Form type.
 * @return int
 */
function akd_core_form_min_seconds( $type ) {
	return max( 1, (int) apply_filters( 'akd_core_form_min_seconds', 3, $type ) );
}

/**
 * Checks shared by every handler, in this order; stops with a redirect when one fails.
 * Nothing (no transient, no counter, no inquiry) is written before all of them have passed
 * (RV-202); only the block log notes the reason.
 *
 * 1. nonce missing/invalid → "session expired" message (a real person on an old copy of the page);
 * 2. honeypot filled → silent block (generic thank-you);
 * 3. a line break in a one-line field (email header injection) → silent block;
 * 4. no time stamp (JavaScript off or blocked) → accepted, the inquiry is flagged `akd_no_js`
 *    (honeypot, content checks with no links allowed, and the rate limit still apply);
 * 5. time stamp with a wrong format or signature → silent block;
 * 6. time stamp older than 2 hours → "session expired" message (a tab left open);
 * 7. sent less than 3 seconds after the stamp was issued (page load) → silent block.
 *
 * @param string $type Form type.
 * @return void
 */
function akd_core_form_guard( $type ) {
	akd_core_form_trusted( false );
	akd_core_form_no_js( false );

	if ( ! wp_verify_nonce( akd_core_post( '_akd_nonce' ), 'akd_core_form_' . $type ) ) {
		akd_core_form_log_block( $type, 'nonce' );
		akd_core_form_fail_code( $type, 'expired' );
	}

	if ( akd_core_post_filled( 'akd_website' ) ) {
		akd_core_form_block( $type, 'honeypot' );
	}

	foreach ( akd_core_form_line_fields( $type ) as $field ) {
		if ( preg_match( '/[\r\n]|%0[ad]/i', akd_core_post_raw( $field ) ) ) {
			akd_core_form_block( $type, 'header' );
		}
	}

	$stamp = akd_core_post( 'akd_ts' );
	if ( '' === $stamp ) {
		akd_core_form_no_js( true );
		akd_core_form_trusted( true );
		return;
	}

	$parts = explode( '.', $stamp, 2 );
	$time  = preg_match( '/^\d{1,12}$/', $parts[0] ) ? (int) $parts[0] : 0;
	$sig   = isset( $parts[1] ) ? $parts[1] : '';
	if ( ! $time || ! hash_equals( akd_core_hmac( 'akd_ts|' . $time ), $sig ) ) {
		akd_core_form_block( $type, 'stamp' );
	}
	if ( time() - $time > AKD_CORE_STAMP_TTL ) {
		akd_core_form_log_block( $type, 'expired' );
		akd_core_form_fail_code( $type, 'expired' );
	}
	if ( time() - $time < akd_core_form_min_seconds( $type ) ) {
		akd_core_form_block( $type, 'too-fast' );
	}

	akd_core_form_trusted( true );
}

/**
 * Stop with an error when the visitor hit the accepted-submission limit (a visible message: a person
 * who sends many requests should know to call instead). Nothing is stored as an inquiry.
 *
 * @param string $type   Form type.
 * @param array  $values Values to keep.
 * @return void
 */
function akd_core_form_check_rate( $type, $values ) {
	if ( akd_core_rate_limited() ) {
		akd_core_form_log_block( $type, 'rate' );
		akd_core_form_fail( $type, $values, array( '_form' => akd_core_form_error_codes()['limit'] ) );
	}
}

/**
 * Email the clinic about a new inquiry (the email in Settings → An Khang Dental settings, else the
 * administration email). In local development the PHP mail path
 * writes .eml files on this machine; no SMTP is configured here. No email goes to the visitor.
 *
 * @param string $type     Form type (passed to the recipient filter).
 * @param string $subject  Subject without the site prefix.
 * @param array  $lines    Label => value lines of the body.
 * @param string $reply_to Visitor email for Reply-To (optional).
 * @return bool
 */
function akd_core_send_admin_mail( $type, $subject, $lines, $reply_to = '' ) {
	$clinic = akd_core_business_info()['email'];
	$to     = apply_filters( 'akd_core_form_recipient', is_email( $clinic ) ? $clinic : get_option( 'admin_email' ), $type );
	if ( ! is_string( $to ) || ! is_email( $to ) ) {
		return false;
	}

	$site    = akd_core_mail_header_text( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
	$subject = akd_core_mail_header_text( sprintf( '[%s] %s', $site, wp_specialchars_decode( $subject, ENT_QUOTES ) ) );

	$body = '';
	foreach ( $lines as $label => $value ) {
		if ( '' === (string) $value ) {
			continue;
		}
		$body .= $label . ': ' . $value . "\n";
	}
	/* translators: %s: site URL. */
	$body .= "\n-- \n" . sprintf( __( 'Sent by the form on %s', 'akd' ), home_url( '/' ) ) . "\n";

	// Header injection: the visitor's text only reaches the headers as the subject (above, line breaks
	// removed) and as Reply-To, which must be one valid address without line breaks.
	$headers  = array( 'Content-Type: text/plain; charset=UTF-8' );
	$reply_to = sanitize_email( $reply_to );
	if ( $reply_to && is_email( $reply_to ) && ! preg_match( '/[\r\n,;]/', $reply_to ) ) {
		$headers[] = 'Reply-To: ' . $reply_to;
	}

	// The default "wordpress@<host>" is invalid on a dot-less host such as localhost; use the admin address.
	$from = static function ( $address ) {
		return is_email( $address ) ? $address : (string) get_option( 'admin_email' );
	};
	$name = static function ( $label ) use ( $site ) {
		return 'WordPress' === $label ? $site : $label;
	};
	add_filter( 'wp_mail_from', $from );
	add_filter( 'wp_mail_from_name', $name );
	$sent = wp_mail( $to, $subject, $body, $headers );
	remove_filter( 'wp_mail_from', $from );
	remove_filter( 'wp_mail_from_name', $name );

	return (bool) $sent;
}

/**
 * Text safe for an email header: control characters (line breaks included) become spaces, runs of
 * spaces collapse, and the result is cut to 200 characters.
 *
 * @param string $text Text.
 * @return string
 */
function akd_core_mail_header_text( $text ) {
	$text = preg_replace( '/[\x00-\x1F\x7F]+/', ' ', (string) $text );
	$text = preg_replace( '/ {2,}/', ' ', (string) $text );

	return akd_core_cut( trim( (string) $text ), 200 );
}

/*
 * Styles.
 */

/**
 * Register the form stylesheet; enqueue it on pages that print a form (checked early so it loads in
 * <head>). Themes that print a form on every page (footer newsletter) return true from
 * `akd_core_enqueue_form_styles`. A form rendered elsewhere enqueues it late as a fallback.
 *
 * @return void
 */
function akd_core_register_form_assets() {
	$file = AKD_CORE_DIR . 'assets/css/forms.css';
	wp_register_style(
		'akd-core-forms',
		plugins_url( 'assets/css/forms.css', AKD_CORE_FILE ),
		array(),
		AKD_CORE_VERSION . '.' . ( file_exists( $file ) ? (string) filemtime( $file ) : '0' )
	);

	if ( apply_filters( 'akd_core_enqueue_form_styles', akd_core_page_has_form() ) ) {
		wp_enqueue_style( 'akd-core-forms' );
	}

	akd_core_register_form_controls();
}
add_action( 'wp_enqueue_scripts', 'akd_core_register_form_assets' );

/**
 * Whether the current singular page contains one of the form shortcodes (in the content or the
 * Elementor data) or is a service page (which always prints the booking form).
 *
 * @param string[] $tags Shortcode tags to look for (default: every form).
 * @return bool
 */
function akd_core_page_has_form( $tags = array( 'akd_booking_form', 'akd_contact_form', 'akd_newsletter_form' ) ) {
	if ( is_singular( 'akd_service' ) ) {
		return true;
	}
	if ( ! is_singular() ) {
		return false;
	}

	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return false;
	}
	$haystack = $post->post_content . ' ' . (string) get_post_meta( $post->ID, '_elementor_data', true );

	foreach ( (array) $tags as $tag ) {
		if ( false !== strpos( $haystack, '[' . $tag ) ) {
			return true;
		}
	}

	return false;
}

/*
 * Themed select + date picker (assets/js/form-controls.js + assets/css/form-controls.css).
 * Desktop with a fine pointer only; phones/tablets keep the native pickers (kept light by forms.css).
 * Without JavaScript the native fields work as before. Docs: docs/form-controls-ux.md in the project root.
 */

/**
 * Register the form-controls stylesheet and script. The stylesheet goes into <head> (small enough for
 * core to inline it) on pages known to print a form with a select or a date field; the script and,
 * anywhere else, the stylesheet are enqueued by akd_core_form_field() when such a field is printed.
 *
 * @return void
 */
function akd_core_register_form_controls() {
	$css = AKD_CORE_DIR . 'assets/css/form-controls.css';
	$js  = AKD_CORE_DIR . 'assets/js/form-controls.js';

	wp_register_style(
		'akd-core-form-controls',
		plugins_url( 'assets/css/form-controls.css', AKD_CORE_FILE ),
		array( 'akd-core-forms' ),
		AKD_CORE_VERSION . '.' . ( file_exists( $css ) ? (string) filemtime( $css ) : '0' )
	);
	if ( file_exists( $css ) ) {
		wp_style_add_data( 'akd-core-form-controls', 'path', $css );
	}

	wp_register_script(
		'akd-core-form-controls',
		plugins_url( 'assets/js/form-controls.js', AKD_CORE_FILE ),
		array(),
		AKD_CORE_VERSION . '.' . ( file_exists( $js ) ? (string) filemtime( $js ) : '0' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_add_inline_script( 'akd-core-form-controls', 'window.akdFormControls = ' . wp_json_encode( akd_core_form_controls_config() ) . ';', 'before' );

	/**
	 * Whether to load the form-controls stylesheet in <head> on this page.
	 *
	 * @param bool $load Default: the page holds the booking or the contact form.
	 */
	if ( apply_filters( 'akd_core_enqueue_form_controls', akd_core_page_has_form( array( 'akd_booking_form', 'akd_contact_form' ) ) ) ) {
		wp_enqueue_style( 'akd-core-form-controls' );
	}
}

/**
 * Settings and strings for form-controls.js (window.akdFormControls).
 *
 * @return array
 */
function akd_core_form_controls_config() {
	$config = array(
		// Typed / shown date: month, day, year with "/" (en_US); the submitted value is always YYYY-MM-DD.
		'dateOrder'     => 'mdy',
		'dateSeparator' => '/',
		'weekStart'     => (int) get_option( 'start_of_week', 0 ),
		// Popups stay inside <main> (axe "region"); <main> does not clip (no overflow:hidden / transform).
		'popupHost'     => 'main',
		'i18n'          => array(
			'placeholder' => _x( 'MM/DD/YYYY', 'date field placeholder, same order as the typed date', 'akd' ),
			'format'      => __( 'Type the date as MM/DD/YYYY, or use the calendar button.', 'akd' ),
			'choose'      => __( 'Choose date', 'akd' ),
			/* translators: %s: selected date such as "Monday, December 14, 2026". */
			'change'      => __( 'Change date, %s', 'akd' ),
			'dialog'      => __( 'Choose date', 'akd' ),
			'prevMonth'   => __( 'Previous month', 'akd' ),
			'nextMonth'   => __( 'Next month', 'akd' ),
			'today'       => __( 'Today', 'akd' ),
			'clear'       => __( 'Clear', 'akd' ),
		),
	);

	/**
	 * Filter the form-controls settings (date order mdy|dmy|ymd, separator, week start, strings).
	 *
	 * @param array $config Settings.
	 */
	return (array) apply_filters( 'akd_core_form_controls_config', $config );
}

/**
 * Enqueue the form controls (called for every select/date field printed by akd_core_form_field()).
 *
 * @return void
 */
function akd_core_form_controls_enqueue() {
	if ( wp_style_is( 'akd-core-form-controls', 'registered' ) && ! wp_style_is( 'akd-core-form-controls', 'enqueued' ) ) {
		wp_enqueue_style( 'akd-core-form-controls' );
	}
	if ( wp_script_is( 'akd-core-form-controls', 'registered' ) && ! wp_script_is( 'akd-core-form-controls', 'enqueued' ) ) {
		wp_enqueue_script( 'akd-core-form-controls' );
	}
}

/**
 * Make sure the form stylesheet is loaded when a form is rendered (late fallback).
 *
 * @return void
 */
function akd_core_form_enqueue_style() {
	if ( ! wp_style_is( 'akd-core-forms', 'enqueued' ) ) {
		wp_enqueue_style( 'akd-core-forms' );
	}

	// Time-trap stamp from an uncached endpoint (not in the static copy: no admin-ajax there).
	$static_export = function_exists( 'wpp_is_static_export' ) && wpp_is_static_export();
	if ( ! $static_export && ! wp_script_is( 'akd-core-form-stamp', 'enqueued' ) ) {
		wp_enqueue_script( 'akd-core-form-stamp' );
	}
}

/**
 * Register the time-trap helper script (enqueued by akd_core_form_enqueue_style() where a form is printed).
 *
 * @return void
 */
function akd_core_register_stamp_script() {
	$file = AKD_CORE_DIR . 'assets/js/form-stamp.js';
	wp_register_script(
		'akd-core-form-stamp',
		plugins_url( 'assets/js/form-stamp.js', AKD_CORE_FILE ),
		array(),
		AKD_CORE_VERSION . '.' . ( file_exists( $file ) ? (string) filemtime( $file ) : '0' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'akd_core_register_stamp_script' );

/**
 * Time-trap stamp signed now (assets/js/form-stamp.js). The form prints an empty stamp field because
 * public pages come from the page cache (QC-LK-005). Read-only: signs the current time, stores nothing,
 * takes no input; never cached (admin-ajax, `Cache-Control: no-store`, DONOTCACHEPAGE).
 *
 * @return void
 */
function akd_core_ajax_stamp() {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WP Super Cache's own constant.
	}
	nocache_headers();
	header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private' );
	wp_send_json( array( 'ts' => akd_core_form_timestamp() ) );
}
add_action( 'wp_ajax_akd_core_stamp', 'akd_core_ajax_stamp' );
add_action( 'wp_ajax_nopriv_akd_core_stamp', 'akd_core_ajax_stamp' );
