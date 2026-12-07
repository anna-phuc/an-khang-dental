<?php
/**
 * An Khang Dental child theme bootstrap.
 *
 * Display only: header, footer, templates, styles and motion. Content types,
 * forms and SEO live in the akd-core plugin so the data survives a theme switch.
 *
 * @package Akd_Child
 */

defined( 'ABSPATH' ) || exit;

define( 'AKD_CHILD_VERSION', '0.2.0' );

require_once get_stylesheet_directory() . '/inc/icons.php';
require_once get_stylesheet_directory() . '/inc/template-tags.php';
require_once get_stylesheet_directory() . '/inc/shortcodes.php';

/**
 * Translations, menu locations.
 *
 * Hello Elementor registers `menu-1` (main menu); the child adds `footer`.
 *
 * @return void
 */
function akd_child_setup() {
	load_child_theme_textdomain( 'akd', get_stylesheet_directory() . '/languages' );

	register_nav_menus(
		array(
			'footer' => __( 'Footer menu', 'akd' ),
		)
	);

	// Service page hero (LCP): a 4:3 crop that matches how the hero shows the photo, instead of the
	// whole portrait original (implant-crown.jpg 666×1000, 73 KB → about 30 KB; QC r1 BUG-006).
	add_image_size( 'akd-hero', 640, 480, true );
}
add_action( 'after_setup_theme', 'akd_child_setup' );

/**
 * Logo (Appearance → Customize → Site Identity → Logo) and block editor styles. Runs after Hello
 * Elementor's setup so these sizes replace the parent's 350×100 custom-logo arguments.
 * Editor styles: the theme stylesheet inside the block editor, so the akd-core blocks (Booking
 * call-to-action, FAQ) look on the canvas as they do on the site.
 *
 * @return void
 */
function akd_child_setup_logo_and_editor() {
	add_theme_support(
		'custom-logo',
		array(
			'height'               => 80,
			'width'                => 240,
			'flex-height'          => true,
			'flex-width'           => true,
			'unlink-homepage-logo' => false,
		)
	);
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/main.css' );
}
add_action( 'after_setup_theme', 'akd_child_setup_logo_and_editor', 20 );

/**
 * Version string for a theme asset (file time, so edits bust the cache).
 *
 * @param string $relative Path inside the theme.
 * @return string
 */
function akd_child_asset_version( $relative ) {
	$file = get_stylesheet_directory() . '/' . ltrim( $relative, '/' );
	return AKD_CHILD_VERSION . '.' . ( file_exists( $file ) ? (string) filemtime( $file ) : '0' );
}

/**
 * Styles: main.css after Hello Elementor and Elementor (so equal-specificity rules win), and the
 * akd-core form styles on every page (the footer always has the newsletter form).
 * Hello's header/footer stylesheet is not needed: the header and footer are our own.
 *
 * @return void
 */
function akd_child_enqueue_assets() {
	$deps = array();
	foreach ( array( 'hello-elementor', 'hello-elementor-theme-style', 'akd-core-forms' ) as $handle ) {
		if ( wp_style_is( $handle, 'registered' ) ) {
			$deps[] = $handle;
		}
	}

	wp_enqueue_style(
		'akd-child',
		get_stylesheet_directory_uri() . '/assets/css/main.css',
		$deps,
		akd_child_asset_version( 'assets/css/main.css' )
	);

	wp_dequeue_style( 'hello-elementor-header-footer' );

	// Motion (T15): reveal, back to top, parallax, action bar while typing. No library, < 3 KB.
	wp_enqueue_script(
		'akd-child-motion',
		get_stylesheet_directory_uri() . '/assets/js/motion.js',
		array(),
		akd_child_asset_version( 'assets/js/motion.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	// Click-to-load map: registered here, enqueued by the [akd_map] shortcode only where a map is shown.
	wp_register_script(
		'akd-child-map',
		get_stylesheet_directory_uri() . '/assets/js/map-facade.js',
		array(),
		akd_child_asset_version( 'assets/js/map-facade.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'akd_child_enqueue_assets', 20 );

/**
 * Performance (T17): keep render-blocking work in <head> small.
 *
 * - jQuery (+ migrate) moves to the footer: only Elementor's footer scripts use it, nothing in
 *   <head> does, so it no longer blocks the first paint.
 * - Hello Elementor's frontend script only drives Hello's own header menu (`.site-header`), which
 *   the child replaces with a no-JS header, so it is not loaded.
 *
 * @return void
 */
function akd_child_trim_assets() {
	if ( is_admin() ) {
		return;
	}

	$scripts = wp_scripts();
	foreach ( array( 'jquery', 'jquery-core', 'jquery-migrate' ) as $handle ) {
		if ( isset( $scripts->registered[ $handle ] ) ) {
			$scripts->add_data( $handle, 'group', 1 );
		}
	}

	wp_dequeue_script( 'hello-theme-frontend' );
}
add_action( 'wp_enqueue_scripts', 'akd_child_trim_assets', 100 );

/**
 * Elementor widgets on this site that render as plain HTML/CSS and need no Elementor frontend
 * JavaScript. The nested accordion is a native <details>; assets/js/accordion.js keeps its
 * aria-expanded in sync when Elementor's script is not loaded. Nested Tabs (Pricing) are driven by
 * assets/js/tabs.js (tabs from 768 px, an accordion that opens and closes below; R5).
 *
 * @return string[]
 */
function akd_child_static_widgets() {
	return array( 'heading', 'text-editor', 'html', 'image', 'button', 'shortcode', 'nested-accordion', 'nested-tabs', 'icon', 'icon-list', 'spacer', 'divider' );
}

/**
 * Pricing tabs behaviour (R5): assets/js/tabs.js on every front-end view with a nested Tabs widget,
 * also for logged-in users (it takes the clicks before Elementor's own tabs handler). Not in the
 * Elementor editor preview, where Elementor's handler drives the widget.
 *
 * @return void
 */
function akd_child_enqueue_tabs() {
	if ( is_admin() || isset( $_GET['elementor-preview'] ) || ! in_array( 'nested-tabs', akd_child_page_widgets(), true ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check of a public query var.
		return;
	}

	wp_enqueue_script(
		'akd-child-tabs',
		get_stylesheet_directory_uri() . '/assets/js/tabs.js',
		array(),
		akd_child_asset_version( 'assets/js/tabs.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'akd_child_enqueue_tabs', 20 );

/**
 * Widget types used by the Elementor document of the current singular view.
 *
 * @return string[] Empty when the view has no Elementor data.
 */
function akd_child_page_widgets() {
	if ( ! is_singular() ) {
		return array();
	}
	$data = get_post_meta( get_queried_object_id(), '_elementor_data', true );
	if ( ! is_string( $data ) || ! preg_match_all( '/"widgetType":"([a-z0-9_-]+)"/', $data, $found ) ) {
		return array();
	}

	return array_values( array_unique( $found[1] ) );
}

/**
 * Performance (T17, PLAN: Elementor frontend only on pages that need it): pages whose Elementor
 * widgets are all static (every page; Pricing's nested tabs use tabs.js since R5) do not load Elementor's
 * frontend scripts and jQuery (~250 KB). Runs on wp_footer before the footer scripts are printed.
 * Logged-in users and the Elementor preview keep everything (editor, admin bar).
 *
 * @return void
 */
function akd_child_drop_elementor_js() {
	if ( is_admin() || is_user_logged_in() || is_customize_preview() ) {
		return;
	}
	if ( isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check of a public query var.
		return;
	}
	$widgets = akd_child_page_widgets();
	// The An Khang Dental widgets of akd-core (akd-*) print plain HTML and need no Elementor script.
	$others = array_filter(
		array_diff( $widgets, akd_child_static_widgets() ),
		static function ( $widget ) {
			return 0 !== strpos( $widget, 'akd-' );
		}
	);
	if ( $others ) {
		return;
	}

	foreach ( array( 'elementor-frontend', 'elementor-frontend-modules', 'elementor-webpack-runtime', 'jquery-ui-core', 'jquery' ) as $handle ) {
		wp_dequeue_script( $handle );
	}

	if ( in_array( 'nested-accordion', $widgets, true ) ) {
		wp_enqueue_script(
			'akd-child-accordion',
			get_stylesheet_directory_uri() . '/assets/js/accordion.js',
			array(),
			akd_child_asset_version( 'assets/js/accordion.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
}
add_action( 'wp_footer', 'akd_child_drop_elementor_js', 15 );

/**
 * Performance (T17): print the small and the page-specific stylesheets in <head> inline instead
 * of as separate render-blocking requests: Hello reset/theme, akd-core forms, the Elementor Kit
 * CSS, small Elementor widget/base files and the Elementor CSS of the current page (used by this
 * page only, so a separate file gains nothing from the browser cache; inline it is gzipped with
 * the cached HTML). Shared stylesheets (main.css, Elementor's frontend CSS) stay external and
 * cacheable, as do files with a media query other than "all". Core does the inlining
 * (wp_maybe_inline_styles(), wp_head priority 1, smallest first, budget below); this only tells
 * core where each local file is. Runs last on wp_enqueue_scripts, i.e. after every stylesheet is
 * queued and before core inlines them.
 *
 * @return void
 */
function akd_child_inline_small_styles() {
	$styles  = wp_styles();
	$content = content_url( '/' );

	foreach ( $styles->queue as $handle ) {
		$inline = in_array( $handle, array( 'hello-elementor', 'hello-elementor-theme-style', 'akd-core-forms' ), true )
			|| 0 === strpos( $handle, 'widget-' )
			|| 0 === strpos( $handle, 'base-' )
			|| 'elementor-post-' . (int) get_option( 'elementor_active_kit' ) === $handle
			|| ( is_singular() && 'elementor-post-' . get_queried_object_id() === $handle );
		$style  = isset( $styles->registered[ $handle ] ) ? $styles->registered[ $handle ] : null;
		if ( ! $inline || ! $style || ! is_string( $style->src ) || $styles->get_data( $handle, 'path' ) ) {
			continue;
		}
		if ( ! in_array( (string) $style->args, array( '', 'all' ), true ) || 0 !== strpos( $style->src, $content ) ) {
			continue;
		}
		$file = WP_CONTENT_DIR . '/' . strtok( substr( $style->src, strlen( $content ) ), '?' );
		if ( is_file( $file ) && is_readable( $file ) ) {
			$styles->add_data( $handle, 'path', $file );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'akd_child_inline_small_styles', 9999 );

/**
 * Inline budget for the styles above (core default 40 KB): room for the largest Elementor page CSS
 * (the Home page, about 100 KB uncompressed) next to the small files.
 *
 * @return int Bytes.
 */
function akd_child_inline_styles_limit() {
	return 160000;
}
add_filter( 'styles_inline_size_limit', 'akd_child_inline_styles_limit' );

/**
 * No emoji detection script or emoji styles: the site uses inline SVG icons, and modern systems
 * render emoji natively.
 *
 * @return void
 */
function akd_child_disable_emoji() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
}
add_action( 'init', 'akd_child_disable_emoji' );

/**
 * The footer prints the newsletter form on every page, so akd-core loads its form styles in <head>.
 *
 * @return bool
 */
function akd_child_load_form_styles() {
	return true;
}
add_filter( 'akd_core_enqueue_form_styles', 'akd_child_load_form_styles' );

/**
 * Preload the one self-hosted font file (Inter variable, latin). No request to Google Fonts.
 *
 * @return void
 */
function akd_child_preload_font() {
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( get_stylesheet_directory_uri() . '/assets/fonts/inter-var-latin.woff2' )
	);
}
add_action( 'wp_head', 'akd_child_preload_font', 1 );

/**
 * Hello Elementor prints its own skip link and header/footer only through its header.php/footer.php,
 * which the child replaces; make sure nothing else adds a second skip link.
 *
 * @return bool
 */
function akd_child_disable_hello_skip_link() {
	return false;
}
add_filter( 'hello_elementor_enable_skip_link', 'akd_child_disable_hello_skip_link' );

/**
 * Elementor's "Elementor Full Width" (header-footer) template prints no <main>: open one around the
 * page content so every page has exactly one main landmark (Hello's own templates and 404.php
 * print theirs).
 *
 * @return void
 */
function akd_child_elementor_main_open() {
	echo '<main class="akd-main akd-main--elementor">';
}
add_action( 'elementor/page_templates/header-footer/before_content', 'akd_child_elementor_main_open' );

/**
 * Close the <main> opened above.
 *
 * @return void
 */
function akd_child_elementor_main_close() {
	echo '</main>';
}
add_action( 'elementor/page_templates/header-footer/after_content', 'akd_child_elementor_main_close' );

/**
 * Hero images are the LCP element: load them eagerly with high fetch priority and a `sizes` value
 * that matches the two-column hero (design: 560 px column from 1024 px). The seed flags those
 * attachments with the post meta `akd_lcp`; every other image keeps WordPress' lazy loading.
 *
 * @param array        $attr       Image attributes.
 * @param WP_Post|null $attachment Attachment.
 * @return array
 */
function akd_child_lcp_image_attributes( $attr, $attachment ) {
	if ( ! $attachment instanceof WP_Post || ! is_front_page() || '1' !== get_post_meta( $attachment->ID, 'akd_lcp', true ) ) {
		return $attr;
	}
	$attr['fetchpriority'] = 'high';
	$attr['loading']       = 'eager';
	$attr['decoding']      = 'async';
	$attr['sizes']         = '(min-width: 1240px) 560px, (min-width: 1024px) 45vw, calc(100vw - 40px)';

	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'akd_child_lcp_image_attributes', 20, 2 );

/**
 * Never let WordPress add `loading="lazy"` to an image that already asks for high fetch priority
 * (the hero images printed above).
 *
 * @param string|false $value   Loading value WordPress wants to add.
 * @param string       $image   Image tag.
 * @return string|false
 */
function akd_child_no_lazy_for_lcp( $value, $image ) {
	if ( is_string( $image ) && false !== strpos( $image, 'fetchpriority="high"' ) ) {
		return false;
	}
	return $value;
}
add_filter( 'wp_img_tag_add_loading_attr', 'akd_child_no_lazy_for_lcp', 10, 2 );

/**
 * Favicon, part 1: the vector mark for browsers that prefer SVG. The PNG sizes, the Apple touch
 * icon and /favicon.ico come from the WordPress Site Icon (set by seed/content/site-icon.php),
 * printed by core in wp_head.
 *
 * @return void
 */
function akd_child_favicon_svg() {
	printf(
		'<link rel="icon" href="%s" type="image/svg+xml" sizes="any">' . "\n",
		esc_url( get_stylesheet_directory_uri() . '/assets/icons/favicon.svg' )
	);
}
add_action( 'wp_head', 'akd_child_favicon_svg', 98 );

/**
 * Favicon, part 2: while no Site Icon is chosen (fresh install before the seed), use the theme's
 * PNG files instead of the WordPress logo, on the front end and for /favicon.ico.
 * The admin keeps the real value so Settings > General shows the true state.
 *
 * @param string $url  Site Icon URL (or the fallback passed by the caller).
 * @param int    $size Requested size in pixels.
 * @return string
 */
function akd_child_fallback_site_icon( $url, $size ) {
	if ( is_admin() || (int) get_option( 'site_icon' ) ) {
		return $url;
	}
	$file = ( (int) $size <= 32 ) ? 'favicon-32.png' : 'apple-touch-icon.png';
	return get_stylesheet_directory_uri() . '/assets/icons/' . $file;
}
add_filter( 'get_site_icon_url', 'akd_child_fallback_site_icon', 10, 2 );
