<?php
/**
 * Settings → "An Khang Dental settings": one source for the clinic details (name, address, phone,
 * WhatsApp, email, map pin, opening hours by day) and the business wording printed by the theme
 * (header button, footer, News band, article call-to-action, service pages).
 *
 * Stored in one array option, `akd_site_settings` (Settings API, `manage_options`). Every value has a
 * default equal to the text the site shipped with, so the front end does not change until someone
 * edits a field. Saving purges the page cache so the change shows at once.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Option name.
 */
const AKD_CORE_SETTINGS_OPTION = 'akd_site_settings';

/**
 * Admin page slug (Settings → An Khang Dental settings).
 */
const AKD_CORE_SETTINGS_PAGE = 'akd-settings';

/**
 * Days of the week (ISO order, Monday first): English name for schema.org, then translated name,
 * short name and plural (used in "We are closed on Sundays").
 *
 * @return array<string, array{name: string, label: string, short: string, plural: string}>
 */
function akd_core_weekdays() {
	return array(
		'monday'    => array(
			'name'   => 'Monday',
			'label'  => __( 'Monday', 'akd' ),
			'short'  => __( 'Mon', 'akd' ),
			'plural' => __( 'Mondays', 'akd' ),
		),
		'tuesday'   => array(
			'name'   => 'Tuesday',
			'label'  => __( 'Tuesday', 'akd' ),
			'short'  => __( 'Tue', 'akd' ),
			'plural' => __( 'Tuesdays', 'akd' ),
		),
		'wednesday' => array(
			'name'   => 'Wednesday',
			'label'  => __( 'Wednesday', 'akd' ),
			'short'  => __( 'Wed', 'akd' ),
			'plural' => __( 'Wednesdays', 'akd' ),
		),
		'thursday'  => array(
			'name'   => 'Thursday',
			'label'  => __( 'Thursday', 'akd' ),
			'short'  => __( 'Thu', 'akd' ),
			'plural' => __( 'Thursdays', 'akd' ),
		),
		'friday'    => array(
			'name'   => 'Friday',
			'label'  => __( 'Friday', 'akd' ),
			'short'  => __( 'Fri', 'akd' ),
			'plural' => __( 'Fridays', 'akd' ),
		),
		'saturday'  => array(
			'name'   => 'Saturday',
			'label'  => __( 'Saturday', 'akd' ),
			'short'  => __( 'Sat', 'akd' ),
			'plural' => __( 'Saturdays', 'akd' ),
		),
		'sunday'    => array(
			'name'   => 'Sunday',
			'label'  => __( 'Sunday', 'akd' ),
			'short'  => __( 'Sun', 'akd' ),
			'plural' => __( 'Sundays', 'akd' ),
		),
	);
}

/**
 * Default settings: exactly the values the site was built with.
 *
 * @return array<string, mixed>
 */
function akd_core_settings_defaults() {
	$weekday  = array(
		'opens'  => '08:00',
		'closes' => '18:00',
	);
	$defaults = array(
		// Clinic details (fictional clinic; 555-01xx is a reserved fictional range).
		'name'                 => __( 'An Khang Dental', 'akd' ),
		'street'               => '245 Mission Ridge Road',
		'city'                 => 'San Jose',
		'region'               => 'CA',
		'postal_code'          => '95112',
		'country'              => 'US',
		'phone'                => '(408) 555-0142',
		'whatsapp'             => '+14085550142',
		'email'                => '',
		'price_range'          => '$$',
		// Map pin for the JSON-LD `geo` (central San Jose; the street address itself is fictional).
		'latitude'             => '37.3496',
		'longitude'            => '-121.8890',
		'hours'                => array(
			'monday'    => $weekday,
			'tuesday'   => $weekday,
			'wednesday' => $weekday,
			'thursday'  => $weekday,
			'friday'    => $weekday,
			'saturday'  => array(
				'opens'  => '09:00',
				'closes' => '14:00',
			),
			'sunday'    => array(
				'opens'  => '',
				'closes' => '',
			),
		),
		// Header and footer.
		'book_label'           => __( 'Book now', 'akd' ),
		'book_url'             => '/book-appointment/',
		'footer_about'         => __( 'Gentle, transparent dental care for families in San Jose. Same-week appointments available.', 'akd' ),
		'footer_visit_title'   => __( 'Visit us', 'akd' ),
		'footer_explore_title' => __( 'Explore', 'akd' ),
		'footer_news_title'    => __( 'Dental tips in your inbox', 'akd' ),
		// Service pages.
		'service_price_note'   => __( 'Final price confirmed after your exam.', 'akd' ),
		'service_help_title'   => __( 'Not sure which treatment you need?', 'akd' ),
		'service_help_text'    => __( 'See all six services with starting prices, or call us and we will help you choose.', 'akd' ),
		// News page and articles.
		'news_band_title'      => __( 'Get dental tips by email', 'akd' ),
		'post_cta_title'       => __( 'Have a question about your own teeth?', 'akd' ),
		'post_cta_text'        => __( 'Book a visit and we will look at your situation together, with clear prices before any treatment.', 'akd' ),
		'post_cta_button'      => __( 'Book an appointment', 'akd' ),
		'post_cta_url'         => '/book-appointment/',
		// Forms (shortcode attributes title="" / intro="" still override the titles on one page).
		'contact_title'        => __( 'Send us a message', 'akd' ),
		'contact_intro'        => __( 'For general questions, insurance or changes to an appointment. Do not include medical details.', 'akd' ),
		'contact_topics'       => implode(
			"\n",
			array(
				'general | ' . __( 'General question', 'akd' ),
				'insurance | ' . __( 'Insurance question', 'akd' ),
				'appointment-change | ' . __( 'Appointment change', 'akd' ),
				'other | ' . __( 'Other', 'akd' ),
			)
		),
		'contact_success'      => __( 'Thank you, your message was sent.', 'akd' ),
		'contact_next'         => __( 'We usually reply within one business day.', 'akd' ),
		'booking_title'        => __( 'Request an appointment', 'akd' ),
		'booking_intro'        => __( 'Takes about a minute. We will contact you to confirm your time.', 'akd' ),
		/* translators: {reference} is replaced by the request number; keep it as is. */
		'booking_success'      => __( 'Thank you, your request was received. Your reference is {reference}.', 'akd' ),
		/* translators: {phone} is replaced by the clinic phone number; keep it as is. */
		'booking_next'         => __( 'What happens next: we will call you from {phone} within one business day to confirm your time.', 'akd' ),
		'newsletter_success'   => __( "You're on the list – thank you!", 'akd' ),
	);

	/**
	 * Filter the default settings.
	 *
	 * @param array $defaults Default values.
	 */
	return (array) apply_filters( 'akd_core_settings_defaults', $defaults );
}

/**
 * Current settings: the saved option over the defaults (each day of the week merged on its own).
 *
 * @return array<string, mixed>
 */
function akd_core_settings() {
	$defaults = akd_core_settings_defaults();
	$saved    = get_option( AKD_CORE_SETTINGS_OPTION, array() );
	$saved    = is_array( $saved ) ? $saved : array();
	$settings = wp_parse_args( array_intersect_key( $saved, $defaults ), $defaults );
	foreach ( $defaults as $key => $default ) {
		if ( is_string( $default ) && ! is_string( $settings[ $key ] ) ) {
			$settings[ $key ] = $default; // A value of the wrong type (written outside the settings page) is ignored.
		}
	}

	$hours = array();
	foreach ( array_keys( akd_core_weekdays() ) as $day ) {
		$row           = isset( $saved['hours'][ $day ] ) && is_array( $saved['hours'][ $day ] ) ? $saved['hours'][ $day ] : array();
		$hours[ $day ] = array(
			'opens'  => isset( $row['opens'] ) && is_string( $row['opens'] ) ? $row['opens'] : $defaults['hours'][ $day ]['opens'],
			'closes' => isset( $row['closes'] ) && is_string( $row['closes'] ) ? $row['closes'] : $defaults['hours'][ $day ]['closes'],
		);
	}
	$settings['hours'] = $hours;

	return $settings;
}

/**
 * One setting (string values only; '' for an unknown key).
 *
 * R5: the link default saved before the booking form got its own page ("/contact/#book") is read as
 * the booking page path, so the header, CTAs and the post "Booking call-to-action" block (whose
 * default comes from here) link straight to the form even while the old value is still stored.
 * A link the clinic typed itself is returned as it is.
 *
 * @param string $key Setting key.
 * @return string
 */
function akd_core_setting( $key ) {
	$settings = akd_core_settings();
	$value    = isset( $settings[ $key ] ) && is_string( $settings[ $key ] ) ? $settings[ $key ] : '';
	if ( '/contact/#book' === $value && in_array( $key, array( 'book_url', 'post_cta_url' ), true ) ) {
		$value = function_exists( 'akd_core_booking_page_url' ) ? akd_core_booking_page_url( '', true ) : '/book-appointment/';
	}
	return $value;
}

/**
 * A link setting as an absolute URL: paths such as "/book-appointment/" are resolved against the site
 * address, so links keep working after a move to another domain (the pre-R5 "/contact/#book" default
 * is already mapped to the booking page by akd_core_setting()).
 *
 * @param string $key Setting key (book_url, post_cta_url).
 * @return string Raw URL (escape on output).
 */
function akd_core_setting_url( $key ) {
	$value = akd_core_setting( $key );
	if ( '' === $value ) {
		return '';
	}
	return ( 0 === strpos( $value, '/' ) && 0 !== strpos( $value, '//' ) ) ? home_url( $value ) : $value;
}

/**
 * Field definitions of the settings page, grouped by section.
 *
 * Types: text, textarea, html (limited HTML: links and emphasis), topics ("key | Label" lines), url,
 * phone, whatsapp, email,
 * latitude, longitude, country, hours.
 *
 * @return array<string, array{title: string, description: string, fields: array<string, array>}>
 */
function akd_core_settings_sections() {
	return array(
		'clinic' => array(
			'title'       => __( 'Clinic details', 'akd' ),
			'description' => __( 'Shown in the header top bar, the footer, the mobile action bar, the Contact page, the booking form and the search-engine data. Insert them in page content with the shortcodes listed at the bottom of this page.', 'akd' ),
			'fields'      => array(
				'name'        => array(
					'label'    => __( 'Clinic name', 'akd' ),
					'type'     => 'text',
					'required' => true,
				),
				'street'      => array(
					'label'    => __( 'Street address', 'akd' ),
					'type'     => 'text',
					'required' => true,
				),
				'city'        => array(
					'label'    => __( 'City', 'akd' ),
					'type'     => 'text',
					'required' => true,
				),
				'region'      => array(
					'label' => __( 'State', 'akd' ),
					'type'  => 'text',
				),
				'postal_code' => array(
					'label' => __( 'ZIP code', 'akd' ),
					'type'  => 'text',
				),
				'country'     => array(
					'label'       => __( 'Country code', 'akd' ),
					'type'        => 'country',
					'description' => __( 'Two letters, for example US.', 'akd' ),
				),
				'phone'       => array(
					'label'       => __( 'Phone', 'akd' ),
					'type'        => 'phone',
					'required'    => true,
					'description' => __( 'US number, written the way visitors should see it, for example (408) 555-0142.', 'akd' ),
				),
				'whatsapp'    => array(
					'label'       => __( 'WhatsApp number', 'akd' ),
					'type'        => 'whatsapp',
					'description' => __( 'International format, for example +14085550142. Leave empty to hide the WhatsApp button.', 'akd' ),
				),
				'email'       => array(
					'label'       => __( 'Email for form notifications', 'akd' ),
					'type'        => 'email',
					'description' => __( 'New appointment requests and messages are sent here. Leave empty to use the Administration Email Address (Settings → General).', 'akd' ),
				),
				'latitude'    => array(
					'label'       => __( 'Map latitude', 'akd' ),
					'type'        => 'latitude',
					'description' => __( 'Decimal degrees, for example 37.3496 (used by search engines).', 'akd' ),
				),
				'longitude'   => array(
					'label'       => __( 'Map longitude', 'akd' ),
					'type'        => 'longitude',
					'description' => __( 'Decimal degrees, for example -121.8890.', 'akd' ),
				),
				'price_range' => array(
					'label'       => __( 'Price range', 'akd' ),
					'type'        => 'text',
					'description' => __( 'For search engines, for example $$.', 'akd' ),
				),
			),
		),
		'hours'  => array(
			'title'       => __( 'Opening hours', 'akd' ),
			'description' => __( 'Leave both times empty for a day the clinic is closed. Days with the same hours are grouped automatically (for example Mon–Fri). The booking form does not accept dates on closed days.', 'akd' ),
			'fields'      => array(
				'hours' => array(
					'label' => __( 'Hours by day', 'akd' ),
					'type'  => 'hours',
				),
			),
		),
		'layout' => array(
			'title'       => __( 'Header and footer', 'akd' ),
			'description' => __( 'The menus are edited in Appearance → Menus. The demo notice at the bottom of the footer is fixed (required for this portfolio site).', 'akd' ),
			'fields'      => array(
				'book_label'           => array(
					'label'    => __( 'Booking button text', 'akd' ),
					'type'     => 'text',
					'required' => true,
				),
				'book_url'             => array(
					'label'       => __( 'Booking button link', 'akd' ),
					'type'        => 'url',
					'required'    => true,
					'description' => __( 'A path on this site such as /book-appointment/, or a full address.', 'akd' ),
				),
				'footer_about'         => array(
					'label'       => __( 'Footer introduction', 'akd' ),
					'type'        => 'html',
					'description' => __( 'Short paragraph under the logo. Links, bold and italic are allowed.', 'akd' ),
				),
				'footer_visit_title'   => array(
					'label'    => __( 'Footer: address column title', 'akd' ),
					'type'     => 'text',
					'required' => true,
				),
				'footer_explore_title' => array(
					'label'    => __( 'Footer: menu column title', 'akd' ),
					'type'     => 'text',
					'required' => true,
				),
				'footer_news_title'    => array(
					'label'    => __( 'Footer: newsletter column title', 'akd' ),
					'type'     => 'text',
					'required' => true,
				),
			),
		),
		'pages'  => array(
			'title'       => __( 'Service pages, News and articles', 'akd' ),
			'description' => __( 'The title and introduction of the News page are the content of the News page itself (Pages → News).', 'akd' ),
			'fields'      => array(
				'service_price_note' => array(
					'label'       => __( 'Service page: note under the price', 'akd' ),
					'type'        => 'text',
					'description' => __( 'Shown in the price box of every service page.', 'akd' ),
				),
				'service_help_title' => array(
					'label' => __( 'Service page: help box title', 'akd' ),
					'type'  => 'text',
				),
				'service_help_text'  => array(
					'label' => __( 'Service page: help box text', 'akd' ),
					'type'  => 'textarea',
				),
				'news_band_title'    => array(
					'label'    => __( 'News page: newsletter title', 'akd' ),
					'type'     => 'text',
					'required' => true,
				),
				'post_cta_title'     => array(
					'label'       => __( 'Articles: call-to-action title', 'akd' ),
					'type'        => 'text',
					'required'    => true,
					'description' => __( 'The box at the end of every article (block “Booking call-to-action”). An article whose box was retyped in the editor keeps its own text.', 'akd' ),
				),
				'post_cta_text'      => array(
					'label' => __( 'Articles: call-to-action text', 'akd' ),
					'type'  => 'textarea',
				),
				'post_cta_button'    => array(
					'label'    => __( 'Articles: button text', 'akd' ),
					'type'     => 'text',
					'required' => true,
				),
				'post_cta_url'       => array(
					'label'    => __( 'Articles: button link', 'akd' ),
					'type'     => 'url',
					'required' => true,
				),
			),
		),
		'forms'  => array(
			'title'       => __( 'Forms', 'akd' ),
			'description' => __( 'Wording of the contact, booking and newsletter forms. Field labels and error messages are interface text (translations, see README).', 'akd' ),
			'fields'      => array(
				'contact_title'      => array(
					'label' => __( 'Contact form: title', 'akd' ),
					'type'  => 'text',
				),
				'contact_intro'      => array(
					'label' => __( 'Contact form: introduction', 'akd' ),
					'type'  => 'textarea',
				),
				'contact_topics'     => array(
					'label'       => __( 'Contact form: topics', 'akd' ),
					'type'        => 'topics',
					'required'    => true,
					'description' => __( 'One topic per line, at most 12: "key | Label", for example "billing | Billing question". A line with only a label gets a key made from it. Keep the key of a topic once messages use it (the Inquiries list shows it).', 'akd' ),
				),
				'contact_success'    => array(
					'label'    => __( 'Contact form: thank-you message', 'akd' ),
					'type'     => 'text',
					'required' => true,
				),
				'contact_next'       => array(
					'label'       => __( 'Contact form: reply time', 'akd' ),
					'type'        => 'text',
					'description' => __( 'Shown under the thank-you message, for example "We usually reply within one business day."', 'akd' ),
				),
				'booking_title'      => array(
					'label' => __( 'Booking form: title', 'akd' ),
					'type'  => 'text',
				),
				'booking_intro'      => array(
					'label' => __( 'Booking form: introduction', 'akd' ),
					'type'  => 'textarea',
				),
				'booking_success'    => array(
					'label'       => __( 'Booking form: thank-you message', 'akd' ),
					'type'        => 'text',
					'required'    => true,
					'description' => __( '{reference} is replaced by the request number (the sentence with it is left out when there is none).', 'akd' ),
				),
				'booking_next'       => array(
					'label'       => __( 'Booking form: what happens next', 'akd' ),
					'type'        => 'text',
					'description' => __( '{phone} is replaced by the clinic phone number.', 'akd' ),
				),
				'newsletter_success' => array(
					'label'    => __( 'Newsletter: thank-you message', 'akd' ),
					'type'     => 'text',
					'required' => true,
				),
			),
		),
	);
}

/**
 * Contact topics from the settings text: "key | Label" per line (a line with only a label gets
 * a key made from it). Duplicate keys are skipped; at most 12 topics.
 *
 * @param string $text Settings text.
 * @return array<string, string> Key => label.
 */
function akd_core_parse_topics( $text ) {
	$topics = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		$label = isset( $parts[1] ) ? $parts[1] : $parts[0];
		$label = mb_substr( sanitize_text_field( $label ), 0, 80 );
		$key   = substr( sanitize_title( isset( $parts[1] ) && '' !== $parts[0] ? $parts[0] : $label ), 0, 60 );
		if ( '' === $label || '' === $key || isset( $topics[ $key ] ) ) {
			continue;
		}
		$topics[ $key ] = $label;
		if ( count( $topics ) >= 12 ) {
			break;
		}
	}
	return $topics;
}

/**
 * Register the option (Settings API).
 *
 * @return void
 */
function akd_core_register_settings() {
	register_setting(
		AKD_CORE_SETTINGS_OPTION,
		AKD_CORE_SETTINGS_OPTION,
		array(
			'type'              => 'array',
			'description'       => __( 'An Khang Dental clinic details and business wording.', 'akd' ),
			'sanitize_callback' => 'akd_core_sanitize_settings',
			'show_in_rest'      => false,
			'default'           => array(),
		)
	);
}
add_action( 'init', 'akd_core_register_settings' );

/**
 * Report a settings error once per request (sanitize callbacks can run twice on the first save).
 *
 * @param string $key     Field key.
 * @param string $message Message.
 * @return void
 */
function akd_core_settings_error( $key, $message ) {
	static $reported = array();
	if ( isset( $reported[ $key ] ) || ! function_exists( 'add_settings_error' ) ) {
		return;
	}
	$reported[ $key ] = true;
	add_settings_error( AKD_CORE_SETTINGS_OPTION, 'akd-' . $key, $message );
}

/**
 * Sanitize one value by field type.
 *
 * @param string $type  Field type.
 * @param mixed  $value Raw value (already unslashed by options.php).
 * @return string|null Clean value, or null when the value is not valid.
 */
function akd_core_sanitize_setting_value( $type, $value ) {
	if ( ! is_scalar( $value ) ) {
		return null;
	}
	$value = trim( (string) $value );

	switch ( $type ) {
		case 'textarea':
			return mb_substr( sanitize_textarea_field( $value ), 0, 500 );

		case 'html':
			$allowed = array(
				'a'      => array( 'href' => true ),
				'strong' => array(),
				'em'     => array(),
				'br'     => array(),
			);
			return mb_substr( trim( wp_kses( $value, $allowed ) ), 0, 500 );

		case 'url':
			if ( '' === $value ) {
				return '';
			}
			if ( 0 === strpos( $value, '/' ) && 0 !== strpos( $value, '//' ) ) {
				$path = (string) preg_replace( '/[^A-Za-z0-9\-._~\/?#=&%+]/', '', $value );
				return '' === $path ? null : $path;
			}
			$url = esc_url_raw( $value, array( 'http', 'https', 'tel', 'mailto' ) );
			return '' === $url ? null : $url;

		case 'phone':
			$value = sanitize_text_field( $value );
			if ( '' === $value ) {
				return '';
			}
			return function_exists( 'akd_core_normalize_us_phone' ) && '' !== akd_core_normalize_us_phone( $value ) ? mb_substr( $value, 0, 30 ) : null;

		case 'whatsapp':
			if ( '' === $value ) {
				return '';
			}
			$digits = (string) preg_replace( '/[\s().\-]/', '', $value );
			return preg_match( '/^\+?[1-9]\d{7,14}$/', $digits ) ? '+' . ltrim( $digits, '+' ) : null;

		case 'email':
			if ( '' === $value ) {
				return '';
			}
			$email = sanitize_email( $value );
			return is_email( $email ) ? $email : null;

		case 'latitude':
		case 'longitude':
			if ( '' === $value ) {
				return '';
			}
			$limit = 'latitude' === $type ? 90 : 180;
			return is_numeric( $value ) && abs( (float) $value ) <= $limit ? (string) round( (float) $value, 6 ) : null;

		case 'topics':
			$topics = akd_core_parse_topics( $value );
			if ( ! $topics ) {
				return null;
			}
			$lines = array();
			foreach ( $topics as $key => $label ) {
				$lines[] = $key . ' | ' . $label;
			}
			return implode( "\n", $lines );

		case 'country':
			$value = strtoupper( $value );
			return preg_match( '/^[A-Z]{2}$/', $value ) ? $value : null;

		default:
			return mb_substr( sanitize_text_field( $value ), 0, 200 );
	}
}

/**
 * Sanitize the opening hours: per day both times empty (closed) or both HH:MM with opening before
 * closing. An invalid day keeps its previous hours.
 *
 * @param mixed $input    Raw hours.
 * @param array $previous Current hours.
 * @return array
 */
function akd_core_sanitize_hours( $input, $previous ) {
	$input = is_array( $input ) ? $input : array();
	$clean = array();
	foreach ( akd_core_weekdays() as $day => $names ) {
		$row    = isset( $input[ $day ] ) && is_array( $input[ $day ] ) ? $input[ $day ] : array();
		$opens  = isset( $row['opens'] ) && is_string( $row['opens'] ) ? trim( $row['opens'] ) : '';
		$closes = isset( $row['closes'] ) && is_string( $row['closes'] ) ? trim( $row['closes'] ) : '';
		$time   = '/^([01]\d|2[0-3]):[0-5]\d$/';

		$closed = '' === $opens && '' === $closes;
		$valid  = $closed || ( preg_match( $time, $opens ) && preg_match( $time, $closes ) && $opens < $closes );
		if ( $valid ) {
			$clean[ $day ] = array(
				'opens'  => $opens,
				'closes' => $closes,
			);
			continue;
		}

		$clean[ $day ] = $previous[ $day ];
		akd_core_settings_error(
			'hours-' . $day,
			/* translators: %s: day of the week. */
			sprintf( __( '%s: enter both an opening and a closing time (opening first), or leave both empty for a closed day. The previous hours were kept.', 'akd' ), $names['label'] )
		);
	}

	return $clean;
}

/**
 * Sanitize callback of the option. Unknown keys are dropped; an invalid or missing required value
 * keeps the previous value and shows an error on the settings page.
 *
 * @param mixed $input Submitted values.
 * @return array
 */
function akd_core_sanitize_settings( $input ) {
	$previous = akd_core_settings();
	if ( ! is_array( $input ) ) {
		return $previous;
	}

	$clean = array();
	foreach ( akd_core_settings_sections() as $section ) {
		foreach ( $section['fields'] as $key => $field ) {
			if ( 'hours' === $field['type'] ) {
				$clean[ $key ] = isset( $input[ $key ] ) ? akd_core_sanitize_hours( $input[ $key ], $previous[ $key ] ) : $previous[ $key ];
				continue;
			}
			if ( ! array_key_exists( $key, $input ) ) {
				$clean[ $key ] = $previous[ $key ];
				continue;
			}

			$value = akd_core_sanitize_setting_value( $field['type'], $input[ $key ] );
			if ( null === $value || ( '' === $value && ! empty( $field['required'] ) ) ) {
				$clean[ $key ] = $previous[ $key ];
				akd_core_settings_error(
					$key,
					/* translators: %s: field label. */
					sprintf( __( '%s: the value is empty or not valid. The previous value was kept.', 'akd' ), $field['label'] )
				);
				continue;
			}
			$clean[ $key ] = $value;
		}
	}

	return $clean;
}

/**
 * Purge the page cache (WP Super Cache) and the in-memory service catalog, so a change made in
 * wp-admin shows on every cached page at once.
 *
 * @return void
 */
function akd_core_purge_page_cache() {
	wp_cache_delete( 'catalog', 'akd_core' );
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
}
add_action( 'add_option_' . AKD_CORE_SETTINGS_OPTION, 'akd_core_purge_page_cache' );
add_action( 'update_option_' . AKD_CORE_SETTINGS_OPTION, 'akd_core_purge_page_cache' );

/**
 * Add Settings → An Khang Dental settings, with its sections and fields.
 *
 * @return void
 */
function akd_core_add_settings_page() {
	add_options_page(
		__( 'An Khang Dental settings', 'akd' ),
		__( 'An Khang Dental settings', 'akd' ),
		'manage_options',
		AKD_CORE_SETTINGS_PAGE,
		'akd_core_render_settings_page'
	);

	foreach ( akd_core_settings_sections() as $section_id => $section ) {
		add_settings_section(
			'akd-' . $section_id,
			$section['title'],
			static function () use ( $section ) {
				echo '<p>' . esc_html( $section['description'] ) . '</p>';
			},
			AKD_CORE_SETTINGS_PAGE
		);
		foreach ( $section['fields'] as $key => $field ) {
			add_settings_field(
				'akd-setting-' . $key,
				$field['label'],
				'akd_core_render_setting_field',
				AKD_CORE_SETTINGS_PAGE,
				'akd-' . $section_id,
				array(
					'key'       => $key,
					'field'     => $field,
					'label_for' => 'hours' === $field['type'] ? '' : 'akd-setting-' . $key,
				)
			);
		}
	}
}
add_action( 'admin_menu', 'akd_core_add_settings_page' );

/**
 * Render one field.
 *
 * @param array $args key, field.
 * @return void
 */
function akd_core_render_setting_field( $args ) {
	$key      = (string) $args['key'];
	$field    = (array) $args['field'];
	$settings = akd_core_settings();
	$name     = AKD_CORE_SETTINGS_OPTION . '[' . $key . ']';
	$id       = 'akd-setting-' . $key;

	if ( 'hours' === $field['type'] ) {
		akd_core_render_hours_field( $settings['hours'] );
		return;
	}

	$value = (string) $settings[ $key ];
	if ( in_array( $field['type'], array( 'textarea', 'html', 'topics' ), true ) ) {
		printf(
			'<textarea class="large-text" rows="%1$d" id="%2$s" name="%3$s" maxlength="%4$d"%5$s>%6$s</textarea>',
			'topics' === $field['type'] ? 5 : 3,
			esc_attr( $id ),
			esc_attr( $name ),
			'topics' === $field['type'] ? 1200 : 500,
			! empty( $field['required'] ) ? ' required' : '',
			esc_textarea( $value )
		);
	} else {
		$types = array(
			'email'     => 'email',
			'phone'     => 'tel',
			'whatsapp'  => 'tel',
			'latitude'  => 'text',
			'longitude' => 'text',
		);
		printf(
			'<input type="%1$s" class="%2$s" id="%3$s" name="%4$s" value="%5$s"%6$s>',
			esc_attr( isset( $types[ $field['type'] ] ) ? $types[ $field['type'] ] : 'text' ),
			esc_attr( in_array( $field['type'], array( 'country', 'latitude', 'longitude' ), true ) ? 'small-text' : 'regular-text' ),
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( $value ),
			! empty( $field['required'] ) ? ' required' : ''
		);
	}
	if ( ! empty( $field['description'] ) ) {
		echo '<p class="description">' . esc_html( $field['description'] ) . '</p>';
	}
}

/**
 * Render the opening hours table (one row per day, two time inputs).
 *
 * @param array $hours Current hours by day.
 * @return void
 */
function akd_core_render_hours_field( $hours ) {
	?>
	<table class="widefat striped" style="max-width:32em">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Day', 'akd' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Opens', 'akd' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Closes', 'akd' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( akd_core_weekdays() as $day => $names ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $names['label'] ); ?></th>
					<?php foreach ( array( 'opens', 'closes' ) as $part ) : ?>
						<td>
							<label class="screen-reader-text" for="<?php echo esc_attr( 'akd-hours-' . $day . '-' . $part ); ?>">
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: day of the week, 2: "opens" or "closes". */
										__( '%1$s, %2$s', 'akd' ),
										$names['label'],
										'opens' === $part ? __( 'opens', 'akd' ) : __( 'closes', 'akd' )
									)
								);
								?>
							</label>
							<input type="time" id="<?php echo esc_attr( 'akd-hours-' . $day . '-' . $part ); ?>" name="<?php echo esc_attr( AKD_CORE_SETTINGS_OPTION . '[hours][' . $day . '][' . $part . ']' ); ?>" value="<?php echo esc_attr( $hours[ $day ][ $part ] ); ?>" step="900">
						</td>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Shortcodes that print these settings and the service prices (reference table on the page).
 *
 * @return array<string, string> Example => what it prints.
 */
function akd_core_settings_shortcode_help() {
	return array(
		'[akd_phone]'                                  => __( 'Phone number as a call link. Options: link="no" (plain text), text="Call {phone}", format="tel" (only the tel: address, for a link you write yourself).', 'akd' ),
		'[akd_address]'                                => __( 'Full address. Option: part="street" or part="city".', 'akd' ),
		'[akd_clinic_name]'                            => __( 'Clinic name.', 'akd' ),
		'[akd_hours]'                                  => __( 'Opening hours table.', 'akd' ),
		'[akd_open_days]'                              => __( 'Open days in words, for example "Monday to Saturday".', 'akd' ),
		'[akd_open_time day="monday"]'                 => __( 'Opening time of a day, for example 8:00 AM.', 'akd' ),
		'[akd_close_time day="saturday"]'              => __( 'Closing time of a day, for example 2:00 PM.', 'akd' ),
		'[akd_clinic_info]'                            => __( 'Address and phone as an icon list.', 'akd' ),
		'[akd_map]'                                    => __( 'Map that loads after a click.', 'akd' ),
		'[akd_price service="teeth-whitening"]'        => __( 'Starting price of a service (Services → edit → Service details → Starting price).', 'akd' ),
		'[akd_price item="clear-aligners"]'            => __( 'Price of a line in the "Other prices" list of a service.', 'akd' ),
		'[akd_booking_form service="teeth-whitening"]' => __( 'Appointment form, optionally with a service selected.', 'akd' ),
		'[akd_contact_form]'                           => __( 'Contact form.', 'akd' ),
	);
}

/**
 * Render the settings page.
 *
 * @return void
 */
function akd_core_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<p><?php esc_html_e( 'One place for the clinic details and the fixed wording of the header, footer, service pages and articles. Services and their prices are edited in Services.', 'akd' ); ?></p>
		<form action="options.php" method="post">
			<?php
			settings_fields( AKD_CORE_SETTINGS_OPTION );
			do_settings_sections( AKD_CORE_SETTINGS_PAGE );
			submit_button();
			?>
		</form>

		<h2><?php esc_html_e( 'Shortcodes for page content', 'akd' ); ?></h2>
		<p><?php esc_html_e( 'Use them in Elementor (Heading, Text Editor, HTML or Shortcode widgets) and in the block editor (Shortcode block or inside a paragraph). They always show the current values from this page and from Services.', 'akd' ); ?></p>
		<table class="widefat striped" style="max-width:60em">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Shortcode', 'akd' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Prints', 'akd' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( akd_core_settings_shortcode_help() as $code => $help ) : ?>
					<tr>
						<td><code><?php echo esc_html( $code ); ?></code></td>
						<td><?php echo esc_html( $help ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

/**
 * "Settings" link next to the plugin on the Plugins screen.
 *
 * @param string[] $links Action links.
 * @return string[]
 */
function akd_core_settings_action_link( $links ) {
	array_unshift(
		$links,
		sprintf( '<a href="%1$s">%2$s</a>', esc_url( admin_url( 'options-general.php?page=' . AKD_CORE_SETTINGS_PAGE ) ), esc_html__( 'Settings', 'akd' ) )
	);
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( AKD_CORE_FILE ), 'akd_core_settings_action_link' );
