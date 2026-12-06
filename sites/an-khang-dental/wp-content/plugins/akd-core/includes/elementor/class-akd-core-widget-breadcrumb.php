<?php
/**
 * Elementor widget "Breadcrumb (automatic)": Home › parent pages › current page, built from the page
 * itself (title and parents), so it follows when a page is renamed or moved. Services get
 * Home › Services › name. Same markup as the theme's breadcrumbs (nav > ol.akd-crumbs).
 *
 * Data from the page, so no JavaScript template: the editor preview is rendered by PHP.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

/**
 * Breadcrumb widget.
 */
class Akd_Core_Widget_Breadcrumb extends Akd_Core_Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'akd-breadcrumb';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Breadcrumb (automatic)', 'akd' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-navigation-horizontal';
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_crumbs', array( 'label' => __( 'Breadcrumb', 'akd' ) ) );
		$this->add_control(
			'akd_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Built automatically from the page title and its parent pages.', 'akd' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);
		$this->add_control(
			'home_label',
			array(
				'label'   => __( 'First link text', 'akd' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Home', 'akd' ),
			)
		);
		$this->add_control(
			'current_label',
			array(
				'label'       => __( 'Current page text', 'akd' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'Empty = the page title', 'akd' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Trail of [label, url] (url '' for the current page).
	 *
	 * @param array $settings Widget settings.
	 * @return array<int, array{0: string, 1: string}>
	 */
	protected function akd_trail( array $settings ) {
		$home  = '' !== (string) $settings['home_label'] ? (string) $settings['home_label'] : __( 'Home', 'akd' );
		$trail = array( array( $home, home_url( '/' ) ) );

		$post_id = (int) get_the_ID();
		if ( ! $post_id ) {
			$post_id = (int) get_queried_object_id();
		}
		$post = $post_id ? get_post( $post_id ) : null;

		if ( $post instanceof WP_Post ) {
			$parents = array();
			if ( 'akd_service' === $post->post_type ) {
				$services = get_page_by_path( 'services' );
				if ( $services instanceof WP_Post ) {
					$parents[] = $services->ID;
				}
			} elseif ( 'page' === $post->post_type ) {
				$parents = array_reverse( get_post_ancestors( $post ) );
			}
			foreach ( $parents as $parent_id ) {
				if ( (int) get_option( 'page_on_front' ) !== (int) $parent_id && 'publish' === get_post_status( $parent_id ) ) {
					$trail[] = array( get_the_title( $parent_id ), (string) get_permalink( $parent_id ) );
				}
			}
			$current = '' !== (string) $settings['current_label'] ? (string) $settings['current_label'] : get_the_title( $post );
			$trail[] = array( $current, '' );
		}

		return $trail;
	}

	/**
	 * Output.
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$items    = '';
		foreach ( $this->akd_trail( $settings ) as $crumb ) {
			$items .= '' === $crumb[1]
				? '<li aria-current="page">' . esc_html( wp_strip_all_tags( $crumb[0] ) ) . '</li>'
				: '<li><a href="' . esc_url( $crumb[1] ) . '">' . esc_html( wp_strip_all_tags( $crumb[0] ) ) . '</a></li>';
		}
		printf(
			'<nav aria-label="%1$s"><ol class="akd-crumbs">%2$s</ol></nav>',
			esc_attr__( 'Breadcrumb', 'akd' ),
			$items // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
		);
	}
}
