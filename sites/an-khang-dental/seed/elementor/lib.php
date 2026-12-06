<?php
/**
 * Helpers that build Elementor data (Container + classic widgets) in PHP so pages and
 * templates can be re-created by the seed instead of drag and drop.
 *
 * Loaded by the other seed/elementor/*.php files, which run through `wp eval-file`.
 * Rules:
 * - Element IDs are stable: 7 hex characters from a hash of a readable key, so re-running
 *   the seed produces the same IDs (and the same CSS selectors).
 * - Colors and fonts are never hard-coded: use akd_seed_color() / akd_seed_font() inside
 *   the `__globals__` setting of an element.
 * - Only `container` elements (Flexbox), never `section` / `column`.
 * - Items are matched by the post meta `akd_seed_key` and updated in place (idempotent).
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

if ( function_exists( 'akd_seed_id' ) ) {
	return;
}

/**
 * Stable Elementor element ID for a readable key.
 *
 * @param string $key Unique key, e.g. "smoke/hero/heading".
 * @return string 7 lowercase hex characters.
 */
function akd_seed_id( $key ) {
	return substr( md5( 'akd/' . $key ), 0, 7 );
}

/**
 * Global color reference for `__globals__`.
 *
 * @param string $id Kit color ID (primary, secondary, text, accent, akd-*).
 * @return string
 */
function akd_seed_color( $id ) {
	return 'globals/colors?id=' . $id;
}

/**
 * Global typography reference for `__globals__`.
 *
 * @param string $id Kit typography ID (primary, secondary, text, accent, akd-*).
 * @return string
 */
function akd_seed_font( $id ) {
	return 'globals/typography?id=' . $id;
}

/**
 * Slider/size value.
 *
 * @param int|float $size Size.
 * @param string    $unit Unit.
 * @return array
 */
function akd_seed_size( $size, $unit = 'px' ) {
	return array(
		'unit'  => $unit,
		'size'  => $size,
		'sizes' => array(),
	);
}

/**
 * Dimensions value (padding, margin, border radius).
 *
 * @param int|float $top    Top.
 * @param int|float $right  Right (null = same as top).
 * @param int|float $bottom Bottom (null = same as top).
 * @param int|float $left   Left (null = same as right).
 * @param string    $unit   Unit.
 * @return array
 */
function akd_seed_dims( $top, $right = null, $bottom = null, $left = null, $unit = 'px' ) {
	$right  = null === $right ? $top : $right;
	$bottom = null === $bottom ? $top : $bottom;
	$left   = null === $left ? $right : $left;

	return array(
		'unit'     => $unit,
		'top'      => (string) $top,
		'right'    => (string) $right,
		'bottom'   => (string) $bottom,
		'left'     => (string) $left,
		'isLinked' => ( $top === $right && $right === $bottom && $bottom === $left ),
	);
}

/**
 * Gap value for a container (`flex_gap`).
 *
 * @param int    $row    Row gap.
 * @param int    $column Column gap (null = same as row).
 * @param string $unit   Unit.
 * @return array
 */
function akd_seed_gap( $row, $column = null, $unit = 'px' ) {
	$column = null === $column ? $row : $column;

	return array(
		'unit'     => $unit,
		'row'      => (string) $row,
		'column'   => (string) $column,
		'size'     => $column,
		'isLinked' => ( $row === $column ),
	);
}

/**
 * Container element (Flexbox).
 *
 * Child containers get zero padding by default so the Kit's page gutter only applies to
 * top-level containers; pass `padding` explicitly to override.
 *
 * @param string $key      Readable key (stable ID).
 * @param array  $settings Elementor settings.
 * @param array  $children Child elements.
 * @param bool   $is_inner True for a nested container.
 * @return array
 */
function akd_seed_container( $key, array $settings = array(), array $children = array(), $is_inner = false ) {
	$defaults = array(
		'content_width' => $is_inner ? 'full' : 'boxed',
	);
	if ( $is_inner && ! isset( $settings['padding'] ) ) {
		$defaults['padding'] = akd_seed_dims( 0 );
	}

	return array(
		'id'       => akd_seed_id( $key ),
		'elType'   => 'container',
		'settings' => array_merge( $defaults, $settings ),
		'elements' => array_values( $children ),
		'isInner'  => (bool) $is_inner,
	);
}

/**
 * Classic widget element.
 *
 * @param string $key         Readable key (stable ID).
 * @param string $widget_type Widget name (heading, text-editor, button, image, icon-box, tabs, accordion, shortcode, html…).
 * @param array  $settings    Elementor settings.
 * @return array
 */
function akd_seed_widget( $key, $widget_type, array $settings = array() ) {
	return array(
		'id'         => akd_seed_id( $key ),
		'elType'     => 'widget',
		'widgetType' => $widget_type,
		'settings'   => $settings,
		'elements'   => array(),
	);
}

/**
 * Find a seeded post by its `akd_seed_key` meta (any status, any public or library type).
 *
 * @param string $seed_key  Seed key.
 * @param string $post_type Post type.
 * @return int Post ID or 0.
 */
function akd_seed_find( $seed_key, $post_type ) {
	$ids = get_posts(
		array(
			'post_type'        => $post_type,
			'post_status'      => array( 'publish', 'draft', 'private', 'pending', 'future' ),
			'meta_key'         => 'akd_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key -- Seed script, runs from WP-CLI only.
			'meta_value'       => $seed_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_value -- Seed script, runs from WP-CLI only.
			'fields'           => 'ids',
			'posts_per_page'   => 1,
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);

	return $ids ? (int) $ids[0] : 0;
}

/**
 * Create or update an Elementor-built post and write its Elementor data.
 *
 * @param array $args {
 *     @type string $seed_key      Required. Stable key stored in `akd_seed_key`.
 *     @type string $post_type     Default 'page'.
 *     @type string $title         Required.
 *     @type string $slug          Optional post_name.
 *     @type string $status        Default 'publish'.
 *     @type int    $author        Optional author ID.
 *     @type string $content       Optional plain post_content fallback.
 *     @type string $excerpt       Optional excerpt.
 *     @type array  $elements      Elementor elements (top-level containers).
 *     @type array  $page_settings Elementor page settings (`_elementor_page_settings`).
 *     @type string $template_type Elementor document type: wp-page, wp-post, container, section…
 *     @type string $page_template Value for `_wp_page_template` (default 'elementor_header_footer').
 *     @type string $library_type  For elementor_library: term of `elementor_library_type`.
 * }
 * @return int Post ID (0 on failure).
 */
function akd_seed_upsert( array $args ) {
	$args = wp_parse_args(
		$args,
		array(
			'post_type'     => 'page',
			'status'        => 'publish',
			'slug'          => '',
			'author'        => 0,
			'content'       => '',
			'excerpt'       => '',
			'elements'      => array(),
			'page_settings' => array(),
			'template_type' => 'wp-page',
			'page_template' => 'elementor_header_footer',
			'library_type'  => '',
		)
	);

	$post_id = akd_seed_find( $args['seed_key'], $args['post_type'] );

	$postarr = array(
		'post_type'      => $args['post_type'],
		'post_title'     => $args['title'],
		'post_status'    => $args['status'],
		'post_content'   => $args['content'],
		'post_excerpt'   => $args['excerpt'],
		'comment_status' => 'closed',
		'ping_status'    => 'closed',
	);
	if ( '' !== $args['slug'] ) {
		$postarr['post_name'] = $args['slug'];
	}
	if ( $args['author'] ) {
		$postarr['post_author'] = (int) $args['author'];
	}

	if ( $post_id ) {
		$postarr['ID'] = $post_id;
		$result        = wp_update_post( wp_slash( $postarr ), true );
		$action        = 'updated';
	} else {
		$result = wp_insert_post( wp_slash( $postarr ), true );
		$action = 'created';
	}

	if ( is_wp_error( $result ) || ! $result ) {
		WP_CLI::warning( sprintf( '%s: %s', $args['seed_key'], is_wp_error( $result ) ? $result->get_error_message() : 'insert failed' ) );
		return 0;
	}
	$post_id = (int) $result;

	update_post_meta( $post_id, 'akd_seed_key', $args['seed_key'] );
	update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $post_id, '_elementor_template_type', $args['template_type'] );
	update_post_meta( $post_id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '' );
	update_post_meta( $post_id, '_wp_page_template', $args['page_template'] );
	update_post_meta( $post_id, '_elementor_data', wp_slash( wp_json_encode( array_values( $args['elements'] ) ) ) );

	if ( $args['page_settings'] ) {
		update_post_meta( $post_id, '_elementor_page_settings', $args['page_settings'] );
	}

	if ( 'elementor_library' === $args['post_type'] && '' !== $args['library_type'] ) {
		wp_set_object_terms( $post_id, $args['library_type'], 'elementor_library_type' );
	}

	// Drop the cached CSS and element cache of this post so the next view regenerates them.
	delete_post_meta( $post_id, '_elementor_css' );
	delete_post_meta( $post_id, '_elementor_element_cache' );

	WP_CLI::log( sprintf( '• %s %s "%s" (#%d)', $args['post_type'], $action, $args['title'], $post_id ) );

	return $post_id;
}

/**
 * Walk Elementor data and collect problems: legacy section/column elements and hex colors.
 *
 * @param array $elements Elementor elements.
 * @return string[] Problems found (empty = clean).
 */
function akd_seed_audit( array $elements ) {
	$problems = array();
	foreach ( $elements as $el ) {
		$type = isset( $el['elType'] ) ? $el['elType'] : '';
		if ( in_array( $type, array( 'section', 'column' ), true ) ) {
			$problems[] = sprintf( '%s uses legacy elType "%s"', $el['id'], $type );
		}
		$json = wp_json_encode( isset( $el['settings'] ) ? $el['settings'] : array() );
		if ( preg_match( '/#[0-9a-fA-F]{3,8}\b/', (string) $json ) ) {
			$problems[] = sprintf( '%s has a hard-coded hex color', $el['id'] );
		}
		if ( ! empty( $el['elements'] ) ) {
			$problems = array_merge( $problems, akd_seed_audit( $el['elements'] ) );
		}
	}
	return $problems;
}

/**
 * Import an image from seed/images into the Media Library once (matched by `akd_seed_key`),
 * then keep its title and alt text up to date. Sizes and srcset are generated by WordPress.
 *
 * @param string $file     File name inside seed/images.
 * @param string $seed_key Stable key, e.g. "image/clinic-treatment-room".
 * @param string $alt      Alt text ('' for decorative images).
 * @param string $title    Attachment title.
 * @return int Attachment ID (0 on failure).
 */
function akd_seed_attachment( $file, $seed_key, $alt, $title ) {
	$path = dirname( __DIR__ ) . '/images/' . $file;
	$id   = akd_seed_find( $seed_key, 'attachment' );

	if ( ! $id ) {
		$id = (int) current( get_posts(
			array(
				'post_type'        => 'attachment',
				'post_status'      => 'inherit',
				'meta_key'         => 'akd_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key -- Seed script, runs from WP-CLI only.
				'meta_value'       => $seed_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_value -- Seed script, runs from WP-CLI only.
				'fields'           => 'ids',
				'posts_per_page'   => 1,
				'suppress_filters' => true,
			)
		) );
	}

	if ( ! $id ) {
		if ( ! is_readable( $path ) ) {
			WP_CLI::warning( sprintf( 'Image missing: %s', $file ) );
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = wp_tempnam( $file );
		if ( ! $tmp || ! copy( $path, $tmp ) ) {
			WP_CLI::warning( sprintf( 'Could not copy %s to a temporary file.', $file ) );
			return 0;
		}
		$id = media_handle_sideload(
			array(
				'name'     => $file,
				'tmp_name' => $tmp,
			),
			0,
			$title
		);
		if ( is_wp_error( $id ) ) {
			WP_CLI::warning( sprintf( '%s: %s', $file, $id->get_error_message() ) );
			return 0;
		}
		update_post_meta( $id, 'akd_seed_key', $seed_key );
		WP_CLI::log( sprintf( '• attachment created "%s" (#%d)', $title, $id ) );
	}

	$id = (int) $id;
	if ( get_the_title( $id ) !== $title ) {
		wp_update_post(
			array(
				'ID'         => $id,
				'post_title' => $title,
			)
		);
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );

	return $id;
}

/**
 * Elementor media value for an attachment.
 *
 * @param int $id Attachment ID.
 * @return array
 */
function akd_seed_media( $id ) {
	return array(
		'id'     => (int) $id,
		'url'    => (string) wp_get_attachment_url( (int) $id ),
		'source' => 'library',
	);
}

/**
 * Find or create a fictional author (role `author`). A long random password is set and never
 * printed: these accounts only sign posts, nobody logs in with them.
 *
 * @param string $login        User login.
 * @param string $display_name Display name.
 * @param string $first        First name.
 * @param string $last         Last name.
 * @param string $bio          Short biography.
 * @return int User ID (0 on failure).
 */
function akd_seed_author( $login, $display_name, $first, $last, $bio ) {
	$user = get_user_by( 'login', $login );
	$data = array(
		'display_name' => $display_name,
		'nickname'     => $display_name,
		'first_name'   => $first,
		'last_name'    => $last,
		'description'  => $bio,
		'role'         => 'author',
	);

	if ( $user ) {
		$data['ID'] = $user->ID;
		$result     = wp_update_user( $data );
	} else {
		$data['user_login'] = $login;
		$data['user_email'] = $login . '@example.com';
		$data['user_pass']  = wp_generate_password( 40, true, true );
		$result             = wp_insert_user( $data );
		if ( ! is_wp_error( $result ) ) {
			WP_CLI::log( sprintf( '• user created %s (#%d)', $login, $result ) );
		}
	}

	if ( is_wp_error( $result ) ) {
		WP_CLI::warning( sprintf( '%s: %s', $login, $result->get_error_message() ) );
		return 0;
	}

	return (int) $result;
}

