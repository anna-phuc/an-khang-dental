<?php
/**
 * Elementor widget "Business field": one clinic value (phone, address, opening times, a service
 * price…) read from Settings → An Khang Dental settings or from Services, with optional text
 * before/after, an icon, a badge and a link (tel:, map, email, WhatsApp).
 *
 * Replaces the Heading/HTML widgets that held [akd_price] / [akd_phone] shortcodes (QC-BACKEND
 * BE-AKD-R2-01): there is deliberately no JavaScript template, so the Elementor editor asks PHP for
 * the preview and shows the real value, never a raw shortcode.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Business field widget.
 */
class Akd_Core_Widget_Business_Field extends Akd_Core_Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'akd-business-field';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Business field', 'akd' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-database';
	}

	/**
	 * Search keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'akd', 'phone', 'price', 'address', 'hours', 'clinic' );
	}

	/**
	 * Fields that can be shown.
	 *
	 * @return array<string, string>
	 */
	protected function akd_fields() {
		return array(
			'phone'          => __( 'Phone', 'akd' ),
			'address'        => __( 'Address (full)', 'akd' ),
			'address_street' => __( 'Address – street', 'akd' ),
			'address_city'   => __( 'Address – city, state, ZIP', 'akd' ),
			'clinic_name'    => __( 'Clinic name', 'akd' ),
			'open_days'      => __( 'Open days (e.g. Monday to Saturday)', 'akd' ),
			'open_time'      => __( 'Opening time of a day', 'akd' ),
			'close_time'     => __( 'Closing time of a day', 'akd' ),
			'email'          => __( 'Email', 'akd' ),
			'whatsapp'       => __( 'WhatsApp number', 'akd' ),
			'service_price'  => __( 'Starting price of a service', 'akd' ),
			'price_item'     => __( 'Other price of a service', 'akd' ),
		);
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_field', array( 'label' => __( 'Business field', 'akd' ) ) );

		$this->add_control(
			'akd_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => sprintf(
					/* translators: %s: link to the settings page. */
					__( 'The value comes from %s or from Services (prices). Change it there and every page follows.', 'akd' ),
					'<a href="' . esc_url( admin_url( 'options-general.php?page=akd-settings' ) ) . '" target="_blank">' . esc_html__( 'Settings › An Khang Dental settings', 'akd' ) . '</a>'
				),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);
		$this->add_control(
			'field',
			array(
				'label'   => __( 'Show', 'akd' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $this->akd_fields(),
				'default' => 'phone',
			)
		);
		$days = array();
		foreach ( akd_core_weekdays() as $day => $names ) {
			$days[ $day ] = $names['label'];
		}
		$this->add_control(
			'day',
			array(
				'label'     => __( 'Day', 'akd' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => $days,
				'default'   => 'monday',
				'condition' => array( 'field' => array( 'open_time', 'close_time' ) ),
			)
		);
		$this->add_control(
			'service',
			array(
				'label'     => __( 'Service', 'akd' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => akd_core_service_choices(),
				'default'   => 'check-up-cleaning',
				'condition' => array( 'field' => 'service_price' ),
			)
		);
		$this->add_control(
			'item',
			array(
				'label'     => __( 'Price line', 'akd' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => akd_core_price_item_choices(),
				'default'   => 'clear-aligners',
				'condition' => array( 'field' => 'price_item' ),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'akd' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array(
					'auto' => __( 'Automatic (call, map, email or WhatsApp)', 'akd' ),
					'none' => __( 'No link', 'akd' ),
				),
				'default'     => 'auto',
				'description' => __( 'Phone opens a call, address opens Google Maps, email opens the mail app. Prices and times are never linked.', 'akd' ),
			)
		);
		$this->add_control(
			'prefix',
			array(
				'label'       => __( 'Text before', 'akd' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'e.g. From', 'akd' ),
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'prefix_small',
			array(
				'label'        => __( 'Smaller text before', 'akd' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);
		$this->add_control(
			'suffix',
			array(
				'label'   => __( 'Text after', 'akd' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);
		$this->add_control(
			'badge',
			array(
				'label'       => __( 'Badge', 'akd' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'e.g. Same-day when possible', 'akd' ),
			)
		);
		$this->add_control( 'icon', array_merge( $this->akd_icon_control(), array( 'separator' => 'before' ) ) );
		$this->add_control(
			'html_tag',
			array(
				'label'   => __( 'HTML tag', 'akd' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'h1'   => 'H1',
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'p'    => 'p',
					'span' => 'span',
					'div'  => 'div',
				),
				'default' => 'p',
			)
		);
		$this->add_control(
			'look',
			array(
				'label'   => __( 'Look', 'akd' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'heading' => __( 'Heading text (price on a card)', 'akd' ),
					'contact' => __( 'Contact line on a dark band', 'akd' ),
					'plain'   => __( 'Plain text', 'akd' ),
				),
				'default' => 'heading',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Text', 'akd' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Text color', 'akd' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} > *' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography',
				'selector' => '{{WRAPPER}} > *',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * The value as HTML (escaped), '' when there is none.
	 *
	 * @param array $settings Widget settings.
	 * @return string
	 */
	protected function akd_value_html( array $settings ) {
		$field = isset( $settings['field'] ) ? (string) $settings['field'] : 'phone';
		$link  = ! isset( $settings['link'] ) || 'none' !== $settings['link'];
		$info  = akd_core_business_info();

		switch ( $field ) {
			case 'phone':
				return akd_core_phone_shortcode( array( 'link' => $link ? 'yes' : 'no' ) );
			case 'address':
			case 'address_street':
			case 'address_city':
				$parts = array(
					'address'        => 'full',
					'address_street' => 'street',
					'address_city'   => 'city',
				);
				$text  = akd_core_address_shortcode( array( 'part' => $parts[ $field ] ) );
				if ( ! $link || '' === $text ) {
					return $text;
				}
				$query = $info['street'] . ', ' . $info['city'] . ', ' . $info['region'] . ' ' . $info['postal_code'];
				$url   = add_query_arg(
					array(
						'api'   => '1',
						'query' => rawurlencode( $query ),
					),
					'https://www.google.com/maps/search/'
				);
				return sprintf( '<a href="%1$s" target="_blank" rel="noopener">%2$s</a>', esc_url( $url ), $text );
			case 'clinic_name':
				return akd_core_clinic_name_shortcode();
			case 'open_days':
				return akd_core_open_days_shortcode();
			case 'open_time':
				return akd_core_open_time_shortcode( array( 'day' => isset( $settings['day'] ) ? $settings['day'] : 'monday' ) );
			case 'close_time':
				return akd_core_close_time_shortcode( array( 'day' => isset( $settings['day'] ) ? $settings['day'] : 'monday' ) );
			case 'email':
				$email = $info['email'];
				if ( '' === $email ) {
					return '';
				}
				return $link ? sprintf( '<a href="%1$s">%2$s</a>', esc_url( 'mailto:' . $email ), esc_html( $email ) ) : esc_html( $email );
			case 'whatsapp':
				if ( '' === $info['whatsapp_url'] ) {
					return '';
				}
				return $link
					? sprintf( '<a href="%1$s" target="_blank" rel="noopener">%2$s</a>', esc_url( $info['whatsapp_url'] ), esc_html( akd_core_setting( 'whatsapp' ) ) )
					: esc_html( akd_core_setting( 'whatsapp' ) );
			case 'service_price':
				return akd_core_price_shortcode( array( 'service' => isset( $settings['service'] ) ? $settings['service'] : '' ) );
			case 'price_item':
				return akd_core_price_shortcode( array( 'item' => isset( $settings['item'] ) ? $settings['item'] : '' ) );
		}
		return '';
	}

	/**
	 * Front-end and editor output (PHP only, see the file comment).
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$value    = $this->akd_value_html( $settings );
		if ( '' === $value ) {
			return; // Nothing to show: no empty tag on the page.
		}

		$parts = array();
		if ( ! empty( $settings['icon'] ) ) {
			$parts[] = akd_core_theme_icon( (string) $settings['icon'], 'akd-icon--sm' );
		}
		if ( isset( $settings['prefix'] ) && '' !== $settings['prefix'] ) {
			$parts[] = 'yes' === $settings['prefix_small'] ? '<small>' . esc_html( $settings['prefix'] ) . '</small>' : esc_html( $settings['prefix'] );
		}
		$parts[] = $value;
		if ( isset( $settings['suffix'] ) && '' !== $settings['suffix'] ) {
			$parts[] = esc_html( $settings['suffix'] );
		}
		if ( isset( $settings['badge'] ) && '' !== $settings['badge'] ) {
			$parts[] = '<span class="akd-chip akd-chip--sm">' . esc_html( $settings['badge'] ) . '</span>';
		}

		$tags  = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span', 'div' );
		$tag   = in_array( $settings['html_tag'], $tags, true ) ? $settings['html_tag'] : 'p';
		$looks = array(
			'heading' => 'elementor-heading-title elementor-size-default',
			'contact' => 'akd-alt-contact',
			'plain'   => '',
		);
		$class = isset( $looks[ $settings['look'] ] ) ? $looks[ $settings['look'] ] : '';

		printf(
			'<%1$s%2$s>%3$s</%1$s>',
			tag_escape( $tag ),
			'' !== $class ? ' class="' . esc_attr( $class ) . '"' : '',
			implode( ' ', $parts ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped above (shortcode callbacks escape their values; icons are static SVG).
		);
	}
}
