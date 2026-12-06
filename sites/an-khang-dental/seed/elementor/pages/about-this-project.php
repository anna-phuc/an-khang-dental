<?php
/**
 * T13 – About this project (/about-this-project/): goal, stack, what is custom code, time and demo
 * notes (spec section 1). T20 completes the time figure and the video link.
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/elementor/pages/about-this-project.php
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
<p>An Khang Dental is a <strong>demo website made for a portfolio</strong>: a fictional dental clinic in San Jose, California. The clinic, the dentists, the reviews and the phone number are invented. The goal is to show how a small-business website that collects appointment requests can be built with Elementor (free) and a little custom code, in a way that can be rebuilt from scripts.</p>
<h2>Goals</h2>
<ul>
<li>Turn visitors into appointment requests: a booking form on the Contact page and on every service page, with the price shown before anyone commits.</li>
<li>Keep the design consistent: every colour and font comes from Elementor's Global Colors and Global Fonts, so changing one value updates the whole site.</li>
<li>Stay fast and accessible on a phone: one self-hosted font, inline SVG icons, a map that only loads when asked, and WCAG AA colour contrast.</li>
<li>English only, prices in US dollars.</li>
</ul>
<h2>Stack</h2>
<ul>
<li>WordPress with the Hello Elementor theme and a child theme, <code>akd-child</code> (header, footer, service template, styles).</li>
<li>Elementor (free): Flexbox and Grid Containers, classic widgets, nested Tabs and Accordion, five reusable templates (Hero, Service Card, Book CTA, Doctor Card, FAQ).</li>
<li>A custom plugin, <code>akd-core</code>: the Service post type and price catalogue, the booking, contact and newsletter forms, the Inquiries screen in the admin, and site hardening.</li>
<li>Free plugins from WordPress.org for two-factor sign-in (Two Factor), login attempt limits (Limit Login Attempts Reloaded), backups (UpdraftPlus) and page caching (WP Super Cache). No SEO or form plugin.</li>
</ul>
<h2>What is custom code</h2>
<ul>
<li>Forms with server-side validation (US phone numbers, dates, services), a honeypot, a time trap and rate limiting; every request is stored as a private Inquiry and the clinic is notified by email.</li>
<li>Reference numbers and a starting-price estimate for each booking.</li>
<li>Seed scripts that create the Elementor pages and templates in PHP, import the images and write the menus, so the site can be rebuilt with the same result.</li>
<li>Header, footer, mobile action bar (call, WhatsApp, book), the shared service template and the click-to-load map.</li>
<li>SEO without a plugin: a meta description for every page, Open Graph tags, and structured data for the clinic (<code>Dentist</code> with address, phone and opening hours), breadcrumbs and service FAQs.</li>
<li>Light motion with no library: hover effects, reveal on scroll, a Back to top button and a soft parallax, all switched off when the visitor prefers reduced motion.</li>
</ul>
<h2>Time and process</h2>
<p>The site was built in five steps (plan, design, build, automated testing and code review), each closed by a written hand-off and a pass or fail check. The build itself was split into 20 small tasks of up to two hours each. Automated tests cover the forms, accessibility (axe), layouts at four screen widths, SEO markup, a scan for text in the wrong language and a Lighthouse performance budget for mobile.</p>
<h2>Please note</h2>
<p>This website is a demo. Do not enter real medical details or personal data in the forms. Messages are stored on the demo server only and are never sent to a real clinic.</p>
HTML;

$akd_elements = array(
	akd_c_page_hero( 'project/hero', 'About this project', 'About this project', 'How and why this demo clinic website was built.' ),
	akd_c_prose( 'project/body', $akd_html ),
);

$akd_problems = akd_seed_audit( $akd_elements );
if ( $akd_problems ) {
	WP_CLI::error( implode( '; ', $akd_problems ) );
}

$akd_id = akd_seed_upsert(
	array(
		'seed_key'      => 'page/about-this-project',
		'post_type'     => 'page',
		'title'         => 'About this project',
		'slug'          => 'about-this-project',
		'status'        => 'publish',
		'author'        => $akd_author ? $akd_author->ID : 0,
		'elements'      => $akd_elements,
		'template_type' => 'wp-page',
		'page_template' => 'elementor_header_footer',
	)
);
if ( ! $akd_id ) {
	WP_CLI::error( 'About this project page could not be saved.' );
}
update_post_meta( $akd_id, 'akd_meta_description', 'How this demo dental clinic website was built with WordPress, Elementor (free), a child theme and a custom plugin for forms and services.' );
