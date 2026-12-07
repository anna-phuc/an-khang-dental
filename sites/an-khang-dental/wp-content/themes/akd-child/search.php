<?php
/**
 * Search results (/?s=…), styled like News (QC r1 BUG-002): page hero with breadcrumb, H1 and a
 * one-row search form to search again, then a grid of cards (image 3:2, date · author for articles,
 * type chip for services and pages), pagination. No results: a short message, the search form and
 * links to the main sections. The page stays noindex (akd-core/includes/seo.php).
 *
 * @package Akd_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();

global $wp_query;
$akd_query = get_search_query();
$akd_found = (int) $wp_query->found_posts;
?>
<main class="akd-main akd-news akd-search">
	<section class="akd-page-hero-php" aria-labelledby="akd-search-title">
		<div class="akd-wrap">
			<nav aria-label="<?php esc_attr_e( 'Breadcrumb', 'akd' ); ?>">
				<ol class="akd-crumbs">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'akd' ); ?></a></li>
					<li aria-current="page"><?php esc_html_e( 'Search', 'akd' ); ?></li>
				</ol>
			</nav>
			<h1 id="akd-search-title">
				<?php
				if ( '' === $akd_query ) {
					esc_html_e( 'Search the site', 'akd' );
				} elseif ( $akd_found ) {
					/* translators: %s: search terms. */
					echo esc_html( sprintf( __( 'Results for “%s”', 'akd' ), $akd_query ) );
				} else {
					/* translators: %s: search terms. */
					echo esc_html( sprintf( __( 'No results for “%s”', 'akd' ), $akd_query ) );
				}
				?>
			</h1>
			<p class="akd-lead">
				<?php
				if ( $akd_found ) {
					/* translators: %d: number of results. */
					echo esc_html( sprintf( _n( '%d result matches your search.', '%d results match your search.', $akd_found, 'akd' ), $akd_found ) );
				} else {
					esc_html_e( 'Try another word, for example "cleaning", "braces" or "implant".', 'akd' );
				}
				?>
			</p>

			<form class="akd-search-form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="akd-search-form__label" for="akd-search-again"><?php esc_html_e( 'Search again', 'akd' ); ?></label>
				<div class="akd-one-row">
					<input class="akd-input" type="search" id="akd-search-again" name="s" value="<?php echo esc_attr( $akd_query ); ?>">
					<button class="akd-btn" type="submit"><?php akd_child_the_icon( 'search' ); ?><?php esc_html_e( 'Search', 'akd' ); ?></button>
				</div>
			</form>
		</div>
	</section>

	<section class="akd-news-list" aria-label="<?php esc_attr_e( 'Search results', 'akd' ); ?>">
		<div class="akd-wrap">
			<?php if ( have_posts() ) : ?>
				<div class="akd-post-grid">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/post-card', null, array( 'context' => 'search' ) );
					endwhile;
					?>
				</div>
				<?php
				the_posts_pagination(
					array(
						'mid_size'           => 1,
						'prev_text'          => __( 'Previous', 'akd' ),
						'next_text'          => __( 'Next', 'akd' ),
						'screen_reader_text' => __( 'Search results navigation', 'akd' ),
						'class'              => 'akd-pagination',
					)
				);
				?>
			<?php else : ?>
				<div class="akd-search-empty">
					<h2><?php esc_html_e( 'Popular pages', 'akd' ); ?></h2>
					<ul class="akd-search-empty__links">
						<?php
						$akd_popular = array(
							'services' => __( 'Our services', 'akd' ),
							'pricing'  => __( 'Pricing', 'akd' ),
							'news'     => __( 'Dental tips & news', 'akd' ),
							( function_exists( 'akd_core_booking_page_path' ) ? akd_core_booking_page_path() : 'book-appointment' ) => __( 'Book an appointment', 'akd' ),
							'contact'  => __( 'Contact us', 'akd' ),
						);
						foreach ( $akd_popular as $akd_path => $akd_label ) :
							$akd_page = get_page_by_path( $akd_path );
							if ( ! $akd_page instanceof WP_Post || 'publish' !== $akd_page->post_status ) {
								continue;
							}
							$akd_url = get_permalink( $akd_page );
							?>
							<li><a class="akd-link-arrow" href="<?php echo esc_url( $akd_url ); ?>"><?php echo esc_html( $akd_label ); ?><?php akd_child_the_icon( 'arrow-right', 'akd-icon--sm' ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>
	</section>
</main>
<?php
get_footer();
