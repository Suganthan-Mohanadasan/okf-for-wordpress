<?php
/**
 * BotsBrief legacy module: knowledge-graph build, render, and JS.
 * Extracted verbatim from botsbrief.php (v1.3.0) during the v2 modular refactor.
 * No behaviour change. Functions keep their botsbrief_* names; all are global.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Compute the capped graph payload + the human note. Shared by the data
 * script (enqueued) and the card markup, so the two always agree. */
function botsbrief_graph_build( $graph ) {
	$settings = botsbrief_get_settings();
	$cap      = max( 10, (int) $settings['graph_cap'] ); // most a browser should draw at once; the full set stays in the bundle
	$nodes = isset( $graph['nodes'] ) && is_array( $graph['nodes'] ) ? $graph['nodes'] : array();
	$edges = isset( $graph['edges'] ) && is_array( $graph['edges'] ) ? $graph['edges'] : array();
	$total = count( $nodes );

	// Degree per node, used to keep the most-connected concepts when capping.
	$deg = array();
	foreach ( $edges as $e ) {
		$deg[ $e['source'] ] = ( isset( $deg[ $e['source'] ] ) ? $deg[ $e['source'] ] : 0 ) + 1;
		$deg[ $e['target'] ] = ( isset( $deg[ $e['target'] ] ) ? $deg[ $e['target'] ] : 0 ) + 1;
	}

	$truncated = false;
	if ( $total > $cap ) {
		$truncated = true;
		usort( $nodes, function ( $a, $b ) use ( $deg ) {
			$da = isset( $deg[ $a['id'] ] ) ? $deg[ $a['id'] ] : 0;
			$db = isset( $deg[ $b['id'] ] ) ? $deg[ $b['id'] ] : 0;
			return $db - $da;
		} );
		$nodes = array_slice( $nodes, 0, $cap );
	}

	// Build the payload, keeping only edges whose endpoints are both shown.
	$keep    = array();
	$payload = array( 'nodes' => array(), 'edges' => array() );
	foreach ( $nodes as $n ) {
		$keep[ $n['id'] ]   = true;
		$payload['nodes'][] = array(
			'id'    => $n['id'],
			'title' => $n['title'],
			'type'  => $n['type'],
			'url'   => isset( $n['url'] ) ? $n['url'] : '',
		);
	}
	foreach ( $edges as $e ) {
		if ( isset( $keep[ $e['source'] ], $keep[ $e['target'] ] ) ) {
			$payload['edges'][] = array( 'source' => $e['source'], 'target' => $e['target'] );
		}
	}

	$shown = count( $payload['nodes'] );
	$links = count( $payload['edges'] );
	if ( $truncated ) {
		$note = 'Showing the ' . (int) $shown . ' most connected of ' . (int) $total . ' pages. The full set is always in your bundle.';
	} else {
		$linktext = $links > 0 ? ( (int) $links . ' internal ' . ( 1 === $links ? 'link' : 'links' ) ) : 'no internal links yet';
		$note     = (int) $shown . ' pages and ' . $linktext . '.';
	}
	$note .= ' Drag a node, scroll to zoom, drag the background to pan, click a node to open the page.';

	return array( 'payload' => $payload, 'note' => $note );
}

/* -------------------------------------------------------------------------
 * Internal link audit (orphans, authority, opportunities) from the graph
 * ---------------------------------------------------------------------- */

