<?php
/**
 * News (posts page, /news/): page hero, grid of post cards (image, date, reading time, title,
 * excerpt; the whole card is one link), pagination, one-row newsletter band.
 *
 * @package Akd_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();

// The heading and introduction are the content of the News page itself (Pages → News, block
// editor): an H1 heading (anchor akd-news-title) and a paragraph with the class akd-lead. Without
// content, the page title is the H1 and the excerpt the lead.
$akd_page  = get_post( (int) get_option( 'page_for_posts' ) );
$akd_page  = $akd_page instanceof WP_Post && 'publish' === $akd_page->post_status ? $akd_page : null;
$akd_title = $akd_page ? get_the_title( $akd_page ) : __( 'News', 'akd' );
$akd_intro = $akd_page ? akd_child_render_page_content( $akd_page->post_content ) : '';
$akd_label = false !== strpos( $akd_intro, 'id="akd-news-title"' ) || '' === $akd_intro ? ' aria-labelledby="akd-news-title"' : ' aria-label="' . esc_attr( $akd_title ) . '"';
?>
<main class="akd-main akd-news">
	<section class="akd-page-hero-php"<?php echo $akd_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr() above. ?>>
		<div class="akd-wrap">
			<nav aria-label="<?php esc_attr_e( 'Breadcrumb', 'akd' ); ?>">
				<ol class="akd-crumbs">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'akd' ); ?></a></li>
					<li aria-current="page"><?php echo esc_html( $akd_title ); ?></li>
				</ol>
			</nav>
			<?php if ( '' !== $akd_intro ) : ?>
				<?php echo $akd_intro; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- page content saved by an editor, rendered like the_content. ?>
			<?php else : ?>
				<h1 id="akd-news-title"><?php echo esc_html( $akd_title ); ?></h1>
				<?php if ( $akd_page && has_excerpt( $akd_page ) ) : ?>
					<p class="akd-lead"><?php echo esc_html( get_the_excerpt( $akd_page ) ); ?></p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	</section>

	<section class="akd-news-list" aria-label="<?php esc_attr_e( 'Articles', 'akd' ); ?>">
		<div class="akd-wrap">
			<?php if ( have_posts() ) : ?>
				<div class="akd-post-grid">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/post-card' );
					endwhile;
					?>
				</div>
				<?php
				the_posts_pagination(
					array(
						'mid_size'           => 1,
						'prev_text'          => __( 'Previous', 'akd' ),
						'next_text'          => __( 'Next', 'akd' ),
						'screen_reader_text' => __( 'Articles navigation', 'akd' ),
						'class'              => 'akd-pagination',
					)
				);
				?>
			<?php else : ?>
				<p><?php esc_html_e( 'No articles yet. Please check back soon.', 'akd' ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( function_exists( 'akd_core_newsletter_form' ) ) : ?>
		<section class="akd-news-band" aria-labelledby="akd-news-band-title">
			<div class="akd-wrap akd-news-band__inner">
				<h2 id="akd-news-band-title"><?php echo esc_html( akd_child_setting( 'news_band_title', __( 'Get dental tips by email', 'akd' ) ) ); ?></h2>
				<?php echo akd_core_newsletter_form( array( 'variant' => 'light' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- form markup escaped in akd-core/templates/newsletter-form.php. ?>
			</div>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
