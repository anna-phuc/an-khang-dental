<?php
/**
 * BE-AKD-R3-02 – price shortcodes in block-editor content → price tokens.
 *
 * Every post, page and synced pattern edited with the block editor (not Elementor) whose content still holds
 * [akd_price service=…] / [akd_price item=…] gets the price token instead, so the editor canvas shows the price
 * itself. Only `post_content` is updated (Elementor data, meta and other fields are not touched); when the post
 * body was written by the seed (`akd_seed_hash`), the hash follows, so content/posts.php still recognises it.
 * Idempotent: a second run finds no shortcode and changes nothing. Other [akd_…] shortcodes are only reported
 * (they keep working on the front end).
 *
 * Back up first: bash scripts/backup-site.sh an-khang-dental
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/content/price-tokens.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/price-token-lib.php';

global $wpdb;

$akd_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-off seed lookup.
	"SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('post', 'page', 'wp_block') AND post_status NOT IN ('trash', 'auto-draft', 'inherit') AND post_content LIKE '%[akd\\_%' ORDER BY ID"
);

$akd_changed = 0;
$akd_checked = 0;
foreach ( array_map( 'intval', $akd_ids ) as $akd_id ) {
	if ( 'builder' === get_post_meta( $akd_id, '_elementor_edit_mode', true ) ) {
		continue; // Elementor page: its content is the Elementor data, not edited in the block editor.
	}
	++$akd_checked;
	$akd_before  = (string) get_post_field( 'post_content', $akd_id, 'raw' );
	$akd_unknown = array();
	$akd_after   = akd_seed_price_shortcodes_to_tokens( $akd_before, $akd_unknown );

	if ( $akd_after !== $akd_before ) {
		$akd_hash   = (string) get_post_meta( $akd_id, 'akd_seed_hash', true );
		$akd_seeded = '' !== $akd_hash && hash_equals( $akd_hash, md5( $akd_before ) );
		$akd_result = wp_update_post(
			wp_slash(
				array(
					'ID'           => $akd_id,
					'post_content' => $akd_after,
				)
			),
			true
		);
		if ( is_wp_error( $akd_result ) ) {
			WP_CLI::warning( sprintf( '#%d not updated: %s', $akd_id, $akd_result->get_error_message() ) );
			continue;
		}
		if ( $akd_seeded ) {
			update_post_meta( $akd_id, 'akd_seed_hash', md5( (string) get_post_field( 'post_content', $akd_id, 'raw' ) ) );
		}
		++$akd_changed;
		WP_CLI::log( sprintf( '• #%d "%s": price shortcodes → price tokens', $akd_id, get_the_title( $akd_id ) ) );
	}

	foreach ( $akd_unknown as $akd_code ) {
		WP_CLI::warning( sprintf( '#%d: %s – unknown service or price line, left as it is', $akd_id, $akd_code ) );
	}
	if ( preg_match_all( '/\[akd_(?!price\b)[a-z_]+[^\]]*\]/', $akd_after, $akd_other ) ) {
		WP_CLI::log( sprintf( '  #%d still has other data shortcodes (front end unchanged): %s', $akd_id, implode( ' ', array_unique( $akd_other[0] ) ) ) );
	}
}

WP_CLI::success( sprintf( 'Price tokens: %d block-editor item(s) checked, %d updated.', $akd_checked, $akd_changed ) );
