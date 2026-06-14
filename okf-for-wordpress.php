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
	$home = home_url( '/' );

	echo '<div class="wrap"><h1>OKF for WordPress</h1>';
	echo '<p>Generate an Open Knowledge Format bundle from your published posts and pages, then serve it to AI agents at <code>/okf/</code>.</p>';

	// Regenerate on demand, otherwise show the stored bundle.
	if ( isset( $_POST['okfwp_generate'] ) && check_admin_referer( 'okfwp_generate' ) ) {
		$store = okfwp_store_bundle();
	} else {
		$store = get_option( 'okfwp_bundle' );
	}

	echo '<form method="post" style="margin:1.2em 0">';
	wp_nonce_field( 'okfwp_generate' );
	echo '<button class="button button-primary" name="okfwp_generate" value="1">Generate bundle now</button>';
	echo '</form>';

	// Where it is served.
	$index_url = esc_url( $home . 'okf/' );
	$fallback  = esc_url( add_query_arg( 'okf', 'index.md', $home ) );
	echo '<h2>Serving</h2>';
	echo '<p>Your bundle is served live here: <a href="' . $index_url . '" target="_blank" rel="noopener"><code>' . $index_url . '</code></a></p>';
	echo '<p>On sites without pretty permalinks, use this address instead: <a href="' . $fallback . '" target="_blank" rel="noopener"><code>' . $fallback . '</code></a></p>';

	if ( is_array( $store ) && ! empty( $store['files'] ) ) {
		$s = $store['stats'];
		echo '<h2>Result</h2>';
		echo '<p>Last generated <strong>' . esc_html( $store['generated'] ) . ' UTC</strong>: <strong>' . (int) $s['concepts'] . '</strong> concepts from ' . (int) $s['posts'] . ' published posts and pages, with <strong>' . (int) $s['edges'] . '</strong> internal links mapped into the graph.</p>';
		echo '<p>It regenerates automatically whenever you publish, update, trash, or delete a post or page.</p>';

		$pre = 'style="background:#fff;border:1px solid #ccd0d4;padding:12px;overflow:auto;max-height:320px;white-space:pre-wrap"';
		if ( isset( $store['files']['index.md'] ) ) {
			echo '<h3><code>index.md</code></h3><pre ' . $pre . '>' . esc_html( $store['files']['index.md'] ) . '</pre>';
		}
		foreach ( $store['files'] as $path => $content ) {
			if ( 'index.md' !== $path && 'log.md' !== $path ) {
				echo '<h3>First concept: <code>' . esc_html( $path ) . '</code></h3><pre ' . $pre . '>' . esc_html( $content ) . '</pre>';
				break;
			}
		}
	} else {
		echo '<p>No bundle generated yet. Click the button above.</p>';
	}

	echo '</div>';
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
