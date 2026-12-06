<?php
/**
 * Elementor widget "Review card": stars, quote, name and treatment of one patient review, edited in
 * place on the canvas. The avatar letter is the first letter of the name. Markup: figure.akd-quote-card.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

/**
 * Review card widget.
 */
class Akd_Core_Widget_Review_Card extends Akd_Core_Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'akd-review-card';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Review card', 'akd' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-testimonial';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_review', array( 'label' => __( 'Review', 'akd' ) ) );
		$this->add_control(
			'rating',
			array(
				'label'   => __( 'Stars', 'akd' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 5,
				'step'    => 1,
				'default' => 5,
			)
		);
		$this->add_control(
			'quote',
			array(
				'label'   => __( 'Review text', 'akd' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 4,
				'default' => __( 'No judgment and no surprise bill. They showed me my X-rays and explained everything before the cleaning.', 'akd' ),
			)
		);
		$this->add_control(
			'name',
			array(
				'label'   => __( 'Name', 'akd' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Karen M.', 'akd' ),
			)
		);
		$this->add_control(
			'detail',
			array(
				'label'   => __( 'Treatment', 'akd' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Cleaning and exam', 'akd' ),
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
		$rating   = min( 5, max( 1, (int) $settings['rating'] ) );
		$name     = wp_strip_all_tags( (string) $settings['name'] );
		$quote    = $this->akd_text( $settings['quote'] );
		if ( '' === trim( $quote ) ) {
			return;
		}
		// The quote is wrapped in a <span> only in the editor (inline editing needs an element that holds the
		// text without the quote marks); on the live site the paragraph keeps one text run, as before.
		$quote = \Elementor\Plugin::$instance->editor->is_edit_mode()
			? '<span' . $this->akd_inline( 'quote', 'basic' ) . '>' . $quote . '</span>'
			: $quote;
		printf(
			'<figure class="%1$s"><span class="akd-stars" role="img" aria-label="%2$s">%3$s</span><blockquote><p>&ldquo;%4$s&rdquo;</p></blockquote><figcaption class="akd-quote-by"><span class="akd-avatar" aria-hidden="true">%5$s</span><span><b%6$s>%7$s</b><span%8$s>%9$s</span></span></figcaption></figure>',
			esc_attr( 'akd-card akd-quote-card' . ( 'yes' === $settings['reveal'] ? ' akd-reveal' : '' ) ),
			/* translators: %d: number of stars (1–5). */
			esc_attr( sprintf( __( '%d out of 5 stars', 'akd' ), $rating ) ),
			str_repeat( akd_core_theme_icon( 'star' ), $rating ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
			$quote, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post text (+ inline-editing span in the editor).
			esc_html( mb_substr( $name, 0, 1 ) ),
			$this->akd_inline( 'name' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render attributes are escaped by Elementor.
			$this->akd_text( $settings['name'] ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
			$this->akd_inline( 'detail' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render attributes are escaped by Elementor.
			$this->akd_text( $settings['detail'] ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
		);
	}

	/**
	 * JavaScript template.
	 *
	 * @return void
	 */
	protected function content_template() {
		?>
		<#
		var rating = Math.min( 5, Math.max( 1, parseInt( settings.rating, 10 ) || 5 ) );
		var stars = '';
		for ( var i = 0; i < rating; i++ ) { stars += window.akdElementor.icon( 'star' ); }
		var initial = jQuery( '<div>' ).html( settings.name || '' ).text().charAt( 0 );
		var label = <?php /* translators: %d: number of stars (1–5). */ echo wp_json_encode( __( '%d out of 5 stars', 'akd' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON string literal for the template. ?>.replace( '%d', rating );
		view.addInlineEditingAttributes( 'quote', 'basic' );
		view.addInlineEditingAttributes( 'name', 'none' );
		view.addInlineEditingAttributes( 'detail', 'none' );
		if ( settings.quote ) {
		#><figure class="akd-card akd-quote-card<# if ( 'yes' === settings.reveal ) { #> akd-reveal<# } #>"><span class="akd-stars" role="img" aria-label="{{ label }}">{{{ stars }}}</span><blockquote><p>&ldquo;<span {{{ view.getRenderAttributeString( 'quote' ) }}}>{{{ settings.quote }}}</span>&rdquo;</p></blockquote><figcaption class="akd-quote-by"><span class="akd-avatar" aria-hidden="true">{{ initial }}</span><span><b {{{ view.getRenderAttributeString( 'name' ) }}}>{{{ settings.name }}}</b><span {{{ view.getRenderAttributeString( 'detail' ) }}}>{{{ settings.detail }}}</span></span></figcaption></figure><# } #>
		<?php
	}
}
