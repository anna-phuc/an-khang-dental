<?php
/**
 * Elementor widget "Steps": numbered steps (service pages: "How treatment works"). Each step has a
 * short bold title and a text, both edited in place; the number is automatic. Markup: ol.akd-steps.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Steps widget.
 */
class Akd_Core_Widget_Steps extends Akd_Core_Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'akd-steps';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Steps', 'akd' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-number-field';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_steps', array( 'label' => __( 'Steps', 'akd' ) ) );
		$repeater = new Repeater();
		$repeater->add_control(
			'title',
			array(
				'label'       => __( 'Step title', 'akd' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Check-up first.', 'akd' ),
				'label_block' => true,
			)
		);
		$repeater->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'akd' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'default' => __( 'We make sure your teeth and gums are healthy before we start.', 'akd' ),
			)
		);
		$this->add_control(
			'steps',
			array(
				'label'         => __( 'Steps', 'akd' ),
				'type'          => Controls_Manager::REPEATER,
				'prevent_empty' => false,
				'fields'        => $repeater->get_controls(),
				'default'       => array(
					array(
						'title' => __( 'Check-up first.', 'akd' ),
						'text'  => __( 'We make sure your teeth and gums are healthy before we start.', 'akd' ),
					),
				),
				'title_field'   => '{{{ title }}}',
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
		$steps    = isset( $settings['steps'] ) && is_array( $settings['steps'] ) ? $settings['steps'] : array();
		if ( ! $steps ) {
			return;
		}
		$html = '';
		foreach ( $steps as $index => $step ) {
			$html .= '<li><span><b' . $this->akd_inline( $this->get_repeater_setting_key( 'title', 'steps', $index ) ) . '>' . $this->akd_text( $step['title'] ) . '</b> <span' . $this->akd_inline( $this->get_repeater_setting_key( 'text', 'steps', $index ) ) . '>' . $this->akd_text( $step['text'] ) . '</span></span></li>';
		}
		echo '<ol class="akd-steps">' . $html . '</ol>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses-filtered text.
	}

	/**
	 * JavaScript template.
	 *
	 * @return void
	 */
	protected function content_template() {
		?>
		<# if ( settings.steps && settings.steps.length ) { #><ol class="akd-steps"><# _.each( settings.steps, function( step, index ) {
			var tk = view.getRepeaterSettingKey( 'title', 'steps', index ), xk = view.getRepeaterSettingKey( 'text', 'steps', index );
			view.addInlineEditingAttributes( tk, 'none' );
			view.addInlineEditingAttributes( xk, 'none' );
		#><li><span><b {{{ view.getRenderAttributeString( tk ) }}}>{{{ step.title }}}</b> <span {{{ view.getRenderAttributeString( xk ) }}}>{{{ step.text }}}</span></span></li><# } ); #></ol><# } #>
		<?php
	}
}
