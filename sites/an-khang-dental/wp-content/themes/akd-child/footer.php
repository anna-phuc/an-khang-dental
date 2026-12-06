<?php
/**
 * Closes div#main, then the hand-coded footer and the mobile action bar.
 *
 * @package Akd_Child
 */

defined( 'ABSPATH' ) || exit;
?>
</div><!-- #main -->
<?php get_template_part( 'template-parts/footer' ); ?>
<?php wp_footer(); ?>
</body>
</html>
