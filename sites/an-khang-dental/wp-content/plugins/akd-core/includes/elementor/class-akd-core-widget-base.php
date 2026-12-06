<?php
/**
 * Base class of the An Khang Dental Elementor widgets: category, no inner wrapper (the markup sits
 * directly in the widget element, as with Elementor's own optimized widgets) and small helpers.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shared behaviour of the site's widgets.
 */
abstract class Akd_Core_Widget_Base extends \Elementor\Widget_Base {

	/**
	 * Widget category.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'akd' );
	}

	/**
	 * Search keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'akd', 'an khang', 'dental' );
	}

	/**
	 * The markup is printed straight into the widget element (no .elementor-widget-container), so the
	 * DOM is the same as the HTML widgets it replaces.
	 *
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/**
	 * Render attributes of a key as a string with a leading space ('' when there are none).
	 *
	 * @param string $key Render attribute key.
	 * @return string
	 */
	protected function akd_attrs( $key ) {
		$attrs = $this->get_render_attribute_string( $key );
		return '' !== $attrs ? ' ' . $attrs : '';
	}

	/**
	 * Mark a setting as editable in place on the canvas and return its attributes (edit mode only;
	 * nothing is added on the live site).
	 *
	 * @param string $key     Setting key (repeater keys: items.0.text).
	 * @param string $toolbar none|basic|advanced.
	 * @param array  $attrs   Other attributes of the element (class…).
	 * @return string Attribute string with a leading space.
	 */
	protected function akd_inline( $key, $toolbar = 'none', array $attrs = array() ) {
		if ( $attrs ) {
			$this->add_render_attribute( $key, $attrs );
		}
		$this->add_inline_editing_attributes( $key, $toolbar );
		return $this->akd_attrs( $key );
	}

	/**
	 * Text typed in a widget: limited HTML (links, emphasis, line breaks), entities kept.
	 *
	 * @param mixed $text Text.
	 * @return string
	 */
	protected function akd_text( $text ) {
		return is_scalar( $text ) ? wp_kses_post( (string) $text ) : '';
	}

	/**
	 * Href of an Elementor URL control value.
	 *
	 * @param mixed $link URL control value.
	 * @return string Raw URL ('' when empty).
	 */
	protected function akd_link_url( $link ) {
		return is_array( $link ) && isset( $link['url'] ) && is_string( $link['url'] ) ? $link['url'] : '';
	}

	/**
	 * Common "Icon" select control options.
	 *
	 * @param string $initial Default icon.
	 * @return array
	 */
	protected function akd_icon_control( $initial = '' ) {
		return array(
			'label'   => __( 'Icon', 'akd' ),
			'type'    => \Elementor\Controls_Manager::SELECT,
			'options' => akd_core_icon_choices(),
			'default' => $initial,
		);
	}
}
