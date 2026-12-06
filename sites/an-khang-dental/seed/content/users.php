<?php
/**
 * Fictional authors (role `author`) who sign the public pages and posts, so no public content is
 * attributed to the administrator (whose login would otherwise show in /author/<login>/).
 * Random 40-character passwords are generated and never printed; nobody logs in with these users.
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/content/users.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/elementor/lib.php';

akd_seed_author(
	'linh.nguyen',
	'Dr. Linh Nguyen',
	'Linh',
	'Nguyen',
	'Dr. Linh Nguyen, DDS, is the lead dentist at An Khang Dental (a fictional clinic for this demo). She focuses on gentle general and cosmetic dentistry.'
);
akd_seed_author(
	'marcus.tran',
	'Dr. Marcus Tran',
	'Marcus',
	'Tran',
	'Dr. Marcus Tran, DMD, is the orthodontist at An Khang Dental (a fictional clinic for this demo). He treats teens and adults with braces and clear aligners.'
);

WP_CLI::success( 'Fictional authors ready: linh.nguyen, marcus.tran.' );
