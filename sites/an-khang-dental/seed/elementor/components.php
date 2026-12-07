<?php
/**
 * Reusable Elementor building blocks for An Khang Dental (Container + classic widgets).
 *
 * The five "templates" of T09 are PHP functions here: akd_tpl_hero(), akd_tpl_service_card(),
 * akd_tpl_book_cta(), akd_tpl_doctor_card(), akd_tpl_faq(). templates.php saves one copy of each in
 * Elementor > Templates (and exports JSON); the page seeds call the same functions, so a change to a
 * template is applied everywhere by re-running the seed (Elementor free has no global widgets).
 *
 * Rules (see lib.php): Container only, colors/fonts only through `__globals__`, stable IDs.
 * Layout that depends on the breakpoint is set with Elementor's `_tablet` / `_mobile` settings;
 * hover effects, card borders/shadows and HTML-widget markup are styled in akd-child main.css.
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/lib.php';

if ( function_exists( 'akd_c_section' ) ) {
	return;
}

/* ---------------------------------------------------------------------------------------------
 * Small helpers
 * ------------------------------------------------------------------------------------------- */

/**
 * Root-relative URL for a path on this site ("/book-appointment/"), so links survive a host change
 * and the static export.
 *
 * @param string $path Path.
 * @return string
 */
function akd_c_url( $path ) {
	return '/' . ltrim( $path, '/' );
}

/**
 * Root-relative link to the booking page (/book-appointment/, R5), optionally with a preselected
 * service. Every "Book …" button and card link uses this (the Contact page no longer holds the form).
 *
 * @param string $service Service key ('' for none).
 * @return string
 */
function akd_c_book_url( $service = '' ) {
	return akd_c_url( 'book-appointment/' . ( '' !== $service ? '?service=' . rawurlencode( $service ) : '' ) );
}

/**
 * Starting price of a service as a shortcode, so the page always shows the price saved on the
 * service (Services → edit → Service details), never a typed copy.
 *
 * @param string $service Service key.
 * @return string
 */
function akd_c_price( $service ) {
	return '[akd_price service="' . $service . '"]';
}

/**
 * Price of an "Other prices" line of a service, as a shortcode.
 *
 * @param string $item Item key (sanitize_title of its name), e.g. "clear-aligners".
 * @return string
 */
function akd_c_price_item( $item ) {
	return '[akd_price item="' . $item . '"]';
}

/**
 * Elementor link value.
 *
 * @param string $url URL.
 * @return array
 */
function akd_c_link( $url ) {
	return array(
		'url'         => $url,
		'is_external' => '',
		'nofollow'    => '',
	);
}

/**
 * Inline icon markup from the child theme (same set as header/footer).
 *
 * @param string $name  Icon name.
 * @param string $class Extra class.
 * @return string
 */
function akd_c_icon( $name, $class = '' ) {
	return function_exists( 'akd_child_icon' ) ? akd_child_icon( $name, $class ) : '';
}

/**
 * Theme image URL (root-relative), for the SVG illustrations kept in akd-child (SVG is not
 * uploaded to the Media Library, so no plugin is needed to allow it).
 *
 * @param string $file Path inside akd-child/assets/img.
 * @return string
 */
function akd_c_theme_img( $file ) {
	return wp_make_link_relative( get_stylesheet_directory_uri() . '/assets/img/' . ltrim( $file, '/' ) );
}

/**
 * Responsive vertical padding for a top-level container (gutter 40/32/20 left and right).
 *
 * @param int $top    Desktop top padding.
 * @param int $bottom Desktop bottom padding.
 * @return array Settings.
 */
function akd_c_pad( $top, $bottom ) {
	return array(
		'padding'        => akd_seed_dims( $top, 40, $bottom, 40 ),
		'padding_tablet' => akd_seed_dims( (int) round( $top * 0.75 ), 32, (int) round( $bottom * 0.75 ), 32 ),
		'padding_mobile' => akd_seed_dims( (int) round( $top * 0.5 ), 20, (int) round( $bottom * 0.5 ), 20 ),
	);
}

/**
 * Top-level section container (boxed to the Kit content width).
 *
 * @param string $key      Key.
 * @param array  $children Children.
 * @param array  $args     bg (global color id), pad [top, bottom], class, id, gap, tag, align.
 * @return array
 */
function akd_c_section( $key, array $children, array $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'bg'    => '',
			'pad'   => array( 96, 96 ),
			'class' => '',
			'id'    => '',
			'gap'   => 40,
			'tag'   => 'section',
			'align' => '',
		)
	);

	$settings = array_merge(
		array(
			'flex_direction' => 'column',
			'flex_gap'       => akd_seed_gap( $args['gap'] ),
			'flex_gap_mobile' => akd_seed_gap( (int) round( $args['gap'] * 0.75 ) ),
			'html_tag'       => $args['tag'],
			'css_classes'    => trim( 'akd-section ' . $args['class'] ),
		),
		akd_c_pad( $args['pad'][0], $args['pad'][1] )
	);
	if ( '' !== $args['id'] ) {
		$settings['_element_id'] = $args['id'];
	}
	if ( '' !== $args['align'] ) {
		$settings['flex_align_items'] = $args['align'];
	}
	if ( '' !== $args['bg'] ) {
		$settings['background_background'] = 'classic';
		$settings['__globals__']           = array( 'background_color' => akd_seed_color( $args['bg'] ) );
	}

	return akd_seed_container( $key, $settings, $children );
}

/**
 * Nested container (full width of its parent).
 *
 * @param string $key      Key.
 * @param array  $children Children.
 * @param array  $settings Extra settings.
 * @return array
 */
function akd_c_box( $key, array $children, array $settings = array() ) {
	return akd_seed_container(
		$key,
		array_merge(
			array(
				'flex_direction' => 'column',
				'flex_gap'       => akd_seed_gap( 16 ),
			),
			$settings
		),
		$children,
		true
	);
}

/**
 * Grid container: columns per breakpoint (desktop, tablet, mobile).
 *
 * @param string $key      Key.
 * @param array  $children Children.
 * @param int[]  $cols     Columns [desktop, tablet, mobile].
 * @param int    $gap      Gap in px.
 * @param string $class    CSS class.
 * @return array
 */
function akd_c_grid( $key, array $children, array $cols = array( 3, 2, 1 ), $gap = 24, $class = '' ) {
	$fr = function ( $n ) {
		return array(
			'unit'  => 'fr',
			'size'  => (int) $n,
			'sizes' => array(),
		);
	};

	return akd_seed_container(
		$key,
		array(
			'container_type'           => 'grid',
			'grid_columns_grid'        => $fr( $cols[0] ),
			'grid_columns_grid_tablet' => $fr( $cols[1] ),
			'grid_columns_grid_mobile' => $fr( $cols[2] ),
			'grid_rows_grid'           => array(
				'unit'  => 'custom',
				'size'  => 'auto',
				'sizes' => array(),
			),
			'grid_gaps'                => array(
				'unit'     => 'px',
				'column'   => (string) $gap,
				'row'      => (string) $gap,
				'isLinked' => true,
			),
			'grid_auto_flow'           => 'row',
			'css_classes'              => trim( 'akd-grid ' . $class ),
		),
		$children,
		true
	);
}

/**
 * Heading widget with a Global font and color.
 *
 * @param string $key   Key.
 * @param string $text  Title (may contain inline HTML).
 * @param string $tag   h1…h6, p, div.
 * @param string $font  Global typography ID.
 * @param string $color Global color ID.
 * @param array  $extra Extra settings.
 * @return array
 */
function akd_c_heading( $key, $text, $tag = 'h2', $font = 'akd-h2', $color = 'text', array $extra = array() ) {
	return akd_seed_widget(
		$key,
		'heading',
		array_merge(
			array(
				'title'       => $text,
				'header_size' => $tag,
				'__globals__' => array(
					'title_color'           => akd_seed_color( $color ),
					'typography_typography' => akd_seed_font( $font ),
				),
			),
			$extra
		)
	);
}

/**
 * Text Editor widget with a Global font and color.
 *
 * @param string $key   Key.
 * @param string $html  HTML.
 * @param string $font  Global typography ID.
 * @param string $color Global color ID.
 * @param array  $extra Extra settings.
 * @return array
 */
function akd_c_text( $key, $html, $font = 'akd-body', $color = 'akd-muted', array $extra = array() ) {
	return akd_seed_widget(
		$key,
		'text-editor',
		array_merge(
			array(
				'editor'      => $html,
				'__globals__' => array(
					'text_color'            => akd_seed_color( $color ),
					'typography_typography' => akd_seed_font( $font ),
				),
			),
			$extra
		)
	);
}

/**
 * HTML widget (icons, tables, small marked-up lists styled by akd-child).
 *
 * @param string $key   Key.
 * @param string $html  HTML.
 * @param array  $extra Extra settings.
 * @return array
 */
function akd_c_html( $key, $html, array $extra = array() ) {
	return akd_seed_widget( $key, 'html', array_merge( array( 'html' => $html ), $extra ) );
}

/**
 * Shortcode widget.
 *
 * @param string $key       Key.
 * @param string $shortcode Shortcode.
 * @return array
 */
function akd_c_shortcode( $key, $shortcode ) {
	return akd_seed_widget( $key, 'shortcode', array( 'shortcode' => $shortcode ) );
}

/**
 * White static card (border, radius 16, padding 28 / 20 on phones) used in the Contact and booking
 * page asides.
 *
 * @param string $key      Key.
 * @param array  $children Children.
 * @param string $bg       Background Global Color id.
 * @param string $border   Border Global Color id.
 * @return array
 */
function akd_c_static_card( $key, array $children, $bg = 'akd-white', $border = 'akd-border' ) {
	return akd_c_box(
		$key,
		$children,
		array(
			'flex_gap'              => akd_seed_gap( 16 ),
			'padding'               => akd_seed_dims( 28 ),
			'padding_mobile'        => akd_seed_dims( 20 ),
			'css_classes'           => 'akd-card akd-card--static',
			'background_background' => 'classic',
			'border_border'         => 'solid',
			'border_width'          => akd_seed_dims( 1 ),
			'border_radius'         => akd_seed_dims( 16 ),
			'__globals__'           => array(
				'background_color' => akd_seed_color( $bg ),
				'border_color'     => akd_seed_color( $border ),
			),
		)
	);
}

/**
 * "Clinic details" card: address, phone, email ([akd_clinic_info]) and opening hours ([akd_hours]),
 * from Settings → An Khang Dental settings.
 *
 * @param string $key Key (e.g. "contact/details").
 * @return array
 */
function akd_c_clinic_details( $key ) {
	return akd_c_static_card(
		$key,
		array(
			akd_c_heading( $key . '/h2', 'Clinic details', 'h2', 'akd-h3', 'text' ),
			akd_c_shortcode( $key . '/info', '[akd_clinic_info]' ),
			akd_c_heading( $key . '/hours-h', 'Opening hours', 'h3', 'secondary', 'text', array( '_css_classes' => 'akd-h-sm' ) ),
			akd_c_shortcode( $key . '/hours', '[akd_hours]' ),
		)
	);
}

/**
 * Two-column page body used by Contact and Book an appointment: main column (form) + 380 px aside
 * from 1024 px, one column below.
 *
 * @param string $key   Key.
 * @param array  $main  Main column box.
 * @param array  $aside Aside box.
 * @return array
 */
function akd_c_form_grid( $key, array $main, array $aside ) {
	return akd_seed_container(
		$key,
		array(
			'container_type'           => 'grid',
			'grid_columns_grid'        => array( 'unit' => 'custom', 'size' => 'minmax(0, 1fr) 380px', 'sizes' => array() ),
			'grid_columns_grid_tablet' => array( 'unit' => 'fr', 'size' => 1, 'sizes' => array() ),
			'grid_columns_grid_mobile' => array( 'unit' => 'fr', 'size' => 1, 'sizes' => array() ),
			'grid_rows_grid'           => array( 'unit' => 'custom', 'size' => 'auto', 'sizes' => array() ),
			'grid_gaps'                => array( 'unit' => 'px', 'column' => '48', 'row' => '32', 'isLinked' => false ),
			'grid_align_items'         => 'start',
			'css_classes'              => 'akd-grid akd-contact-grid',
		),
		array( $main, $aside ),
		true
	);
}

/**
 * Card icon widget (akd-core): icon tile of a card.
 *
 * @param string $key  Key.
 * @param string $icon Icon name.
 * @param bool   $dark On a dark band.
 * @return array
 */
function akd_c_card_icon( $key, $icon, $dark = false ) {
	return akd_seed_widget(
		$key,
		'akd-card-icon',
		array(
			'icon' => $icon,
			'tone' => $dark ? 'dark' : 'light',
		)
	);
}

/**
 * "Prefer to talk? (phone)" line of a dark band: Business field widget (akd-core) showing the clinic
 * phone from Settings as a call link.
 *
 * @param string $key Key.
 * @return array
 */
function akd_c_phone_line( $key ) {
	return akd_seed_widget(
		$key,
		'akd-business-field',
		array(
			'field'    => 'phone',
			'link'     => 'auto',
			'prefix'   => 'Prefer to talk?',
			'icon'     => 'phone',
			'html_tag' => 'p',
			'look'     => 'contact',
		)
	);
}

/**
 * Repeater item id (stable, 7 hex characters).
 *
 * @param string $key Key.
 * @return string
 */
function akd_c_item_id( $key ) {
	return akd_seed_id( 'item/' . $key );
}

/**
 * Button widget. Variants: primary (filled), secondary (outline), light (white on dark band).
 *
 * @param string $key     Key.
 * @param string $text    Label.
 * @param string $url     URL.
 * @param string $variant primary|secondary|light.
 * @param array  $extra   Extra settings.
 * @return array
 */
function akd_c_button( $key, $text, $url, $variant = 'primary', array $extra = array() ) {
	$colors = array(
		'primary'   => array( 'primary', 'akd-white', 'secondary', 'akd-white' ),
		'secondary' => array( 'akd-white', 'secondary', 'secondary', 'akd-white' ),
		'light'     => array( 'akd-white', 'secondary', 'akd-tint', 'akd-ink-dark' ),
	);
	$c      = isset( $colors[ $variant ] ) ? $colors[ $variant ] : $colors['primary'];

	$settings = array(
		'text'                               => $text,
		'link'                               => akd_c_link( $url ),
		'_css_classes'                       => 'akd-el-btn akd-el-btn--' . $variant,
		'background_background'              => 'classic',
		'button_background_hover_background' => 'classic',
		'border_border'                      => 'solid',
		'border_width'                       => akd_seed_dims( 2 ),
		'__globals__'                        => array(
			'background_color'              => akd_seed_color( $c[0] ),
			'button_text_color'             => akd_seed_color( $c[1] ),
			'button_background_hover_color' => akd_seed_color( $c[2] ),
			'hover_color'                   => akd_seed_color( $c[3] ),
			'border_color'                  => akd_seed_color( 'secondary' === $variant ? 'secondary' : $c[0] ),
			'button_hover_border_color'     => akd_seed_color( $c[2] ),
			'typography_typography'         => akd_seed_font( 'accent' ),
		),
	);

	return akd_seed_widget( $key, 'button', array_merge( $settings, $extra ) );
}

/**
 * Container holding buttons side by side (stacked full width below 480 px via CSS).
 *
 * @param string $key     Key.
 * @param array  $buttons Button widgets.
 * @param string $justify Flex justify value.
 * @return array
 */
function akd_c_buttons( $key, array $buttons, $justify = 'flex-start' ) {
	return akd_c_box(
		$key,
		$buttons,
		array(
			'flex_direction'       => 'row',
			'flex_wrap'            => 'wrap',
			'flex_justify_content' => $justify,
			'flex_gap'             => akd_seed_gap( 16 ),
			'css_classes'          => 'akd-btn-group',
		)
	);
}

/**
 * Eyebrow line above a heading.
 *
 * @param string $key   Key.
 * @param string $text  Text.
 * @param bool   $dark  On a dark background.
 * @param array  $extra Extra settings.
 * @return array
 */
function akd_c_eyebrow( $key, $text, $dark = false, array $extra = array() ) {
	return akd_c_heading( $key, $text, 'p', 'akd-eyebrow', $dark ? 'akd-on-dark-accent' : 'secondary', array_merge( array( '_css_classes' => 'akd-eyebrow' ), $extra ) );
}

/**
 * Section head: eyebrow + H2 + optional lead.
 *
 * @param string $key     Key.
 * @param string $eyebrow Eyebrow ('' for none).
 * @param string $title   H2.
 * @param string $lead    Lead paragraph ('' for none).
 * @param array  $args    center, dark, reveal.
 * @return array
 */
function akd_c_head( $key, $eyebrow, $title, $lead = '', array $args = array() ) {
	$args     = wp_parse_args(
		$args,
		array(
			'center' => false,
			'dark'   => false,
			'reveal' => true,
		)
	);
	$align    = $args['center'] ? array( 'align' => 'center' ) : array();
	$children = array();
	if ( '' !== $eyebrow ) {
		$children[] = akd_c_eyebrow( $key . '/eyebrow', $eyebrow, $args['dark'], $align );
	}
	$children[] = akd_c_heading( $key . '/h2', $title, 'h2', 'akd-h2', $args['dark'] ? 'akd-white' : 'text', $align );
	if ( '' !== $lead ) {
		$children[] = akd_c_text( $key . '/lead', '<p>' . $lead . '</p>', 'akd-lead', $args['dark'] ? 'akd-on-dark' : 'akd-muted', $align );
	}

	return akd_c_box(
		$key,
		$children,
		array(
			'flex_gap'    => akd_seed_gap( 12 ),
			'css_classes' => trim( 'akd-section-head' . ( $args['center'] ? ' akd-section-head--center' : '' ) . ( $args['reveal'] ? ' akd-reveal' : '' ) ),
		)
	);
}

/**
 * Page hero for inner pages: breadcrumb, H1, lead (light surface).
 *
 * @param string $key   Key.
 * @param string $crumb Current page label (kept for callers; the breadcrumb widget prints the page title).
 * @param string $title H1.
 * @param string $lead  Lead.
 * @return array
 */
function akd_c_page_hero( $key, $crumb, $title, $lead ) {
	// Breadcrumb (automatic) widget: Home › parent pages › the page title.
	unset( $crumb );

	return akd_c_section(
		$key,
		array(
			akd_seed_widget( $key . '/crumbs', 'akd-breadcrumb', array( 'home_label' => 'Home' ) ),
			akd_c_heading( $key . '/h1', $title, 'h1', 'primary', 'text' ),
			akd_c_text( $key . '/lead', '<p>' . $lead . '</p>', 'akd-lead', 'akd-muted', array( '_css_classes' => 'akd-measure' ) ),
		),
		array(
			'bg'    => 'akd-surface-alt',
			'pad'   => array( 48, 56 ),
			'gap'   => 16,
			'class' => 'akd-page-hero',
		)
	);
}

/**
 * Seed images (imported once into the Media Library, see lib.php). Returns attachment IDs by name.
 * Sources and licences: README.md "Image credits" and design/assets/CREDITS.md.
 *
 * @param string $name Image name (file name without extension).
 * @return int Attachment ID (0 if missing).
 */
function akd_c_image( $name ) {
	static $ids = array();
	$images     = array(
		'clinic-treatment-room' => array( 'Treatment room', 'Bright treatment room at An Khang Dental with a teal dental chair and soft window light' ),
		'clinic-orange-chair'   => array( 'Dental chair (background)', '' ),
		'clinic-blue-chair'     => array( 'Blue dental chair (background)', '' ),
		'dental-mirror'         => array( 'Dental mirror', 'Close-up of a dental mirror in a bright clinic' ),
		'implant-braces-models' => array( 'Dental models', 'Dental models showing teeth with braces and an implant' ),
		'implant-crown'         => array( 'Implant and crown', 'Gloved hand holding a dental implant with a porcelain crown' ),
		'braces-aligners'       => array( 'Braces and aligners illustration', 'Illustration of an upper arch of teeth with braces and a clear aligner tray' ),
		'teeth-whitening'       => array( 'Teeth whitening illustration', 'Illustration of a tooth shade guide moving from darker to lighter shades' ),
	);
	if ( ! isset( $images[ $name ] ) ) {
		return 0;
	}
	if ( ! isset( $ids[ $name ] ) ) {
		$ids[ $name ] = akd_seed_attachment( $name . '.jpg', 'image/' . $name, $images[ $name ][1], $images[ $name ][0] );
	}
	return $ids[ $name ];
}

/* ---------------------------------------------------------------------------------------------
 * Content shared by several pages (fictional clinic; one place to edit)
 * ------------------------------------------------------------------------------------------- */

/**
 * Six service cards (Home and Services). Three link to their detail page, three to the form.
 * Prices and the phone number are not typed: the Business field and Card links widgets read them from
 * the services and from Settings → An Khang Dental settings (seed/content/services-catalog.php,
 * settings.php). Links: [text, URL or 'phone', icon].
 *
 * @return array<string, array>
 */
function akd_c_service_cards() {
	return array(
		'check-up-cleaning' => array(
			'icon'  => 'tooth',
			'title' => 'Check-up &amp; Cleaning',
			'desc'  => 'A thorough exam, digital X-rays when needed, and a gentle professional cleaning.',
			'service' => 'check-up-cleaning',
			'links' => array( array( 'Book a check-up', akd_c_book_url( 'check-up-cleaning' ), 'arrow-right' ) ),
		),
		'teeth-whitening'   => array(
			'icon'  => 'sparkles',
			'title' => 'Teeth Whitening',
			'desc'  => 'Brighter teeth in one 60-minute visit, or a take-home kit you use at your own pace.',
			'service' => 'teeth-whitening',
			'links' => array( array( 'Whitening details', akd_c_url( 'services/teeth-whitening/' ), 'arrow-right' ) ),
		),
		'braces-aligners'   => array(
			'icon'  => 'braces',
			'title' => 'Braces &amp; Aligners',
			'desc'  => 'Metal, ceramic or clear aligners, planned by our orthodontist around your goals.',
			'service' => 'braces-aligners',
			'links' => array( array( 'Braces details', akd_c_url( 'services/braces-aligners/' ), 'arrow-right' ) ),
		),
		'dental-implants'   => array(
			'icon'  => 'implant',
			'title' => 'Dental Implants',
			'desc'  => 'A permanent replacement for a missing tooth, from 3D scan to final crown.',
			'service' => 'dental-implants',
			'links' => array( array( 'Implant details', akd_c_url( 'services/dental-implants/' ), 'arrow-right' ) ),
		),
		'fillings-crowns'   => array(
			'icon'  => 'shield-check',
			'title' => 'Fillings &amp; Crowns',
			'desc'  => 'Tooth-coloured fillings and custom crowns that restore strength and shape.',
			'service' => 'fillings-crowns',
			'links' => array( array( 'Book fillings &amp; crowns', akd_c_book_url( 'fillings-crowns' ), 'arrow-right' ) ),
		),
		'emergency-care'    => array(
			'icon'  => 'emergency',
			'title' => 'Emergency Care',
			'desc'  => 'Toothache, chipped or knocked-out tooth? Call us and we will see you quickly.',
			'service' => 'emergency-care',
			'chip'  => 'Same-day when possible',
			'links' => array(
				array( 'Call {phone}', 'phone', 'phone' ),
				array( 'or request a visit', akd_c_book_url( 'emergency-care' ), 'arrow-right' ),
			),
		),
	);
}

/**
 * The three (fictional) dentists.
 *
 * @return array<string, array>
 */
function akd_c_doctors() {
	return array(
		'linh-nguyen'  => array(
			'name'      => 'Dr. Linh Nguyen, DDS',
			'short'     => 'Dr. Nguyen',
			'role'      => 'Lead Dentist',
			'specialty' => 'General and cosmetic dentistry',
			'years'     => 14,
			'languages' => 'English, Vietnamese',
			'img'       => 'doctors/dr-linh-nguyen.svg',
			'alt'       => 'Illustration of Dr. Linh Nguyen',
			'bio'       => 'Dr. Nguyen leads the clinic and focuses on gentle general and cosmetic dentistry. She is known for taking time to explain every option, and for helping anxious patients feel at ease from the first visit.',
			'tags'      => array( 'Check-ups', 'Whitening', 'Fillings &amp; crowns' ),
			'education' => 'Doctor of Dental Surgery (DDS)',
			'training'  => 'Cosmetic and minimally invasive dentistry',
			'service'   => 'check-up-cleaning',
		),
		'marcus-tran'  => array(
			'name'      => 'Dr. Marcus Tran, DMD',
			'short'     => 'Dr. Tran',
			'role'      => 'Orthodontist',
			'specialty' => 'Braces and clear aligners',
			'years'     => 11,
			'languages' => 'English',
			'img'       => 'doctors/dr-marcus-tran.svg',
			'alt'       => 'Illustration of Dr. Marcus Tran',
			'bio'       => 'Dr. Tran treats teens and adults with braces and clear aligners. He uses 3D planning so you can preview your result and understand the timeline before you decide.',
			'tags'      => array( 'Braces', 'Clear aligners', 'Retainers' ),
			'education' => 'Doctor of Dental Medicine (DMD), orthodontic specialty',
			'training'  => 'Clear aligner therapy and 3D treatment planning',
			'service'   => 'braces-aligners',
		),
		'emily-hoang' => array(
			'name'      => 'Dr. Emily Hoang, DDS',
			'short'     => 'Dr. Hoang',
			'role'      => 'Implant &amp; Restorative Dentist',
			'specialty' => 'Implants, crowns and bridges',
			'years'     => 9,
			'languages' => 'English, Vietnamese',
			'img'       => 'doctors/dr-emily-hoang.svg',
			'alt'       => 'Illustration of Dr. Emily Hoang',
			'bio'       => 'Dr. Hoang restores missing and damaged teeth with implants, crowns and bridges. Patients value her calm, step-by-step approach and her clear written treatment plans.',
			'tags'      => array( 'Dental implants', 'Crowns', 'Bridges' ),
			'education' => 'Doctor of Dental Surgery (DDS)',
			'training'  => '3D implant planning and restorative dentistry',
			'service'   => 'dental-implants',
		),
	);
}

/**
 * Home FAQ (six questions).
 *
 * @return array<int, array{0: string, 1: string}>
 */
function akd_c_home_faq() {
	return array(
		array( 'Do you accept insurance?', 'Yes. We work with most major PPO plans and check your benefits before treatment, so there are no surprises. Bring your insurance card to your first visit, or call us to confirm your plan.' ),
		array( 'How often should I get a cleaning?', 'Most adults do well with a cleaning and exam about every six months. Some people need to come more often, for example with gum disease. Your dentist will recommend a schedule that fits you.' ),
		array( 'Does whitening hurt my teeth?', 'Some people notice temporary sensitivity during or after whitening. We check your teeth first, choose the gentlest system for you, and adjust the plan if sensitivity is a concern.' ),
		array( 'How long do implants last?', 'With good daily care and regular check-ups, implants are designed to last for many years. Longevity depends on gum health, your bite and habits such as smoking, and we discuss this in your consultation.' ),
		array( 'Can I book a same-week visit?', 'Often, yes. We hold time each week for new and urgent appointments. Send a request online or call [akd_phone link=no] and we will offer the earliest time that suits you.' ),
		array( 'What should I do in a dental emergency?', 'Call us right away. For a knocked-out tooth, keep it moist and avoid touching the root. If you have swelling of the face or trouble breathing or swallowing, go to the nearest emergency room.' ),
	);
}

/* ---------------------------------------------------------------------------------------------
 * The five reusable templates (T09)
 * ------------------------------------------------------------------------------------------- */

/**
 * AKD Hero: two equal columns from 1024 px (copy | image, stretched to the same height); below
 * 1024 px the image sits above the copy. Never revealed on scroll (LCP).
 *
 * @param string $key  Key.
 * @param array  $args eyebrow, eyebrow_mobile, title, lead, buttons [[text, url, variant]],
 *                     trust [[icon, text]], image (attachment ID).
 * @return array
 */
function akd_tpl_hero( $key, array $args ) {
	$copy = array();
	if ( ! empty( $args['eyebrow'] ) ) {
		$copy[] = akd_c_eyebrow( $key . '/eyebrow', $args['eyebrow'], false, array( 'hide_mobile' => 'hidden-mobile' ) );
	}
	if ( ! empty( $args['eyebrow_mobile'] ) ) {
		$copy[] = akd_c_eyebrow(
			$key . '/eyebrow-m',
			$args['eyebrow_mobile'],
			false,
			array(
				'hide_desktop' => 'hidden-desktop',
				'hide_tablet'  => 'hidden-tablet',
			)
		);
	}
	$copy[] = akd_c_heading( $key . '/h1', $args['title'], 'h1', 'akd-hero', 'text' );
	$copy[] = akd_c_text( $key . '/lead', '<p>' . $args['lead'] . '</p>', 'akd-lead', 'akd-muted' );

	$buttons = array();
	foreach ( $args['buttons'] as $i => $b ) {
		$buttons[] = akd_c_button( $key . '/btn-' . $i, $b[0], $b[1], $b[2] );
	}
	$copy[] = akd_c_buttons( $key . '/buttons', $buttons );

	if ( ! empty( $args['trust'] ) ) {
		$items = array();
		foreach ( $args['trust'] as $i => $t ) {
			$items[] = array(
				'_id'  => akd_c_item_id( $key . '/trust/' . $i ),
				'icon' => $t[0],
				'text' => $t[1],
			);
		}
		$copy[] = akd_seed_widget( $key . '/trust', 'akd-trust-row', array( 'items' => $items ) );
	}

	$image = akd_seed_widget(
		$key . '/img',
		'image',
		array(
			'image'        => akd_seed_media( (int) $args['image'] ),
			'image_size'   => 'full',
			'_css_classes' => 'akd-hero__img',
		)
	);

	return akd_seed_container(
		$key,
		array_merge(
			array(
				'content_width'          => 'boxed',
				'flex_direction'         => 'row',
				'flex_direction_tablet'  => 'column-reverse',
				'flex_direction_mobile'  => 'column-reverse',
				'flex_align_items'       => 'stretch',
				'flex_gap'               => akd_seed_gap( 56 ),
				'flex_gap_tablet'        => akd_seed_gap( 32 ),
				'flex_gap_mobile'        => akd_seed_gap( 24 ),
				'html_tag'               => 'section',
				'css_classes'            => 'akd-hero',
			),
			akd_c_pad( 64, 80 )
		),
		array(
			akd_c_box(
				$key . '/copy',
				$copy,
				array(
					'width'                => akd_seed_size( 50, '%' ),
					'width_tablet'         => akd_seed_size( 100, '%' ),
					'width_mobile'         => akd_seed_size( 100, '%' ),
					'flex_justify_content' => 'center',
					'flex_gap'             => akd_seed_gap( 20 ),
					'css_classes'          => 'akd-hero__copy',
				)
			),
			akd_c_box(
				$key . '/media',
				array( $image ),
				array(
					'width'        => akd_seed_size( 50, '%' ),
					'width_tablet' => akd_seed_size( 100, '%' ),
					'width_mobile' => akd_seed_size( 100, '%' ),
					'css_classes'  => 'akd-hero__media',
				)
			),
		)
	);
}

/**
 * AKD Service Card: icon, H3, short description (hidden on mobile), "From $X", link(s).
 *
 * @param string $key  Key.
 * @param array  $card Card data (see akd_c_service_cards()).
 * @return array
 */
function akd_tpl_service_card( $key, array $card ) {
	// Price: Business field widget (starting price of the service, read from Services).
	$price = akd_seed_widget(
		$key . '/price',
		'akd-business-field',
		array(
			'field'        => 'service_price',
			'service'      => $card['service'],
			'link'         => 'none',
			'prefix'       => 'From',
			'prefix_small' => 'yes',
			'badge'        => isset( $card['chip'] ) ? $card['chip'] : '',
			'html_tag'     => 'p',
			'look'         => 'heading',
			'_css_classes' => 'akd-price',
			'__globals__'  => array(
				'title_color'           => akd_seed_color( 'text' ),
				'typography_typography' => akd_seed_font( 'akd-price' ),
			),
		)
	);

	// Links: Card links widget ("phone" links use the clinic phone from Settings).
	$links = array();
	foreach ( $card['links'] as $i => $l ) {
		$is_tel  = 'phone' === $l[1];
		$links[] = array(
			'_id'  => akd_c_item_id( $key . '/links/' . $i ),
			'type' => $is_tel ? 'phone' : 'url',
			'text' => $l[0],
			'link' => akd_c_link( $is_tel ? '' : $l[1] ),
			'icon' => $l[2],
		);
	}

	return akd_c_box(
		$key,
		array(
			akd_c_card_icon( $key . '/icon', $card['icon'] ),
			akd_c_heading( $key . '/h3', $card['title'], 'h3', 'akd-h3', 'text' ),
			akd_c_text( $key . '/desc', '<p>' . $card['desc'] . '</p>', 'akd-body', 'akd-muted', array( 'hide_mobile' => 'hidden-mobile' ) ),
			$price,
			akd_seed_widget( $key . '/links', 'akd-card-links', array( 'links' => $links ) ),
		),
		array(
			'html_tag'              => 'article',
			'css_classes'           => 'akd-card akd-service-card akd-reveal',
			'flex_gap'              => akd_seed_gap( 12 ),
			'padding'               => akd_seed_dims( 32, 24 ),
			'padding_mobile'        => akd_seed_dims( 20 ),
			'background_background' => 'classic',
			'border_border'         => 'solid',
			'border_width'          => akd_seed_dims( 1 ),
			'border_radius'         => akd_seed_dims( 16 ),
			'__globals__'           => array(
				'background_color' => akd_seed_color( 'akd-white' ),
				'border_color'     => akd_seed_color( 'akd-border' ),
			),
		)
	);
}

/**
 * AKD Book CTA: dark band with a background photo (parallax layer, overlay Ink Dark 86 %),
 * heading, text, light button and a phone line.
 *
 * @param string $key  Key.
 * @param array  $args title, text, button, url, image (attachment ID), id.
 * @return array
 */
function akd_tpl_book_cta( $key, array $args ) {
	$args = wp_parse_args(
		$args,
		array(
			'title'  => 'Ready for a visit that feels easy?',
			'text'   => 'Tell us what you need and we will find a time that works, often within the same week.',
			'button' => 'Book an appointment',
			'url'    => akd_c_book_url(),
			'image'  => 0,
		)
	);

	$center = array( 'align' => 'center' );

	return akd_seed_container(
		$key,
		array_merge(
			array(
				'content_width'    => 'boxed',
				'flex_direction'   => 'column',
				'flex_align_items' => 'center',
				'flex_gap'         => akd_seed_gap( 20 ),
				'html_tag'         => 'section',
				'css_classes'      => 'akd-parallax akd-cta-band',
				'overflow'         => 'hidden',
			),
			akd_c_pad( 88, 88 )
		),
		array(
			akd_c_parallax_bg( $key . '/bg', (int) $args['image'] ),
			akd_c_box(
				$key . '/content',
				array(
					akd_c_heading( $key . '/h2', $args['title'], 'h2', 'akd-h2', 'akd-white', $center ),
					akd_c_text( $key . '/text', '<p>' . $args['text'] . '</p>', 'akd-lead', 'akd-on-dark', $center ),
					akd_c_buttons( $key . '/buttons', array( akd_c_button( $key . '/btn', $args['button'], $args['url'], 'light' ) ), 'center' ),
					akd_c_phone_line( $key . '/phone' ),
				),
				array(
					'flex_align_items' => 'center',
					'flex_gap'         => akd_seed_gap( 20 ),
					'css_classes'      => 'akd-parallax__content akd-reveal',
				)
			),
		)
	);
}

/**
 * Background layer of a parallax band: photo + Ink Dark overlay at 86 % (white text stays AA on the
 * lightest pixel). Positioned by main.css (absolute, 15 % taller than the band); motion in T15.
 *
 * @param string $key   Key.
 * @param int    $image Attachment ID.
 * @return array
 */
function akd_c_parallax_bg( $key, $image ) {
	$settings = array(
		'css_classes'                   => 'akd-parallax__bg',
		'background_overlay_background' => 'classic',
		'background_overlay_opacity'    => akd_seed_size( 0.86, 'px' ),
		'__globals__'                   => array(
			'background_overlay_color' => akd_seed_color( 'akd-ink-dark' ),
			'background_color'         => akd_seed_color( 'akd-ink-dark' ),
		),
		'background_background'         => 'classic',
	);
	if ( $image ) {
		$settings['background_image']    = akd_seed_media( $image );
		$settings['background_position'] = 'center center';
		$settings['background_size']     = 'cover';
		$settings['background_repeat']   = 'no-repeat';
	}

	return akd_c_box( $key, array(), $settings );
}

/**
 * Doctor photo widget (akd-core): the theme illustration until a photo is chosen in the Media Library.
 *
 * @param string $key    Key.
 * @param array  $doc    Doctor data (img, alt).
 * @param string $layout card|row.
 * @param array  $extra  Extra settings.
 * @return array
 */
function akd_c_doctor_photo( $key, array $doc, $layout, array $extra = array() ) {
	return akd_seed_widget(
		$key,
		'akd-doctor-photo',
		array_merge(
			array(
				'image'  => array(
					'url' => akd_c_theme_img( $doc['img'] ),
					'id'  => '',
				),
				'alt'    => $doc['alt'],
				'layout' => $layout,
			),
			$extra
		)
	);
}

/**
 * AKD Doctor Card (Home): illustration, name, role, specialty, years, languages.
 *
 * @param string $key Key.
 * @param array  $doc Doctor data (see akd_c_doctors()).
 * @return array
 */
function akd_tpl_doctor_card( $key, array $doc ) {
	$lines = array(
		array(
			'_id'  => akd_c_item_id( $key . '/meta/0' ),
			'icon' => 'award',
			'text' => sprintf( '%d years of experience', (int) $doc['years'] ),
		),
	);
	if ( false !== strpos( $doc['languages'], 'Vietnamese' ) ) {
		$lines[] = array(
			'_id'  => akd_c_item_id( $key . '/meta/1' ),
			'icon' => 'message-circle',
			'text' => 'Speaks English &amp; Vietnamese',
		);
	}
	$meta = akd_seed_widget(
		$key . '/meta',
		'akd-doctor-details',
		array(
			'tags'  => array(),
			'facts' => array(),
			'lines' => $lines,
		)
	);

	return akd_c_box(
		$key,
		array(
			akd_c_doctor_photo( $key . '/img', $doc, 'card' ),
			akd_c_box(
				$key . '/body',
				array(
					akd_c_heading( $key . '/name', $doc['name'], 'h3', 'akd-h3', 'text' ),
					akd_c_heading( $key . '/role', $doc['role'], 'p', 'secondary', 'secondary', array( '_css_classes' => 'akd-doctor-role' ) ),
					akd_c_text( $key . '/spec', '<p>' . $doc['specialty'] . '</p>', 'akd-body', 'akd-muted' ),
					$meta,
				),
				array(
					'flex_gap'       => akd_seed_gap( 6 ),
					'padding'        => akd_seed_dims( 24 ),
					'padding_mobile' => akd_seed_dims( 16 ),
					'css_classes'    => 'akd-doctor-card__body',
				)
			),
		),
		array(
			'html_tag'              => 'article',
			'css_classes'           => 'akd-card akd-doctor-card akd-reveal',
			'flex_gap'              => akd_seed_gap( 0 ),
			'background_background' => 'classic',
			'border_border'         => 'solid',
			'border_width'          => akd_seed_dims( 1 ),
			'border_radius'         => akd_seed_dims( 16 ),
			'overflow'              => 'hidden',
			'__globals__'           => array(
				'background_color' => akd_seed_color( 'akd-white' ),
				'border_color'     => akd_seed_color( 'akd-border' ),
			),
		)
	);
}

/**
 * AKD FAQ: Elementor (nested) Accordion; native <details>/<summary>, first item open, one open at a
 * time, FAQPage schema switched off (the SEO module of akd-core owns structured data).
 *
 * @param string $key   Key.
 * @param array  $items [[question, answer]].
 * @return array
 */
function akd_tpl_faq( $key, array $items ) {
	$repeater = array();
	$panels   = array();
	foreach ( $items as $i => $qa ) {
		$repeater[] = array(
			'item_title' => $qa[0],
			'_id'        => akd_seed_id( $key . '/item-' . $i ),
		);
		$panels[]   = akd_c_box(
			$key . '/panel-' . $i,
			array( akd_c_text( $key . '/answer-' . $i, '<p>' . $qa[1] . '</p>', 'akd-body', 'akd-muted' ) ),
			array(
				'padding'     => akd_seed_dims( 0, 24, 20, 24 ),
				'css_classes' => 'akd-faq__panel',
			)
		);
	}

	$widget             = akd_seed_widget(
		$key,
		'nested-accordion',
		array(
			'items'                              => $repeater,
			'title_tag'                          => 'h3',
			'default_state'                      => 'expanded',
			'max_items_expended'                 => 'one',
			'faq_schema'                         => 'no',
			'accordion_item_title_position_horizontal' => 'stretch',
			'accordion_item_title_icon_position' => 'end',
			'accordion_item_title_icon'          => array(
				'value'   => 'fas fa-chevron-down',
				'library' => 'fa-solid',
			),
			'accordion_item_title_icon_active'   => array(
				'value'   => 'fas fa-chevron-up',
				'library' => 'fa-solid',
			),
			'_css_classes'                       => 'akd-faq akd-reveal',
			'__globals__'                        => array(
				'title_typography_typography' => akd_seed_font( 'secondary' ),
				'normal_title_color'          => akd_seed_color( 'text' ),
				'hover_title_color'           => akd_seed_color( 'secondary' ),
				'active_title_color'          => akd_seed_color( 'secondary' ),
				'normal_icon_color'           => akd_seed_color( 'secondary' ),
				'hover_icon_color'            => akd_seed_color( 'secondary' ),
				'active_icon_color'           => akd_seed_color( 'secondary' ),
			),
		)
	);
	$widget['elType']   = 'widget';
	$widget['elements'] = $panels;

	return $widget;
}

/**
 * Reading column (680 px, 18 px text) for text pages such as About this project and Privacy Policy.
 *
 * @param string $key  Key.
 * @param string $html Body HTML (h2, p, ul).
 * @return array
 */
function akd_c_prose( $key, $html ) {
	return akd_c_section(
		$key,
		array( akd_c_text( $key . '/text', $html, 'akd-body', 'text', array( '_css_classes' => 'akd-prose' ) ) ),
		array( 'pad' => array( 56, 96 ) )
	);
}
