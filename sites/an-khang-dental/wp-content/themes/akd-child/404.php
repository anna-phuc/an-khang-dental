<?php
/**
 * 404 page: English message, one-row search (input + button, same height), "Back to home" and
 * "Contact us".
 *
 * @package Akd_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();

$akd_contact = get_page_by_path( 'contact' );
?>
<main class="akd-main akd-notfound">
	<div class="akd-wrap">
		<p class="akd-notfound__code" aria-hidden="true" data-code="404"></p>
		<h1><?php esc_html_e( "We couldn't find that page", 'akd' ); ?></h1>
		<p class="akd-lead"><?php esc_html_e( 'The link may be out of date, or the page may have moved. Try a search, or head back to the home page.', 'akd' ); ?></p>

		<form class="akd-notfound__search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="akd-sr-only" for="akd-404-search"><?php esc_html_e( 'Search the site', 'akd' ); ?></label>
			<div class="akd-one-row">
				<input class="akd-input" type="search" id="akd-404-search" name="s" placeholder="<?php esc_attr_e( 'Search the site', 'akd' ); ?>">
				<button class="akd-btn" type="submit"><?php akd_child_the_icon( 'search' ); ?><?php esc_html_e( 'Search', 'akd' ); ?></button>
			</div>
		</form>

		<div class="akd-btn-row">
			<a class="akd-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'akd' ); ?></a>
			<?php if ( $akd_contact instanceof WP_Post && 'publish' === $akd_contact->post_status ) : ?>
				<a class="akd-btn akd-btn--secondary" href="<?php echo esc_url( get_permalink( $akd_contact ) ); ?>"><?php esc_html_e( 'Contact us', 'akd' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</main>
<?php
get_footer();
