<?php
/**
 * Elementor integration: the "An Khang Dental" widget category and the site's own widgets.
 *
 * Two kinds of widget (plan/minor-fix-brief.md A4):
 * - Data widgets (Business field, Breadcrumb) print values from Settings → An Khang Dental settings,
 *   the services or the current page. They have no JavaScript template, so the Elementor editor
 *   renders their preview with PHP and always shows the real value (never a raw shortcode).
 * - Content widgets (trust row, review card, price table, card links, doctor photo and details, card
 *   icon, check list, steps, arrow link) hold text typed by the clinic. They have a JavaScript
 *   template that builds the same markup as the PHP render, so the canvas updates at once and the
 *   text can be edited in place (inline editing). Repeating items use a Repeater control.
 *
 * Every widget prints the markup the site already used (same classes), so akd-child/main.css styles
 * it unchanged. Data the templates need in the editor (prices, phone, icons) is printed once as
 * `window.akdElementor`.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Widget classes: file name (includes/elementor/) => class name.
 *
 * @return array<string, string>
 */
function akd_core_elementor_widget_classes() {
	return array(
		'class-akd-core-widget-business-field.php' => 'Akd_Core_Widget_Business_Field',
		'class-akd-core-widget-breadcrumb.php'     => 'Akd_Core_Widget_Breadcrumb',
		'class-akd-core-widget-trust-row.php'      => 'Akd_Core_Widget_Trust_Row',
		'class-akd-core-widget-review-card.php'    => 'Akd_Core_Widget_Review_Card',
		'class-akd-core-widget-price-table.php'    => 'Akd_Core_Widget_Price_Table',
		'class-akd-core-widget-card-links.php'     => 'Akd_Core_Widget_Card_Links',
		'class-akd-core-widget-card-icon.php'      => 'Akd_Core_Widget_Card_Icon',
		'class-akd-core-widget-doctor-photo.php'   => 'Akd_Core_Widget_Doctor_Photo',
		'class-akd-core-widget-doctor-details.php' => 'Akd_Core_Widget_Doctor_Details',
		'class-akd-core-widget-check-list.php'     => 'Akd_Core_Widget_Check_List',
		'class-akd-core-widget-steps.php'          => 'Akd_Core_Widget_Steps',
		'class-akd-core-widget-arrow-link.php'     => 'Akd_Core_Widget_Arrow_Link',
	);
}

/**
 * Register the widgets (Elementor ≥ 3.5 hook).
 *
 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager.
 * @return void
 */
function akd_core_register_elementor_widgets( $widgets_manager ) {
	require_once AKD_CORE_DIR . 'includes/elementor/class-akd-core-widget-base.php';
	foreach ( akd_core_elementor_widget_classes() as $file => $class ) {
		require_once AKD_CORE_DIR . 'includes/elementor/' . $file;
		$widgets_manager->register( new $class() );
	}
}
add_action( 'elementor/widgets/register', 'akd_core_register_elementor_widgets' );

/**
 * Widget category "An Khang Dental", listed first in the Elementor panel.
 *
 * @param \Elementor\Elements_Manager $elements_manager Elements manager.
 * @return void
 */
function akd_core_register_elementor_category( $elements_manager ) {
	$elements_manager->add_category(
		'akd',
		array(
			'title' => __( 'An Khang Dental', 'akd' ),
			'icon'  => 'eicon-heart-o',
		)
	);
}
add_action( 'elementor/elements/categories_registered', 'akd_core_register_elementor_category' );

/**
 * Icon from the child theme's icon set (static SVG), or '' when the theme is not active.
 *
 * @param string $name      Icon name.
 * @param string $css_class Extra class.
 * @return string
 */
function akd_core_theme_icon( $name, $css_class = '' ) {
	return function_exists( 'akd_child_icon' ) ? akd_child_icon( (string) $name, (string) $css_class ) : '';
}

/**
 * Icons the widgets can use (names of the child theme's icon set).
 *
 * @return array<string, string> Name => label.
 */
function akd_core_icon_choices() {
	return array(
		''               => __( 'None', 'akd' ),
		'tooth'          => __( 'Tooth', 'akd' ),
		'sparkles'       => __( 'Sparkles', 'akd' ),
		'braces'         => __( 'Braces', 'akd' ),
		'implant'        => __( 'Implant', 'akd' ),
		'shield-check'   => __( 'Shield', 'akd' ),
		'emergency'      => __( 'Emergency', 'akd' ),
		'heart'          => __( 'Heart', 'akd' ),
		'scan'           => __( 'Scan', 'akd' ),
		'award'          => __( 'Award', 'akd' ),
		'star'           => __( 'Star', 'akd' ),
		'calendar-check' => __( 'Calendar with check', 'akd' ),
		'calendar'       => __( 'Calendar', 'akd' ),
		'clock'          => __( 'Clock', 'akd' ),
		'tag'            => __( 'Price tag', 'akd' ),
		'phone'          => __( 'Phone', 'akd' ),
		'message-circle' => __( 'Chat bubble', 'akd' ),
		'map-pin'        => __( 'Map pin', 'akd' ),
		'mail'           => __( 'Email', 'akd' ),
		'check'          => __( 'Check mark', 'akd' ),
		'arrow-right'    => __( 'Arrow right', 'akd' ),
		'info'           => __( 'Info', 'akd' ),
		'user'           => __( 'Person', 'akd' ),
	);
}

/**
 * Service choices for widget controls: catalog key => name.
 *
 * @return array<string, string>
 */
function akd_core_service_choices() {
	$choices = array();
	foreach ( akd_core_service_catalog() as $key => $service ) {
		$choices[ $key ] = $service['label'];
	}
	return $choices;
}

/**
 * "Other prices" choices: item key => "Service – line".
 *
 * @return array<string, string>
 */
function akd_core_price_item_choices() {
	$choices = array();
	foreach ( akd_core_service_catalog() as $service ) {
		foreach ( $service['items'] as $item_key => $item ) {
			if ( ! isset( $choices[ $item_key ] ) ) {
				$choices[ $item_key ] = $service['label'] . ' – ' . $item['label'];
			}
		}
	}
	return $choices;
}

/**
 * Data the JavaScript templates need to show real values in the editor: prices, phone and icons.
 *
 * @return array
 */
function akd_core_elementor_editor_data() {
	$info     = akd_core_business_info();
	$services = array();
	$items    = array();
	foreach ( akd_core_service_catalog() as $key => $service ) {
		$services[ $key ] = akd_core_format_price( (int) $service['price_from'] );
		foreach ( $service['items'] as $item_key => $item ) {
			if ( ! isset( $items[ $item_key ] ) ) {
				$items[ $item_key ] = akd_core_format_price( (int) $item['price'] );
			}
		}
	}
	$icons = array();
	foreach ( array_keys( akd_core_icon_choices() ) as $name ) {
		if ( '' !== $name ) {
			$icons[ $name ] = akd_core_theme_icon( $name );
		}
	}

	return array(
		'phone'    => $info['phone_display'],
		'tel'      => '' !== $info['phone_e164'] ? 'tel:' . $info['phone_e164'] : '',
		'services' => $services,
		'items'    => $items,
		'icons'    => $icons,
	);
}

/**
 * Print the editor data and two small helpers used by the widget templates, in the editor window
 * (where Elementor compiles the JavaScript templates).
 *
 * @return void
 */
function akd_core_elementor_editor_scripts() {
	$data = wp_json_encode( akd_core_elementor_editor_data(), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	$js   = 'window.akdElementor=' . $data . ';'
		. 'window.akdElementor.icon=function(n,c){var s=window.akdElementor.icons[n]||"";return c?s.replace(\'class="akd-icon"\',\'class="akd-icon \'+c+\'"\'):s;};'
		. 'window.akdElementor.price=function(t,k){var m=t==="item"?window.akdElementor.items:window.akdElementor.services;return m[k]||"";};';
	wp_register_script( 'akd-core-elementor-editor', false, array(), AKD_CORE_VERSION, true );
	wp_enqueue_script( 'akd-core-elementor-editor' );
	wp_add_inline_script( 'akd-core-elementor-editor', $js );
}
add_action( 'elementor/editor/after_enqueue_scripts', 'akd_core_elementor_editor_scripts' );
