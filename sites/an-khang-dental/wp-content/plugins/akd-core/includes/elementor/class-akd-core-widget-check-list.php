<?php
/**
 * Elementor widget "Check list": benefits with a check mark (service pages). Each line is edited in
 * place; add, remove and reorder lines in the Repeater. Markup: ul.akd-checks.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Check list widget.
 */
class Akd_Core_Widget_Check_List extends Akd_Core_Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'akd-check-list';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Check list', 'akd' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-checkbox';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_list', array( 'label' => __( 'Check list', 'akd' ) ) );
		$repeater = new Repeater();
		$repeater->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'akd' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 2,
				'default' => __( 'A gentler plan for sensitive teeth', 'akd' ),
			)
		);
		$this->add_control(
			'items',
			array(
				'label'         => __( 'Lines', 'akd' ),
				'type'          => Controls_Manager::REPEATER,
				'prevent_empty' => false,
				'fields'        => $repeater->get_controls(),
				'default'       => array(
					array( 'text' => __( 'Shade checked before and after, so you can see the difference', 'akd' ) ),
					array( 'text' => __( 'A gentler plan for sensitive teeth', 'akd' ) ),
				),
				'title_field'   => '{{{ text }}}',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * PHP output.
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$items    = isset( $settings['items'] ) && is_array( $settings['items'] ) ? $settings['items'] : array();
		if ( ! $items ) {
			return;
		}
		$html = '';
		foreach ( $items as $index => $item ) {
			$html .= '<li>' . akd_core_theme_icon( 'check' ) . '<span' . $this->akd_inline( $this->get_repeater_setting_key( 'text', 'items', $index ) ) . '>' . $this->akd_text( $item['text'] ) . '</span></li>';
		}
		echo '<ul class="akd-checks">' . $html . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG + kses-filtered text.
	}

	/**
	 * JavaScript template.
	 *
	 * @return void
	 */
	protected function content_template() {
		?>
		<# if ( settings.items && settings.items.length ) { #><ul class="akd-checks"><# _.each( settings.items, function( item, index ) {
			var key = view.getRepeaterSettingKey( 'text', 'items', index );
			view.addInlineEditingAttributes( key, 'none' );
		#><li>{{{ window.akdElementor.icon( 'check' ) }}}<span {{{ view.getRenderAttributeString( key ) }}}>{{{ item.text }}}</span></li><# } ); #></ul><# } #>
		<?php
	}
}
