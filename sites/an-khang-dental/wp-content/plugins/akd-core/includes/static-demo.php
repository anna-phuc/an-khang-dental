<?php
/**
 * Static copy only (Vercel, no PHP): demo forms. Nothing here runs on a normal request.
 *
 * While scripts/static-export.sh exports the site (wpp_is_static_export(), shared mu-plugin), every form printed
 * on the page (booking, contact, each newsletter instance) gets templates in the footer: the status box rendered
 * by akd_core_form_status() exactly as after a real submit (booking with a demo reference of the same shape
 * "AKD-<year><number>"), the error summary with its "Please fix N fields:" headline, the field error line, and
 * the same checks + messages as the handlers. shared/static-demo/static-demo-forms.js (added to the exported
 * pages only) validates in the browser and shows them – no request is sent, nothing is stored. The time-trap
 * script (form-stamp.js) is not printed in the static copy (akd_core_form_enqueue_style()), the honeypot is
 * never checked by the demo. Search on the 404 page shows a short notice instead. Docs: docs/static-demo-forms.md.
 *
 * When a handler message changes, change it here too (same msgid, so translations stay shared).
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Remember that a form was printed on this page (called from akd_core_form_hidden_fields() while exporting).
 *
 * @param string|null $type     Form type to add; null only reads.
 * @param int         $instance Instance number.
 * @return array<string,array{0:string,1:int}> Printed forms, key "type:instance".
 */
function akd_core_static_demo_mark( $type = null, $instance = 1 ) {
	static $forms = array();

	if ( null !== $type ) {
		$forms[ $type . ':' . (int) $instance ] = array( (string) $type, (int) $instance );
	}

	return $forms;
}

/**
 * Captured output of akd_core_form_status() for a given state.
 *
 * @param string $type     Form type.
 * @param int    $instance Instance number.
 * @param string $status   sent|error.
 * @param string $success  Success headline.
 * @param string $next     Second success line.
 * @return string HTML.
 */
function akd_core_static_demo_status( $type, $instance, $status, $success = '', $next = '' ) {
	ob_start();
	akd_core_form_status(
		$type,
		$instance,
		array(
			'status' => $status,
			'values' => array(),
			// One placeholder row: the demo script clones it for every field error.
			'errors' => 'error' === $status ? array( 'field' => '-' ) : array(),
			'ref'    => '',
		),
		$success,
		$next
	);
	return (string) ob_get_clean();
}

/**
 * Checks of each form, in the order of the handler (= order of the error summary): same rules and messages.
 *
 * @param string $type Form type.
 * @return array<string,array> Field name => list of [ rule, …args, message ].
 */
function akd_core_static_demo_rules( $type ) {
	$email = array(
		array( 'required', __( 'Please enter your email address.', 'akd' ) ),
		array( 'email', __( 'Please enter a valid email address, for example name@example.com.', 'akd' ) ),
		array( 'length', 0, 100, __( 'Please enter a valid email address, for example name@example.com.', 'akd' ) ),
	);
	$name  = array( 'length', 2, 80, __( 'Your name should be between 2 and 80 characters.', 'akd' ) );

	if ( 'newsletter' === $type ) {
		return array( 'email' => $email );
	}

	if ( 'contact' === $type ) {
		return array(
			'name'    => array( array( 'required', __( 'Please enter your name.', 'akd' ) ), $name ),
			'email'   => $email,
			'message' => array(
				array( 'required', __( 'Please write a message.', 'akd' ) ),
				array( 'length', 20, 1000000, __( 'Your message is a little short – please use at least 20 characters.', 'akd' ) ),
				array( 'length', 0, 2000, __( 'Your message is too long – please keep it under 2,000 characters.', 'akd' ) ),
			),
			'consent' => array( array( 'checked', __( 'Please confirm that we may reply to your message.', 'akd' ) ) ),
		);
	}

	// Booking. Phone: akd_core_normalize_us_phone() – separators " ().-" anywhere, optional +1 / 1, then a NANP number.
	$sep   = '[\\s().\\-]*';
	$phone = '^' . $sep . '(?:(?:\\+' . $sep . ')?1' . $sep . ')?[2-9]' . $sep . '\\d' . $sep . '\\d' . $sep . '[2-9]' . str_repeat( $sep . '\\d', 6 ) . $sep . '$';

	// Date: akd_core_booking_date_error() – tomorrow to six months ahead, not on a closed day.
	$date   = array(
		array( 'required', akd_core_booking_date_error( '' ) ),
		array( 'date', akd_core_booking_date_error( 'x' ) ),
		array( 'minDate', array( 'days' => 1 ), __( 'Please choose a date from tomorrow onwards.', 'akd' ) ),
		array( 'maxDate', array( 'months' => 6 ), __( 'We can only book up to six months ahead. Please choose an earlier date.', 'akd' ) ),
	);
	$closed = akd_core_booking_closed_weekdays();
	if ( '' !== $closed ) {
		$date[] = array(
			'weekdayNot',
			array_map( 'intval', explode( ',', $closed ) ),
			sprintf(
				/* translators: 1: closed days such as "Sundays", 2: open days such as "Monday to Saturday". */
				__( 'We are closed on %1$s. Please choose %2$s.', 'akd' ),
				akd_core_closed_days_text(),
				akd_core_open_days_text()
			),
		);
	}

	return array(
		'name'           => array( array( 'required', __( 'Please enter your full name.', 'akd' ) ), $name ),
		'email'          => $email,
		'phone'          => array(
			array( 'required', __( 'Please enter your phone number.', 'akd' ) ),
			array( 'pattern', $phone, __( 'Please enter a valid US phone number, for example (415) 555-0132.', 'akd' ) ),
		),
		'preferred_date' => $date,
		'service'        => array( array( 'required', __( 'Please choose a service.', 'akd' ) ) ),
		'notes'          => array(
			array( 'optional' ),
			array( 'length', 0, 1000, __( 'Your notes are too long – please keep them under 1,000 characters.', 'akd' ) ),
		),
		'consent'        => array( array( 'checked', __( 'Please confirm that we may contact you about this request.', 'akd' ) ) ),
	);
}

/**
 * Headline of the error summary for 1…N field errors (plural forms as in akd_core_form_status()).
 *
 * @param int $max Number of checked fields.
 * @return array<string,string>
 */
function akd_core_static_demo_heads( $max ) {
	$heads = array();
	for ( $n = 1; $n <= $max; $n++ ) {
		/* translators: %d: number of fields with an error. */
		$heads[ (string) $n ] = sprintf( _n( 'Please fix %d field:', 'Please fix %d fields:', $n, 'akd' ), $n );
	}
	return $heads;
}

/**
 * Footer: demo templates for every form printed on the page.
 *
 * @return void
 */
function akd_core_static_demo_print() {
	$info = akd_core_business_info();

	foreach ( akd_core_static_demo_mark() as $form ) {
		list( $type, $instance ) = $form;

		$form_cfg = akd_core_form_config( $type, $instance );
		$rules    = akd_core_static_demo_rules( $type );
		$next     = '';
		$ref      = '';

		if ( 'booking' === $type ) {
			// Same wording as akd_core_booking_shortcode(); the handler signs "AKD-<year><record id>".
			$success = str_replace( '{reference}', '{{ref}}', akd_core_setting( 'booking_success' ) );
			$next    = str_replace( '{phone}', $info['phone_display'], akd_core_setting( 'booking_next' ) );
			$labels  = akd_core_booking_labels();
			$ref     = false !== strpos( $success, '{{ref}}' ) ? 'AKD-{Y}{9}{9}{9}' : '';
		} elseif ( 'contact' === $type ) {
			$success = akd_core_setting( 'contact_success' );
			$next    = akd_core_setting( 'contact_next' );
			$labels  = akd_core_contact_labels();
		} else {
			$success = akd_core_setting( 'newsletter_success' );
			$labels  = array( 'email' => __( 'Email address', 'akd' ) );
		}

		$config = array(
			'rules'       => $rules,
			'labels'      => $labels,
			'heads'       => akd_core_static_demo_heads( count( $rules ) ),
			'wrap'        => '.akd-field',
			'wrapClass'   => 'akd-field--invalid',
			'describedBy' => 'first',
			'errorBefore' => '.akd-hint',
			'focus'       => 'summary',
			'noteIn'      => ':scope > span',
			'anchor'      => $form_cfg['anchor'],
			'tz'          => wp_timezone_string(),
		);
		if ( $ref ) {
			$config['ref'] = $ref;
		}
		if ( 'newsletter' === $type ) {
			$config['fields'] = array(
				'email' => array(
					'wrap'      => '.akd-one-row',
					'wrapClass' => '',
					'place'     => 'after',
				),
			);
		}

		// The reference never breaks at its hyphen (same <span class="akd-ref"> as akd_core_form_status()).
		$ok = str_replace( '{{ref}}', '<span class="akd-ref">{{ref}}</span>', akd_core_static_demo_status( $type, $instance, 'sent', $success, $next ) );

		echo wpp_static_demo_templates( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup escaped by akd_core_form_status() / akd_core_form_error_html(); config escaped inside.
			'#' . $form_cfg['id'],
			array(
				'success' => $ok,
				'summary' => akd_core_static_demo_status( $type, $instance, 'error' ),
				'error'   => akd_core_form_error_html( '{{id}}', '{{message}}' ),
			),
			$config
		);
	}
}

/**
 * Site settings of the demo script: words and look of the notice for search (no results page in the static copy).
 *
 * @param array $config Settings.
 * @return array
 */
function akd_core_static_demo_site( $config ) {
	return array_merge(
		(array) $config,
		array(
			'strings'   => array(
				'note'    => __( '(Demo – this preview does not send or store data.)', 'akd' ),
				'search'  => __( 'Search runs only in the full WordPress version of An Khang Dental. Use the menu to find our services, prices and booking page instead.', 'akd' ),
				'generic' => __( 'This feature runs only in the full WordPress version of An Khang Dental.', 'akd' ),
				'close'   => __( 'Close message', 'akd' ),
			),
			'noticeTpl' => '<div class="akd-status akd-status--ok">' . wp_kses( akd_core_icon( 'info' ), akd_core_icon_kses() ) . '<span>{{message}}</span></div>',
			'block'     => array(
				array(
					'sel'  => '.akd-notfound__search',
					'kind' => 'search',
				),
			),
		)
	);
}

if ( function_exists( 'wpp_is_static_export' ) && wpp_is_static_export() ) {
	add_action( 'wp_footer', 'akd_core_static_demo_print', 20 );
	add_filter( 'wpp_static_demo_site_config', 'akd_core_static_demo_site' );
}
