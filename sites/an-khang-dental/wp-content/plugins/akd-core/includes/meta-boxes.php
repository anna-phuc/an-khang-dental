<?php
/**
 * "Service details" meta box for the Service post type: catalog fields (key, starting price, other
 * prices, own page or not, card icon and link text) and page fields (duration, price note,
 * questions and answers, meta description). Saved with a nonce and a capability check.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the meta box.
 *
 * @return void
 */
function akd_core_add_meta_boxes() {
	add_meta_box(
		'akd-service-details',
		__( 'Service details', 'akd' ),
		'akd_core_render_service_meta_box',
		'akd_service',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'akd_core_add_meta_boxes' );

/**
 * Render the "Service details" meta box.
 *
 * @param WP_Post $post Current post.
 * @return void
 */
function akd_core_render_service_meta_box( $post ) {
	if ( ! $post instanceof WP_Post ) {
		return;
	}

	wp_nonce_field( 'akd_core_save_service_' . $post->ID, 'akd_core_service_nonce' );

	$key         = (string) get_post_meta( $post->ID, 'akd_service_key', true );
	$price_from  = (int) get_post_meta( $post->ID, 'akd_price_from', true );
	$items       = (string) get_post_meta( $post->ID, 'akd_price_items', true );
	$has_page    = akd_core_service_has_page( $post->ID );
	$icon        = (string) get_post_meta( $post->ID, 'akd_icon', true );
	$card_link   = (string) get_post_meta( $post->ID, 'akd_card_link', true );
	$duration    = (string) get_post_meta( $post->ID, 'akd_duration', true );
	$price_note  = (string) get_post_meta( $post->ID, 'akd_price_note', true );
	$description = (string) get_post_meta( $post->ID, 'akd_meta_description', true );
	$faq         = (string) get_post_meta( $post->ID, 'akd_service_faq', true );
	?>
	<h3><?php esc_html_e( 'Catalog and prices', 'akd' ); ?></h3>
	<p class="description"><?php esc_html_e( 'Every published service appears in the booking form, in the order set in the "Order" field (Page Attributes). Prices print wherever [akd_price] is used (Home, Services, Pricing, articles), so change a price here only.', 'akd' ); ?></p>
	<p>
		<label for="akd-price-from"><strong><?php esc_html_e( 'Starting price (USD)', 'akd' ); ?></strong></label><br>
		<input type="number" class="small-text" id="akd-price-from" name="akd_price_from" min="0" max="1000000" step="1" value="<?php echo esc_attr( $price_from ? (string) $price_from : '' ); ?>">
		<br><span class="description"><?php esc_html_e( 'Whole dollars, for example 350. Shown as "From $350" and used for the estimate in the booking form.', 'akd' ); ?></span>
	</p>
	<p>
		<label for="akd-price-items"><strong><?php esc_html_e( 'Other prices', 'akd' ); ?></strong></label><br>
		<textarea class="large-text" rows="4" id="akd-price-items" name="akd_price_items"><?php echo esc_textarea( $items ); ?></textarea>
		<br><span class="description"><?php esc_html_e( 'Optional, one per line: name | price, for example "Clear aligners | 5500". Print one with [akd_price item="clear-aligners"] (the name in lowercase with dashes).', 'akd' ); ?></span>
	</p>
	<p>
		<label for="akd-service-key"><strong><?php esc_html_e( 'Service key', 'akd' ); ?></strong></label><br>
		<input type="text" class="regular-text" id="akd-service-key" name="akd_service_key" maxlength="60" pattern="[a-z0-9_\-]*" value="<?php echo esc_attr( $key ); ?>" placeholder="<?php echo esc_attr( $post->post_name ); ?>">
		<br><span class="description"><?php esc_html_e( 'Lowercase letters, digits and dashes; unique. Used in links such as /book-appointment/?service=teeth-whitening and in [akd_price service="…"]. Empty = the slug. Do not change it once links use it.', 'akd' ); ?></span>
	</p>
	<p>
		<label><input type="checkbox" name="akd_detail_page" value="1" <?php checked( $has_page ); ?>> <strong><?php esc_html_e( 'This service has its own page', 'akd' ); ?></strong></label>
		<br><span class="description"><?php esc_html_e( 'Unticked: the service is only offered in the booking form and price lists; its address shows "not found" and it is left out of search and the sitemap.', 'akd' ); ?></span>
	</p>
	<p>
		<label for="akd-icon"><strong><?php esc_html_e( 'Card icon', 'akd' ); ?></strong></label><br>
		<select id="akd-icon" name="akd_icon">
			<option value=""><?php esc_html_e( 'Tooth (default)', 'akd' ); ?></option>
			<?php foreach ( akd_core_service_icons() as $icon_name => $icon_label ) : ?>
				<option value="<?php echo esc_attr( $icon_name ); ?>" <?php selected( $icon, $icon_name ); ?>><?php echo esc_html( $icon_label ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p>
		<label for="akd-card-link"><strong><?php esc_html_e( 'Card link text', 'akd' ); ?></strong></label><br>
		<input type="text" class="regular-text" id="akd-card-link" name="akd_card_link" maxlength="200" value="<?php echo esc_attr( $card_link ); ?>" placeholder="<?php esc_attr_e( 'Learn more', 'akd' ); ?>">
		<br><span class="description"><?php esc_html_e( 'Link text on the "Related services" card of other service pages, for example "Whitening details".', 'akd' ); ?></span>
	</p>

	<h3><?php esc_html_e( 'Service page', 'akd' ); ?></h3>
	<p>
		<label for="akd-duration"><strong><?php esc_html_e( 'Duration', 'akd' ); ?></strong></label><br>
		<input type="text" class="regular-text" id="akd-duration" name="akd_duration" maxlength="200" value="<?php echo esc_attr( $duration ); ?>">
		<br><span class="description"><?php esc_html_e( 'For example: 60 minutes, or 12 to 24 months.', 'akd' ); ?></span>
	</p>
	<p>
		<label for="akd-price-note"><strong><?php esc_html_e( 'Price note', 'akd' ); ?></strong></label><br>
		<input type="text" class="large-text" id="akd-price-note" name="akd_price_note" maxlength="400" value="<?php echo esc_attr( $price_note ); ?>">
		<br><span class="description"><?php esc_html_e( 'Write prices with [akd_price …] so they follow the price fields above.', 'akd' ); ?></span>
	</p>
	<p>
		<label for="akd-service-faq"><strong><?php esc_html_e( 'Questions and answers', 'akd' ); ?></strong></label><br>
		<textarea class="large-text" rows="8" id="akd-service-faq" name="akd_service_faq" maxlength="3000"><?php echo esc_textarea( $faq ); ?></textarea>
		<br><span class="description"><?php esc_html_e( 'One question per block: the question on the first line, the answer on the next line. Leave an empty line between blocks.', 'akd' ); ?></span>
	</p>
	<p>
		<label for="akd-meta-description"><strong><?php esc_html_e( 'Meta description', 'akd' ); ?></strong></label><br>
		<textarea class="large-text" rows="2" id="akd-meta-description" name="akd_meta_description" maxlength="300"><?php echo esc_textarea( $description ); ?></textarea>
		<br><span class="description"><?php esc_html_e( 'Shown in search results, cut to 155 characters after shortcodes such as [akd_price …] are replaced.', 'akd' ); ?></span>
	</p>
	<?php
}

/**
 * Read one string field from the submitted meta box (anything that is not a string counts as empty).
 *
 * @param string $name Field name.
 * @return string Unslashed raw string.
 */
function akd_core_meta_box_input( $name ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is checked in akd_core_save_service_meta() before this is called.
	if ( ! isset( $_POST[ $name ] ) || ! is_string( $_POST[ $name ] ) ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked by the caller; each field is sanitized by its own callback.
	return wp_unslash( $_POST[ $name ] );
}

/**
 * Save the "Service details" meta box.
 *
 * @param int $post_id Post ID.
 * @return void
 */
function akd_core_save_service_meta( $post_id ) {
	if ( ! isset( $_POST['akd_core_service_nonce'] ) || ! is_string( $_POST['akd_core_service_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['akd_core_service_nonce'] ) ), 'akd_core_save_service_' . $post_id ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	foreach ( akd_core_service_meta_fields() as $key => $field ) {
		if ( ! in_array( 'akd_service', $field['post_types'], true ) ) {
			continue;
		}
		$value = call_user_func( $field['sanitize'], akd_core_meta_box_input( $key ) );
		if ( '' === $value || 0 === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}
	akd_core_purge_page_cache();
}
add_action( 'save_post_akd_service', 'akd_core_save_service_meta' );
