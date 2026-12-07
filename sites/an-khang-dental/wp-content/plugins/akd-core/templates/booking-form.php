<?php
/**
 * Booking form markup. Variables come from akd_core_booking_shortcode() in $view.
 *
 * @package Akd_Core
 *
 * @var array $view
 */

defined( 'ABSPATH' ) || exit;

$akd_values = $view['values'];
$akd_errors = $view['errors'];
$akd_val    = static function ( $key ) use ( $akd_values ) {
	return isset( $akd_values[ $key ] ) && is_scalar( $akd_values[ $key ] ) ? (string) $akd_values[ $key ] : '';
};
$akd_err    = static function ( $key ) use ( $akd_errors ) {
	return isset( $akd_errors[ $key ] ) ? (string) $akd_errors[ $key ] : '';
};

$akd_options      = array( '' => __( 'Select a service', 'akd' ) );
$akd_option_attrs = array();
foreach ( akd_core_service_catalog() as $akd_key => $akd_service ) {
	$akd_options[ $akd_key ]      = $akd_service['label'];
	$akd_option_attrs[ $akd_key ] = array( 'data-price' => (int) $akd_service['price_from'] );
}

/* translators: %s: starting price such as $4,800 (filled in by JavaScript). */
$akd_template = __( 'Starting from %s – final price confirmed after your exam.', 'akd' );
?>
<div class="akd-form-card akd-booking" id="akd-booking">
	<?php if ( '' !== $view['title'] ) : ?>
		<h2 id="akd-book-title"><?php echo esc_html( $view['title'] ); ?></h2>
	<?php endif; ?>
	<?php if ( '' !== $view['intro'] ) : ?>
		<p class="akd-form-intro"><?php echo esc_html( $view['intro'] ); ?></p>
	<?php endif; ?>
	<form class="akd-form" id="akd-booking-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" novalidate<?php echo '' !== $view['title'] ? ' aria-labelledby="akd-book-title"' : ' aria-label="' . esc_attr__( 'Request an appointment', 'akd' ) . '"'; ?>>
		<?php
		akd_core_form_status( 'booking', 1, $view['state'], $view['success'], $view['next'], $view['labels'] );
		akd_core_form_hidden_fields( 'booking' );
		?>
		<div class="akd-form-grid akd-form-grid--2">
			<?php
			akd_core_form_field(
				array(
					'form'     => 'booking',
					'name'     => 'name',
					'label'    => $view['labels']['name'],
					'required' => true,
					'value'    => $akd_val( 'name' ),
					'error'    => $akd_err( 'name' ),
					'attrs'    => array(
						'autocomplete' => 'name',
						'minlength'    => 2,
						'maxlength'    => 80,
					),
				)
			);
			akd_core_form_field(
				array(
					'form'     => 'booking',
					'name'     => 'email',
					'label'    => $view['labels']['email'],
					'type'     => 'email',
					'required' => true,
					'value'    => $akd_val( 'email' ),
					'error'    => $akd_err( 'email' ),
					'attrs'    => array(
						'autocomplete' => 'email',
						'maxlength'    => 100,
					),
				)
			);
			akd_core_form_field(
				array(
					'form'     => 'booking',
					'name'     => 'phone',
					'label'    => $view['labels']['phone'],
					'type'     => 'tel',
					'required' => true,
					'value'    => $akd_val( 'phone' ),
					'error'    => $akd_err( 'phone' ),
					'hint'     => __( 'US number, for example (415) 555-0132.', 'akd' ),
					'attrs'    => array(
						'autocomplete' => 'tel',
						'inputmode'    => 'tel',
						'maxlength'    => 25,
						'pattern'      => '[0-9()+.\- ]{10,25}',
					),
				)
			);
			akd_core_form_field(
				array(
					'form'     => 'booking',
					'name'     => 'preferred_date',
					'label'    => $view['labels']['preferred_date'],
					'type'     => 'date',
					'required' => true,
					'value'    => $akd_val( 'preferred_date' ),
					'error'    => $akd_err( 'preferred_date' ),
					/* translators: %s: open days such as "Monday to Saturday" (from the opening hours). */
					'hint'     => '' !== akd_core_open_days_text() ? sprintf( __( 'We are open %s.', 'akd' ), akd_core_open_days_text() ) : '',
					'attrs'    => array(
						'min'                     => $view['range']['min'],
						'max'                     => $view['range']['max'],
						// Closed weekdays for the date picker (form-controls.js); the server checks them again.
						'data-akd-fc-closed-days' => '' !== akd_core_booking_closed_weekdays() ? akd_core_booking_closed_weekdays() : false,
					),
				)
			);
			akd_core_form_field(
				array(
					'form'         => 'booking',
					'name'         => 'service',
					'label'        => $view['labels']['service'],
					'type'         => 'select',
					'required'     => true,
					'value'        => $akd_val( 'service' ),
					'error'        => $akd_err( 'service' ),
					'options'      => $akd_options,
					'option_attrs' => $akd_option_attrs,
					'class'        => 'akd-full',
				)
			);
			?>
			<div class="akd-full">
				<p class="akd-estimate">
					<?php echo wp_kses( akd_core_icon( 'tag' ), akd_core_icon_kses() ); ?>
					<span id="akd-book-estimate" aria-live="polite" data-template="<?php echo esc_attr( $akd_template ); ?>" data-empty="<?php echo esc_attr__( 'Choose a service to see its starting price.', 'akd' ); ?>"><?php echo esc_html( $view['estimate'] ); ?></span>
				</p>
			</div>
			<?php
			akd_core_form_field(
				array(
					'form'  => 'booking',
					'name'  => 'notes',
					'label' => $view['labels']['notes'],
					'type'  => 'textarea',
					'value' => $akd_val( 'notes' ),
					'error' => $akd_err( 'notes' ),
					'hint'  => __( 'Do not include medical details. We will ask what we need at your visit.', 'akd' ),
					'attrs' => array(
						'maxlength' => 1000,
						'rows'      => 4,
					),
					'class' => 'akd-full',
				)
			);
			akd_core_form_field(
				array(
					'form'     => 'booking',
					'name'     => 'consent',
					/* translators: %s: clinic name. */
					'label'    => akd_core_consent_label( sprintf( __( 'I agree that %s may contact me about this request.', 'akd' ), akd_core_business_info()['name'] ) ),
					'type'     => 'checkbox',
					'required' => true,
					'value'    => $akd_val( 'consent' ),
					'error'    => $akd_err( 'consent' ),
					'class'    => 'akd-full',
				)
			);
			?>
			<div class="akd-full">
				<button class="akd-btn akd-btn--block" type="submit" data-sending="<?php esc_attr_e( 'Sending…', 'akd' ); ?>">
					<?php echo wp_kses( akd_core_icon( 'calendar-check' ), akd_core_icon_kses() ); ?>
					<span class="akd-btn__label"><?php esc_html_e( 'Request appointment', 'akd' ); ?></span>
				</button>
			</div>
		</div>
	</form>
</div>
