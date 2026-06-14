<?php
/**
 * Plugin Name:       OKF for WordPress
 * Plugin URI:        https://suganthan.com/okf-generator/
 * Description:       Generate and auto-serve an Open Knowledge Format (OKF) bundle of your content for AI agents at /okf/.
 * Version:           0.3.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Suganthan Mohanadasan
 * Author URI:        https://suganthan.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       okf-for-wordpress
 */

// Block direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OKFWP_VERSION', '0.3.0' );

/* -------------------------------------------------------------------------
 * Admin menu + page
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', function () {
	add_menu_page(
		'OKF for WordPress',
		'OKF',
		'manage_options',
		'okf-for-wordpress',
		'okfwp_render_admin_page',
		'dashicons-share-alt',
		80
	);
} );

function okfwp_render_admin_page() {
	$home    = home_url( '/' );
	$version = esc_html( OKFWP_VERSION );

	// Regenerate on demand, otherwise show the stored bundle.
	if ( isset( $_POST['okfwp_generate'] ) && check_admin_referer( 'okfwp_generate' ) ) {
		$store = okfwp_store_bundle();
	} else {
		$store = get_option( 'okfwp_bundle' );
	}

	$index_url = esc_url( $home . 'okf/' );
	$fallback  = esc_url( add_query_arg( 'okf', 'index.md', $home ) );

	echo '<div class="wrap okfwp">';
	echo okfwp_admin_styles();
	echo okfwp_admin_header( $version );

	echo '<div class="okfwp-cols"><div class="okfwp-main">';

	// Generate + status card.
	echo '<div class="okfwp-card">';
	echo '<form method="post">';
	wp_nonce_field( 'okfwp_generate' );
	echo '<button class="button button-primary button-hero" name="okfwp_generate" value="1">Generate bundle now</button>';
	echo '</form>';

	if ( is_array( $store ) && ! empty( $store['files'] ) ) {
		$s = $store['stats'];
		echo '<div class="okfwp-stats">';
		echo '<div class="okfwp-stat"><div class="n okfwp-mono">' . (int) $s['concepts'] . '</div><div class="l">Concepts</div></div>';
		echo '<div class="okfwp-stat"><div class="n okfwp-mono">' . (int) $s['posts'] . '</div><div class="l">Posts and pages</div></div>';
		echo '<div class="okfwp-stat"><div class="n okfwp-mono">' . (int) $s['edges'] . '</div><div class="l">Internal links</div></div>';
		echo '</div>';
		echo '<p class="okfwp-note">Last generated <strong>' . esc_html( $store['generated'] ) . ' UTC</strong>. The bundle regenerates automatically whenever you publish, update, trash, or delete a post or page.</p>';
	} else {
		echo '<p class="okfwp-note">No bundle generated yet. Click the button above to build your first one.</p>';
	}
	echo '</div>';

	// Serving card.
	echo '<div class="okfwp-card"><h2>Serving</h2>';
	echo '<p class="okfwp-note">Your bundle is served live here:</p>';
	echo '<a class="okfwp-url okfwp-mono" href="' . $index_url . '" target="_blank" rel="noopener">' . $index_url . '</a>';
	echo '<p class="okfwp-note">On sites without pretty permalinks, use this address instead:</p>';
	echo '<a class="okfwp-url okfwp-mono" href="' . $fallback . '" target="_blank" rel="noopener">' . $fallback . '</a>';
	echo '</div>';

	// Preview card.
	if ( is_array( $store ) && ! empty( $store['files'] ) ) {
		echo '<div class="okfwp-card"><h2>Preview</h2>';
		if ( isset( $store['files']['index.md'] ) ) {
			echo '<div><span class="okfwp-file okfwp-mono">index.md</span></div>';
			echo '<pre class="okfwp-pre okfwp-mono">' . esc_html( $store['files']['index.md'] ) . '</pre>';
		}
		$concept_files = 0;
		$first_shown   = false;
		foreach ( $store['files'] as $path => $content ) {
			if ( 'index.md' === $path || 'log.md' === $path ) {
				continue;
			}
			$concept_files++;
			if ( ! $first_shown ) {
				echo '<div><span class="okfwp-file okfwp-mono">' . esc_html( $path ) . '</span></div>';
				echo '<pre class="okfwp-pre okfwp-mono">' . esc_html( $content ) . '</pre>';
				$first_shown = true;
			}
		}
		$remaining = $concept_files - ( $first_shown ? 1 : 0 );
		if ( $remaining > 0 ) {
			echo '<p class="okfwp-note">Plus ' . (int) $remaining . ' more concept ' . ( 1 === $remaining ? 'file' : 'files' ) . ', all served under <code>/okf/</code>.</p>';
		}
		echo '</div>';
	}

	echo '</div>'; // .okfwp-main

	// Sidebar.
	echo '<div class="okfwp-side">';

	echo '<div class="okfwp-card okfwp-dev">';
	echo '<p class="okfwp-eyebrow">Developer</p>';
	echo '<p class="name">Suganthan Mohanadasan</p>';
	echo '<p class="bio">AI SEO consultant and founder of Snippet Digital and Keyword Insights. This plugin grew out of the OKF generator on my site.</p>';
	echo '<a class="button" href="https://suganthan.com/" target="_blank" rel="noopener">Visit suganthan.com</a>';
	echo '</div>';

	echo '<div class="okfwp-card">';
	echo '<p class="okfwp-eyebrow">Learn more</p>';
	echo '<ul class="okfwp-links">';
	echo '<li><a href="https://suganthan.com/okf-generator/" target="_blank" rel="noopener">OKF generator</a><small>The web version, run it on any URL</small></li>';
	echo '<li><a href="https://suganthan.com/blog/open-knowledge-format/" target="_blank" rel="noopener">What is the Open Knowledge Format?</a><small>The full explainer</small></li>';
	echo '<li><a href="https://suganthan.com/blog/how-to-make-website-agent-ready/" target="_blank" rel="noopener">Make your site ready for AI agents</a><small>The wider playbook</small></li>';
	echo '</ul>';
	echo '</div>';

	echo '</div>'; // .okfwp-side
	echo '</div>'; // .okfwp-cols

	echo '<p class="okfwp-foot okfwp-mono">OKF for WordPress v' . $version . ' &middot; Built by Suganthan Mohanadasan &middot; GPL v2 or later</p>';

	echo '</div>'; // .wrap
}

/** The branded page header (mark, kicker, title, version). */
function okfwp_admin_header( $version ) {
	$mark = '<svg class="okfwp-mark" viewBox="0 0 52 52" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
		. '<rect width="52" height="52" rx="12" fill="#eef3fa"/>'
		. '<path d="M16 18 L26 26 M37 15 L26 26 M26 26 L19 37 M26 26 L35 36" stroke="#2c5e9c" stroke-width="2.2" stroke-linecap="round"/>'
		. '<circle cx="16" cy="18" r="4.2" fill="#2c5e9c"/>'
		. '<circle cx="37" cy="15" r="4.2" fill="#5291d7"/>'
		. '<circle cx="26" cy="26" r="5.4" fill="#2c5e9c"/>'
		. '<circle cx="19" cy="37" r="3.6" fill="#5291d7"/>'
		. '<circle cx="35" cy="36" r="3.6" fill="#2c5e9c"/>'
		. '</svg>';

	return '<div class="okfwp-header">' . $mark
		. '<div><p class="okfwp-kicker okfwp-mono">$ okf serve</p>'
		. '<h1 class="okfwp-title">OKF for WordPress</h1>'
		. '<p class="okfwp-tag">Open Knowledge Format bundles for AI agents, generated from your published content and served live at <code>/okf/</code>.</p></div>'
		. '<span class="okfwp-ver okfwp-mono">v' . esc_html( $version ) . '</span></div>';
}

/** Scoped admin styling, in the site accent. */
function okfwp_admin_styles() {
	return <<<'CSS'
<style>
.okfwp{max-width:1140px}
.okfwp *{box-sizing:border-box}
.okfwp-mono{font-family:ui-monospace,"JetBrains Mono","SF Mono",Menlo,Consolas,monospace}
.okfwp-header{display:flex;align-items:flex-start;gap:16px;background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:20px 22px;margin:18px 0 22px;position:relative;overflow:hidden}
.okfwp-header::before{content:"";position:absolute;left:0;top:0;bottom:0;width:5px;background:#2c5e9c}
.okfwp-mark{width:52px;height:52px;flex:none}
.okfwp-kicker{font-size:12px;color:#2c5e9c;letter-spacing:.04em;margin:0 0 3px}
.okfwp h1.okfwp-title{font-size:23px;font-weight:700;margin:0;padding:0;line-height:1.1}
.okfwp-tag{color:#646970;margin:6px 0 0;font-size:13px;max-width:64ch}
.okfwp-ver{margin-left:auto;background:#eef3fa;color:#2c5e9c;border:1px solid #cfe0f3;border-radius:999px;padding:3px 11px;font-size:12px;font-weight:700}
.okfwp-cols{display:flex;gap:22px;align-items:flex-start;flex-wrap:wrap}
.okfwp-main{flex:1 1 560px;min-width:0}
.okfwp-side{flex:0 0 290px}
.okfwp-card{background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:20px 22px;margin:0 0 18px}
.okfwp-card>h2:first-child{margin-top:0}
.okfwp-eyebrow{font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:#8c8f94;margin:0 0 12px;font-weight:700}
.okfwp-stats{display:flex;gap:10px;flex-wrap:wrap;margin:16px 0 4px}
.okfwp-stat{flex:1 1 0;min-width:96px;background:#f6f7f7;border:1px solid #e0e0e2;border-radius:9px;padding:13px 15px}
.okfwp-stat .n{font-size:25px;font-weight:700;color:#2c5e9c;line-height:1}
.okfwp-stat .l{font-size:11px;letter-spacing:.05em;text-transform:uppercase;color:#646970;margin-top:7px}
.okfwp-url{display:block;background:#f6f7f7;border:1px solid #e0e0e2;border-radius:7px;padding:9px 11px;margin:7px 0;word-break:break-all}
.okfwp-file{display:inline-block;background:#2c5e9c;color:#fff;border-radius:7px 7px 0 0;padding:5px 12px;font-size:12px;font-weight:600}
.okfwp-pre{background:#1e2127;color:#e6e6e6;border-radius:0 9px 9px 9px;padding:15px;overflow:auto;max-height:340px;white-space:pre-wrap;margin:0 0 18px;font-size:12.5px;line-height:1.55}
.okfwp-note{color:#646970;font-size:13px}
.okfwp-links{list-style:none;margin:0;padding:0}
.okfwp-links li{margin:0 0 13px}
.okfwp-links li:last-child{margin-bottom:0}
.okfwp-links a{text-decoration:none;font-weight:600}
.okfwp-links small{display:block;font-size:12px;color:#646970;font-weight:400;margin-top:1px}
.okfwp-dev .name{font-size:15px;font-weight:700;margin:0 0 5px}
.okfwp-dev .bio{color:#50575e;font-size:13px;margin:0 0 14px;line-height:1.5}
.okfwp-foot{color:#8c8f94;font-size:12px;margin:6px 2px 0}
</style>
CSS;
}

/* -------------------------------------------------------------------------
 * The generator (port of the JS engine, reading from WordPress)
 * ---------------------------------------------------------------------- */

/**
 * Build the whole OKF bundle from published posts + pages.
 * Returns [ 'files' => [ ['path','content'], ... ], 'graph' => [...], 'stats' => [...] ].
 */
function okfwp_build_bundle() {
	$query = new WP_Query( array(
		'post_type'      => array( 'post', 'page' ),
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'no_found_rows'  => true,
	) );
	$posts = $query->posts;

	// First pass: assign a stable concept id (filename) per post and map permalink -> id.
	$used          = array( 'index' => true, 'log' => true ); // reserve OKF root filenames
	$id_by_link    = array();
	$concepts      = array();
	foreach ( $posts as $p ) {
		$id                          = okfwp_safe_id( $p->post_name ? $p->post_name : ( 'post-' . $p->ID ), $used );
		$used[ $id ]                 = true;
		$permalink                   = get_permalink( $p ); // WP formats this per the site's permalink structure
		$id_by_link[ okfwp_norm_url( $permalink ) ] = $id;
		$concepts[]                  = array( 'post' => $p, 'id' => $id, 'permalink' => $permalink );
	}

	$files   = array();
	$nodes   = array();
	$edges   = array();
	$entries = array(); // for index.md + log.md

	foreach ( $concepts as $c ) {
		$p     = $c['post'];
		$title = get_the_title( $p );
		$type  = ( 'page' === $p->post_type ) ? 'Page' : 'Article';
		$desc  = okfwp_description( $p );
		$tags  = okfwp_tags( $p );
		$ts    = get_post_modified_time( 'c', true, $p ); // ISO 8601, UTC

		$body = okfwp_html_to_markdown( apply_filters( 'the_content', $p->post_content ) );
		$body = okfwp_link_graph( $body, $c['id'], $id_by_link, $edges );

		$fm      = okfwp_frontmatter( $type, $title, $desc, $c['permalink'], $tags, $ts );
		$heading = preg_match( '/^\s*#{1,6}\s/', $body ) ? '' : ( '# ' . $title . "\n\n" );

		$files[] = array( 'path' => $c['id'] . '.md', 'content' => $fm . "\n\n" . $heading . $body . "\n" );
		$nodes[] = array( 'id' => $c['id'], 'title' => $title, 'type' => $type );
		$entries[] = array( 'id' => $c['id'], 'title' => $title, 'desc' => $desc, 'date' => substr( (string) $ts, 0, 10 ) );
	}

	$files[] = array( 'path' => 'index.md', 'content' => okfwp_index_md( $entries ) );
	$log     = okfwp_log_md( $entries );
	if ( $log ) {
		$files[] = array( 'path' => 'log.md', 'content' => $log );
	}

	return array(
		'files' => $files,
		'graph' => array( 'nodes' => $nodes, 'edges' => $edges ),
		'stats' => array( 'posts' => count( $posts ), 'concepts' => count( $nodes ), 'edges' => count( $edges ) ),
	);
}

/** A page/post description: Rank Math, then Yoast, then the excerpt. */
function okfwp_description( $p ) {
	$d = get_post_meta( $p->ID, 'rank_math_description', true );
	if ( ! $d ) {
		$d = get_post_meta( $p->ID, '_yoast_wpseo_metadesc', true );
	}
	if ( ! $d ) {
		$d = get_the_excerpt( $p );
	}
	return trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $d ) ) );
}

/** Tags + categories, deduped, capped at 12. */
function okfwp_tags( $p ) {
	$tags = array();
	$t    = get_the_tags( $p->ID );
	if ( is_array( $t ) ) {
		foreach ( $t as $term ) {
			$tags[] = $term->name;
		}
	}
	$cats = get_the_category( $p->ID );
	if ( is_array( $cats ) ) {
		foreach ( $cats as $cat ) {
			if ( 'Uncategorized' !== $cat->name ) {
				$tags[] = $cat->name;
			}
		}
	}
	$tags = array_values( array_unique( array_filter( array_map( 'trim', $tags ) ) ) );
	return array_slice( $tags, 0, 12 );
}

/** Build a unique, filesystem-safe concept id. */
function okfwp_safe_id( $raw, $used ) {
	$id = sanitize_title( $raw );
	if ( ! $id ) {
		$id = 'page';
	}
	$base = $id;
	$n    = 2;
	while ( isset( $used[ $id ] ) ) {
		$id = $base . '-' . $n;
		$n++;
	}
	return $id;
}

/** Normalise a URL for matching (drop fragment + trailing slash). */
function okfwp_norm_url( $u ) {
	$u = preg_replace( '/#.*$/', '', (string) $u );
	return rtrim( $u, '/' );
}

/** YAML-quote a string. */
function okfwp_yaml( $s ) {
	return '"' . str_replace( array( '\\', '"' ), array( '\\\\', '\\"' ), (string) $s ) . '"';
}

/** Assemble a concept's YAML frontmatter block. */
function okfwp_frontmatter( $type, $title, $desc, $url, $tags, $ts ) {
	$lines   = array( '---', 'type: ' . okfwp_yaml( $type ), 'title: ' . okfwp_yaml( $title ) );
	if ( $desc ) {
		$lines[] = 'description: ' . okfwp_yaml( $desc );
	}
	$lines[] = 'resource: ' . okfwp_yaml( $url );
	if ( ! empty( $tags ) ) {
		$lines[] = 'tags: [' . implode( ', ', array_map( 'okfwp_yaml', $tags ) ) . ']';
	}
	if ( $ts ) {
		$lines[] = 'timestamp: ' . $ts;
	}
	$lines[] = '---';
	return implode( "\n", $lines );
}

/** Rewrite internal links to /<id>.md and collect graph edges (by reference). */
function okfwp_link_graph( $body, $source_id, $id_by_link, &$edges ) {
	return preg_replace_callback(
		'/\]\((https?:\/\/[^)\s]+)\)/',
		function ( $m ) use ( $source_id, $id_by_link, &$edges ) {
			$tid = isset( $id_by_link[ okfwp_norm_url( $m[1] ) ] ) ? $id_by_link[ okfwp_norm_url( $m[1] ) ] : null;
			if ( $tid && $tid !== $source_id ) {
				$edges[] = array( 'source' => $source_id, 'target' => $tid );
				return '](' . $tid . '.md)';
			}
			return $m[0];
		},
		$body
	);
}

/** Convert rendered HTML to clean markdown (DOM walk, no dependencies). */
function okfwp_html_to_markdown( $html ) {
	$html = trim( (string) $html );
	if ( '' === $html ) {
		return '';
	}
	$dom = new DOMDocument();
	libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="utf-8"?><div id="okfwp-root">' . $html . '</div>' );
	libxml_clear_errors();
	$root = $dom->getElementById( 'okfwp-root' );
	$md   = $root ? okfwp_walk( $root ) : '';

	// Tidy whitespace.
	$md = preg_replace( "/[ \t]+/", ' ', $md );
	$md = preg_replace( "/ *\n */", "\n", $md );
	$md = preg_replace( "/\n{3,}/", "\n\n", $md );
	return trim( $md );
}

/** Recursive DOM-to-markdown walker. */
function okfwp_walk( $node ) {
	$out = '';
	foreach ( $node->childNodes as $child ) {
		if ( XML_TEXT_NODE === $child->nodeType ) {
			$out .= $child->nodeValue;
			continue;
		}
		if ( XML_ELEMENT_NODE !== $child->nodeType ) {
			continue;
		}
		$tag = strtolower( $child->nodeName );
		switch ( $tag ) {
			case 'script':
			case 'style':
			case 'noscript':
			case 'svg':
			case 'form':
			case 'nav':
				break; // skip entirely
			case 'h1':
			case 'h2':
			case 'h3':
			case 'h4':
			case 'h5':
			case 'h6':
				$out .= "\n\n" . str_repeat( '#', (int) substr( $tag, 1 ) ) . ' ' . trim( okfwp_walk( $child ) ) . "\n\n";
				break;
			case 'p':
				$out .= "\n\n" . okfwp_walk( $child ) . "\n\n";
				break;
			case 'br':
				$out .= "\n";
				break;
			case 'ul':
			case 'ol':
				$out .= "\n" . okfwp_walk( $child ) . "\n";
				break;
			case 'li':
				$out .= "\n- " . trim( okfwp_walk( $child ) );
				break;
			case 'blockquote':
				$out .= "\n\n> " . trim( okfwp_walk( $child ) ) . "\n\n";
				break;
			case 'pre':
				$out .= "\n\n```\n" . trim( $child->textContent ) . "\n```\n\n";
				break;
			case 'code':
				$out .= '`' . $child->textContent . '`';
				break;
			case 'a':
				$href = $child->getAttribute( 'href' );
				$text = okfwp_walk( $child );
				$out .= ( $href && '' !== trim( $text ) ) ? '[' . $text . '](' . $href . ')' : $text;
				break;
			case 'img':
				$src = $child->getAttribute( 'src' );
				if ( $src ) {
					$out .= "\n\n![" . str_replace( array( '[', ']' ), '', $child->getAttribute( 'alt' ) ) . '](' . $src . ")\n\n";
				}
				break;
			case 'strong':
			case 'b':
				$out .= '**' . okfwp_walk( $child ) . '**';
				break;
			case 'em':
			case 'i':
				$out .= '*' . okfwp_walk( $child ) . '*';
				break;
			default:
				$out .= okfwp_walk( $child ); // div, span, figure, etc.: just descend
		}
	}
	return $out;
}

/** The root index.md (lists every concept). */
function okfwp_index_md( $entries ) {
	$site  = wp_parse_url( home_url(), PHP_URL_HOST );
	$lines = array( '---', 'okf_version: "0.1"', '---', '', '# Knowledge Bundle for ' . $site, '', 'An OKF v0.1 bundle generated from ' . $site . ' by the OKF for WordPress plugin.', '', '# Concepts', '' );

	$sorted = $entries;
	usort( $sorted, function ( $a, $b ) {
		return strcmp( $a['id'], $b['id'] );
	} );
	foreach ( $sorted as $e ) {
		$lines[] = '* [' . $e['title'] . '](' . $e['id'] . '.md)' . ( $e['desc'] ? ' - ' . $e['desc'] : '' );
	}
	return implode( "\n", $lines ) . "\n";
}

/** log.md grouped by modified date, newest first. */
function okfwp_log_md( $entries ) {
	$by_date = array();
	foreach ( $entries as $e ) {
		if ( $e['date'] ) {
			$by_date[ $e['date'] ][] = $e;
		}
	}
	if ( empty( $by_date ) ) {
		return '';
	}
	krsort( $by_date );
	$lines = array( '# Update Log', '' );
	foreach ( $by_date as $date => $items ) {
		$lines[] = '## ' . $date;
		foreach ( $items as $e ) {
			$lines[] = '* **Update**: [' . $e['title'] . '](' . $e['id'] . '.md)';
		}
		$lines[] = '';
	}
	return implode( "\n", $lines );
}

/* -------------------------------------------------------------------------
 * Persist, serve at /okf/, and auto-regenerate
 * ---------------------------------------------------------------------- */

/** Build the bundle and store it as a single option, keyed by filename. */
function okfwp_store_bundle() {
	$bundle = okfwp_build_bundle();
	$files  = array();
	foreach ( $bundle['files'] as $f ) {
		$files[ $f['path'] ] = $f['content'];
	}
	$store = array(
		'files'     => $files,
		'stats'     => $bundle['stats'],
		'generated' => gmdate( 'Y-m-d H:i:s' ),
	);
	update_option( 'okfwp_bundle', $store, false ); // do not autoload; it can be large
	return $store;
}

/** Pretty URLs: /okf/ and /okf/<file>.md route to the okf query var. */
function okfwp_add_rewrite_rules() {
	add_rewrite_rule( '^okf/?$', 'index.php?okf=index.md', 'top' );
	add_rewrite_rule( '^okf/([A-Za-z0-9._-]+)$', 'index.php?okf=$matches[1]', 'top' );
}
add_action( 'init', 'okfwp_add_rewrite_rules' );

/** Make ?okf= a recognised query variable (works even without pretty permalinks). */
add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'okf';
	return $vars;
} );

/** Serve a bundle file when the okf query var is present. */
add_action( 'template_redirect', 'okfwp_maybe_serve' );
function okfwp_maybe_serve() {
	$file = get_query_var( 'okf' );
	if ( '' === $file || null === $file ) {
		return;
	}
	$file = basename( (string) $file ); // no path traversal; this is only ever a flat filename

	$store = get_option( 'okfwp_bundle' );
	if ( ! is_array( $store ) || empty( $store['files'] ) ) {
		$store = okfwp_store_bundle(); // lazy build on first request
	}

	if ( ! preg_match( '/^[A-Za-z0-9._-]+\.md$/', $file ) || ! isset( $store['files'][ $file ] ) ) {
		status_header( 404 );
		header( 'Content-Type: text/plain; charset=UTF-8' );
		echo 'Not found in OKF bundle: ' . esc_html( $file );
		exit;
	}

	status_header( 200 );
	header( 'Content-Type: text/markdown; charset=UTF-8' );
	header( 'X-Robots-Tag: all', true );
	header( 'Cache-Control: public, max-age=300' );
	echo $store['files'][ $file ]; // already plain markdown text
	exit;
}

/** Regenerate when a post or page changes. */
add_action( 'save_post', 'okfwp_on_save', 10, 2 );
function okfwp_on_save( $post_id, $post ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! ( $post instanceof WP_Post ) || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return;
	}
	okfwp_store_bundle();
}
add_action( 'trashed_post', 'okfwp_store_bundle' );
add_action( 'untrashed_post', 'okfwp_store_bundle' );
add_action( 'deleted_post', 'okfwp_store_bundle' );

/** On activation: register rules, flush them, seed an initial bundle. */
register_activation_hook( __FILE__, function () {
	okfwp_add_rewrite_rules();
	flush_rewrite_rules();
	okfwp_store_bundle();
} );

/** On deactivation: flush so the /okf/ rules are removed. */
register_deactivation_hook( __FILE__, function () {
	flush_rewrite_rules();
} );
