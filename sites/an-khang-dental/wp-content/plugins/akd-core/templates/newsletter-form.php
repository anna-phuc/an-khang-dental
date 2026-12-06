<?php
/**
 * One-row newsletter form markup. Variables come from akd_core_newsletter_form() in $view.
 * Label on top; email input and Subscribe button on one row with the same height; note below.
 *
 * @package Akd_Core
 *
 * @var array $view
 */

defined( 'ABSPATH' ) || exit;

$akd_config    = akd_core_form_config( 'newsletter', $view['instance'] );
$akd_input_id  = $akd_config['prefix'] . '-email';
$akd_described = array( $akd_config['prefix'] . '-note' );
if ( '' !== $view['error'] ) {
	array_unshift( $akd_described, $akd_input_id . '-err' );
}
?>
<div class="akd-newsletter akd-newsletter--<?php echo esc_attr( $view['variant'] ); ?>" id="<?php echo esc_attr( $akd_config['anchor'] ); ?>">
	<form class="akd-newsletter__form" id="<?php echo esc_attr( $akd_config['id'] ); ?>" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" novalidate>
		<?php akd_core_form_hidden_fields( 'newsletter', $view['instance'] ); ?>
		<label class="akd-one-row-label" for="<?php echo esc_attr( $akd_input_id ); ?>"><?php esc_html_e( 'Email address', 'akd' ); ?><span class="akd-sr-only"> <?php esc_html_e( '(required)', 'akd' ); ?></span></label>
		<div class="akd-one-row">
			<input class="akd-input" type="email" id="<?php echo esc_attr( $akd_input_id ); ?>" name="email" value="<?php echo esc_attr( $view['value'] ); ?>" autocomplete="email" maxlength="100" required aria-describedby="<?php echo esc_attr( implode( ' ', $akd_described ) ); ?>"<?php echo '' !== $view['error'] ? ' aria-invalid="true"' : ''; ?>>
			<button class="akd-btn" type="submit"><?php esc_html_e( 'Subscribe', 'akd' ); ?></button>
		</div>
		<?php if ( '' !== $view['error'] ) : ?>
			<p class="akd-field-error" id="<?php echo esc_attr( $akd_input_id . '-err' ); ?>"><?php echo wp_kses( akd_core_icon( 'alert' ), akd_core_icon_kses() ); ?><span><?php echo esc_html( $view['error'] ); ?></span></p>
		<?php endif; ?>
		<p class="akd-one-row-note" id="<?php echo esc_attr( $akd_config['prefix'] . '-note' ); ?>"><?php esc_html_e( "We'll only use your email to send dental tips.", 'akd' ); ?></p>
		<?php akd_core_form_status( 'newsletter', $view['instance'], $view['state'], $view['success'], '', array( 'email' => __( 'Email address', 'akd' ) ) ); ?>
	</form>
</div>
