<?php
/**
 * "SEO" meta box for pages, articles and services: SEO title (browser tab / search result title,
 * at most 70 characters) and, for pages and articles, the meta description (`akd_meta_description`,
 * the same field the Service details box has for services – it is not repeated there).
 * Empty fields keep the automatic values (page title + site name; excerpt or text start).
 *
 * Pages built with Elementor: open the page in Pages → Edit (block editor), the box is below the
 * content. Saved with a nonce and a capability check; both fields are registered post meta
 * (REST, sanitize and auth callbacks).
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Longest SEO title, in characters.
 */
const AKD_CORE_SEO_TITLE_LENGTH = 70;

/**
 * Post types with the SEO box.
 *
 * @return string[]
 */
function akd_core_seo_post_types() {
	return array( 'page', 'post', 'akd_service' );
}

/**
 * Sanitize an SEO title: one line of plain text, at most 70 characters.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function akd_core_sanitize_seo_title( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	return mb_substr( sanitize_text_field( (string) $value ), 0, AKD_CORE_SEO_TITLE_LENGTH );
}

/**
 * Register `akd_seo_title` (the meta description is registered with the service fields).
 *
 * @return void
 */
function akd_core_register_seo_meta() {
	foreach ( akd_core_seo_post_types() as $post_type ) {
		register_post_meta(
			$post_type,
			'akd_seo_title',
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'akd_core_sanitize_seo_title',
				'auth_callback'     => 'akd_core_meta_auth',
			)
		);
	}
}
add_action( 'init', 'akd_core_register_seo_meta' );

/**
 * Add the "SEO" box.
 *
 * @return void
 */
function akd_core_add_seo_meta_box() {
	add_meta_box(
		'akd-seo',
		__( 'SEO', 'akd' ),
		'akd_core_render_seo_meta_box',
		akd_core_seo_post_types(),
		'normal',
		'default'
	);
}
add_action( 'add_meta_boxes', 'akd_core_add_seo_meta_box' );

/**
 * Render the "SEO" box.
 *
 * @param WP_Post $post Current post.
 * @return void
 */
function akd_core_render_seo_meta_box( $post ) {
	if ( ! $post instanceof WP_Post ) {
		return;
	}
	wp_nonce_field( 'akd_core_save_seo_' . $post->ID, 'akd_core_seo_nonce' );

	$title       = (string) get_post_meta( $post->ID, 'akd_seo_title', true );
	$description = (string) get_post_meta( $post->ID, 'akd_meta_description', true );
	$auto_title  = wp_strip_all_tags( get_the_title( $post ) ) . ' – ' . get_bloginfo( 'name' );
	?>
	<p>
		<label for="akd-seo-title-field"><strong><?php esc_html_e( 'SEO title', 'akd' ); ?></strong></label><br>
		<input type="text" class="large-text" id="akd-seo-title-field" name="akd_seo_title" maxlength="<?php echo esc_attr( (string) AKD_CORE_SEO_TITLE_LENGTH ); ?>" value="<?php echo esc_attr( $title ); ?>" placeholder="<?php echo esc_attr( $auto_title ); ?>" data-akd-count="akd-seo-title-field-count">
		<br><span class="description">
			<?php esc_html_e( 'Title in the browser tab, in search results and when the page is shared. Empty = the page title and the site name (shown greyed out above).', 'akd' ); ?>
			<span id="akd-seo-title-field-count" aria-live="polite"></span>
		</span>
	</p>
	<?php if ( 'akd_service' === $post->post_type ) : ?>
		<p class="description"><?php esc_html_e( 'The meta description of a service is in the "Service details" box.', 'akd' ); ?></p>
	<?php else : ?>
		<p>
			<label for="akd-seo-description-field"><strong><?php esc_html_e( 'Meta description', 'akd' ); ?></strong></label><br>
			<textarea class="large-text" rows="2" id="akd-seo-description-field" name="akd_meta_description" maxlength="300" data-akd-count="akd-seo-description-field-count"><?php echo esc_textarea( $description ); ?></textarea>
			<br><span class="description">
				<?php esc_html_e( 'Short summary shown under the title in search results; about 150 characters (longer text is cut to 155). Empty = the excerpt or the start of the text.', 'akd' ); ?>
				<span id="akd-seo-description-field-count" aria-live="polite"></span>
			</span>
		</p>
	<?php endif; ?>
	<?php
}

/**
 * Character counter of the SEO box (edit screens of the three post types only).
 *
 * @param string $hook Admin page.
 * @return void
 */
function akd_core_seo_box_script( $hook ) {
	if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->post_type, akd_core_seo_post_types(), true ) ) {
		return;
	}
	wp_enqueue_script( 'akd-core-seo-box', plugins_url( 'assets/js/seo-box.js', AKD_CORE_FILE ), array( 'wp-i18n' ), AKD_CORE_VERSION, true );
	wp_set_script_translations( 'akd-core-seo-box', 'akd', AKD_CORE_DIR . 'languages' );
}
add_action( 'admin_enqueue_scripts', 'akd_core_seo_box_script' );

/**
 * Save the "SEO" box.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 * @return void
 */
function akd_core_save_seo_meta( $post_id, $post ) {
	if ( ! isset( $_POST['akd_core_seo_nonce'] ) || ! is_string( $_POST['akd_core_seo_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['akd_core_seo_nonce'] ) ), 'akd_core_save_seo_' . $post_id ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, akd_core_seo_post_types(), true ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// Sanitized by the registered sanitize callbacks (akd_core_sanitize_seo_title, akd_core_sanitize_meta_description).
	update_post_meta( $post_id, 'akd_seo_title', akd_core_sanitize_seo_title( akd_core_meta_box_input( 'akd_seo_title' ) ) );
	if ( 'akd_service' !== $post->post_type ) {
		update_post_meta( $post_id, 'akd_meta_description', akd_core_sanitize_meta_description( akd_core_meta_box_input( 'akd_meta_description' ) ) );
	}
}
add_action( 'save_post', 'akd_core_save_seo_meta', 10, 2 );

/**
 * SEO title of the current view: the page's own (singular views, the News page for the posts page).
 *
 * @return string Plain text ('' = automatic).
 */
function akd_core_seo_title() {
	$post_id = 0;
	if ( is_singular( akd_core_seo_post_types() ) ) {
		$post_id = (int) get_queried_object_id();
	} elseif ( is_home() ) {
		$post_id = (int) get_option( 'page_for_posts' );
	}
	if ( ! $post_id || post_password_required( $post_id ) ) {
		return '';
	}
	return trim( (string) get_post_meta( $post_id, 'akd_seo_title', true ) );
}

/**
 * <title>: the SEO title when one is set (printed as typed, without the site name).
 *
 * @param string $title Title from earlier filters ('' = core builds it).
 * @return string
 */
function akd_core_document_title( $title ) {
	$seo = akd_core_seo_title();
	// Core prints this value as is: escape it here.
	return '' === $seo ? $title : esc_html( $seo );
}
add_filter( 'pre_get_document_title', 'akd_core_document_title', 20 );
