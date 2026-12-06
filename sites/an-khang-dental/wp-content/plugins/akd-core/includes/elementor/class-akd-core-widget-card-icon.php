<?php
/**
 * Elementor widget "Card icon": one icon of the site's set in a rounded tile (service cards, "Why An
 * Khang", "Technology and comfort"). Decorative (aria-hidden). Markup: span.akd-service-icon.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

/**
 * Card icon widget.
 */
class Akd_Core_Widget_Card_Icon extends Akd_Core_Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'akd-card-icon';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Card icon', 'akd' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-favorite';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_icon', array( 'label' => __( 'Card icon', 'akd' ) ) );
		$this->add_control( 'icon', $this->akd_icon_control( 'tooth' ) );
		$this->add_control(
			'tone',
			array(
				'label'   => __( 'Background', 'akd' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'light' => __( 'Light section', 'akd' ),
					'dark'  => __( 'Dark band', 'akd' ),
				),
				'default' => 'light',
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
		$icon     = akd_core_theme_icon( (string) $settings['icon'] );
		if ( '' === $icon ) {
			return;
		}
		printf(
			'<span class="%1$s">%2$s</span>',
			esc_attr( 'akd-service-icon' . ( 'dark' === $settings['tone'] ? ' akd-service-icon--dark' : '' ) ),
			$icon // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		);
	}

	/**
	 * JavaScript template.
	 *
	 * @return void
	 */
	protected function content_template() {
		?>
		<# var icon = window.akdElementor.icon( settings.icon ); if ( icon ) { #><span class="akd-service-icon<# if ( 'dark' === settings.tone ) { #> akd-service-icon--dark<# } #>">{{{ icon }}}</span><# } #>
		<?php
	}
}
