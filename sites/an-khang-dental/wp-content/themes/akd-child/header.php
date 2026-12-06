<?php
/**
 * Document head, skip link and the hand-coded site header (Elementor free has no Theme Builder).
 * Opens div#main, the skip-link target that wraps each template's single <main> landmark;
 * footer.php closes it.
 *
 * @package Akd_Child
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="akd-skip" href="#main"><?php esc_html_e( 'Skip to content', 'akd' ); ?></a>
<?php get_template_part( 'template-parts/header' ); ?>
<div id="main" class="akd-site-content" tabindex="-1">
