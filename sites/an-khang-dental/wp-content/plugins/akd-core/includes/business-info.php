<?php
/**
 * Clinic details – one source for the header top bar, the footer, the mobile action bar, the
 * booking form, the Contact page, the data shortcodes and the Dentist JSON-LD. The values come from
 * Settings → An Khang Dental settings (includes/settings.php); the defaults are the fictional clinic
 * the site was built with (555-01xx is a reserved fictional range).
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Clinic name, address, phone and opening hours.
 *
 * @return array{
 *     name: string,
 *     street: string,
 *     city: string,
 *     region: string,
 *     postal_code: string,
 *     country: string,
 *     phone_display: string,
 *     phone_e164: string,
 *     whatsapp_url: string,
 *     email: string,
 *     price_range: string,
 *     latitude: string,
 *     longitude: string,
 *     hours: array<int, array{label: string, short: string, days: string[], opens: string, closes: string}>
 * }
 */
function akd_core_business_info() {
	$settings = akd_core_settings();
	$whatsapp = (string) preg_replace( '/\D/', '', (string) $settings['whatsapp'] );

	$info = array(
		'name'          => (string) $settings['name'],
		'street'        => (string) $settings['street'],
		'city'          => (string) $settings['city'],
		'region'        => (string) $settings['region'],
		'postal_code'   => (string) $settings['postal_code'],
		'country'       => (string) $settings['country'],
		'phone_display' => (string) $settings['phone'],
		'phone_e164'    => function_exists( 'akd_core_normalize_us_phone' ) ? akd_core_normalize_us_phone( (string) $settings['phone'] ) : '',
		'whatsapp_url'  => '' !== $whatsapp ? 'https://wa.me/' . $whatsapp : '',
		'email'         => (string) $settings['email'],
		'price_range'   => (string) $settings['price_range'],
		'latitude'      => (string) $settings['latitude'],
		'longitude'     => (string) $settings['longitude'],
		'hours'         => akd_core_hours_rows( $settings['hours'] ),
	);

	/**
	 * Filter the clinic details.
	 *
	 * @param array $info Clinic details.
	 */
	return (array) apply_filters( 'akd_core_business_info', $info );
}

/**
 * Group the days of the week into rows: consecutive days with the same hours share a row
 * ("Monday–Friday" / "Mon–Fri"); a single day keeps its full name in both labels.
 *
 * @param array $hours Hours by day key (monday…sunday) => {opens, closes}.
 * @return array<int, array{label: string, short: string, days: string[], opens: string, closes: string}>
 */
function akd_core_hours_rows( $hours ) {
	$weekdays = akd_core_weekdays();
	$groups   = array();
	$current  = null;

	foreach ( array_keys( $weekdays ) as $day ) {
		$opens  = isset( $hours[ $day ]['opens'] ) ? (string) $hours[ $day ]['opens'] : '';
		$closes = isset( $hours[ $day ]['closes'] ) ? (string) $hours[ $day ]['closes'] : '';
		if ( null !== $current && $current['opens'] === $opens && $current['closes'] === $closes ) {
			$current['keys'][] = $day;
			continue;
		}
		if ( null !== $current ) {
			$groups[] = $current;
		}
		$current = array(
			'keys'   => array( $day ),
			'opens'  => $opens,
			'closes' => $closes,
		);
	}
	$groups[] = $current;

	$rows = array();
	foreach ( $groups as $group ) {
		$first = $weekdays[ reset( $group['keys'] ) ];
		$last  = $weekdays[ end( $group['keys'] ) ];
		$range = count( $group['keys'] ) > 1;

		$rows[] = array(
			/* translators: 1: first day, 2: last day of a range of days with the same opening hours. */
			'label'  => $range ? sprintf( _x( '%1$s–%2$s', 'range of days', 'akd' ), $first['label'], $last['label'] ) : $first['label'],
			/* translators: 1: first day, 2: last day (short names). */
			'short'  => $range ? sprintf( _x( '%1$s–%2$s', 'range of days', 'akd' ), $first['short'], $last['short'] ) : $first['label'],
			'days'   => array_map(
				static function ( $key ) use ( $weekdays ) {
					return $weekdays[ $key ]['name'];
				},
				$group['keys']
			),
			'opens'  => $group['opens'],
			'closes' => $group['closes'],
		);
	}

	return $rows;
}

/**
 * Human time range for an opening-hours row, e.g. "8:00 AM–6:00 PM" or "Closed".
 *
 * @param array $row One row of akd_core_business_info()['hours'].
 * @return string
 */
function akd_core_hours_text( $row ) {
	if ( empty( $row['opens'] ) || empty( $row['closes'] ) ) {
		return __( 'Closed', 'akd' );
	}
	$opens  = akd_core_time_text( (string) $row['opens'] );
	$closes = akd_core_time_text( (string) $row['closes'] );
	if ( '' === $opens || '' === $closes ) {
		return '';
	}

	return $opens . '–' . $closes;
}

/**
 * "08:00" → "8:00 AM".
 *
 * @param string $time HH:MM.
 * @return string '' when not a time.
 */
function akd_core_time_text( $time ) {
	$date = DateTimeImmutable::createFromFormat( '!H:i', (string) $time );
	return $date ? $date->format( 'g:i A' ) : '';
}

/**
 * Day keys (monday…sunday) the clinic is open, in week order.
 *
 * @return string[]
 */
function akd_core_open_days() {
	$hours = akd_core_settings()['hours'];
	$open  = array();
	foreach ( array_keys( akd_core_weekdays() ) as $day ) {
		if ( '' !== $hours[ $day ]['opens'] && '' !== $hours[ $day ]['closes'] ) {
			$open[] = $day;
		}
	}
	return $open;
}

/**
 * Whether the clinic is open on a day.
 *
 * @param string $day Day key (monday…sunday).
 * @return bool
 */
function akd_core_is_open_on( $day ) {
	return in_array( $day, akd_core_open_days(), true );
}

/**
 * Open days in words, e.g. "Monday to Saturday" or "Monday to Wednesday and Friday".
 *
 * @return string
 */
function akd_core_open_days_text() {
	$weekdays = akd_core_weekdays();
	$open     = akd_core_open_days();
	$keys     = array_keys( $weekdays );
	$parts    = array();
	$run      = array();

	foreach ( $keys as $index => $day ) {
		if ( in_array( $day, $open, true ) ) {
			$run[] = $day;
		}
		if ( $run && ( ! in_array( $day, $open, true ) || count( $keys ) - 1 === $index ) ) {
			$parts[] = count( $run ) > 1
				/* translators: 1: first day, 2: last day, as in "Monday to Saturday". */
				? sprintf( _x( '%1$s to %2$s', 'open days', 'akd' ), $weekdays[ reset( $run ) ]['label'], $weekdays[ end( $run ) ]['label'] )
				: $weekdays[ $run[0] ]['label'];
			$run = array();
		}
	}

	return $parts ? wp_sprintf( '%l', $parts ) : '';
}

/**
 * Closed days in words, plural, e.g. "Sundays" or "Saturdays and Sundays".
 *
 * @return string '' when the clinic is open every day.
 */
function akd_core_closed_days_text() {
	$open   = akd_core_open_days();
	$closed = array();
	foreach ( akd_core_weekdays() as $day => $names ) {
		if ( ! in_array( $day, $open, true ) ) {
			$closed[] = $names['plural'];
		}
	}
	return $closed ? wp_sprintf( '%l', $closed ) : '';
}
