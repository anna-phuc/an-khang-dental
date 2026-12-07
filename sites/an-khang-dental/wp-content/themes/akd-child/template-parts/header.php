<?php
/**
 * Site header: dark top bar (≥ 1024 px: hours + phone), sticky bar with the logo, the main menu
 * (`menu-1`, Services dropdown on hover and :focus-within), "Book now", and below 1024 px a
 * "Menu" button (<details>, works without JavaScript).
 *
 * @package Akd_Child
 */

defined( 'ABSPATH' ) || exit;

$akd_info  = akd_child_business();
$akd_hours = akd_child_hours_summary();
$akd_book  = akd_child_setting_url( 'book_url' );
$akd_label = akd_child_setting( 'book_label', __( 'Book now', 'akd' ) );
?>
<?php if ( $akd_info ) : ?>
<div class="akd-topbar" role="region" aria-label="<?php esc_attr_e( 'Opening hours and phone', 'akd' ); ?>">
	<div class="akd-wrap">
		<?php if ( '' !== $akd_hours ) : ?>
			<span><?php akd_child_the_icon( 'clock', 'akd-icon--sm' ); ?><?php echo esc_html( $akd_hours ); ?></span>
		<?php endif; ?>
		<a href="<?php echo esc_url( 'tel:' . $akd_info['phone_e164'] ); ?>"><?php akd_child_the_icon( 'phone', 'akd-icon--sm' ); ?><?php echo esc_html( $akd_info['phone_display'] ); ?></a>
	</div>
</div>
<?php endif; ?>
<header class="akd-header">
	<div class="akd-wrap akd-header__inner">
		<?php akd_child_the_brand(); ?>

		<nav class="akd-nav" aria-label="<?php esc_attr_e( 'Main', 'akd' ); ?>">
			<?php akd_child_menu( 'menu-1', 'akd-nav__list', 2, 'desktop' ); ?>
		</nav>

		<a class="akd-btn akd-header__cta" href="<?php echo esc_url( $akd_book ); ?>"><?php echo esc_html( $akd_label ); ?></a>

		<details class="akd-mnav">
			<summary>
				<?php akd_child_the_icon( 'menu', 'akd-mnav__open' ); ?>
				<?php akd_child_the_icon( 'close', 'akd-mnav__close' ); ?>
				<span><?php esc_html_e( 'Menu', 'akd' ); ?></span>
			</summary>
			<nav class="akd-mnav__panel" aria-label="<?php esc_attr_e( 'Main (mobile)', 'akd' ); ?>">
				<?php akd_child_menu( 'menu-1', 'akd-mnav__list', 2, 'mobile' ); ?>
				<a class="akd-btn akd-btn--block" href="<?php echo esc_url( $akd_book ); ?>"><?php echo esc_html( $akd_label ); ?></a>
			</nav>
		</details>
	</div>
</header>
