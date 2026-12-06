<?php
/**
 * Elementor widget "Price table": rows of "treatment | price". The row names are typed (and edited in
 * place); each price is read from Services (starting price or a line of "Other prices"), so a price
 * changed on a service updates every table. Markup: table.akd-price-table.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Price table widget.
 */
class Akd_Core_Widget_Price_Table extends Akd_Core_Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'akd-price-table';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Price table', 'akd' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-table';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_table', array( 'label' => __( 'Price table', 'akd' ) ) );

		$this->add_control(
			'akd_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Prices come from Services (Starting price and Other prices of each service). Type the row names here or directly in the table.', 'akd' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$repeater = new Repeater();
		$repeater->add_control(
			'label',
			array(
				'label'       => __( 'Row name', 'akd' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Exam + cleaning', 'akd' ),
				'label_block' => true,
			)
		);
		$repeater->add_control(
			'source',
			array(
				'label'   => __( 'Price from', 'akd' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'service' => __( 'Starting price of a service', 'akd' ),
					'item'    => __( 'Other price of a service', 'akd' ),
				),
				'default' => 'service',
			)
		);
		$repeater->add_control(
			'service',
			array(
				'label'     => __( 'Service', 'akd' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => akd_core_service_choices(),
				'default'   => 'check-up-cleaning',
				'condition' => array( 'source' => 'service' ),
			)
		);
		$repeater->add_control(
			'item',
			array(
				'label'     => __( 'Price line', 'akd' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => akd_core_price_item_choices(),
				'default'   => 'clear-aligners',
				'condition' => array( 'source' => 'item' ),
			)
		);
		$repeater->add_control(
			'from',
			array(
				'label'        => __( 'Starting price (show "From")', 'akd' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'rows',
			array(
				'label'         => __( 'Rows', 'akd' ),
				'type'          => Controls_Manager::REPEATER,
				'prevent_empty' => false,
				'fields'        => $repeater->get_controls(),
				'default'       => array(
					array(
						'label'   => __( 'Exam + cleaning', 'akd' ),
						'source'  => 'service',
						'service' => 'check-up-cleaning',
					),
					array(
						'label'   => __( 'In-office teeth whitening', 'akd' ),
						'source'  => 'service',
						'service' => 'teeth-whitening',
					),
				),
				'title_field'   => '{{{ label }}}',
			)
		);
		$this->add_control(
			'head_service',
			array(
				'label'     => __( 'First column title', 'akd' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Service', 'akd' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'head_price',
			array(
				'label'   => __( 'Second column title', 'akd' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Price', 'akd' ),
			)
		);
		$this->add_control(
			'from_label',
			array(
				'label'   => __( 'Word before a starting price', 'akd' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'From', 'akd' ),
			)
		);
		$this->add_control(
			'caption',
			array(
				'label'       => __( 'Table description (screen readers)', 'akd' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Starting prices for common services', 'akd' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'reveal',
			array(
				'label'        => __( 'Fade in on scroll', 'akd' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Price text of a row ('' when the service or line does not exist).
	 *
	 * @param array $row Repeater row.
	 * @return string Plain text, e.g. "$350".
	 */
	protected function akd_row_price( $row ) {
		if ( isset( $row['source'] ) && 'item' === $row['source'] ) {
			$amount = akd_core_get_price_item( isset( $row['item'] ) ? (string) $row['item'] : '' );
		} else {
			$service = akd_core_get_service( isset( $row['service'] ) ? (string) $row['service'] : '' );
			$amount  = $service ? (int) $service['price_from'] : 0;
		}
		return $amount > 0 ? akd_core_format_price( $amount ) : '';
	}

	/**
	 * PHP output.
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$rows     = isset( $settings['rows'] ) && is_array( $settings['rows'] ) ? $settings['rows'] : array();
		$body     = '';
		foreach ( $rows as $index => $row ) {
			$price = $this->akd_row_price( $row );
			if ( '' === $price ) {
				continue; // A service that no longer exists: the row is left out.
			}
			$from  = 'yes' === $row['from'] ? '<small>' . esc_html( $settings['from_label'] ) . '</small> ' : '';
			$body .= '<tr><th scope="row"' . $this->akd_inline( $this->get_repeater_setting_key( 'label', 'rows', $index ) ) . '>' . $this->akd_text( $row['label'] ) . '</th><td>' . $from . esc_html( $price ) . '</td></tr>';
		}
		if ( '' === $body ) {
			return;
		}
		$table = sprintf(
			'<table class="akd-price-table"><caption class="akd-sr-only">%1$s</caption><thead><tr><th scope="col"%2$s>%3$s</th><th scope="col"%4$s>%5$s</th></tr></thead><tbody>%6$s</tbody></table>',
			$this->akd_text( $settings['caption'] ),
			$this->akd_inline( 'head_service' ),
			$this->akd_text( $settings['head_service'] ),
			$this->akd_inline( 'head_price' ),
			$this->akd_text( $settings['head_price'] ),
			$body
		);
		if ( 'yes' === $settings['reveal'] ) {
			$table = '<div class="akd-reveal">' . $table . '</div>';
		}
		echo $table; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped / kses-filtered parts above.
	}

	/**
	 * JavaScript template (prices from window.akdElementor, the same catalog).
	 *
	 * @return void
	 */
	protected function content_template() {
		?>
		<#
		var body = '';
		_.each( settings.rows || [], function( row, index ) {
			var price = window.akdElementor.price( row.source === 'item' ? 'item' : 'service', row.source === 'item' ? row.item : row.service );
			if ( ! price ) { return; }
			var key = view.getRepeaterSettingKey( 'label', 'rows', index );
			view.addInlineEditingAttributes( key, 'none' );
			var from = 'yes' === row.from ? '<small>' + _.escape( settings.from_label ) + '</small> ' : '';
			body += '<tr><th scope="row" ' + view.getRenderAttributeString( key ) + '>' + row.label + '</th><td>' + from + _.escape( price ) + '</td></tr>';
		} );
		view.addInlineEditingAttributes( 'head_service', 'none' );
		view.addInlineEditingAttributes( 'head_price', 'none' );
		if ( body ) {
			if ( 'yes' === settings.reveal ) { #><div class="akd-reveal"><# } #><table class="akd-price-table"><caption class="akd-sr-only">{{{ settings.caption }}}</caption><thead><tr><th scope="col" {{{ view.getRenderAttributeString( 'head_service' ) }}}>{{{ settings.head_service }}}</th><th scope="col" {{{ view.getRenderAttributeString( 'head_price' ) }}}>{{{ settings.head_price }}}</th></tr></thead><tbody>{{{ body }}}</tbody></table><# if ( 'yes' === settings.reveal ) { #></div><# }
		} #>
		<?php
	}
}
