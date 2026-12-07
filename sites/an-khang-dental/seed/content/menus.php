<?php
/**
 * T13 – menus. "Main menu" at `menu-1` (Hello Elementor): Home, Services (+ the three service
 * pages), Pricing, Our Team, About, News, Contact. "Footer menu" at `footer` (akd-child):
 * About this project, Privacy Policy, Book an appointment (R5), Contact.
 * Idempotent: a menu is created only if missing; an item is added only if the menu does not
 * already link to that object; order and labels are updated in place. Nothing is deleted.
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/content/menus.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

/**
 * Find or create a menu by name.
 *
 * @param string $name Menu name.
 * @return int Menu term ID.
 */
function akd_seed_menu( $name ) {
	$menu = wp_get_nav_menu_object( $name );
	if ( $menu ) {
		return (int) $menu->term_id;
	}
	$id = wp_create_nav_menu( $name );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	WP_CLI::log( sprintf( '• menu created "%s" (#%d)', $name, $id ) );
	return (int) $id;
}

/**
 * Add or update one menu item that points to a post (page or service).
 *
 * @param int    $menu_id Menu ID.
 * @param string $type    Post type.
 * @param string $path    Slug/path of the post.
 * @param string $label   Label.
 * @param int    $order   Position.
 * @param int    $parent  Parent menu item ID (0 = top level).
 * @return int Menu item ID (0 if the target post is missing).
 */
function akd_seed_menu_item( $menu_id, $type, $path, $label, $order, $parent = 0 ) {
	$target = get_page_by_path( $path, OBJECT, $type );
	if ( ! $target instanceof WP_Post || 'publish' !== $target->post_status ) {
		WP_CLI::warning( sprintf( 'Menu target missing or not published: %s %s', $type, $path ) );
		return 0;
	}

	$item_id = 0;
	foreach ( (array) wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'any' ) ) as $item ) {
		if ( 'post_type' === $item->type && (int) $item->object_id === (int) $target->ID ) {
			$item_id = (int) $item->ID;
			break;
		}
	}

	$result = wp_update_nav_menu_item(
		$menu_id,
		$item_id,
		array(
			'menu-item-object-id' => $target->ID,
			'menu-item-object'    => $type,
			'menu-item-type'      => 'post_type',
			'menu-item-title'     => $label,
			'menu-item-position'  => $order,
			'menu-item-parent-id' => $parent,
			'menu-item-status'    => 'publish',
		)
	);
	if ( is_wp_error( $result ) ) {
		WP_CLI::warning( $result->get_error_message() );
		return 0;
	}
	if ( ! $item_id ) {
		WP_CLI::log( sprintf( '  + %s', $label ) );
	}
	return (int) $result;
}

$akd_main = akd_seed_menu( 'Main menu' );
akd_seed_menu_item( $akd_main, 'page', 'home', 'Home', 1 );
$akd_services = akd_seed_menu_item( $akd_main, 'page', 'services', 'Services', 2 );
akd_seed_menu_item( $akd_main, 'akd_service', 'braces-aligners', 'Braces & Aligners', 3, $akd_services );
akd_seed_menu_item( $akd_main, 'akd_service', 'dental-implants', 'Dental Implants', 4, $akd_services );
akd_seed_menu_item( $akd_main, 'akd_service', 'teeth-whitening', 'Teeth Whitening', 5, $akd_services );
akd_seed_menu_item( $akd_main, 'page', 'pricing', 'Pricing', 6 );
akd_seed_menu_item( $akd_main, 'page', 'our-team', 'Our Team', 7 );
akd_seed_menu_item( $akd_main, 'page', 'about', 'About', 8 );
akd_seed_menu_item( $akd_main, 'page', 'news', 'News', 9 );
akd_seed_menu_item( $akd_main, 'page', 'contact', 'Contact', 10 );

$akd_footer = akd_seed_menu( 'Footer menu' );
akd_seed_menu_item( $akd_footer, 'page', 'about-this-project', 'About this project', 1 );
akd_seed_menu_item( $akd_footer, 'page', 'privacy-policy', 'Privacy Policy', 2 );
akd_seed_menu_item( $akd_footer, 'page', 'book-appointment', 'Book an appointment', 3 );
akd_seed_menu_item( $akd_footer, 'page', 'contact', 'Contact', 4 );

$akd_locations = (array) get_theme_mod( 'nav_menu_locations', array() );
if ( ( $akd_locations['menu-1'] ?? 0 ) !== $akd_main || ( $akd_locations['footer'] ?? 0 ) !== $akd_footer ) {
	$akd_locations['menu-1'] = $akd_main;
	$akd_locations['footer'] = $akd_footer;
	set_theme_mod( 'nav_menu_locations', $akd_locations );
}

// Hello Elementor keeps a copy of the header menu in the Elementor Kit (Site Settings > Header,
// `hello_header_menu`) and writes it to `menu-1` every time the Kit is saved (kit.php, the editor,
// seed/tools/set-kit-color.php). Store the Main menu there too, so a Kit save never empties the header menu.
$akd_kit_id = (int) get_option( 'elementor_active_kit' );
$akd_kit_ps = $akd_kit_id ? get_post_meta( $akd_kit_id, '_elementor_page_settings', true ) : '';
if ( is_array( $akd_kit_ps ) && ( ! isset( $akd_kit_ps['hello_header_menu'] ) || (int) $akd_kit_ps['hello_header_menu'] !== $akd_main ) ) {
	$akd_kit_ps['hello_header_menu'] = (string) $akd_main;
	update_post_meta( $akd_kit_id, '_elementor_page_settings', wp_slash( $akd_kit_ps ) );
	WP_CLI::log( sprintf( '• Elementor Kit #%d header menu = Main menu (#%d)', $akd_kit_id, $akd_main ) );
}

WP_CLI::success( 'Menus ready: Main menu (menu-1), Footer menu (footer).' );
