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

/**
 * Inquiries → Blocked submissions: the internal block log of the forms (read-only).
 *
 * @return void
 */
function akd_core_blocked_log_menu() {
	add_submenu_page(
		'edit.php?post_type=akd_inquiry',
		__( 'Blocked submissions', 'akd' ),
		__( 'Blocked submissions', 'akd' ),
		'manage_options',
		'akd-blocked-submissions',
		'akd_core_blocked_log_render'
	);
}
add_action( 'admin_menu', 'akd_core_blocked_log_menu' );

/**
 * Render the block log: newest first, every value escaped. Nothing typed by the visitor is kept,
 * only the time, the form, the reason and a short hash of the visitor network.
 *
 * @return void
 */
function akd_core_blocked_log_render() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to view this page.', 'akd' ) );
	}

	$log     = get_option( 'akd_core_form_blocked', array() );
	$log     = is_array( $log ) ? $log : array();
	$reasons = function_exists( 'akd_core_form_block_reasons' ) ? akd_core_form_block_reasons() : array();
	$forms   = akd_core_inquiry_types();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Blocked submissions', 'akd' ); ?></h1>
		<p><?php esc_html_e( 'Form submissions that looked automated or broke a limit. Visitors saw the normal thank-you message (or a "session expired" / "try again later" message), and nothing was saved as an inquiry or emailed. Only the latest 100 are kept; no IP address or form content is stored – the network column is a short one-way hash, so repeated attempts from one connection can be recognised.', 'akd' ); ?></p>
		<?php if ( ! $log ) : ?>
			<p><em><?php esc_html_e( 'Nothing blocked yet.', 'akd' ); ?></em></p>
		<?php else : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Time', 'akd' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Form', 'akd' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Reason', 'akd' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Network (hash)', 'akd' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $log as $entry ) :
						if ( ! is_array( $entry ) ) {
							continue;
						}
						$time   = isset( $entry['time'] ) ? (int) $entry['time'] : 0;
						$form   = isset( $entry['form'] ) && is_string( $entry['form'] ) ? $entry['form'] : '';
						$reason = isset( $entry['reason'] ) && is_string( $entry['reason'] ) ? $entry['reason'] : '';
						$net    = isset( $entry['net'] ) && is_string( $entry['net'] ) ? $entry['net'] : '';
						?>
						<tr>
							<td><?php echo esc_html( $time ? wp_date( 'Y-m-d H:i:s', $time ) : '' ); ?></td>
							<td><?php echo esc_html( isset( $forms[ $form ] ) ? $forms[ $form ] : $form ); ?></td>
							<td><?php echo esc_html( isset( $reasons[ $reason ] ) ? $reasons[ $reason ] : $reason ); ?></td>
							<td><code><?php echo esc_html( $net ); ?></code></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}
