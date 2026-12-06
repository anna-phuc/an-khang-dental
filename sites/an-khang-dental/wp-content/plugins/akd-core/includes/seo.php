<?php
/**
 * Hand-written SEO (no SEO plugin): one meta description per view, canonical for archives, Open
 * Graph, robots rules, JSON-LD (`Dentist` on Home and Contact, `BreadcrumbList` and `FAQPage` on
 * service pages, `BreadcrumbList` on articles) and a leaner core sitemap.
 *
 * WordPress core already prints <title> (theme support `title-tag`), rel=canonical on singular
 * views, robots.txt and /wp-sitemap.xml; this file only adds what core lacks. Clinic data comes
 * from akd_core_business_info() – the same array the footer and the Contact page read.
 *
 * @package Akd_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Longest meta description, in characters.
 */
const AKD_CORE_DESCRIPTION_LENGTH = 155;

/**
 * Plain text from HTML: data shortcodes ([akd_price], [akd_phone]…) replaced by their values, other
 * shortcodes, tags and entities removed, single spaces.
 *
 * @param string $html HTML or text.
 * @return string
 */
function akd_core_plain_text( $html ) {
	$html = function_exists( 'akd_core_expand_data_shortcodes' ) ? akd_core_expand_data_shortcodes( (string) $html, true ) : (string) $html;
	$text = wp_strip_all_tags( strip_shortcodes( (string) $html ) );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
}

/**
 * Shorten text to at most $length characters on a word boundary, adding "…" when cut.
 *
 * @param string $text   Plain text.
 * @param int    $length Maximum length in characters.
 * @return string
 */
function akd_core_truncate( $text, $length = AKD_CORE_DESCRIPTION_LENGTH ) {
	$text = akd_core_plain_text( $text );
	if ( mb_strlen( $text ) <= $length ) {
		return $text;
	}

	$cut   = mb_substr( $text, 0, $length - 1 );
	$space = mb_strrpos( $cut, ' ' );
	if ( false !== $space && $space > $length / 2 ) {
		$cut = mb_substr( $cut, 0, $space );
	}

	return rtrim( $cut, " \t,.;:–-" ) . '…';
}

/**
 * Description of a post: the `akd_meta_description` meta, else the excerpt, else the start of the
 * content. Nothing for password-protected posts.
 *
 * @param WP_Post|null $post Post.
 * @return string Plain text (not shortened).
 */
function akd_core_post_description( $post ) {
	if ( ! $post instanceof WP_Post || post_password_required( $post ) ) {
		return '';
	}

	$meta = get_post_meta( $post->ID, 'akd_meta_description', true );
	if ( is_string( $meta ) && '' !== trim( $meta ) ) {
		return akd_core_plain_text( $meta );
	}

	$text = '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : $post->post_content;

	return akd_core_plain_text( excerpt_remove_blocks( $text ) );
}

/**
 * Meta description of the current request (one for every view, never empty).
 *
 * @return string Plain text, at most 155 characters (escape on output).
 */
function akd_core_meta_description() {
	$site = get_bloginfo( 'name' );
	$text = '';

	if ( is_singular() ) {
		$text = akd_core_post_description( get_queried_object() );
	} elseif ( is_home() ) {
		$page_id = (int) get_option( 'page_for_posts' );
		$text    = $page_id ? akd_core_post_description( get_post( $page_id ) ) : '';
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$text = akd_core_plain_text( $term->description );
			if ( '' === $text ) {
				/* translators: 1: category name, 2: site name. */
				$text = sprintf( __( 'Dental tips filed under %1$s from %2$s.', 'akd' ), $term->name, $site );
			}
		}
	} elseif ( is_author() ) {
		$author = get_queried_object();
		if ( $author instanceof WP_User ) {
			/* translators: 1: author name, 2: site name. */
			$text = sprintf( __( 'Articles by %1$s at %2$s.', 'akd' ), $author->display_name, $site );
		}
	} elseif ( is_search() ) {
		/* translators: 1: search terms, 2: site name. */
		$text = sprintf( __( 'Search results for "%1$s" on %2$s.', 'akd' ), get_search_query( false ), $site );
	} elseif ( is_404() ) {
		/* translators: %s: site name. */
		$text = sprintf( __( 'This page could not be found on %s. Search the site or go back to the home page.', 'akd' ), $site );
	}

	if ( '' === $text ) {
		$text = get_bloginfo( 'description' );
	}

	/**
	 * Filter the meta description (plain text) before it is shortened.
	 *
	 * @param string $text Description.
	 */
	$text = (string) apply_filters( 'akd_core_meta_description', $text );

	return akd_core_truncate( $text );
}

/**
 * Canonical URL of the current view: core's for singular views, built here for archives,
 * empty for search results and 404 pages.
 *
 * @return string
 */
function akd_core_canonical_url() {
	if ( is_singular() ) {
		return (string) wp_get_canonical_url();
	}

	$url = '';
	if ( is_front_page() ) {
		$url = home_url( '/' );
	} elseif ( is_home() ) {
		$page_id = (int) get_option( 'page_for_posts' );
		$url     = $page_id ? (string) get_permalink( $page_id ) : home_url( '/' );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$link = get_term_link( get_queried_object() );
		$url  = is_wp_error( $link ) ? '' : $link;
	} elseif ( is_author() ) {
		$url = get_author_posts_url( get_queried_object_id() );
	}

	$paged = (int) get_query_var( 'paged' );
	if ( $url && $paged > 1 ) {
		$url = get_option( 'permalink_structure' )
			? user_trailingslashit( trailingslashit( $url ) . 'page/' . $paged, 'paged' )
			: add_query_arg( 'paged', $paged, $url );
	}

	return $url;
}

/**
 * Image data of an attachment.
 *
 * @param int $id Attachment ID.
 * @return array{url: string, width: int, height: int, alt: string}|array{} Empty when missing.
 */
function akd_core_image_data( $id ) {
	$src = $id ? wp_get_attachment_image_src( (int) $id, 'full' ) : false;
	if ( ! $src ) {
		return array();
	}

	return array(
		'url'    => $src[0],
		'width'  => (int) $src[1],
		'height' => (int) $src[2],
		'alt'    => akd_core_plain_text( (string) get_post_meta( (int) $id, '_wp_attachment_image_alt', true ) ),
	);
}

/**
 * The clinic photo used when a view has no featured image: the home hero image (flagged
 * `akd_lcp` by the seed), else the front page's featured image. Looked up once per request.
 *
 * @return array{url: string, width: int, height: int, alt: string}|array{}
 */
function akd_core_clinic_image() {
	static $image = null;

	if ( null === $image ) {
		$ids   = get_posts(
			array(
				'post_type'              => 'attachment',
				'post_status'            => 'inherit',
				'numberposts'            => 1,
				'fields'                 => 'ids',
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'meta_key'               => 'akd_lcp', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one small lookup, only on views that print OG/JSON-LD images.
				'meta_value'             => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- see above.
			)
		);
		$id    = $ids ? (int) $ids[0] : (int) get_post_thumbnail_id( (int) get_option( 'page_on_front' ) );
		$image = akd_core_image_data( $id );
	}

	return $image;
}

/**
 * Whether the current view carries a form result (`?akd_status=…` after Post/Redirect/Get).
 *
 * @return bool
 */
function akd_core_is_form_result() {
	return function_exists( 'akd_core_get' ) && '' !== akd_core_get( 'akd_status' );
}

/**
 * Hello Elementor prints its own description tag (from the excerpt); akd-core prints the only one.
 *
 * @return bool
 */
function akd_core_disable_theme_description() {
	return false;
}
add_filter( 'hello_elementor_description_meta_tag', 'akd_core_disable_theme_description' );

/**
 * Print the meta description, archive canonical and Open Graph / Twitter tags.
 *
 * @return void
 */
function akd_core_print_meta_tags() {
	$description = akd_core_meta_description();
	$canonical   = akd_core_canonical_url();
	$post        = is_singular() ? get_queried_object() : null;
	$tags        = array();

	printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $description ) );

	// Core prints rel=canonical for singular views only (rel_canonical()).
	if ( ! is_singular() && $canonical ) {
		printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $canonical ) );
	}

	$seo_title = function_exists( 'akd_core_seo_title' ) ? akd_core_seo_title() : '';
	if ( '' !== $seo_title ) {
		$title = $seo_title; // SEO box of the page (akd-core/includes/seo-fields.php).
	} elseif ( is_front_page() ) {
		$title = get_bloginfo( 'name' );
	} elseif ( $post instanceof WP_Post ) {
		$title = get_the_title( $post );
	} else {
		$title = wp_get_document_title();
	}

	$image = $post instanceof WP_Post ? akd_core_image_data( (int) get_post_thumbnail_id( $post ) ) : array();
	if ( ! $image ) {
		$image = akd_core_clinic_image();
	}

	$tags['og:locale']      = get_locale();
	$tags['og:type']        = is_singular( 'post' ) ? 'article' : 'website';
	$tags['og:site_name']   = get_bloginfo( 'name' );
	$tags['og:title']       = akd_core_plain_text( $title );
	$tags['og:description'] = $description;
	if ( $canonical ) {
		$tags['og:url'] = $canonical;
	}
	if ( $image ) {
		$tags['og:image']        = $image['url'];
		$tags['og:image:width']  = (string) $image['width'];
		$tags['og:image:height'] = (string) $image['height'];
		if ( '' !== $image['alt'] ) {
			$tags['og:image:alt'] = $image['alt'];
		}
	}
	if ( $post instanceof WP_Post && 'post' === $post->post_type ) {
		$tags['article:published_time'] = (string) get_post_time( 'c', false, $post );
		$tags['article:modified_time']  = (string) get_post_modified_time( 'c', false, $post );
	}

	foreach ( $tags as $property => $content ) {
		printf( '<meta property="%s" content="%s" />' . "\n", esc_attr( $property ), esc_attr( $content ) );
	}
	printf( '<meta name="twitter:card" content="%s" />' . "\n", esc_attr( $image ? 'summary_large_image' : 'summary' ) );
}
add_action( 'wp_head', 'akd_core_print_meta_tags', 3 );

/**
 * Robots: search results, 404 pages and form result pages (`?akd_status=…`) are not indexed
 * (links are still followed).
 *
 * @param array $robots Robots directives.
 * @return array
 */
function akd_core_robots( $robots ) {
	if ( is_search() || is_404() || akd_core_is_form_result() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}

	return $robots;
}
add_filter( 'wp_robots', 'akd_core_robots' );

/**
 * JSON-LD `Dentist` (a LocalBusiness subtype) from the one clinic data source.
 *
 * @return array<string, mixed>
 */
function akd_core_dentist_schema() {
	$info  = akd_core_business_info();
	$image = akd_core_clinic_image();
	$hours = array();

	foreach ( $info['hours'] as $row ) {
		if ( empty( $row['opens'] ) || empty( $row['closes'] ) ) {
			continue; // Closed days are simply not listed.
		}
		$hours[] = array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => array_values( (array) $row['days'] ),
			'opens'     => (string) $row['opens'],
			'closes'    => (string) $row['closes'],
		);
	}

	$data = array(
		'@context'                  => 'https://schema.org',
		'@type'                     => 'Dentist',
		'@id'                       => home_url( '/#dentist' ),
		'name'                      => $info['name'],
		'description'               => get_bloginfo( 'description' ),
		'url'                       => home_url( '/' ),
		'telephone'                 => $info['phone_e164'],
		'priceRange'                => $info['price_range'],
		'currenciesAccepted'        => 'USD',
		'address'                   => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => $info['street'],
			'addressLocality' => $info['city'],
			'addressRegion'   => $info['region'],
			'postalCode'      => $info['postal_code'],
			'addressCountry'  => $info['country'],
		),
		'openingHoursSpecification' => $hours,
	);

	if ( ! empty( $info['latitude'] ) && ! empty( $info['longitude'] ) ) {
		$data['geo'] = array(
			'@type'     => 'GeoCoordinates',
			'latitude'  => (float) $info['latitude'],
			'longitude' => (float) $info['longitude'],
		);
	}
	if ( $image ) {
		$data['image'] = $image['url'];
	}

	return $data;
}

/**
 * JSON-LD `BreadcrumbList` for a service (Home › Services › title) or an article (Home › News › title).
 *
 * @param WP_Post $post Service or post.
 * @return array<string, mixed>|array{} Empty when there is no trail.
 */
function akd_core_breadcrumb_schema( $post ) {
	$trail = array(
		array( __( 'Home', 'akd' ), home_url( '/' ) ),
	);

	$parent = 'akd_service' === $post->post_type
		? get_page_by_path( 'services' )
		: get_post( (int) get_option( 'page_for_posts' ) );
	if ( $parent instanceof WP_Post && 'publish' === $parent->post_status ) {
		$trail[] = array( get_the_title( $parent ), get_permalink( $parent ) );
	}
	$trail[] = array( get_the_title( $post ), get_permalink( $post ) );

	$items = array();
	foreach ( $trail as $index => $crumb ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $index + 1,
			'name'     => akd_core_plain_text( $crumb[0] ),
			'item'     => (string) $crumb[1],
		);
	}

	return array(
		'@context'        => 'https://schema.org',
		'@type'           => 'BreadcrumbList',
		'itemListElement' => $items,
	);
}

/**
 * JSON-LD `FAQPage` from the questions shown on a service page (akd_core_service_faq()).
 *
 * @param WP_Post $post Service.
 * @return array<string, mixed>|array{} Empty without questions.
 */
function akd_core_faq_schema( $post ) {
	$faq = akd_core_service_faq( $post->ID );
	if ( ! $faq ) {
		return array();
	}

	$questions = array();
	foreach ( $faq as $item ) {
		$questions[] = array(
			'@type'          => 'Question',
			'name'           => akd_core_plain_text( $item['question'] ),
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => akd_core_plain_text( $item['answer'] ),
			),
		);
	}

	return array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => $questions,
	);
}

/**
 * Print JSON-LD: Dentist on Home and Contact; BreadcrumbList + FAQPage on services; BreadcrumbList
 * on articles.
 *
 * @return void
 */
function akd_core_print_json_ld() {
	$graphs = array();

	if ( is_front_page() || is_page( 'contact' ) ) {
		$graphs[] = akd_core_dentist_schema();
	}

	$post = is_singular( array( 'akd_service', 'post' ) ) ? get_queried_object() : null;
	if ( $post instanceof WP_Post && ! post_password_required( $post ) ) {
		$graphs[] = akd_core_breadcrumb_schema( $post );
		if ( 'akd_service' === $post->post_type ) {
			$graphs[] = akd_core_faq_schema( $post );
		}
	}

	foreach ( array_filter( $graphs ) as $graph ) {
		// JSON_HEX_TAG turns < and > into \u003C / \u003E, so the data cannot close the script element.
		echo '<script type="application/ld+json">'
			. wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded with JSON_HEX_TAG.
			. "</script>\n";
	}
}
add_action( 'wp_head', 'akd_core_print_json_ld', 20 );

/**
 * No users sitemap: author archives only exist for the fictional authors, and listing accounts adds
 * nothing for a clinic site.
 *
 * @param WP_Sitemaps_Provider $provider Provider instance.
 * @param string               $name     Provider name.
 * @return WP_Sitemaps_Provider|false
 */
function akd_core_sitemap_providers( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}
add_filter( 'wp_sitemaps_add_provider', 'akd_core_sitemap_providers', 10, 2 );

/**
 * Only content post types in the sitemap: never inquiries, attachments or Elementor templates.
 *
 * @param array $post_types Post type objects keyed by name.
 * @return array
 */
function akd_core_sitemap_post_types( $post_types ) {
	foreach ( array( 'akd_inquiry', 'attachment', 'elementor_library', 'e-landing-page', 'e-floating-buttons' ) as $name ) {
		unset( $post_types[ $name ] );
	}
	return $post_types;
}
add_filter( 'wp_sitemaps_post_types', 'akd_core_sitemap_post_types' );

/**
 * Services without a page of their own (catalog only) are not listed in the sitemap.
 *
 * @param array  $args      WP_Query arguments.
 * @param string $post_type Post type.
 * @return array
 */
function akd_core_sitemap_skip_catalog_only( $args, $post_type ) {
	if ( 'akd_service' === $post_type && function_exists( 'akd_core_catalog_only_ids' ) ) {
		$ids = akd_core_catalog_only_ids();
		if ( $ids ) {
			$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), $ids );
		}
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'akd_core_sitemap_skip_catalog_only', 10, 2 );
