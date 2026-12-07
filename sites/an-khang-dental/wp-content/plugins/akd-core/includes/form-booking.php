<?php
/**
 * Appointment request form: shortcode [akd_booking_form service="<key>"] + admin-post handler, and
 * the booking page helpers (/book-appointment/, redirects from the old /contact/#book links).
 * Markup: templates/booking-form.php. Shared plumbing (fields, stamp, rate limit, bot checks): forms.php.
 *
 * A request is a lead only (no payment, no confirmed slot, no email to the patient). The "Starting
 * from $X" estimate comes from the service catalog; assets/js/booking-form.js shows it live and the
 * server always recalculates it.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Field labels (form, error summary and email).
 *
 * @return array<string,string>
 */
function akd_core_booking_labels() {
	return array(
		'name'           => __( 'Full name', 'akd' ),
		'email'          => __( 'Email', 'akd' ),
		'phone'          => __( 'Phone', 'akd' ),
		'preferred_date' => __( 'Preferred date', 'akd' ),
		'service'        => __( 'Service', 'akd' ),
		'notes'          => __( 'Notes', 'akd' ),
		'consent'        => __( 'Consent', 'akd' ),
	);
}

/**
 * Normalize a US phone number to E.164 (+1XXXXXXXXXX).
 *
 * Spaces, brackets, dots and dashes are removed; a leading "+1" or "1" is allowed; then exactly
 * 10 digits where the area code and the exchange start with 2–9 (NANP).
 *
 * @param string $raw Entered phone number.
 * @return string E.164 number, or '' when not a valid US number.
 */
function akd_core_normalize_us_phone( $raw ) {
	if ( ! is_string( $raw ) ) {
		return '';
	}
	$digits = preg_replace( '/[\s().\-]/', '', $raw );
	if ( ! is_string( $digits ) || ! preg_match( '/^(?:\+?1)?([2-9]\d{2})([2-9]\d{2})(\d{4})$/', $digits, $m ) ) {
		return '';
	}

	return '+1' . $m[1] . $m[2] . $m[3];
}

/**
 * Bookable date range in the site timezone: tomorrow to six months ahead.
 *
 * @return array{min:string,max:string,today:string}
 */
function akd_core_booking_date_range() {
	$today = new DateTimeImmutable( 'now', wp_timezone() );

	return array(
		'today' => $today->format( 'Y-m-d' ),
		'min'   => $today->modify( '+1 day' )->format( 'Y-m-d' ),
		'max'   => $today->modify( '+6 months' )->format( 'Y-m-d' ),
	);
}

/**
 * Validate a preferred date.
 *
 * @param string $value Y-m-d.
 * @return string Error message, '' when valid.
 */
function akd_core_booking_date_error( $value ) {
	if ( '' === $value ) {
		return __( 'Please choose a preferred date.', 'akd' );
	}
	$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value, wp_timezone() );
	if ( ! $date || $date->format( 'Y-m-d' ) !== $value ) {
		return __( 'Please enter the date as YYYY-MM-DD.', 'akd' );
	}

	$range = akd_core_booking_date_range();
	if ( $value < $range['min'] ) {
		return __( 'Please choose a date from tomorrow onwards.', 'akd' );
	}
	if ( $value > $range['max'] ) {
		return __( 'We can only book up to six months ahead. Please choose an earlier date.', 'akd' );
	}
	// Closed days come from the opening hours (Settings → An Khang Dental settings).
	$day = strtolower( $date->format( 'l' ) );
	if ( ! akd_core_is_open_on( $day ) && '' !== akd_core_open_days_text() ) {
		return sprintf(
			/* translators: 1: closed days such as "Sundays", 2: open days such as "Monday to Saturday". */
			__( 'We are closed on %1$s. Please choose %2$s.', 'akd' ),
			akd_core_closed_days_text(),
			akd_core_open_days_text()
		);
	}

	return '';
}

/**
 * Weekdays the date picker shows as unavailable (data-akd-fc-closed-days on the date field), as
 * JavaScript day numbers (0 = Sunday … 6 = Saturday), comma-separated. Same rule and same source as
 * akd_core_booking_date_error(): the closed days of the opening hours, none when no open day is set.
 *
 * @return string Such as "0", or '' when every day can be chosen.
 */
function akd_core_booking_closed_weekdays() {
	if ( '' === akd_core_open_days_text() ) {
		return '';
	}

	$numbers = array(
		'sunday'    => 0,
		'monday'    => 1,
		'tuesday'   => 2,
		'wednesday' => 3,
		'thursday'  => 4,
		'friday'    => 5,
		'saturday'  => 6,
	);
	$closed  = array();
	foreach ( $numbers as $day => $number ) {
		if ( ! akd_core_is_open_on( $day ) ) {
			$closed[] = $number;
		}
	}

	return implode( ',', $closed );
}

/**
 * Estimate sentence (plain text).
 *
 * @param int $price_from Starting price in USD.
 * @return string
 */
function akd_core_booking_estimate_text( $price_from ) {
	/* translators: %s: starting price such as $4,800. */
	return sprintf( __( 'Starting from %s – final price confirmed after your exam.', 'akd' ), akd_core_format_price( $price_from ) );
}

/**
 * Shortcode output.
 *
 * @param array|string $atts Shortcode attributes: service (catalog key), title, intro.
 * @return string
 */
function akd_core_booking_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'service' => '',
			'title'   => akd_core_setting( 'booking_title' ),
			'intro'   => akd_core_setting( 'booking_intro' ),
		),
		is_array( $atts ) ? $atts : array(),
		'akd_booking_form'
	);

	// One booking form per page: ids and the #akd-booking anchor are fixed.
	$state  = akd_core_form_state( 'booking' );
	$values = 'error' === $state['status'] ? $state['values'] : array();

	$preset = akd_core_sanitize_service_key( (string) $atts['service'] );
	if ( '' === $preset ) {
		$preset = akd_core_sanitize_service_key( akd_core_get( 'service' ) );
	}
	if ( ! isset( $values['service'] ) ) {
		$values['service'] = $preset;
	}
	$selected = akd_core_get_service( (string) $values['service'] );

	$info  = akd_core_business_info();
	$range = akd_core_booking_date_range();

	// Wording: Settings → An Khang Dental settings → Forms ({reference}, {phone} are placeholders).
	$success = akd_core_setting( 'booking_success' );
	$success = $state['ref']
		? str_replace( '{reference}', $state['ref'], $success )
		: trim( (string) preg_replace( '/\s*[^.!?]*\{reference\}[^.!?]*[.!?]?/u', '', $success ) );
	$next    = str_replace( '{phone}', $info['phone_display'], akd_core_setting( 'booking_next' ) );

	$view = array(
		'state'    => $state,
		'values'   => $values,
		'errors'   => $state['errors'],
		'labels'   => akd_core_booking_labels(),
		'title'    => (string) $atts['title'],
		'intro'    => (string) $atts['intro'],
		'success'  => $success,
		'next'     => $next,
		'range'    => $range,
		'estimate' => $selected ? akd_core_booking_estimate_text( (int) $selected['price_from'] ) : __( 'Choose a service to see its starting price.', 'akd' ),
	);

	akd_core_form_enqueue_style();
	wp_enqueue_script( 'akd-core-booking' );

	ob_start();
	akd_core_load_template( 'booking-form.php', $view );
	return (string) ob_get_clean();
}
add_shortcode( 'akd_booking_form', 'akd_core_booking_shortcode' );

/**
 * Register the small estimate script (enqueued only where the booking form is printed).
 *
 * @return void
 */
function akd_core_register_booking_script() {
	$file = AKD_CORE_DIR . 'assets/js/booking-form.js';
	wp_register_script(
		'akd-core-booking',
		plugins_url( 'assets/js/booking-form.js', AKD_CORE_FILE ),
		array(),
		AKD_CORE_VERSION . '.' . ( file_exists( $file ) ? (string) filemtime( $file ) : '0' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'akd_core_register_booking_script' );

/**
 * Handle an appointment request.
 *
 * @return void
 */
function akd_core_booking_handle() {
	$raw_email = trim( akd_core_post( 'email' ) );
	$values    = array(
		'name'           => trim( akd_core_post( 'name' ) ),
		'email'          => $raw_email,
		'phone'          => trim( akd_core_post( 'phone' ) ),
		'service'        => akd_core_post( 'service', 'sanitize_key' ),
		'preferred_date' => trim( akd_core_post( 'preferred_date' ) ),
		'notes'          => trim( akd_core_post( 'notes', 'sanitize_textarea_field' ) ),
		'consent'        => '1' === akd_core_post( 'consent' ) ? '1' : '',
	);

	akd_core_form_guard( 'booking' );
	akd_core_form_check_content( 'booking', array( 'name' ), array( 'notes' ) );

	$errors = array();

	$len = akd_core_strlen( $values['name'] );
	if ( 0 === $len ) {
		$errors['name'] = __( 'Please enter your full name.', 'akd' );
	} elseif ( $len < 2 || $len > 80 ) {
		$errors['name'] = __( 'Your name should be between 2 and 80 characters.', 'akd' );
	}

	$email = sanitize_email( $raw_email );
	if ( '' === $raw_email ) {
		$errors['email'] = __( 'Please enter your email address.', 'akd' );
	} elseif ( ! is_email( $email ) || $email !== $raw_email || strlen( $email ) > 100 ) {
		$errors['email'] = __( 'Please enter a valid email address, for example name@example.com.', 'akd' );
	}

	$phone = akd_core_normalize_us_phone( $values['phone'] );
	if ( '' === $values['phone'] ) {
		$errors['phone'] = __( 'Please enter your phone number.', 'akd' );
	} elseif ( '' === $phone ) {
		$errors['phone'] = __( 'Please enter a valid US phone number, for example (415) 555-0132.', 'akd' );
	}

	$date_error = akd_core_booking_date_error( $values['preferred_date'] );
	if ( '' !== $date_error ) {
		$errors['preferred_date'] = $date_error;
	}

	$service = akd_core_get_service( $values['service'] );
	if ( ! $service ) {
		$values['service'] = '';
		$errors['service'] = __( 'Please choose a service.', 'akd' );
	}

	if ( akd_core_strlen( $values['notes'] ) > 1000 ) {
		$errors['notes'] = __( 'Your notes are too long – please keep them under 1,000 characters.', 'akd' );
	}
	if ( '1' !== $values['consent'] ) {
		$errors['consent'] = __( 'Please confirm that we may contact you about this request.', 'akd' );
	}

	if ( $errors ) {
		akd_core_form_fail( 'booking', $values, $errors );
	}

	akd_core_form_check_rate( 'booking', $values );

	$label    = wp_specialchars_decode( (string) $service['label'], ENT_QUOTES );
	$estimate = (int) $service['price_from'];

	$id = akd_core_create_inquiry(
		'booking',
		/* translators: 1: service, 2: patient name. */
		sprintf( __( 'Appointment request – %1$s – %2$s', 'akd' ), $label, $values['name'] ),
		array(
			'name'           => $values['name'],
			'email'          => $email,
			'phone'          => $phone,
			'service_key'    => $values['service'],
			'preferred_date' => $values['preferred_date'],
			'est_price'      => $estimate,
			'message'        => $values['notes'],
			'consent'        => time(),
			'source'         => akd_core_form_return_url(),
		)
	);
	if ( ! $id ) {
		akd_core_form_fail( 'booking', $values, array( '_form' => __( 'Sorry, your request could not be saved. Please try again later or call us.', 'akd' ) ) );
	}
	akd_core_rate_hit();

	$ref = 'AKD-' . wp_date( 'Y' ) . $id;
	update_post_meta( $id, 'akd_ref', $ref );
	wp_update_post(
		array(
			'ID'         => $id,
			/* translators: 1: reference, 2: service, 3: patient name. */
			'post_title' => sprintf( __( '%1$s – %2$s – %3$s', 'akd' ), $ref, $label, $values['name'] ),
		)
	);

	akd_core_send_admin_mail(
		'booking',
		/* translators: 1: service, 2: reference. */
		sprintf( __( 'Appointment request – %1$s – %2$s', 'akd' ), $label, $ref ),
		array(
			__( 'Reference', 'akd' )      => $ref,
			__( 'Service', 'akd' )        => $label,
			__( 'Starting price', 'akd' ) => akd_core_format_price( $estimate ),
			__( 'Preferred date', 'akd' ) => $values['preferred_date'],
			__( 'Name', 'akd' )           => $values['name'],
			__( 'Email', 'akd' )          => $email,
			__( 'Phone', 'akd' )          => $phone,
			__( 'Notes', 'akd' )          => '' !== $values['notes'] ? "\n" . $values['notes'] . "\n" : '',
			__( 'Admin', 'akd' )          => admin_url( 'post.php?post=' . $id . '&action=edit' ),
		),
		$email
	);

	akd_core_form_redirect(
		'booking',
		'sent',
		array(
			'akd_ref' => $ref,
			'akd_sig' => akd_core_form_ref_sig( $ref ),
		)
	);
}
add_action( 'admin_post_nopriv_akd_core_booking', 'akd_core_booking_handle' );
add_action( 'admin_post_akd_core_booking', 'akd_core_booking_handle' );

/*
 * Booking page. The booking form has its own page (/book-appointment/, "Book an appointment"); the
 * Contact page only holds the contact form. Old links to /contact/#book or /contact/?service=<key>
 * are sent on to the booking page (server redirect for the query, inline script for the #book hash,
 * which never reaches the server and also works on the static copy).
 */

/**
 * Path of the page that holds the booking form (filter `akd_core_booking_page_path`).
 *
 * @return string Such as "book-appointment".
 */
function akd_core_booking_page_path() {
	return trim( (string) apply_filters( 'akd_core_booking_page_path', 'book-appointment' ), '/' );
}

/**
 * URL of the booking page, optionally with a preselected service.
 *
 * @param string $service  Catalog key ('' for none; unknown keys are dropped).
 * @param bool   $relative Root-relative URL (inline script, static copy).
 * @return string Raw URL (escape on output).
 */
function akd_core_booking_page_url( $service = '', $relative = false ) {
	$page = get_page_by_path( akd_core_booking_page_path() );
	$url  = ( $page instanceof WP_Post && 'publish' === $page->post_status ) ? get_permalink( $page ) : home_url( user_trailingslashit( akd_core_booking_page_path() ) );

	$service = akd_core_sanitize_service_key( (string) $service );
	if ( '' !== $service ) {
		$url = add_query_arg( 'service', $service, $url );
	}

	return $relative ? wp_make_link_relative( $url ) : $url;
}

/**
 * Whether the current view is a page with the contact form but without the booking form (the old
 * home of the booking form).
 *
 * @return bool
 */
function akd_core_is_contact_only_page() {
	return is_page() && akd_core_page_has_form( array( 'akd_contact_form' ) ) && ! akd_core_page_has_form( array( 'akd_booking_form' ) );
}

/**
 * /contact/?service=<key> (an old booking link) → 301 to the booking page with that service.
 *
 * @return void
 */
function akd_core_contact_legacy_redirect() {
	if ( ! akd_core_is_contact_only_page() ) {
		return;
	}
	$service = akd_core_sanitize_service_key( akd_core_get( 'service' ) );
	if ( '' === $service ) {
		return;
	}

	wp_safe_redirect( akd_core_booking_page_url( $service ), 301 );
	exit;
}
add_action( 'template_redirect', 'akd_core_contact_legacy_redirect', 5 );

/**
 * Inline script in <head> of the Contact page: /contact/#book (and ?service=<key> on the static copy,
 * which has no server redirect) → location.replace() to the booking page, keeping the service.
 * Runs before the page paints; no effect on any other hash.
 *
 * @return void
 */
function akd_core_contact_legacy_script() {
	if ( ! akd_core_is_contact_only_page() ) {
		return;
	}

	$target = wp_json_encode( akd_core_booking_page_url( '', true ) );
	wp_print_inline_script_tag(
		'(function(l){var m=/[?&]service=([a-z0-9-]{1,40})(?:&|$)/.exec(l.search);'
		. 'if(l.hash==="#book"||m){l.replace(' . $target . '+(m?"?service="+m[1]:""));}})(location);',
		array( 'id' => 'akd-core-book-redirect' )
	);
}
add_action( 'wp_head', 'akd_core_contact_legacy_script', 1 );
