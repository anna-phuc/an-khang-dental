<?php
/**
 * Service hero: breadcrumb, H1, lead (excerpt), starting price and duration chips, buttons, and the
 * featured image (LCP: eager, fetchpriority high). Two columns from 1024 px, image first below.
 *
 * Expects $args: service (array|null from akd_core_get_service()), duration (string).
 *
 * @package Akd_Child
 */

defined( 'ABSPATH' ) || exit;

$akd_service  = isset( $args['service'] ) && is_array( $args['service'] ) ? $args['service'] : null;
$akd_duration = isset( $args['duration'] ) ? (string) $args['duration'] : '';
$akd_info     = akd_child_business();
$akd_services = get_page_by_path( 'services' );
?>
<section class="akd-service-hero" aria-labelledby="akd-service-title">
	<div class="akd-wrap akd-service-hero__grid">
		<div class="akd-service-hero__copy">
			<nav aria-label="<?php esc_attr_e( 'Breadcrumb', 'akd' ); ?>">
				<ol class="akd-crumbs">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'akd' ); ?></a></li>
					<?php if ( $akd_services instanceof WP_Post && 'publish' === $akd_services->post_status ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $akd_services ) ); ?>"><?php echo esc_html( get_the_title( $akd_services ) ); ?></a></li>
					<?php endif; ?>
					<li aria-current="page"><?php the_title(); ?></li>
				</ol>
			</nav>
			<h1 id="akd-service-title"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="akd-lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>

			<ul class="akd-chips" aria-label="<?php esc_attr_e( 'Service summary', 'akd' ); ?>">
				<?php if ( $akd_service ) : ?>
					<li class="akd-chip"><?php akd_child_the_icon( 'tag', 'akd-icon--sm' ); ?>
						<?php
						/* translators: %s: starting price such as $350. */
						echo esc_html( sprintf( __( 'From %s', 'akd' ), akd_core_format_price( $akd_service['price_from'] ) ) );
						?>
					</li>
				<?php endif; ?>
				<?php if ( '' !== $akd_duration ) : ?>
					<li class="akd-chip"><?php akd_child_the_icon( 'clock', 'akd-icon--sm' ); ?><?php echo esc_html( $akd_duration ); ?></li>
				<?php endif; ?>
			</ul>

			<div class="akd-btn-row">
				<a class="akd-btn" href="#book"><?php akd_child_the_icon( 'calendar-check' ); ?><?php esc_html_e( 'Book this service', 'akd' ); ?></a>
				<?php if ( $akd_info ) : ?>
					<a class="akd-btn akd-btn--secondary" href="<?php echo esc_url( 'tel:' . $akd_info['phone_e164'] ); ?>"><?php akd_child_the_icon( 'phone' ); ?><?php echo esc_html( $akd_info['phone_display'] ); ?></a>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( has_post_thumbnail() ) : ?>
			<div class="akd-service-hero__media">
				<?php
				// The 4:3 hero crop when it exists (JPEG/PNG), otherwise the full file (SVG illustrations).
				$akd_meta = wp_get_attachment_metadata( (int) get_post_thumbnail_id() );
				the_post_thumbnail(
					is_array( $akd_meta ) && ! empty( $akd_meta['sizes']['akd-hero'] ) ? 'akd-hero' : 'large',
					array(
						'class'         => 'akd-service-hero__img',
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'decoding'      => 'async',
						'sizes'         => '(min-width: 1240px) 560px, (min-width: 1024px) 45vw, calc(100vw - 40px)',
					)
				);
				?>
			</div>
		<?php endif; ?>
	</div>
</section>
