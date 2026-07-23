<?php
/**
 * BotsBrief legacy module: internal-link audit, audit page, CSV export.
 * Extracted verbatim from botsbrief.php (v1.3.0) during the v2 modular refactor.
 * No behaviour change. Functions keep their botsbrief_* names; all are global.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Analyse the internal-link graph the bundle already builds.
 * Returns per-node metrics (inbound, outbound, PageRank), orphans, and
 * opportunities (pairs that share a tag but do not link to each other).
 */
function botsbrief_link_audit( $graph ) {
	$nodes = ( isset( $graph['nodes'] ) && is_array( $graph['nodes'] ) ) ? $graph['nodes'] : array();
	$edges = ( isset( $graph['edges'] ) && is_array( $graph['edges'] ) ) ? $graph['edges'] : array();

	$by_id = array();
	foreach ( $nodes as $n ) {
		$by_id[ $n['id'] ] = $n;
	}

	// Dedupe edges to unique source -> target pairs, both endpoints present.
	$pairs   = array();
	$out_adj = array();
	$in_adj  = array();
	foreach ( $edges as $e ) {
		$s = $e['source'];
		$t = $e['target'];
		if ( ! isset( $by_id[ $s ], $by_id[ $t ] ) || $s === $t ) {
			continue;
		}
		$key = $s . '|' . $t;
		if ( isset( $pairs[ $key ] ) ) {
			continue;
		}
		$pairs[ $key ]   = true;
		$out_adj[ $s ][] = $t;
		$in_adj[ $t ][]  = $s;
	}

	$in_count  = array();
	$out_count = array();
	foreach ( $nodes as $n ) {
		$id               = $n['id'];
		$in_count[ $id ]  = isset( $in_adj[ $id ] ) ? count( $in_adj[ $id ] ) : 0;
		$out_count[ $id ] = isset( $out_adj[ $id ] ) ? count( $out_adj[ $id ] ) : 0;
	}

	// PageRank over the directed graph (damping 0.85, dangling mass redistributed).
	$n_total = count( $nodes );
	$rank    = array();
	if ( $n_total > 0 ) {
		foreach ( $nodes as $n ) {
			$rank[ $n['id'] ] = 1 / $n_total;
		}
		$damping = 0.85;
		for ( $iter = 0; $iter < 30; $iter++ ) {
			$dangling = 0.0;
			foreach ( $nodes as $n ) {
				if ( 0 === $out_count[ $n['id'] ] ) {
					$dangling += $rank[ $n['id'] ];
				}
			}
			$next = array();
			foreach ( $nodes as $n ) {
				$id  = $n['id'];
				$sum = 0.0;
				if ( isset( $in_adj[ $id ] ) ) {
					foreach ( $in_adj[ $id ] as $src ) {
						if ( $out_count[ $src ] > 0 ) {
							$sum += $rank[ $src ] / $out_count[ $src ];
						}
					}
				}
				$next[ $id ] = ( 1 - $damping ) / $n_total + $damping * ( $dangling / $n_total + $sum );
			}
			$rank = $next;
		}
	}

	$rows = array();
	foreach ( $nodes as $n ) {
		$id     = $n['id'];
		$rows[] = array(
			'title'    => isset( $n['title'] ) ? $n['title'] : $id,
			'url'      => isset( $n['url'] ) ? $n['url'] : '',
			'type'     => isset( $n['type'] ) ? $n['type'] : '',
			'post_id'  => isset( $n['post_id'] ) ? (int) $n['post_id'] : 0,
			'inbound'  => $in_count[ $id ],
			'outbound' => $out_count[ $id ],
			'rank'     => isset( $rank[ $id ] ) ? $rank[ $id ] : 0,
		);
	}

	$orphans = array_values( array_filter( $rows, function ( $r ) {
		return 0 === $r['inbound'];
	} ) );

	// Opportunities: pairs sharing a tag, not linked either way. Skipped on
	// very large sites to keep the admin page fast (it is an O(n^2) scan).
	$opps = array();
	if ( $n_total > 1 && $n_total <= 1500 ) {
		for ( $i = 0; $i < $n_total; $i++ ) {
			$a      = $nodes[ $i ];
			$a_tags = ( isset( $a['tags'] ) && is_array( $a['tags'] ) ) ? $a['tags'] : array();
			if ( empty( $a_tags ) ) {
				continue;
			}
			for ( $j = $i + 1; $j < $n_total; $j++ ) {
				$b      = $nodes[ $j ];
				$b_tags = ( isset( $b['tags'] ) && is_array( $b['tags'] ) ) ? $b['tags'] : array();
				if ( empty( $b_tags ) ) {
					continue;
				}
				if ( isset( $pairs[ $a['id'] . '|' . $b['id'] ] ) || isset( $pairs[ $b['id'] . '|' . $a['id'] ] ) ) {
					continue;
				}
				$shared = array_values( array_intersect( $a_tags, $b_tags ) );
				if ( empty( $shared ) ) {
					continue;
				}
				$opps[] = array(
					'a'      => array( 'title' => $a['title'], 'post_id' => isset( $a['post_id'] ) ? (int) $a['post_id'] : 0, 'url' => isset( $a['url'] ) ? $a['url'] : '' ),
					'b'      => array( 'title' => $b['title'], 'post_id' => isset( $b['post_id'] ) ? (int) $b['post_id'] : 0, 'url' => isset( $b['url'] ) ? $b['url'] : '' ),
					'shared' => $shared,
					'score'  => count( $shared ),
				);
			}
		}
		usort( $opps, function ( $x, $y ) {
			return $y['score'] - $x['score'];
		} );
	}

	return array(
		'rows'     => $rows,
		'orphans'  => $orphans,
		'opps'     => $opps,
		'edges'    => count( $pairs ),
		'concepts' => $n_total,
	);
}

/** A page title linked to its WordPress edit screen. Returns escaped HTML. */
function botsbrief_audit_link( $node ) {
	$pid   = isset( $node['post_id'] ) ? (int) $node['post_id'] : 0;
	$title = esc_html( isset( $node['title'] ) ? $node['title'] : '' );
	if ( ! $pid ) {
		return $title;
	}
	return '<a href="' . esc_url( admin_url( 'post.php?post=' . $pid . '&action=edit' ) ) . '">' . $title . '</a>';
}

/** A small circled-i marker with a hover tooltip. Returns escaped HTML. */
function botsbrief_help( $text ) {
	return '<span class="botsbrief-help" title="' . esc_attr( $text ) . '">i</span>';
}

/** A small metric table (page, links in, links out, authority). Returns escaped HTML. */
function botsbrief_audit_metric_table( $rows ) {
	$h = '<table class="botsbrief-table"><thead><tr><th>Page</th><th title="How many of your other pages link to this one. More is better.">Links in</th><th title="How many other pages this one links to.">Links out</th><th title="Internal link weight, the same idea as Google PageRank but for your own site. Higher is stronger.">Authority</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$h .= '<tr><td>' . botsbrief_audit_link( $r ) . '</td><td>' . (int) $r['inbound'] . '</td><td>' . (int) $r['outbound'] . '</td><td class="botsbrief-mono">' . esc_html( number_format( (float) $r['rank'], 4 ) ) . '</td></tr>';
	}
	$h .= '</tbody></table>';
	return $h;
}

/** Export an audit list (orphans or opportunities) as a CSV download. */
add_action( 'admin_post_botsbrief_audit_export', 'botsbrief_audit_export' );
function botsbrief_audit_export() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Insufficient permissions.' );
	}
	check_admin_referer( 'botsbrief_audit_export' );

	$report = ( isset( $_GET['report'] ) && 'opportunities' === sanitize_key( wp_unslash( $_GET['report'] ) ) ) ? 'opportunities' : 'orphans';

	$store = get_option( 'botsbrief_bundle' );
	$needs = ! is_array( $store ) || empty( $store['graph']['nodes'] );
	if ( ! $needs ) {
		$first = reset( $store['graph']['nodes'] );
		if ( ! is_array( $first ) || ! isset( $first['post_id'] ) ) {
			$needs = true;
		}
	}
	if ( $needs ) {
		$store = botsbrief_store_bundle();
	}
	$audit = botsbrief_link_audit( $store['graph'] );

	$rows = array();
	if ( 'opportunities' === $report ) {
		$rows[] = array( 'Page A', 'Page A URL', 'Page B', 'Page B URL', 'Shared tags' );
		foreach ( $audit['opps'] as $o ) {
			$rows[] = array(
				$o['a']['title'],
				isset( $o['a']['url'] ) ? $o['a']['url'] : '',
				$o['b']['title'],
				isset( $o['b']['url'] ) ? $o['b']['url'] : '',
				implode( ', ', $o['shared'] ),
			);
		}
	} else {
		$rows[] = array( 'Title', 'URL', 'Type', 'Inbound links', 'Outbound links' );
		foreach ( $audit['orphans'] as $r ) {
			$rows[] = array(
				$r['title'],
				isset( $r['url'] ) ? $r['url'] : '',
				$r['type'],
				$r['inbound'],
				$r['outbound'],
			);
		}
	}

	$csv = '';
	foreach ( $rows as $row ) {
		$cells = array();
		foreach ( $row as $cell ) {
			$cell = (string) $cell;
			if ( '' !== $cell && preg_match( '/^[=+\-@]/', $cell ) ) {
				$cell = "'" . $cell; // neutralise spreadsheet formula injection
			}
			$cells[] = '"' . str_replace( '"', '""', $cell ) . '"';
		}
		$csv .= implode( ',', $cells ) . "\r\n";
	}

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=okf-' . $report . '-' . gmdate( 'Y-m-d' ) . '.csv' );
	echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV body, quoted per RFC 4180, not HTML
	exit;
}

/* -------------------------------------------------------------------------
 * The generator (port of the JS engine, reading from WordPress)
 * ---------------------------------------------------------------------- */

