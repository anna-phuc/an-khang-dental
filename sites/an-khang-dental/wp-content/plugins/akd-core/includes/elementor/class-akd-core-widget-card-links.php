<?php
/**
 * Elementor widget "Card links": the links at the bottom of a service card ("Whitening details →",
 * "Call (408) 555-0142", "or request a visit →"). A link can be a normal link or a call link that
 * uses the clinic phone from Settings ({phone} in the text prints the number). Markup:
 * div.akd-card-links > a.akd-link-arrow.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Card links widget.
 */
class Akd_Core_Widget_Card_Links extends Akd_Core_Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'akd-card-links';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Card links', 'akd' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-link';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_links', array( 'label' => __( 'Card links', 'akd' ) ) );

		$repeater = new Repeater();
		$repeater->add_control(
			'type',
			array(
				'label'   => __( 'Link type', 'akd' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'url'   => __( 'Link to a page', 'akd' ),
					'phone' => __( 'Call the clinic', 'akd' ),
				),
				'default' => 'url',
			)
		);
		$repeater->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'akd' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Learn more', 'akd' ),
				'label_block' => true,
				'description' => __( 'For a call link, {phone} prints the clinic phone number.', 'akd' ),
			)
		);
		$repeater->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'akd' ),
				'type'        => Controls_Manager::URL,
				'default'     => array( 'url' => '/book-appointment/' ),
				'placeholder' => '/book-appointment/',
				'condition'   => array( 'type' => 'url' ),
			)
		);
		$repeater->add_control( 'icon', $this->akd_icon_control( 'arrow-right' ) );

		$this->add_control(
			'links',
			array(
				'label'         => __( 'Links', 'akd' ),
				'type'          => Controls_Manager::REPEATER,
				'prevent_empty' => false,
				'fields'        => $repeater->get_controls(),
				'default'       => array(
					array(
						'type' => 'url',
						'text' => __( 'Book a check-up', 'akd' ),
						'link' => array( 'url' => '/book-appointment/?service=check-up-cleaning' ),
						'icon' => 'arrow-right',
					),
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
		$links    = isset( $settings['links'] ) && is_array( $settings['links'] ) ? $settings['links'] : array();
		$info     = akd_core_business_info();
		$html     = '';
		foreach ( $links as $index => $link ) {
			$is_tel = 'phone' === $link['type'];
			$href   = $is_tel ? ( '' !== $info['phone_e164'] ? 'tel:' . $info['phone_e164'] : '' ) : $this->akd_link_url( $link['link'] );
			if ( '' === $href ) {
				continue;
			}
			$text  = $this->akd_text( $link['text'] );
			$attrs = '';
			if ( false !== strpos( $text, '{phone}' ) ) {
				$text = str_replace( '{phone}', esc_html( $info['phone_display'] ), $text ); // The number is not editable in place.
			} else {
				$attrs = $this->akd_inline( $this->get_repeater_setting_key( 'text', 'links', $index ) );
			}
			$icon  = '' !== $link['icon'] ? akd_core_theme_icon( (string) $link['icon'], 'akd-icon--sm' ) : '';
			$html .= sprintf(
				'<a class="akd-link-arrow%1$s" href="%2$s">%3$s<span%4$s>%5$s</span>%6$s</a>',
				$index > 0 ? ' akd-link-arrow--sub' : '',
				esc_url( $href ),
				$is_tel ? $icon : '',
				$attrs,
				$text,
				$is_tel ? '' : $icon
			);
		}
		if ( '' !== $html ) {
			echo '<div class="akd-card-links">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
		}
	}

	/**
	 * JavaScript template.
	 *
	 * @return void
	 */
	protected function content_template() {
		?>
		<#
		var html = '';
		_.each( settings.links || [], function( link, index ) {
			var isTel = 'phone' === link.type;
			var href = isTel ? window.akdElementor.tel : ( link.link && link.link.url ? link.link.url : '' );
			if ( ! href ) { return; }
			var text = link.text || '';
			var attrs = '';
			if ( -1 !== text.indexOf( '{phone}' ) ) {
				text = text.split( '{phone}' ).join( _.escape( window.akdElementor.phone ) );
			} else {
				var key = view.getRepeaterSettingKey( 'text', 'links', index );
				view.addInlineEditingAttributes( key, 'none' );
				attrs = ' ' + view.getRenderAttributeString( key );
			}
			var icon = link.icon ? window.akdElementor.icon( link.icon, 'akd-icon--sm' ) : '';
			html += '<a class="akd-link-arrow' + ( index > 0 ? ' akd-link-arrow--sub' : '' ) + '" href="' + _.escape( href ) + '">' + ( isTel ? icon : '' ) + '<span' + attrs + '>' + text + '</span>' + ( isTel ? '' : icon ) + '</a>';
		} );
		if ( html ) { #><div class="akd-card-links">{{{ html }}}</div><# } #>
		<?php
	}
}
