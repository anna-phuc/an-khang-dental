<?php
/**
 * Elementor widget "Trust row": the short list under the hero ("4.9 demo rating · Same-week
 * visits · …"), each item an icon and a text edited in place. Markup: ul.akd-trust.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Trust row widget.
 */
class Akd_Core_Widget_Trust_Row extends Akd_Core_Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'akd-trust-row';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Trust row', 'akd' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-bullet-list';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_items', array( 'label' => __( 'Trust row', 'akd' ) ) );

		$repeater = new Repeater();
		$repeater->add_control( 'icon', $this->akd_icon_control( 'star' ) );
		$repeater->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'akd' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Same-week visits', 'akd' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'items',
			array(
				'label'         => __( 'Items', 'akd' ),
				'type'          => Controls_Manager::REPEATER,
				'prevent_empty' => false,
				'fields'        => $repeater->get_controls(),
				'default'       => array(
					array(
						'icon' => 'star',
						'text' => __( '4.9 demo rating', 'akd' ),
					),
					array(
						'icon' => 'calendar-check',
						'text' => __( 'Same-week visits', 'akd' ),
					),
					array(
						'icon' => 'shield-check',
						'text' => __( 'Most PPO plans accepted', 'akd' ),
					),
				),
				'title_field'   => '{{{ text }}}',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * PHP output (live site and first paint in the editor).
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$items    = isset( $settings['items'] ) && is_array( $settings['items'] ) ? $settings['items'] : array();
		if ( ! $items ) {
			return;
		}
		echo '<ul class="akd-trust">';
		foreach ( $items as $index => $item ) {
			$key = $this->get_repeater_setting_key( 'text', 'items', $index );
			echo '<li>' . akd_core_theme_icon( (string) $item['icon'] ) . '<span' . $this->akd_inline( $key ) . '>' . $this->akd_text( $item['text'] ) . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG icon, escaped attributes and kses-filtered text.
		}
		echo '</ul>';
	}

	/**
	 * JavaScript template: same markup, updated live while typing.
	 *
	 * @return void
	 */
	protected function content_template() {
		?>
		<# if ( settings.items && settings.items.length ) { #>
		<ul class="akd-trust"><# _.each( settings.items, function( item, index ) {
			var key = view.getRepeaterSettingKey( 'text', 'items', index );
			view.addInlineEditingAttributes( key, 'none' );
		#><li>{{{ window.akdElementor.icon( item.icon ) }}}<span {{{ view.getRenderAttributeString( key ) }}}>{{{ item.text }}}</span></li><# } ); #></ul>
		<# } #>
		<?php
	}
}
