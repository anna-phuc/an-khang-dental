<?php
/**
 * T13 – Privacy Policy (/privacy-policy/): what the forms store, hashed IP for rate limiting,
 * demo status, "do not enter real medical details". Also set as WordPress' privacy policy page.
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/elementor/pages/privacy-policy.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/components.php';

if ( ! class_exists( '\Elementor\Plugin' ) ) {
	WP_CLI::error( 'Elementor is not active – run seed/setup.sh first.' );
}

$akd_author = get_user_by( 'login', 'linh.nguyen' );

$akd_html = <<<'HTML'
<p>This is a <strong>demo website made for a portfolio</strong>, for a fictional clinic. It is not a real dental practice and does not provide medical services. Please do not enter real medical details, and use test data in the forms if you try them.</p>
<h2>What we collect</h2>
<ul>
<li><strong>Appointment requests:</strong> your name, email, phone number, the service and preferred date you choose, and any notes you add.</li>
<li><strong>Contact messages:</strong> your name, email, topic and message.</li>
<li><strong>Newsletter sign-ups:</strong> your email address.</li>
</ul>
<p>Each submission is stored as a private record that only site administrators can see, and a notification is sent to the site's administrator email address. We do not send marketing emails, and we do not sell or share your data.</p>
<h2>Spam protection</h2>
<p>To stop automated spam, the forms use a hidden field, a short time check and a limit on how many requests can be sent in ten minutes. For this limit we keep a one-way hash of your IP address for ten minutes; the IP address itself is not stored.</p>
<h2>Cookies and third parties</h2>
<p>The site does not use analytics or advertising cookies. The map on the Home and Contact pages is only loaded from Google Maps when you press "Load map"; Google's own privacy policy applies from that moment.</p>
<h2>Your choices</h2>
<p>You can ask for any record you submitted to be removed. Because this is a demo website, stored records may be cleared at any time.</p>
HTML;

$akd_elements = array(
	akd_c_page_hero( 'privacy/hero', 'Privacy Policy', 'Privacy Policy', 'What happens to the information you send through this demo website.' ),
	akd_c_prose( 'privacy/body', $akd_html ),
);

$akd_problems = akd_seed_audit( $akd_elements );
if ( $akd_problems ) {
	WP_CLI::error( implode( '; ', $akd_problems ) );
}

// Reuse WordPress' own privacy page if it exists (any status); otherwise create one.
$akd_existing = get_page_by_path( 'privacy-policy' );
if ( $akd_existing instanceof WP_Post && ! get_post_meta( $akd_existing->ID, 'akd_seed_key', true ) ) {
	update_post_meta( $akd_existing->ID, 'akd_seed_key', 'page/privacy-policy' );
}

$akd_id = akd_seed_upsert(
	array(
		'seed_key'      => 'page/privacy-policy',
		'post_type'     => 'page',
		'title'         => 'Privacy Policy',
		'slug'          => 'privacy-policy',
		'status'        => 'publish',
		'author'        => $akd_author ? $akd_author->ID : 0,
		'elements'      => $akd_elements,
		'template_type' => 'wp-page',
		'page_template' => 'elementor_header_footer',
	)
);
if ( ! $akd_id ) {
	WP_CLI::error( 'Privacy Policy page could not be saved.' );
}
update_post_meta( $akd_id, 'akd_meta_description', 'Privacy policy of the An Khang Dental demo website: what the forms store, how spam protection works, and why you should not enter real medical details.' );
if ( (int) get_option( 'wp_page_for_privacy_policy' ) !== $akd_id ) {
	update_option( 'wp_page_for_privacy_policy', $akd_id );
}
