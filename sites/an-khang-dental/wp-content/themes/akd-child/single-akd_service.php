<?php
/**
 * Shared template of the three service pages (CPT akd_service):
 * hero → Elementor body (the_content) + price note + FAQ, with a sticky summary card from 1024 px →
 * "Book this service" (#book, booking form with this service preselected) → two related services.
 *
 * Data: catalog price (akd_core_get_service()), meta akd_duration, akd_price_note and the FAQ
 * (akd_core_service_faq()) from akd-core. Every block is skipped when akd-core is inactive.
 *
 * @package Akd_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	$akd_post_id = get_the_ID();
	$akd_key     = function_exists( 'akd_core_service_key_of' ) ? akd_core_service_key_of( get_post() ) : (string) get_post_meta( $akd_post_id, 'akd_service_key', true );
	$akd_service = function_exists( 'akd_core_get_service' ) ? akd_core_get_service( $akd_key ) : null;
	$akd_note    = (string) get_post_meta( $akd_post_id, 'akd_price_note', true );
	$akd_note    = function_exists( 'akd_core_expand_text' ) ? akd_core_expand_text( $akd_note ) : $akd_note;
	$akd_faq     = function_exists( 'akd_core_service_faq' ) ? akd_core_service_faq( $akd_post_id ) : array();
	$akd_related = akd_child_related_services( $akd_post_id );
	?>
	<main class="akd-main akd-service">
		<?php
		get_template_part(
			'template-parts/service-hero',
			null,
			array(
				'service'  => $akd_service,
				'duration' => (string) get_post_meta( $akd_post_id, 'akd_duration', true ),
			)
		);
		?>

		<section class="akd-service-main" aria-label="<?php esc_attr_e( 'About this service', 'akd' ); ?>">
			<div class="akd-wrap akd-detail-grid">
				<div class="akd-service-content">
					<?php the_content(); ?>

					<?php if ( '' !== $akd_note ) : ?>
						<p class="akd-note"><b><?php esc_html_e( 'Pricing note.', 'akd' ); ?></b> <?php echo esc_html( $akd_note ); ?></p>
					<?php endif; ?>

					<?php if ( $akd_faq ) : ?>
						<h2 class="akd-service-content__h2"><?php esc_html_e( 'Common questions', 'akd' ); ?></h2>
						<div class="akd-qa">
							<?php foreach ( $akd_faq as $akd_i => $akd_item ) : ?>
								<details<?php echo 0 === $akd_i ? ' open' : ''; ?>>
									<summary><h3><?php echo esc_html( $akd_item['question'] ); ?></h3><?php akd_child_the_icon( 'chevron-down', 'akd-qa__icon' ); ?></summary>
									<div class="akd-qa__answer"><p><?php echo esc_html( $akd_item['answer'] ); ?></p></div>
								</details>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<?php if ( $akd_service ) : ?>
					<aside class="akd-card akd-aside-card" aria-label="<?php esc_attr_e( 'Price summary', 'akd' ); ?>">
						<p class="akd-aside-card__label"><?php esc_html_e( 'Starting from', 'akd' ); ?></p>
						<p class="akd-aside-card__price"><?php echo esc_html( akd_core_format_price( $akd_service['price_from'] ) ); ?></p>
						<p class="akd-aside-card__muted"><?php echo esc_html( akd_child_setting( 'service_price_note', __( 'Final price confirmed after your exam.', 'akd' ) ) ); ?></p>
						<a class="akd-btn akd-btn--block" href="#book"><?php esc_html_e( 'Book this service', 'akd' ); ?></a>
					</aside>
				<?php endif; ?>
			</div>
		</section>

		<section class="akd-book-section" id="book" aria-label="<?php esc_attr_e( 'Book this service', 'akd' ); ?>">
			<div class="akd-wrap akd-wrap--form">
				<?php
				if ( shortcode_exists( 'akd_booking_form' ) ) {
					echo do_shortcode( sprintf( '[akd_booking_form service="%s" title="%s"]', esc_attr( $akd_service ? $akd_key : '' ), esc_attr__( 'Book this service', 'akd' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- form markup is escaped in akd-core/templates/booking-form.php.
				}
				?>
			</div>
		</section>

		<?php if ( $akd_related ) : ?>
			<section class="akd-related" aria-labelledby="akd-related-title">
				<div class="akd-wrap">
					<h2 id="akd-related-title"><?php esc_html_e( 'Related services', 'akd' ); ?></h2>
					<div class="akd-related__grid">
						<?php
						foreach ( $akd_related as $akd_rel ) :
							$akd_rel_key  = function_exists( 'akd_core_service_key_of' ) ? akd_core_service_key_of( $akd_rel ) : '';
							$akd_rel_data = function_exists( 'akd_core_get_service' ) ? akd_core_get_service( $akd_rel_key ) : null;
							$akd_rel_card = akd_child_service_card_meta( $akd_rel->ID );
							?>
							<article class="akd-card akd-service-card akd-service-card--theme akd-reveal">
								<span class="akd-service-icon"><?php akd_child_the_icon( $akd_rel_card['icon'] ); ?></span>
								<h3><?php echo esc_html( get_the_title( $akd_rel ) ); ?></h3>
								<p class="akd-service-card__desc"><?php echo esc_html( get_the_excerpt( $akd_rel ) ); ?></p>
								<?php if ( $akd_rel_data ) : ?>
									<p class="akd-service-card__price"><small><?php esc_html_e( 'From', 'akd' ); ?></small> <?php echo esc_html( akd_core_format_price( $akd_rel_data['price_from'] ) ); ?></p>
								<?php endif; ?>
								<a class="akd-link-arrow" href="<?php echo esc_url( get_permalink( $akd_rel ) ); ?>"><?php echo esc_html( $akd_rel_card['link'] ); ?><?php akd_child_the_icon( 'arrow-right', 'akd-icon--sm' ); ?></a>
							</article>
						<?php endforeach; ?>
						<?php
						$akd_all  = get_page_by_path( 'services' );
						$akd_biz  = akd_child_business();
						$akd_has  = $akd_all instanceof WP_Post && 'publish' === $akd_all->post_status;
						$akd_show = $akd_has || $akd_biz;
						?>
						<?php if ( $akd_show ) : ?>
							<div class="akd-related__more akd-reveal">
								<span class="akd-service-icon" aria-hidden="true"><?php akd_child_the_icon( 'info' ); ?></span>
								<h3><?php echo esc_html( akd_child_setting( 'service_help_title', __( 'Not sure which treatment you need?', 'akd' ) ) ); ?></h3>
								<p><?php echo esc_html( akd_child_setting( 'service_help_text', __( 'See all six services with starting prices, or call us and we will help you choose.', 'akd' ) ) ); ?></p>
								<?php if ( $akd_has ) : ?>
									<a class="akd-link-arrow" href="<?php echo esc_url( get_permalink( $akd_all ) ); ?>"><?php esc_html_e( 'All services', 'akd' ); ?><?php akd_child_the_icon( 'arrow-right', 'akd-icon--sm' ); ?></a>
								<?php endif; ?>
								<?php if ( $akd_biz ) : ?>
									<a class="akd-link-arrow" href="<?php echo esc_url( 'tel:' . $akd_biz['phone_e164'] ); ?>"><?php akd_child_the_icon( 'phone', 'akd-icon--sm' ); ?><?php /* translators: %s: clinic phone number. */ echo esc_html( sprintf( __( 'Call %s', 'akd' ), $akd_biz['phone_display'] ) ); ?></a>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>
	</main>
	<?php
endwhile;

get_footer();
