<?php
/**
 * Contact form markup. Variables come from akd_core_contact_shortcode() in $view.
 *
 * @package Akd_Core
 *
 * @var array $view
 */

defined( 'ABSPATH' ) || exit;

$akd_values = $view['values'];
$akd_errors = $view['errors'];
$akd_val    = static function ( $key, $fallback = '' ) use ( $akd_values ) {
	return isset( $akd_values[ $key ] ) && is_scalar( $akd_values[ $key ] ) ? (string) $akd_values[ $key ] : $fallback;
};
$akd_err    = static function ( $key ) use ( $akd_errors ) {
	return isset( $akd_errors[ $key ] ) ? (string) $akd_errors[ $key ] : '';
};
?>
<div class="akd-form-card akd-contact" id="akd-contact">
	<?php if ( '' !== $view['title'] ) : ?>
		<h2 id="akd-contact-title"><?php echo esc_html( $view['title'] ); ?></h2>
	<?php endif; ?>
	<?php if ( '' !== $view['intro'] ) : ?>
		<p class="akd-form-intro"><?php echo esc_html( $view['intro'] ); ?></p>
	<?php endif; ?>
	<form class="akd-form" id="akd-contact-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" novalidate<?php echo '' !== $view['title'] ? ' aria-labelledby="akd-contact-title"' : ' aria-label="' . esc_attr__( 'Send us a message', 'akd' ) . '"'; ?>>
		<?php
		akd_core_form_status( 'contact', 1, $view['state'], $view['success'], $view['next'], $view['labels'] );
		akd_core_form_hidden_fields( 'contact' );
		?>
		<div class="akd-form-grid akd-form-grid--2">
			<?php
			akd_core_form_field(
				array(
					'form'     => 'contact',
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
					'form'     => 'contact',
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
					'form'    => 'contact',
					'name'    => 'topic',
					'label'   => $view['labels']['topic'],
					'type'    => 'select',
					'value'   => $akd_val( 'topic', 'general' ),
					'error'   => $akd_err( 'topic' ),
					'options' => $view['topics'],
					'class'   => 'akd-full',
				)
			);
			akd_core_form_field(
				array(
					'form'     => 'contact',
					'name'     => 'message',
					'label'    => $view['labels']['message'],
					'type'     => 'textarea',
					'required' => true,
					'value'    => $akd_val( 'message' ),
					'error'    => $akd_err( 'message' ),
					'hint'     => __( '20 to 2,000 characters. Please do not include medical details.', 'akd' ),
					'attrs'    => array(
						'minlength' => 20,
						'maxlength' => 2000,
						'rows'      => 6,
					),
					'class'    => 'akd-full',
				)
			);
			akd_core_form_field(
				array(
					'form'     => 'contact',
					'name'     => 'consent',
					/* translators: %s: clinic name. */
					'label'    => akd_core_consent_label( sprintf( __( 'I agree that %s may reply to this message.', 'akd' ), akd_core_business_info()['name'] ) ),
					'type'     => 'checkbox',
					'required' => true,
					'value'    => $akd_val( 'consent' ),
					'error'    => $akd_err( 'consent' ),
					'class'    => 'akd-full',
				)
			);
			?>
			<div class="akd-full">
				<button class="akd-btn" type="submit">
					<?php echo wp_kses( akd_core_icon( 'mail' ), akd_core_icon_kses() ); ?>
					<span class="akd-btn__label"><?php esc_html_e( 'Send message', 'akd' ); ?></span>
				</button>
			</div>
		</div>
	</form>
</div>
