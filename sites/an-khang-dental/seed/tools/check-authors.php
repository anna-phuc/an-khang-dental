<?php
/**
 * Read-only check (T13): no published page, post or service is signed by an administrator; every
 * public item belongs to a fictional `author`. Prints one line per item and "ok" when all pass.
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/tools/check-authors.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

$akd_fail  = 0;
$akd_items = get_posts(
	array(
		'post_type'      => array( 'page', 'post', 'akd_service' ),
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'no_found_rows'  => true,
		'orderby'        => 'ID',
		'order'          => 'ASC',
	)
);
foreach ( $akd_items as $akd_item ) {
	$akd_user = get_userdata( (int) $akd_item->post_author );
	$akd_ok   = $akd_user && ! user_can( $akd_user, 'manage_options' ) && in_array( 'author', (array) $akd_user->roles, true );
	if ( ! $akd_ok ) {
		++$akd_fail;
	}
	WP_CLI::log(
		sprintf(
			'%s %s #%d "%s" – %s',
			$akd_ok ? 'PASS' : 'FAIL',
			$akd_item->post_type,
			$akd_item->ID,
			$akd_item->post_title,
			$akd_user ? $akd_user->display_name . ' (' . implode( ',', (array) $akd_user->roles ) . ')' : 'no author (0)'
		)
	);
}

if ( $akd_fail ) {
	WP_CLI::error( sprintf( '%d public item(s) not signed by a fictional author.', $akd_fail ) );
}
WP_CLI::log( 'ok' );
