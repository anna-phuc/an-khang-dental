<?php
/**
 * Elementor widget "Arrow link": a text link with an arrow ("Meet the full team →"), edited in place.
 * Markup: p > a.akd-link-arrow.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

/**
 * Arrow link widget.
 */
class Akd_Core_Widget_Arrow_Link extends Akd_Core_Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'akd-arrow-link';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Arrow link', 'akd' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-arrow-right';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_link', array( 'label' => __( 'Arrow link', 'akd' ) ) );
		$this->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'akd' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Meet the full team', 'akd' ),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'   => __( 'Link', 'akd' ),
				'type'    => Controls_Manager::URL,
				'default' => array( 'url' => '/our-team/' ),
			)
		);
		$this->add_control(
			'reveal',
			array(
				'label'        => __( 'Fade in on scroll', 'akd' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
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
		$url      = $this->akd_link_url( $settings['link'] );
		if ( '' === $url || '' === (string) $settings['text'] ) {
			return;
		}
		printf(
			'<p%1$s><a class="akd-link-arrow" href="%2$s"><span%3$s>%4$s</span>%5$s</a></p>',
			'yes' === $settings['reveal'] ? ' class="akd-reveal"' : '',
			esc_url( $url ),
			$this->akd_inline( 'text' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render attributes are escaped by Elementor.
			$this->akd_text( $settings['text'] ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
			akd_core_theme_icon( 'arrow-right', 'akd-icon--sm' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		);
	}

	/**
	 * JavaScript template.
	 *
	 * @return void
	 */
	protected function content_template() {
		?>
		<# view.addInlineEditingAttributes( 'text', 'none' ); if ( settings.text && settings.link && settings.link.url ) { #><p<# if ( 'yes' === settings.reveal ) { #> class="akd-reveal"<# } #>><a class="akd-link-arrow" href="{{ settings.link.url }}"><span {{{ view.getRenderAttributeString( 'text' ) }}}>{{{ settings.text }}}</span>{{{ window.akdElementor.icon( 'arrow-right', 'akd-icon--sm' ) }}}</a></p><# } #>
		<?php
	}
}
