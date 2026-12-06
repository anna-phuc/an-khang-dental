<?php
/**
 * Inquiries admin screen: Type / Name / Email / Service / Preferred date / Date columns,
 * a Type filter and a read-only details box (every value escaped, nothing editable).
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin list columns.
 *
 * @param array $columns Columns.
 * @return array
 */
function akd_core_inquiry_columns( $columns ) {
	return array(
		'cb'                 => isset( $columns['cb'] ) ? $columns['cb'] : '<input type="checkbox" />',
		'title'              => __( 'Inquiry', 'akd' ),
		'akd_type'           => __( 'Type', 'akd' ),
		'akd_name'           => __( 'Name', 'akd' ),
		'akd_email'          => __( 'Email', 'akd' ),
		'akd_service'        => __( 'Service', 'akd' ),
		'akd_preferred_date' => __( 'Preferred date', 'akd' ),
		'date'               => __( 'Date', 'akd' ),
	);
}
add_filter( 'manage_akd_inquiry_posts_columns', 'akd_core_inquiry_columns' );

/**
 * Admin list cells.
 *
 * @param string $column  Column key.
 * @param int    $post_id Inquiry ID.
 * @return void
 */
function akd_core_inquiry_column( $column, $post_id ) {
	$map = array(
		'akd_type'           => 'type',
		'akd_name'           => 'name',
		'akd_email'          => 'email',
		'akd_service'        => 'service_key',
		'akd_preferred_date' => 'preferred_date',
	);
	if ( ! isset( $map[ $column ] ) ) {
		return;
	}

	$value = akd_core_inquiry_value( (int) $post_id, $map[ $column ] );
	if ( 'akd_email' === $column && is_email( $value ) ) {
		printf( '<a href="%s">%s</a>', esc_url( 'mailto:' . $value ), esc_html( $value ) );
		return;
	}
	echo '' === $value ? '&mdash;' : esc_html( $value );
}
add_action( 'manage_akd_inquiry_posts_custom_column', 'akd_core_inquiry_column', 10, 2 );

/**
 * Current value of the Type filter ('' when missing, not a string or unknown).
 *
 * @return string
 */
function akd_core_inquiry_filter_value() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
	if ( ! isset( $_GET['akd_type'] ) || ! is_string( $_GET['akd_type'] ) ) {
		return '';
	}
	$type = sanitize_key( wp_unslash( $_GET['akd_type'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.

	return isset( akd_core_inquiry_types()[ $type ] ) ? $type : '';
}

/**
 * "All types" filter above the admin list.
 *
 * @param string $post_type Current post type.
 * @return void
 */
function akd_core_inquiry_type_filter( $post_type ) {
	if ( 'akd_inquiry' !== $post_type ) {
		return;
	}
	$current = akd_core_inquiry_filter_value();
	?>
	<label class="screen-reader-text" for="akd-type-filter"><?php esc_html_e( 'Filter by type', 'akd' ); ?></label>
	<select name="akd_type" id="akd-type-filter">
		<option value=""><?php esc_html_e( 'All types', 'akd' ); ?></option>
		<?php foreach ( akd_core_inquiry_types() as $key => $label ) : ?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $current, $key ); ?>><?php echo esc_html( $label ); ?></option>
		<?php endforeach; ?>
	</select>
	<?php
}
add_action( 'restrict_manage_posts', 'akd_core_inquiry_type_filter' );

/**
 * Apply the Type filter to the admin list query.
 *
 * @param WP_Query $query Query.
 * @return void
 */
function akd_core_inquiry_filter_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'akd_inquiry' !== $query->get( 'post_type' ) ) {
		return;
	}
	$type = akd_core_inquiry_filter_value();
	if ( '' !== $type ) {
		$query->set( 'meta_key', 'akd_inquiry_type' );
		$query->set( 'meta_value', $type );
	}
}
add_action( 'pre_get_posts', 'akd_core_inquiry_filter_query' );

/**
 * No "View" / "Quick Edit" row actions: the record is read-only and has no public URL.
 *
 * @param array   $actions Row actions.
 * @param WP_Post $post    Post.
 * @return array
 */
function akd_core_inquiry_row_actions( $actions, $post ) {
	if ( $post instanceof WP_Post && 'akd_inquiry' === $post->post_type ) {
		unset( $actions['view'], $actions['inline hide-if-no-js'] );
	}
	return $actions;
}
add_filter( 'post_row_actions', 'akd_core_inquiry_row_actions', 10, 2 );

/**
 * Read-only details box on the inquiry screen.
 *
 * @return void
 */
function akd_core_inquiry_meta_box() {
	add_meta_box( 'akd-inquiry-details', __( 'Inquiry details', 'akd' ), 'akd_core_inquiry_meta_box_render', 'akd_inquiry', 'normal', 'high' );
}
add_action( 'add_meta_boxes_akd_inquiry', 'akd_core_inquiry_meta_box' );

/**
 * Render the details box.
 *
 * @param WP_Post|null $post Inquiry.
 * @return void
 */
function akd_core_inquiry_meta_box_render( $post ) {
	if ( ! $post instanceof WP_Post ) {
		return;
	}

	$rows = array( 'type' => __( 'Type', 'akd' ) ) + akd_core_inquiry_fields();
	echo '<table class="widefat striped"><tbody>';
	foreach ( $rows as $key => $label ) {
		$value = akd_core_inquiry_value( $post->ID, $key );
		if ( '' === $value ) {
			continue;
		}
		printf(
			'<tr><th scope="row" style="width:12em">%s</th><td>%s</td></tr>',
			esc_html( $label ),
			nl2br( esc_html( $value ) )
		);
	}
	echo '</tbody></table>';
	echo '<p class="description">' . esc_html__( 'Submitted through the site form. These details are read-only.', 'akd' ) . '</p>';
}
