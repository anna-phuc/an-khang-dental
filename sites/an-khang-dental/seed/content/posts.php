<?php
/**
 * T13 – News: the posts page (/news/) and three articles from seed/content/posts/*.md, signed by
 * the fictional authors, with category "Dental tips", featured image, excerpt and meta description.
 * Body markdown (paragraphs, "## " headings, "- " lists) is converted to core blocks so the posts
 * stay editable in the block editor. Each article ends with the "Booking call-to-action" block
 * (akd-core; text from Settings until retyped in the editor).
 * Idempotent: matched by `akd_seed_key`, updated in place. The body is rewritten only while it is
 * still the text the seed wrote (md5 kept in `akd_seed_hash`), so edits made in wp-admin are kept.
 *
 * Run: bash scripts/wp.sh an-khang-dental eval-file sites/an-khang-dental/seed/content/posts.php
 *
 * @package Akd_Seed
 */

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/elementor/components.php';
require_once __DIR__ . '/price-token-lib.php';

/**
 * Split a markdown file into front matter and body.
 *
 * @param string $file Path.
 * @return array{meta: array<string,string>, body: string}
 */
function akd_seed_read_markdown( $file ) {
	$raw  = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local seed file.
	$meta = array();
	$body = $raw;
	if ( preg_match( '/^---\n(.*?)\n---\n(.*)$/s', str_replace( "\r\n", "\n", $raw ), $m ) ) {
		foreach ( explode( "\n", $m[1] ) as $line ) {
			$pos = strpos( $line, ':' );
			if ( false !== $pos ) {
				$meta[ trim( substr( $line, 0, $pos ) ) ] = trim( trim( substr( $line, $pos + 1 ) ), '"' );
			}
		}
		$body = $m[2];
	}
	return array(
		'meta' => $meta,
		'body' => trim( $body ),
	);
}

/**
 * Inline markdown: escape, then **bold**, then [akd_price …] → price token (BE-AKD-R3-02: the block editor
 * shows the price, not a shortcode; the front prints the current price).
 *
 * @param string $text Text.
 * @return string
 */
function akd_seed_md_inline( $text ) {
	return akd_seed_price_shortcodes_to_tokens( (string) preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', esc_html( $text ) ) );
}

/**
 * Minimal markdown → core block markup.
 *
 * @param string $md Markdown body.
 * @return string
 */
function akd_seed_markdown_to_blocks( $md ) {
	$out = array();
	foreach ( preg_split( '/\n\s*\n/', $md ) as $block ) {
		$block = trim( $block );
		if ( '' === $block ) {
			continue;
		}
		if ( 0 === strpos( $block, '## ' ) ) {
			$out[] = "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . akd_seed_md_inline( substr( $block, 3 ) ) . "</h2>\n<!-- /wp:heading -->";
			continue;
		}
		if ( 0 === strpos( $block, '- ' ) ) {
			$items = '';
			foreach ( explode( "\n", $block ) as $line ) {
				$items .= "<!-- wp:list-item -->\n<li>" . akd_seed_md_inline( ltrim( substr( trim( $line ), 2 ) ) ) . "</li>\n<!-- /wp:list-item -->\n";
			}
			$out[] = "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . $items . "</ul>\n<!-- /wp:list -->";
			continue;
		}
		$out[] = "<!-- wp:paragraph -->\n<p>" . akd_seed_md_inline( preg_replace( '/\s*\n\s*/', ' ', $block ) ) . "</p>\n<!-- /wp:paragraph -->";
	}
	return implode( "\n\n", $out );
}

$akd_admin_owner = get_user_by( 'login', 'linh.nguyen' );

// Posts page (/news/): rendered by akd-child/home.php (card grid + newsletter), no Elementor data.
// Its content (block editor) is the page heading: an H1 with the anchor akd-news-title and a lead
// paragraph. Written only while the page content is empty, so edits made in wp-admin are kept.
$akd_news_intro = "<!-- wp:heading {\"level\":1} -->\n<h1 class=\"wp-block-heading\" id=\"akd-news-title\">Dental tips &amp; news</h1>\n<!-- /wp:heading -->\n\n"
	. "<!-- wp:paragraph {\"className\":\"akd-lead\"} -->\n<p class=\"akd-lead\">Plain-language advice from our dentists on keeping your smile healthy.</p>\n<!-- /wp:paragraph -->";
$akd_news_id    = akd_seed_find( 'page/news', 'page' );
$akd_news       = array(
	'post_type'      => 'page',
	'post_title'     => 'News',
	'post_name'      => 'news',
	'post_status'    => 'publish',
	'post_content'   => $akd_news_intro,
	'post_author'    => $akd_admin_owner ? $akd_admin_owner->ID : 0,
	'comment_status' => 'closed',
	'ping_status'    => 'closed',
);
if ( $akd_news_id ) {
	$akd_news['ID'] = $akd_news_id;
	if ( '' !== trim( (string) get_post_field( 'post_content', $akd_news_id ) ) ) {
		unset( $akd_news['post_content'] );
	}
	wp_update_post( wp_slash( $akd_news ) );
} else {
	$akd_news_id = (int) wp_insert_post( wp_slash( $akd_news ) );
	update_post_meta( $akd_news_id, 'akd_seed_key', 'page/news' );
	WP_CLI::log( sprintf( '• page created "News" (#%d)', $akd_news_id ) );
}
update_post_meta( $akd_news_id, 'akd_meta_description', 'Plain-language dental tips from the An Khang Dental team: cleanings, braces and aligners, implants and everyday care.' );
if ( (int) get_option( 'page_for_posts' ) !== $akd_news_id ) {
	update_option( 'page_for_posts', $akd_news_id );
}

// Category.
$akd_cat = term_exists( 'dental-tips', 'category' );
if ( ! $akd_cat ) {
	$akd_cat = wp_insert_term( 'Dental tips', 'category', array( 'slug' => 'dental-tips' ) );
}
$akd_cat_id = is_array( $akd_cat ) ? (int) $akd_cat['term_id'] : (int) $akd_cat;

$akd_files = glob( __DIR__ . '/posts/*.md' );
sort( $akd_files );
$akd_count = 0;
foreach ( $akd_files as $akd_file ) {
	$akd_md   = akd_seed_read_markdown( $akd_file );
	$akd_meta = $akd_md['meta'];
	$akd_key  = 'post/' . basename( $akd_file, '.md' );
	$akd_user = get_user_by( 'login', isset( $akd_meta['author'] ) ? $akd_meta['author'] : '' );
	if ( ! $akd_user ) {
		WP_CLI::error( sprintf( 'Author missing for %s – run seed/content/users.php first.', basename( $akd_file ) ) );
	}

	$akd_postarr = array(
		'post_type'      => 'post',
		'post_title'     => $akd_meta['title'],
		'post_name'      => $akd_meta['slug'],
		'post_status'    => 'publish',
		'post_author'    => $akd_user->ID,
		'post_date'      => $akd_meta['date'],
		'post_excerpt'   => $akd_meta['excerpt'],
		'post_content'   => akd_seed_markdown_to_blocks( $akd_md['body'] ) . "\n\n<!-- wp:akd/post-cta /-->",
		'post_category'  => array( $akd_cat_id ),
		'comment_status' => 'closed',
		'ping_status'    => 'closed',
	);

	$akd_id = akd_seed_find( $akd_key, 'post' );
	if ( $akd_id ) {
		$akd_postarr['ID'] = $akd_id;
		// Body written by the seed earlier: hash saved at that time, or (first run with hashes) the
		// same markdown without the call-to-action block. Anything else is a hand edit: keep it.
		$akd_current = (string) get_post_field( 'post_content', $akd_id );
		$akd_hash    = (string) get_post_meta( $akd_id, 'akd_seed_hash', true );
		$akd_seeded  = '' !== $akd_hash
			? hash_equals( $akd_hash, md5( $akd_current ) )
			: akd_seed_markdown_to_blocks( $akd_md['body'] ) === $akd_current;
		if ( ! $akd_seeded && $akd_current !== $akd_postarr['post_content'] ) {
			unset( $akd_postarr['post_content'] );
			WP_CLI::log( sprintf( '  body of #%d edited in wp-admin: kept', $akd_id ) );
		}
		wp_update_post( wp_slash( $akd_postarr ) );
		$akd_action = 'updated';
	} else {
		$akd_id     = (int) wp_insert_post( wp_slash( $akd_postarr ) );
		$akd_action = 'created';
		update_post_meta( $akd_id, 'akd_seed_key', $akd_key );
	}
	if ( isset( $akd_postarr['post_content'] ) ) {
		update_post_meta( $akd_id, 'akd_seed_hash', md5( (string) get_post_field( 'post_content', $akd_id ) ) );
	}
	if ( ! $akd_id ) {
		WP_CLI::error( 'Post could not be saved: ' . $akd_meta['title'] );
	}

	update_post_meta( $akd_id, 'akd_meta_description', $akd_meta['description'] );
	$akd_thumb = akd_c_image( $akd_meta['image'] );
	if ( $akd_thumb && (int) get_post_thumbnail_id( $akd_id ) !== $akd_thumb ) {
		set_post_thumbnail( $akd_id, $akd_thumb );
	}

	WP_CLI::log( sprintf( '• post %s "%s" (#%d, %d words)', $akd_action, $akd_meta['title'], $akd_id, str_word_count( $akd_md['body'] ) ) );
	++$akd_count;
}

// Uncategorized stays the default category but is empty; keep it (nothing is deleted).
WP_CLI::success( sprintf( '%d posts ready; posts page = News (#%d).', $akd_count, $akd_news_id ) );
