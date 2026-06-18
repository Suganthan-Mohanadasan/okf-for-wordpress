<?php
/**
 * BotsBrief legacy module: OKF bundle generator, llms.txt, markdown/frontmatter helpers.
 * Extracted verbatim from botsbrief.php (v1.3.0) during the v2 modular refactor.
 * No behaviour change. Functions keep their botsbrief_* names; all are global.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build the whole OKF bundle from published posts + pages.
 * Returns [ 'files' => [ ['path','content'], ... ], 'graph' => [...], 'stats' => [...] ].
 */
function botsbrief_build_bundle() {
	$settings = botsbrief_get_settings();
	$query    = new WP_Query( array(
		'post_type'      => botsbrief_valid_post_types( $settings['post_types'] ),
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'no_found_rows'  => true,
	) );
	// Exclusions and noindex are filtered in PHP (we already fetch every
	// published item), which avoids a post__not_in NOT IN subquery.
	$exclude = array_map( 'intval', (array) $settings['exclude_ids'] );
	$posts   = array_values( array_filter( $query->posts, function ( $p ) use ( $exclude, $settings ) {
		if ( in_array( (int) $p->ID, $exclude, true ) ) {
			return false;
		}
		return empty( $settings['skip_noindex'] ) || ! botsbrief_is_noindex( $p );
	} ) );

	// First pass: assign a stable concept id (filename) per post and map post ID -> id.
	$used          = array( 'index' => true, 'log' => true ); // reserve OKF root filenames
	$id_by_postid  = array();
	$concepts      = array();
	foreach ( $posts as $p ) {
		$id                       = botsbrief_safe_id( $p->post_name ? $p->post_name : ( 'post-' . $p->ID ), $used );
		$used[ $id ]              = true;
		$permalink                = get_permalink( $p ); // WP formats this per the site's permalink structure
		$id_by_postid[ $p->ID ]   = $id;
		$concepts[]               = array( 'post' => $p, 'id' => $id, 'permalink' => $permalink );
	}

	$files   = array();
	$nodes   = array();
	$edges   = array();
	$entries = array(); // for index.md + log.md
	$llms_pages = array();
	$llms_posts = array();

	foreach ( $concepts as $c ) {
		$p     = $c['post'];
		$title = get_the_title( $p );
		$type  = ( 'page' === $p->post_type ) ? 'Page' : 'Article';
		$desc  = botsbrief_description( $p );
		$tags  = botsbrief_tags( $p );
		$ts    = get_post_modified_time( 'c', true, $p ); // ISO 8601, UTC

		$body = botsbrief_html_to_markdown( apply_filters( 'the_content', $p->post_content ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- intentionally applying WordPress core's the_content filter
		$body = botsbrief_link_graph( $body, $c['id'], $id_by_postid, $edges );

		$fm      = botsbrief_frontmatter( $type, $title, $desc, $c['permalink'], $tags, $ts );
		$heading = preg_match( '/^\s*#{1,6}\s/', $body ) ? '' : ( '# ' . $title . "\n\n" );

		$files[] = array( 'path' => $c['id'] . '.md', 'content' => $fm . "\n\n" . $heading . $body . "\n" );
		$nodes[] = array( 'id' => $c['id'], 'title' => $title, 'type' => $type, 'url' => $c['permalink'], 'post_id' => $p->ID, 'tags' => $tags );
		$entries[] = array( 'id' => $c['id'], 'title' => $title, 'desc' => $desc, 'date' => substr( (string) $ts, 0, 10 ) );
		$llms_line = '- [' . $title . '](' . $c['permalink'] . ')' . ( $desc ? ': ' . $desc : '' );
		if ( 'Page' === $type ) {
			$llms_pages[] = $llms_line;
		} else {
			$llms_posts[] = $llms_line;
		}
	}

	$files[] = array( 'path' => 'index.md', 'content' => botsbrief_index_md( $entries ) );
	$log     = botsbrief_log_md( $entries );
	if ( $log ) {
		$files[] = array( 'path' => 'log.md', 'content' => $log );
	}

	return array(
		'files' => $files,
		'graph' => array( 'nodes' => $nodes, 'edges' => $edges ),
		'stats' => array( 'posts' => count( $posts ), 'concepts' => count( $nodes ), 'edges' => count( $edges ) ),
		'llms'  => botsbrief_llms_txt( $llms_pages, $llms_posts ),
	);
}

/** Build the llms.txt content: site name, blurb, bundle pointer, pages, posts. */
function botsbrief_llms_txt( $pages, $posts ) {
	$name = get_bloginfo( 'name' );
	$desc = get_bloginfo( 'description' );

	$lines = array( '# ' . $name, '' );
	if ( $desc ) {
		$lines[] = '> ' . $desc;
		$lines[] = '';
	}
	$lines[] = 'The full content of this site is also published as an Open Knowledge Format bundle, clean Markdown for AI agents, at ' . home_url( '/okf/index.md' ) . '.';
	$lines[] = '';

	if ( ! empty( $pages ) ) {
		$lines[] = '## Pages';
		$lines   = array_merge( $lines, $pages );
		$lines[] = '';
	}
	if ( ! empty( $posts ) ) {
		$lines[]  = '## Posts';
		$capped   = array_slice( $posts, 0, 100 );
		$lines    = array_merge( $lines, $capped );
		$leftover = count( $posts ) - count( $capped );
		if ( $leftover > 0 ) {
			$lines[] = '';
			$lines[] = 'Plus ' . $leftover . ' more in the bundle at ' . home_url( '/okf/index.md' ) . '.';
		}
		$lines[] = '';
	}

	return implode( "\n", $lines ) . "\n";
}

/** A page/post description: Rank Math, then Yoast, then the excerpt. */
function botsbrief_description( $p ) {
	$d = get_post_meta( $p->ID, 'rank_math_description', true );
	if ( ! $d ) {
		$d = get_post_meta( $p->ID, '_yoast_wpseo_metadesc', true );
	}
	if ( ! $d ) {
		$d = get_the_excerpt( $p );
	}
	$d = wp_strip_all_tags( (string) $d );
	$d = html_entity_decode( $d, ENT_QUOTES | ENT_HTML5, 'UTF-8' ); // &#8217; -> ', &hellip; -> …
	return trim( preg_replace( '/\s+/', ' ', $d ) );
}

/** Tags + categories, deduped, capped at 12. */
function botsbrief_tags( $p ) {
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
function botsbrief_safe_id( $raw, $used ) {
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

/** YAML-quote a string. */
function botsbrief_yaml( $s ) {
	return '"' . str_replace( array( '\\', '"' ), array( '\\\\', '\\"' ), (string) $s ) . '"';
}

/** Assemble a concept's YAML frontmatter block. */
function botsbrief_frontmatter( $type, $title, $desc, $url, $tags, $ts ) {
	$lines   = array( '---', 'type: ' . botsbrief_yaml( $type ), 'title: ' . botsbrief_yaml( $title ) );
	if ( $desc ) {
		$lines[] = 'description: ' . botsbrief_yaml( $desc );
	}
	$lines[] = 'resource: ' . botsbrief_yaml( $url );
	if ( ! empty( $tags ) ) {
		$lines[] = 'tags: [' . implode( ', ', array_map( 'botsbrief_yaml', $tags ) ) . ']';
	}
	if ( $ts ) {
		$lines[] = 'timestamp: ' . $ts;
	}
	$lines[] = '---';
	return implode( "\n", $lines );
}

/**
 * Rewrite internal links to <id>.md and collect graph edges (by reference).
 * Links are resolved through url_to_postid() so any form survives: pretty or
 * plain permalinks, relative paths, trailing slash or not, http or https.
 */
function botsbrief_link_graph( $body, $source_id, $id_by_postid, &$edges ) {
	return preg_replace_callback(
		'/\]\((https?:\/\/[^)\s]+|\/[^)\s]+)\)/',
		function ( $m ) use ( $source_id, $id_by_postid, &$edges ) {
			$pid = url_to_postid( $m[1] );
			$tid = ( $pid && isset( $id_by_postid[ $pid ] ) ) ? $id_by_postid[ $pid ] : null;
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
function botsbrief_html_to_markdown( $html ) {
	$html = trim( (string) $html );
	if ( '' === $html ) {
		return '';
	}
	$dom = new DOMDocument();
	libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="utf-8"?><div id="botsbrief-root">' . $html . '</div>' );
	libxml_clear_errors();
	$root = $dom->getElementById( 'botsbrief-root' );
	$md   = $root ? botsbrief_walk( $root ) : '';

	// Tidy whitespace.
	$md = preg_replace( "/[ \t]+/", ' ', $md );
	$md = preg_replace( "/ *\n */", "\n", $md );
	$md = preg_replace( "/\n{3,}/", "\n\n", $md );
	return trim( $md );
}

/** Recursive DOM-to-markdown walker. */
function botsbrief_walk( $node ) {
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
				$out .= "\n\n" . str_repeat( '#', (int) substr( $tag, 1 ) ) . ' ' . trim( botsbrief_walk( $child ) ) . "\n\n";
				break;
			case 'p':
				$out .= "\n\n" . botsbrief_walk( $child ) . "\n\n";
				break;
			case 'br':
				$out .= "\n";
				break;
			case 'ul':
			case 'ol':
				$out .= "\n" . botsbrief_walk( $child ) . "\n";
				break;
			case 'li':
				$out .= "\n- " . trim( botsbrief_walk( $child ) );
				break;
			case 'blockquote':
				$out .= "\n\n> " . trim( botsbrief_walk( $child ) ) . "\n\n";
				break;
			case 'pre':
				$out .= "\n\n```\n" . trim( $child->textContent ) . "\n```\n\n";
				break;
			case 'code':
				$out .= '`' . $child->textContent . '`';
				break;
			case 'a':
				$href = $child->getAttribute( 'href' );
				$text = botsbrief_walk( $child );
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
				$out .= '**' . botsbrief_walk( $child ) . '**';
				break;
			case 'em':
			case 'i':
				$out .= '*' . botsbrief_walk( $child ) . '*';
				break;
			default:
				$out .= botsbrief_walk( $child ); // div, span, figure, etc.: just descend
		}
	}
	return $out;
}

/** The root index.md (lists every concept). */
function botsbrief_index_md( $entries ) {
	$site     = wp_parse_url( home_url(), PHP_URL_HOST );
	$settings = botsbrief_get_settings();
	$title    = '' !== $settings['bundle_title'] ? $settings['bundle_title'] : ( 'Knowledge Bundle for ' . $site );
	$desc     = '' !== $settings['bundle_desc'] ? $settings['bundle_desc'] : ( 'An OKF v0.1 bundle generated from ' . $site . ' by the OKF for WordPress plugin.' );
	$lines    = array( '---', 'okf_version: "0.1"', '---', '', '# ' . $title, '', $desc, '', '# Concepts', '' );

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
function botsbrief_log_md( $entries ) {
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
function botsbrief_store_bundle() {
	$bundle = botsbrief_build_bundle();
	$files  = array();
	foreach ( $bundle['files'] as $f ) {
		$files[ $f['path'] ] = $f['content'];
	}
	$store = array(
		'files'     => $files,
		'graph'     => $bundle['graph'],
		'stats'     => $bundle['stats'],
		'llms'      => isset( $bundle['llms'] ) ? $bundle['llms'] : '',
		'generated' => gmdate( 'Y-m-d H:i:s' ),
	);
	update_option( 'botsbrief_bundle', $store, false ); // do not autoload; it can be large
	return $store;
}

