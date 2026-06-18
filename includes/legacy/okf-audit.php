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

/** Build the audit page body. Returns escaped HTML. */
function botsbrief_audit_body( $audit ) {
	$avg = $audit['concepts'] > 0 ? round( $audit['edges'] / $audit['concepts'], 1 ) : 0;

	$orphans_csv = esc_url( add_query_arg( array( 'action' => 'botsbrief_audit_export', 'report' => 'orphans', '_wpnonce' => wp_create_nonce( 'botsbrief_audit_export' ) ), admin_url( 'admin-post.php' ) ) );
	$opps_csv    = esc_url( add_query_arg( array( 'action' => 'botsbrief_audit_export', 'report' => 'opportunities', '_wpnonce' => wp_create_nonce( 'botsbrief_audit_export' ) ), admin_url( 'admin-post.php' ) ) );

	$h  = '<div class="botsbrief-card">';
	$h .= '<h2>Your content as a graph' . botsbrief_help( 'Each published item is a concept (an entity), and a link from one to another is a relationship. AI systems use this graph of entities and relationships to understand what your site is about and how authoritative it is on a topic.' ) . '</h2>';
	$h .= '<p class="botsbrief-note">Every published item becomes a concept, and the links between them become relationships. AI search builds its understanding of your site from exactly this graph, so the stronger and better connected it is, the more topical authority you earn. Counts links inside your content only, not menus, widgets, or related-post blocks. ' . (int) $audit['concepts'] . ' concepts, ' . (int) $audit['edges'] . ' connections.</p>';
	$h .= '<div class="botsbrief-stats">';
	$h .= '<div class="botsbrief-stat" title="Pages with no internal link pointing to them"><div class="n botsbrief-mono">' . count( $audit['orphans'] ) . '</div><div class="l">Orphans</div></div>';
	$h .= '<div class="botsbrief-stat" title="Average internal links per page across the site"><div class="n botsbrief-mono">' . esc_html( (string) $avg ) . '</div><div class="l">Avg links per page</div></div>';
	$h .= '<div class="botsbrief-stat" title="Related pages that do not link to each other yet"><div class="n botsbrief-mono">' . count( $audit['opps'] ) . '</div><div class="l">Opportunities</div></div>';
	$h .= '</div></div>';

	$h .= '<div class="botsbrief-card"><h2>Orphan pages' . botsbrief_help( 'A page with no internal links pointing to it. Harder for readers and search engines to reach. Fix it by adding a link from a related post.' ) . '</h2>';
	$h .= '<p class="botsbrief-note">Nothing in your content links to these, so they are the hardest pages for readers and agents to reach. Add a link to each from a related post.</p>';
	if ( empty( $audit['orphans'] ) ) {
		$h .= '<p class="botsbrief-note">None. Every page has at least one internal link pointing to it.</p>';
	} else {
		$h .= '<p style="margin:0 0 12px"><a class="button" href="' . $orphans_csv . '">Download orphans (CSV)</a></p>';
		$h .= '<table class="botsbrief-table"><thead><tr><th>Page</th><th>Type</th><th title="How many other pages this one links to.">Links out</th></tr></thead><tbody>';
		foreach ( $audit['orphans'] as $r ) {
			$h .= '<tr><td>' . botsbrief_audit_link( $r ) . '</td><td>' . esc_html( $r['type'] ) . '</td><td>' . (int) $r['outbound'] . '</td></tr>';
		}
		$h .= '</tbody></table>';
	}
	$h .= '</div>';

	$rows = $audit['rows'];
	usort( $rows, function ( $a, $b ) {
		if ( $a['rank'] === $b['rank'] ) {
			return 0;
		}
		return ( $a['rank'] < $b['rank'] ) ? -1 : 1;
	} );
	$weakest = array_slice( $rows, 0, 10 );
	$hubs    = array_slice( array_reverse( $rows ), 0, 5 );

	$h .= '<div class="botsbrief-card"><h2>Entity authority' . botsbrief_help( 'How strongly your own site points to each concept, scored with the same method as Google PageRank but using only your internal links. The concepts you link to most are the entities AI is most likely to treat as central to your site.' ) . '</h2>';
	$h .= '<p class="botsbrief-note">Low scores are concepts your site barely links to, so AI sees them as peripheral; add more links pointing in. High scores are your hubs, the entities you are most authoritative on. The score weighs who links to a concept, not just how many.</p>';
	$h .= '<h3 class="botsbrief-h3">Weakest, link to these</h3>';
	$h .= botsbrief_audit_metric_table( $weakest );
	$h .= '<h3 class="botsbrief-h3">Hubs</h3>';
	$h .= botsbrief_audit_metric_table( $hubs );
	$h .= '</div>';

	$h .= '<div class="botsbrief-card"><h2>Missing connections' . botsbrief_help( 'Two concepts that cover the same topic (they share a tag or category) but do not link to each other yet. Connecting related entities makes the relationship explicit for AI, instead of leaving it to be inferred.' ) . '</h2>';
	$h .= '<p class="botsbrief-note">Pairs of related concepts that share a tag or category but are not linked yet. These are the quickest connections to add, and each one makes a relationship explicit that AI would otherwise have to guess.</p>';
	if ( empty( $audit['opps'] ) ) {
		$h .= '<p class="botsbrief-note">None found. Either everything related is already linked, or your posts need tags and categories for this to work.</p>';
	} else {
		$h .= '<p style="margin:0 0 12px"><a class="button" href="' . $opps_csv . '">Download opportunities (CSV)</a></p>';
		$h .= '<ul class="botsbrief-opps">';
		foreach ( array_slice( $audit['opps'], 0, 50 ) as $o ) {
			$h .= '<li>' . botsbrief_audit_link( $o['a'] ) . ' <span class="botsbrief-dim">and</span> ' . botsbrief_audit_link( $o['b'] ) . ' <span class="botsbrief-dim">both cover</span> ' . esc_html( implode( ', ', $o['shared'] ) ) . '</li>';
		}
		$h .= '</ul>';
		if ( count( $audit['opps'] ) > 50 ) {
			$h .= '<p class="botsbrief-note">Showing the top 50 by shared tags out of ' . (int) count( $audit['opps'] ) . '.</p>';
		}
	}
	$h .= '</div>';

	return $h;
}

/** Render the Link Audit admin page. */
function botsbrief_render_audit_page() {
	$store = get_option( 'botsbrief_bundle' );
	$needs = ! is_array( $store ) || empty( $store['graph']['nodes'] );
	if ( ! $needs ) {
		$first = reset( $store['graph']['nodes'] );
		if ( ! is_array( $first ) || ! isset( $first['post_id'] ) ) {
			$needs = true; // older bundle built before the audit fields existed
		}
	}
	if ( $needs ) {
		$store = botsbrief_store_bundle();
	}

	$audit = botsbrief_link_audit( $store['graph'] );

	echo '<div class="wrap botsbrief">';
	// Admin CSS is enqueued by BotsBrief_Admin::assets (admin_enqueue_scripts).
	echo botsbrief_admin_header( 'Knowledge Graph', 'AI search understands a site through its entities and how they connect. This maps your content as a graph of concepts and shows where to strengthen the links that build topical authority.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted internal markup
	echo botsbrief_audit_body( $audit ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_html/esc_url/intval internally
	botsbrief_admin_footer();
	echo '</div>';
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

