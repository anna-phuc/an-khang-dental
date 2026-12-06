<?php
/**
 * Single post: breadcrumb, title, author · date · reading time, featured image, 680 px reading
 * column (the booking call-to-action is a block at the end of the content), author box. Comments are off site-wide (akd-core), so no
 * comment template is loaded.
 *
 * @package Akd_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$akd_news = (int) get_option( 'page_for_posts' );
	?>
	<main class="akd-main akd-article">
		<article <?php post_class( 'akd-wrap akd-article__wrap' ); ?>>
			<header class="akd-article__header">
				<nav aria-label="<?php esc_attr_e( 'Breadcrumb', 'akd' ); ?>">
					<ol class="akd-crumbs">
						<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'akd' ); ?></a></li>
						<?php if ( $akd_news ) : ?>
							<li><a href="<?php echo esc_url( get_permalink( $akd_news ) ); ?>"><?php echo esc_html( get_the_title( $akd_news ) ); ?></a></li>
						<?php endif; ?>
						<li aria-current="page"><?php the_title(); ?></li>
					</ol>
				</nav>
				<h1><?php the_title(); ?></h1>
				<p class="akd-post-meta akd-post-meta--hero">
					<span><?php akd_child_the_icon( 'user', 'akd-icon--sm' ); ?><?php the_author(); ?></span>
					<span><?php akd_child_the_icon( 'calendar', 'akd-icon--sm' ); ?><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></span>
					<span><?php akd_child_the_icon( 'clock', 'akd-icon--sm' ); ?><?php echo esc_html( akd_child_reading_time() ); ?></span>
				</p>
				<?php
				if ( has_post_thumbnail() ) {
					the_post_thumbnail(
						'large',
						array(
							'class'         => 'akd-article__img',
							'loading'       => 'eager',
							'fetchpriority' => 'high',
							'decoding'      => 'async',
							'sizes'         => '(min-width: 1040px) 960px, calc(100vw - 40px)',
						)
					);
				}
				?>
			</header>

			<?php
			// Booking box: the "Booking call-to-action" block (akd-core) that ends the article, edited in
			// the block editor (untouched text follows Settings → An Khang Dental settings). It is printed
			// in the footer, next to the author box. An article without that block gets the box from Settings.
			$akd_cta_block  = akd_child_closing_cta_block();
			$akd_cta_filter = $akd_cta_block ? akd_child_hold_back_closing_cta( get_post() ) : null;
			?>
			<div class="akd-prose akd-article__content">
				<?php the_content(); ?>
			</div>
			<?php
			if ( $akd_cta_filter ) {
				remove_filter( 'pre_render_block', $akd_cta_filter, 10 );
			}
			?>

			<footer class="akd-article__footer">
				<?php if ( $akd_cta_block ) : ?>
					<?php echo render_block( $akd_cta_block ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- block output, escaped by its render callback. ?>
				<?php elseif ( ! has_block( 'akd/post-cta' ) ) : ?>
					<div class="akd-cta-card">
						<h2><?php echo esc_html( akd_child_setting( 'post_cta_title', __( 'Have a question about your own teeth?', 'akd' ) ) ); ?></h2>
						<?php $akd_cta_text = akd_child_setting( 'post_cta_text', __( 'Book a visit and we will look at your situation together, with clear prices before any treatment.', 'akd' ) ); ?>
						<?php if ( '' !== $akd_cta_text ) : ?>
							<p><?php echo esc_html( $akd_cta_text ); ?></p>
						<?php endif; ?>
						<a class="akd-btn" href="<?php echo esc_url( akd_child_setting_url( 'post_cta_url' ) ); ?>"><?php akd_child_the_icon( 'calendar-check' ); ?><?php echo esc_html( akd_child_setting( 'post_cta_button', __( 'Book an appointment', 'akd' ) ) ); ?></a>
					</div>
				<?php endif; ?>
				<div class="akd-author-box">
					<span class="akd-avatar" aria-hidden="true"><?php echo esc_html( mb_substr( get_the_author_meta( 'last_name' ) ? get_the_author_meta( 'last_name' ) : get_the_author(), 0, 1 ) ); ?></span>
					<div>
						<p class="akd-author-box__name"><?php the_author(); ?></p>
						<?php if ( get_the_author_meta( 'description' ) ) : ?>
							<p class="akd-author-box__bio"><?php echo esc_html( get_the_author_meta( 'description' ) ); ?></p>
						<?php endif; ?>
					</div>
				</div>
			</footer>
		</article>
	</main>
	<?php
endwhile;

get_footer();
