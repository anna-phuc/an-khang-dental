<?php
/**
 * Post card for the News grid and the search results: image (3:2), meta line, title (the only link;
 * it covers the card), excerpt and a cue ("Read article", "View service", "View page").
 *
 * Expects $args (optional): context ('news' default, or 'search').
 * - news:   date · reading time (posts only).
 * - search: posts show date · author; services and pages show their type instead.
 *
 * @package Akd_Child
 */

defined( 'ABSPATH' ) || exit;

$akd_context = isset( $args['context'] ) && 'search' === $args['context'] ? 'search' : 'news';
$akd_type    = get_post_type();
$akd_is_post = 'post' === $akd_type;

if ( 'akd_service' === $akd_type ) {
	$akd_cue   = __( 'View service', 'akd' );
	$akd_label = __( 'Service', 'akd' );
} elseif ( $akd_is_post ) {
	$akd_cue   = __( 'Read article', 'akd' );
	$akd_label = __( 'Article', 'akd' );
} else {
	$akd_cue   = __( 'View page', 'akd' );
	$akd_label = __( 'Page', 'akd' );
}
?>
<article <?php post_class( 'akd-card akd-post-card akd-reveal' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<div class="akd-card-media akd-post-card__media">
			<?php the_post_thumbnail( 'medium_large', array( 'alt' => '' ) ); ?>
		</div>
	<?php endif; ?>
	<div class="akd-post-card__body">
		<p class="akd-post-meta">
			<?php if ( 'search' === $akd_context && ! $akd_is_post ) : ?>
				<span class="akd-chip akd-chip--sm"><?php echo esc_html( $akd_label ); ?></span>
			<?php else : ?>
				<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'M j, Y' ) ); ?></time>
				<span aria-hidden="true">·</span>
				<?php if ( 'search' === $akd_context ) : ?>
					<span><?php the_author(); ?></span>
				<?php else : ?>
					<span><?php echo esc_html( akd_child_reading_time() ); ?></span>
				<?php endif; ?>
			<?php endif; ?>
		</p>
		<h2 class="akd-post-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		<?php if ( has_excerpt() || $akd_is_post ) : ?>
			<p class="akd-post-card__excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
		<?php endif; ?>
		<span class="akd-link-arrow" aria-hidden="true"><?php echo esc_html( $akd_cue ); ?><?php akd_child_the_icon( 'arrow-right', 'akd-icon--sm' ); ?></span>
	</div>
</article>
