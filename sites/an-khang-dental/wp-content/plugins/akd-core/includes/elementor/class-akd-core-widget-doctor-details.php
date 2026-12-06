<?php
/**
 * Elementor widget "Doctor details": the structured part of a doctor card – focus-area chips, a facts
 * list (Education, Special training, Languages…) and short lines with an icon ("14 years of
 * experience", "Speaks English & Vietnamese"). Every part is a Repeater and every text is edited in
 * place; empty parts print nothing. Markup: ul.akd-tags, dl.akd-facts, p.akd-doctor-meta.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Doctor details widget.
 */
class Akd_Core_Widget_Doctor_Details extends Akd_Core_Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'akd-doctor-details';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Doctor details', 'akd' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-person';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_tags', array( 'label' => __( 'Focus areas', 'akd' ) ) );
		$tags = new Repeater();
		$tags->add_control(
			'text',
			array(
				'label'   => __( 'Focus area', 'akd' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Check-ups', 'akd' ),
			)
		);
		$this->add_control(
			'tags',
			array(
				'label'         => __( 'Chips', 'akd' ),
				'type'          => Controls_Manager::REPEATER,
				'prevent_empty' => false,
				'fields'        => $tags->get_controls(),
				'default'       => array(),
				'title_field'   => '{{{ text }}}',
			)
		);
		$this->add_control(
			'tags_label',
			array(
				'label'   => __( 'List name (screen readers)', 'akd' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Focus areas', 'akd' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_facts', array( 'label' => __( 'Facts', 'akd' ) ) );
		$facts = new Repeater();
		$facts->add_control(
			'label',
			array(
				'label'   => __( 'Label', 'akd' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Education', 'akd' ),
			)
		);
		$facts->add_control(
			'value',
			array(
				'label'       => __( 'Value', 'akd' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Doctor of Dental Surgery (DDS)', 'akd' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'facts',
			array(
				'label'         => __( 'Facts', 'akd' ),
				'type'          => Controls_Manager::REPEATER,
				'prevent_empty' => false,
				'fields'        => $facts->get_controls(),
				'default'       => array(),
				'title_field'   => '{{{ label }}}',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_lines', array( 'label' => __( 'Lines with an icon', 'akd' ) ) );
		$lines = new Repeater();
		$lines->add_control( 'icon', $this->akd_icon_control( 'award' ) );
		$lines->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'akd' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( '14 years of experience', 'akd' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'lines',
			array(
				'label'         => __( 'Lines', 'akd' ),
				'type'          => Controls_Manager::REPEATER,
				'prevent_empty' => false,
				'fields'        => $lines->get_controls(),
				'default'       => array(
					array(
						'icon' => 'award',
						'text' => __( '14 years of experience', 'akd' ),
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
		$html     = '';

		$tags = isset( $settings['tags'] ) && is_array( $settings['tags'] ) ? $settings['tags'] : array();
		if ( $tags ) {
			$items = '';
			foreach ( $tags as $index => $tag ) {
				$items .= '<li' . $this->akd_inline( $this->get_repeater_setting_key( 'text', 'tags', $index ), 'none', array( 'class' => 'akd-chip' ) ) . '>' . $this->akd_text( $tag['text'] ) . '</li>';
			}
			$html .= '<ul class="akd-tags" aria-label="' . esc_attr( $settings['tags_label'] ) . '">' . $items . '</ul>';
		}

		$facts = isset( $settings['facts'] ) && is_array( $settings['facts'] ) ? $settings['facts'] : array();
		if ( $facts ) {
			$rows = '';
			foreach ( $facts as $index => $fact ) {
				$rows .= '<div><dt' . $this->akd_inline( $this->get_repeater_setting_key( 'label', 'facts', $index ) ) . '>' . $this->akd_text( $fact['label'] ) . '</dt><dd' . $this->akd_inline( $this->get_repeater_setting_key( 'value', 'facts', $index ) ) . '>' . $this->akd_text( $fact['value'] ) . '</dd></div>';
			}
			$html .= '<dl class="akd-facts">' . $rows . '</dl>';
		}

		$lines = isset( $settings['lines'] ) && is_array( $settings['lines'] ) ? $settings['lines'] : array();
		foreach ( $lines as $index => $line ) {
			$html .= '<p class="akd-doctor-meta">' . akd_core_theme_icon( (string) $line['icon'], 'akd-icon--sm' ) . '<span' . $this->akd_inline( $this->get_repeater_setting_key( 'text', 'lines', $index ) ) . '>' . $this->akd_text( $line['text'] ) . '</span></p>';
		}

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped / kses-filtered parts above.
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
		if ( settings.tags && settings.tags.length ) {
			var chips = '';
			_.each( settings.tags, function( tag, index ) {
				var key = view.getRepeaterSettingKey( 'text', 'tags', index );
				view.addRenderAttribute( key, 'class', 'akd-chip' );
				view.addInlineEditingAttributes( key, 'none' );
				chips += '<li ' + view.getRenderAttributeString( key ) + '>' + tag.text + '</li>';
			} );
			html += '<ul class="akd-tags" aria-label="' + _.escape( settings.tags_label ) + '">' + chips + '</ul>';
		}
		if ( settings.facts && settings.facts.length ) {
			var rows = '';
			_.each( settings.facts, function( fact, index ) {
				var lk = view.getRepeaterSettingKey( 'label', 'facts', index ), vk = view.getRepeaterSettingKey( 'value', 'facts', index );
				view.addInlineEditingAttributes( lk, 'none' );
				view.addInlineEditingAttributes( vk, 'none' );
				rows += '<div><dt ' + view.getRenderAttributeString( lk ) + '>' + fact.label + '</dt><dd ' + view.getRenderAttributeString( vk ) + '>' + fact.value + '</dd></div>';
			} );
			html += '<dl class="akd-facts">' + rows + '</dl>';
		}
		_.each( settings.lines || [], function( line, index ) {
			var key = view.getRepeaterSettingKey( 'text', 'lines', index );
			view.addInlineEditingAttributes( key, 'none' );
			html += '<p class="akd-doctor-meta">' + window.akdElementor.icon( line.icon, 'akd-icon--sm' ) + '<span ' + view.getRenderAttributeString( key ) + '>' + line.text + '</span></p>';
		} );
		#>{{{ html }}}
		<?php
	}
}
