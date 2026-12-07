<?php
/**
 * Plugin Name:       An Khang Dental Core
 * Description:       Site data for An Khang Dental: the Service post type and its catalog (prices as service meta), the "An Khang Dental settings" page (clinic details, opening hours, business wording), data shortcodes, the booking, contact and newsletter forms (stored as private Inquiries), SEO meta + JSON-LD (Dentist, FAQPage, BreadcrumbList), comment and author-archive hardening. Kept out of the theme so content survives a theme switch.
 * Version:           0.2.0
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Author:            An Khang Dental (portfolio demo)
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       akd
 * Domain Path:       /languages
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

define( 'AKD_CORE_VERSION', '0.2.0' );
define( 'AKD_CORE_FILE', __FILE__ );
define( 'AKD_CORE_DIR', plugin_dir_path( __FILE__ ) );

require_once AKD_CORE_DIR . 'includes/settings.php';
require_once AKD_CORE_DIR . 'includes/catalog.php';
require_once AKD_CORE_DIR . 'includes/post-types.php';
require_once AKD_CORE_DIR . 'includes/meta-boxes.php';
require_once AKD_CORE_DIR . 'includes/hardening.php';
require_once AKD_CORE_DIR . 'includes/inquiry-cpt.php';
require_once AKD_CORE_DIR . 'includes/inquiry-admin.php';
require_once AKD_CORE_DIR . 'includes/forms.php';
require_once AKD_CORE_DIR . 'includes/business-info.php';
require_once AKD_CORE_DIR . 'includes/data-shortcodes.php';
require_once AKD_CORE_DIR . 'includes/price-tokens.php';
require_once AKD_CORE_DIR . 'includes/form-booking.php';
require_once AKD_CORE_DIR . 'includes/form-contact.php';
require_once AKD_CORE_DIR . 'includes/form-newsletter.php';
require_once AKD_CORE_DIR . 'includes/static-demo.php';
require_once AKD_CORE_DIR . 'includes/seo.php';
require_once AKD_CORE_DIR . 'includes/seo-fields.php';
require_once AKD_CORE_DIR . 'includes/elementor.php';
require_once AKD_CORE_DIR . 'includes/blocks.php';

/**
 * On activation: register the Service post type, then rebuild rewrite rules so
 * /services/<slug>/ resolves immediately.
 *
 * @return void
 */
function akd_core_activate() {
	akd_core_register_post_types();
	flush_rewrite_rules();
}
register_activation_hook( AKD_CORE_FILE, 'akd_core_activate' );

/**
 * On deactivation: drop the custom rewrite rules (data is kept).
 *
 * @return void
 */
function akd_core_deactivate() {
	unregister_post_type( 'akd_service' );
	flush_rewrite_rules();
}
register_deactivation_hook( AKD_CORE_FILE, 'akd_core_deactivate' );

/**
 * Load plugin translations.
 *
 * @return void
 */
function akd_core_load_textdomain() {
	load_plugin_textdomain( 'akd', false, dirname( plugin_basename( AKD_CORE_FILE ) ) . '/languages' );
}
add_action( 'init', 'akd_core_load_textdomain', 0 );
