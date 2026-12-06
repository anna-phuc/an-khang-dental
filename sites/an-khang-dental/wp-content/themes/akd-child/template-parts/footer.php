<?php
/**
 * Site footer: about + logo, Visit us (address, phone, hours), Explore (main menu, top level),
 * Dental tips (one-row newsletter from akd-core), then the demo line and the footer menu.
 * Then the Back to top button (shown by motion.js) and, below 768 px, the fixed action bar
 * (Call, WhatsApp, contextual button).
 *
 * @package Akd_Child
 */

defined( 'ABSPATH' ) || exit;

$akd_info  = akd_child_business();
$akd_cta   = akd_child_actionbar_cta();
$akd_about = akd_child_setting( 'footer_about', __( 'Gentle, transparent dental care for families in San Jose. Same-week appointments available.', 'akd' ) );
?>
<footer class="akd-footer">
	<div class="akd-wrap akd-footer__grid">
		<div class="akd-footer__about">
			<?php akd_child_the_brand( 'footer' ); ?>
			<?php if ( '' !== $akd_about ) : ?>
				<p class="akd-footer__muted"><?php echo wp_kses( $akd_about, akd_child_footer_kses() ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( $akd_info ) : ?>
			<div class="akd-footer__visit">
				<h2 class="akd-footer__title"><?php echo esc_html( akd_child_setting( 'footer_visit_title', __( 'Visit us', 'akd' ) ) ); ?></h2>
				<address class="akd-footer__address">
					<span><?php echo esc_html( $akd_info['street'] ); ?></span>
					<span><?php echo esc_html( sprintf( '%1$s, %2$s %3$s', $akd_info['city'], $akd_info['region'], $akd_info['postal_code'] ) ); ?></span>
					<a href="<?php echo esc_url( 'tel:' . $akd_info['phone_e164'] ); ?>"><?php echo esc_html( $akd_info['phone_display'] ); ?></a>
				</address>
				<table class="akd-hours">
					<caption class="akd-sr-only"><?php esc_html_e( 'Opening hours', 'akd' ); ?></caption>
					<tbody>
						<?php foreach ( $akd_info['hours'] as $akd_row ) : ?>
							<tr>
								<th scope="row"><?php echo esc_html( $akd_row['short'] ); ?></th>
								<td><?php echo esc_html( akd_core_hours_text( $akd_row ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>

		<nav class="akd-footer__explore" aria-labelledby="akd-footer-explore">
			<h2 class="akd-footer__title" id="akd-footer-explore"><?php echo esc_html( akd_child_setting( 'footer_explore_title', __( 'Explore', 'akd' ) ) ); ?></h2>
			<?php akd_child_menu( 'menu-1', 'akd-footer__list', 1, 'explore' ); ?>
		</nav>

		<div class="akd-footer__news">
			<h2 class="akd-footer__title"><?php echo esc_html( akd_child_setting( 'footer_news_title', __( 'Dental tips in your inbox', 'akd' ) ) ); ?></h2>
			<?php
			if ( function_exists( 'akd_core_newsletter_form' ) ) {
				echo akd_core_newsletter_form( array( 'variant' => 'dark' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- form markup escaped in akd-core/templates/newsletter-form.php.
			}
			?>
		</div>
	</div>

	<div class="akd-footer__bottom">
		<div class="akd-wrap akd-footer__bottom-inner">
			<p class="akd-footer__demo"><?php esc_html_e( 'Portfolio demo website – not a real clinic', 'akd' ); ?></p>
			<nav aria-label="<?php esc_attr_e( 'Footer', 'akd' ); ?>">
				<?php akd_child_menu( 'footer', 'akd-footer__menu', 1, 'footer', 'footer' ); ?>
			</nav>
		</div>
	</div>
</footer>

<button class="akd-to-top" type="button" aria-label="<?php esc_attr_e( 'Back to top', 'akd' ); ?>" hidden><?php akd_child_the_icon( 'arrow-up' ); ?></button>

<?php if ( $akd_info ) : ?>
<div class="akd-actionbar" role="region" aria-label="<?php esc_attr_e( 'Quick actions', 'akd' ); ?>">
	<a class="akd-actionbar__call" href="<?php echo esc_url( 'tel:' . $akd_info['phone_e164'] ); ?>" aria-label="<?php /* translators: 1: clinic name, 2: clinic phone number. */ echo esc_attr( sprintf( __( 'Call %1$s, %2$s', 'akd' ), $akd_info['name'], $akd_info['phone_display'] ) ); ?>"><?php akd_child_the_icon( 'phone' ); ?></a>
	<?php if ( '' !== $akd_info['whatsapp_url'] ) : ?>
		<a class="akd-actionbar__wa" href="<?php echo esc_url( $akd_info['whatsapp_url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'Chat on WhatsApp (opens in a new tab)', 'akd' ); ?>"><?php akd_child_the_icon( 'message-circle' ); ?></a>
	<?php endif; ?>
	<a class="akd-btn" href="<?php echo esc_url( $akd_cta['url'] ); ?>"><?php akd_child_the_icon( $akd_cta['icon'] ); ?><?php echo esc_html( $akd_cta['label'] ); ?></a>
</div>
<?php endif; ?>
