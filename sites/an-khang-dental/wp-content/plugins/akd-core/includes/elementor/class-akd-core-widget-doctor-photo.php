<?php
/**
 * Elementor widget "Doctor photo": the picture at the top of a doctor card (Home) or on the left of a
 * team row (Our Team). Chosen with the Media control (Media Library); the default is the drawn
 * illustration shipped with the theme. Markup: div.akd-card-media > img.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

/**
 * Doctor photo widget.
 */
class Akd_Core_Widget_Doctor_Photo extends Akd_Core_Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'akd-doctor-photo';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Doctor photo', 'akd' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-image';
	}

	/**
	 * Default picture: the theme illustration (site-relative URL).
	 *
	 * @return string
	 */
	protected function akd_default_url() {
		return wp_make_link_relative( get_stylesheet_directory_uri() . '/assets/img/doctors/dr-linh-nguyen.svg' );
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_photo', array( 'label' => __( 'Doctor photo', 'akd' ) ) );
		$this->add_control(
			'image',
			array(
				'label'   => __( 'Photo', 'akd' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => $this->akd_default_url() ),
			)
		);
		$this->add_control(
			'alt',
			array(
				'label'       => __( 'Alternative text', 'akd' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Illustration of Dr. Linh Nguyen', 'akd' ),
				'label_block' => true,
				'description' => __( 'Describes the picture for people who cannot see it. Empty = the alternative text saved in the Media Library.', 'akd' ),
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Used in', 'akd' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'card' => __( 'Doctor card (Home)', 'akd' ),
					'row'  => __( 'Team row (Our Team)', 'akd' ),
				),
				'default' => 'card',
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
		$image    = is_array( $settings['image'] ) ? $settings['image'] : array();
		$id       = isset( $image['id'] ) ? (int) $image['id'] : 0;
		$url      = isset( $image['url'] ) && is_string( $image['url'] ) ? $image['url'] : '';
		$width    = 400;
		$height   = 440;
		$alt      = (string) $settings['alt'];

		if ( $id ) {
			$src = wp_get_attachment_image_src( $id, 'large' );
			if ( $src ) {
				$url    = $src[0];
				$width  = (int) $src[1];
				$height = (int) $src[2];
			}
			if ( '' === $alt ) {
				$alt = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
			}
		}
		if ( '' === $url ) {
			return;
		}

		printf(
			'<div class="%1$s"><img src="%2$s" width="%3$d" height="%4$d" decoding="async" alt="%5$s"></div>',
			esc_attr( 'akd-card-media ' . ( 'row' === $settings['layout'] ? 'akd-team-row__media' : 'akd-doctor-card__media' ) ),
			esc_url( $url ),
			(int) $width,
			(int) $height,
			esc_attr( $alt )
		);
	}

	/**
	 * JavaScript template.
	 *
	 * @return void
	 */
	protected function content_template() {
		?>
		<# if ( settings.image && settings.image.url ) { #><div class="akd-card-media <# if ( 'row' === settings.layout ) { #>akd-team-row__media<# } else { #>akd-doctor-card__media<# } #>"><img src="{{ settings.image.url }}" width="400" height="440" decoding="async" alt="{{ settings.alt }}"></div><# } #>
		<?php
	}
}
