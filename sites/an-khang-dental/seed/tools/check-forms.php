<?php
/**
 * Read-only checks for the form foundation (T05). Run:
 *   bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/tools/check-forms.php
 * Prints one line per check and "ok" at the end when everything passed. Writes nothing (only the
 * form HMAC key option is created once if missing; roles are tested on in-memory user objects;
 * $_POST is restored afterwards).
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

$GLOBALS['akd_check_fail'] = 0;

/**
 * Print a check result.
 *
 * @param string $label Check.
 * @param bool   $ok    Passed.
 * @return void
 */
function akd_check_forms_line( $label, $ok ) {
	if ( ! $ok ) {
		++$GLOBALS['akd_check_fail'];
	}
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI output.
}

$akd_pto = get_post_type_object( 'akd_inquiry' );
akd_check_forms_line( 'akd_inquiry registered', $akd_pto instanceof WP_Post_Type );
if ( ! $akd_pto instanceof WP_Post_Type ) {
	echo "FAIL\n";
	return;
}

akd_check_forms_line( 'not public / not queryable / no REST / excluded from search', ! $akd_pto->public && ! $akd_pto->publicly_queryable && ! $akd_pto->show_in_rest && $akd_pto->exclude_from_search );
akd_check_forms_line( 'show_ui', (bool) $akd_pto->show_ui );

$akd_caps = (array) $akd_pto->cap;
foreach ( array( 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_others_posts', 'publish_posts' ) as $akd_cap ) {
	akd_check_forms_line( "cap $akd_cap = manage_options", isset( $akd_caps[ $akd_cap ] ) && 'manage_options' === $akd_caps[ $akd_cap ] );
}
akd_check_forms_line( 'cap create_posts = do_not_allow', isset( $akd_caps['create_posts'] ) && 'do_not_allow' === $akd_caps['create_posts'] );

// In-memory users per role (nothing is saved).
foreach ( array( 'author', 'editor', 'administrator' ) as $akd_role ) {
	$akd_role_obj = get_role( $akd_role );
	if ( ! $akd_role_obj ) {
		akd_check_forms_line( "role $akd_role exists", false );
		continue;
	}
	$akd_user          = new WP_User( 0 );
	$akd_user->roles   = array( $akd_role );
	$akd_user->allcaps = array_merge( $akd_role_obj->capabilities, array( $akd_role => true ) );

	$akd_menu   = $akd_user->has_cap( $akd_caps['edit_posts'] );
	$akd_read   = $akd_user->has_cap( $akd_caps['read_private_posts'] );
	$akd_delete = $akd_user->has_cap( $akd_caps['delete_private_posts'] );
	$akd_create = $akd_user->has_cap( $akd_caps['create_posts'] );

	if ( 'administrator' === $akd_role ) {
		akd_check_forms_line( 'administrator: menu + read + delete, no create', $akd_menu && $akd_read && $akd_delete && ! $akd_create );
	} else {
		akd_check_forms_line( "$akd_role: no menu / read / delete / create", ! $akd_menu && ! $akd_read && ! $akd_delete && ! $akd_create );
	}
}

// The real owner account (first administrator) through user_can().
$akd_admins = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => 'ID',
	)
);
if ( $akd_admins ) {
	$akd_owner = (int) $akd_admins[0];
	akd_check_forms_line( 'owner account: edit_posts (menu) yes, create_posts no', user_can( $akd_owner, $akd_caps['edit_posts'] ) && ! user_can( $akd_owner, $akd_caps['create_posts'] ) );
}

// RV-201: array input is treated as empty, scalars are sanitized.
$akd_saved_post = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- test fixture.
$_POST          = array(
	'email'       => array( 'x' ),
	'akd_return'  => array( 'x' ),
	'name'        => ' <b>Ana</b> ',
	'akd_website' => array( 'x' ),
	'akd_inst'    => array( '2' ),
);
akd_check_forms_line( "akd_core_post( array ) === ''", '' === akd_core_post( 'email' ) );
akd_check_forms_line( 'akd_core_post( string ) sanitized', 'Ana' === akd_core_post( 'name' ) );
akd_check_forms_line( 'akd_core_post_filled( array honeypot ) === true', true === akd_core_post_filled( 'akd_website' ) );
akd_check_forms_line( 'akd_core_form_return_url( array ) = home', home_url( '/' ) === akd_core_form_return_url() );
akd_check_forms_line( 'akd_core_form_posted_instance( array ) = 1', 1 === akd_core_form_posted_instance() );
$_POST = $akd_saved_post;

// Client IP + network hashing.
akd_check_forms_line( 'client network IPv6 /64', '2001:db8:1:2::/64' === akd_core_client_network( '2001:db8:1:2:aaaa:bbbb:cccc:dddd' ) );
akd_check_forms_line( 'client network IPv4-mapped', '203.0.113.9' === akd_core_client_network( '::ffff:203.0.113.9' ) );
akd_check_forms_line( 'rate key has no raw IP', false === strpos( akd_core_rate_key(), '127.0.0.1' ) && 0 === strpos( akd_core_rate_key(), 'akd_rl_' ) );

// Signatures.
$akd_ts = akd_core_form_timestamp();
akd_check_forms_line( 'time stamp is "<time>.<32 hex>"', 1 === preg_match( '/^\d{10}\.[0-9a-f]{32}$/', $akd_ts ) );
akd_check_forms_line( 'ref signature differs per ref', akd_core_form_ref_sig( 'AKD-202611' ) !== akd_core_form_ref_sig( 'AKD-202612' ) );

// Sitemap and admin helpers (no inquiry needed).
akd_check_forms_line( 'sitemap filter drops akd_inquiry', ! isset( akd_core_sitemap_post_types( array( 'akd_inquiry' => 1 ) )['akd_inquiry'] ) );
$akd_cols = akd_core_inquiry_columns( array( 'cb' => '<input type="checkbox" />' ) );
akd_check_forms_line( 'admin columns Type/Name/Email/Service/Preferred date/Date', array( 'cb', 'title', 'akd_type', 'akd_name', 'akd_email', 'akd_service', 'akd_preferred_date', 'date' ) === array_keys( $akd_cols ) );

echo 0 === $GLOBALS['akd_check_fail'] ? "ok\n" : 'FAILED: ' . $GLOBALS['akd_check_fail'] . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI output.
