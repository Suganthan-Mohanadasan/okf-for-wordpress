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

/** The internal-link graph card markup. The data payload and viz script are
 * enqueued by BotsBrief_Admin::assets on the Link Graph page, so this prints no inline scripts. */
function botsbrief_admin_graph( $graph ) {
	$built = botsbrief_graph_build( $graph );
	$note  = $built['note'];

	$html  = '<div class="botsbrief-card botsbrief-graph-card">';
	$html .= '<div class="botsbrief-graph-head"><h2>Your link graph</h2><div class="botsbrief-graph-actions">';
	$html .= '<div class="botsbrief-graph-tools" id="botsbrief-graph-tools">';
	$html .= '<button type="button" class="button" id="botsbrief-zout" title="Zoom out" aria-label="Zoom out">&minus;</button>';
	$html .= '<button type="button" class="button" id="botsbrief-zin" title="Zoom in" aria-label="Zoom in">+</button>';
	$html .= '<button type="button" class="button" id="botsbrief-zreset">Reset</button>';
	$html .= '</div>';
	$html .= '<button type="button" class="button" id="botsbrief-toggle">Hide</button>';
	$html .= '</div></div>';
	$html .= '<p class="botsbrief-note">' . esc_html( $note ) . '</p>';
	$html .= '<div id="botsbrief-graph-wrap">';
	$html .= '<svg id="botsbrief-graph" class="botsbrief-graph" role="img" aria-label="Internal link graph of your content"></svg>';
	$html .= '<div class="botsbrief-legend">';
	$html .= '<span><i class="botsbrief-dot" style="background:#5b7bff"></i> Post</span>';
	$html .= '<span><i class="botsbrief-dot" style="background:#9db0f5"></i> Page</span>';
	$html .= '<span><i class="botsbrief-dot" style="background:#5870c4"></i> Internal link</span>';
	$html .= '</div></div>';
	return $html;
}

/** Self-contained force-directed graph renderer (vanilla JS, no dependencies). */
function botsbrief_graph_js() {
	return <<<'JS'
window.botsbriefInitGraph = function () {
  if (window.__botsbriefGraphReady) { return; }
  var data = window.BOTSBRIEF_GRAPH;
  var svg = document.getElementById('botsbrief-graph');
  if (!svg || !data || !data.nodes || !data.nodes.length) { return; }
  window.__botsbriefGraphReady = true;
  var NS = 'http://www.w3.org/2000/svg';
  var rect = svg.getBoundingClientRect();
  var W = Math.max(320, Math.round(rect.width)) || 900;
  var H = 460;
  svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);

  var showLabels = data.nodes.length <= 40;
  var nodes = data.nodes.map(function (n, i) {
    var ang = (i / data.nodes.length) * Math.PI * 2;
    return { id: n.id, title: n.title || n.id, type: n.type, url: n.url,
      x: W / 2 + Math.cos(ang) * 150, y: H / 2 + Math.sin(ang) * 130,
      vx: 0, vy: 0, deg: 0, fixed: false, moved: false };
  });
  var byId = {};
  nodes.forEach(function (n) { byId[n.id] = n; });
  var edges = (data.edges || []).filter(function (e) { return byId[e.source] && byId[e.target] && e.source !== e.target; });
  edges.forEach(function (e) { byId[e.source].deg++; byId[e.target].deg++; });

  function radius(n) { return 6 + Math.min(10, n.deg * 1.7); }

  function tick() {
    var i, j, a, b, dx, dy, d, d2, f, fx, fy;
    for (i = 0; i < nodes.length; i++) {
      a = nodes[i];
      for (j = i + 1; j < nodes.length; j++) {
        b = nodes[j];
        dx = a.x - b.x; dy = a.y - b.y; d2 = dx * dx + dy * dy || 0.01; d = Math.sqrt(d2);
        f = 2600 / d2; fx = f * dx / d; fy = f * dy / d;
        a.vx += fx; a.vy += fy; b.vx -= fx; b.vy -= fy;
      }
      a.vx += (W / 2 - a.x) * 0.012; a.vy += (H / 2 - a.y) * 0.012;
    }
    for (i = 0; i < edges.length; i++) {
      a = byId[edges[i].source]; b = byId[edges[i].target];
      dx = b.x - a.x; dy = b.y - a.y; d = Math.sqrt(dx * dx + dy * dy) || 0.01;
      f = (d - 100) * 0.02; fx = f * dx / d; fy = f * dy / d;
      a.vx += fx; a.vy += fy; b.vx -= fx; b.vy -= fy;
    }
    for (i = 0; i < nodes.length; i++) {
      a = nodes[i];
      if (a.fixed) { a.vx = 0; a.vy = 0; continue; }
      a.vx *= 0.86; a.vy *= 0.86;
      a.x += Math.max(-12, Math.min(12, a.vx));
      a.y += Math.max(-12, Math.min(12, a.vy));
    }
  }

  var defs = document.createElementNS(NS, 'defs');
  var marker = document.createElementNS(NS, 'marker');
  marker.setAttribute('id', 'botsbrief-arrow');
  marker.setAttribute('viewBox', '0 0 10 10');
  marker.setAttribute('refX', '9'); marker.setAttribute('refY', '5');
  marker.setAttribute('markerWidth', '6'); marker.setAttribute('markerHeight', '6');
  marker.setAttribute('orient', 'auto-start-reverse');
  var mpath = document.createElementNS(NS, 'path');
  mpath.setAttribute('d', 'M0 0L10 5L0 10z'); mpath.setAttribute('fill', '#5870c4');
  marker.appendChild(mpath); defs.appendChild(marker); svg.appendChild(defs);

  var view = document.createElementNS(NS, 'g');
  svg.appendChild(view);
  var gE = document.createElementNS(NS, 'g');
  var gN = document.createElementNS(NS, 'g');
  view.appendChild(gE); view.appendChild(gN);

  var tx = 0, ty = 0, sc = 1;
  function applyView() { view.setAttribute('transform', 'translate(' + tx + ',' + ty + ') scale(' + sc + ')'); }
  function fitView() {
    if (!nodes.length) { return; }
    var minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
    nodes.forEach(function (n) {
      var r = radius(n) + 22;
      if (n.x - r < minX) { minX = n.x - r; }
      if (n.y - r < minY) { minY = n.y - r; }
      if (n.x + r > maxX) { maxX = n.x + r; }
      if (n.y + r > maxY) { maxY = n.y + r; }
    });
    var bw = Math.max(1, maxX - minX), bh = Math.max(1, maxY - minY), pad = 36;
    sc = Math.max(0.2, Math.min(2.2, Math.min((W - pad * 2) / bw, (H - pad * 2) / bh)));
    tx = (W - bw * sc) / 2 - minX * sc;
    ty = (H - bh * sc) / 2 - minY * sc;
    applyView();
  }

  var edgeEls = edges.map(function () {
    var ln = document.createElementNS(NS, 'line');
    ln.setAttribute('stroke', 'rgba(130,175,230,0.28)');
    ln.setAttribute('stroke-width', '1.3');
    ln.setAttribute('marker-end', 'url(#botsbrief-arrow)');
    gE.appendChild(ln); return ln;
  });

  nodes.forEach(function (n) {
    var g = document.createElementNS(NS, 'g');
    g.setAttribute('cursor', n.url ? 'pointer' : 'grab');
    var c = document.createElementNS(NS, 'circle');
    c.setAttribute('r', radius(n));
    c.setAttribute('fill', n.type === 'Page' ? '#9db0f5' : '#5b7bff');
    c.setAttribute('stroke', '#101935'); c.setAttribute('stroke-width', '1.5');
    var t = document.createElementNS(NS, 'text');
    t.textContent = n.title.length > 26 ? n.title.slice(0, 24) + '…' : n.title;
    t.setAttribute('fill', '#cfd8f0'); t.setAttribute('font-size', '11');
    t.setAttribute('text-anchor', 'middle');
    t.setAttribute('font-family', 'ui-monospace,Menlo,Consolas,monospace');
    t.setAttribute('pointer-events', 'none');
    t.setAttribute('opacity', showLabels ? '1' : '0');
    g.appendChild(c); g.appendChild(t);
    g.addEventListener('mouseenter', function () { highlight(n); });
    g.addEventListener('mouseleave', clearHi);
    if (n.url) {
      g.addEventListener('click', function () {
        if (n.moved) { n.moved = false; return; }
        window.open(n.url, '_blank', 'noopener');
      });
    }
    gN.appendChild(g);
    n.g = g; n.c = c; n.t = t;
  });

  function highlight(node) {
    var on = {}; on[node.id] = true;
    edges.forEach(function (e, i) {
      var hit = e.source === node.id || e.target === node.id;
      edgeEls[i].setAttribute('stroke', hit ? 'rgba(146,190,240,0.95)' : 'rgba(130,175,230,0.07)');
      if (hit) { on[e.source] = true; on[e.target] = true; }
    });
    nodes.forEach(function (m) {
      m.g.setAttribute('opacity', on[m.id] ? '1' : '0.22');
      if (!showLabels) { m.t.setAttribute('opacity', on[m.id] ? '1' : '0'); }
    });
  }
  function clearHi() {
    edgeEls.forEach(function (el) { el.setAttribute('stroke', 'rgba(130,175,230,0.28)'); });
    nodes.forEach(function (m) {
      m.g.setAttribute('opacity', '1');
      if (!showLabels) { m.t.setAttribute('opacity', '0'); }
    });
  }

  function paint() {
    for (var i = 0; i < edges.length; i++) {
      var a = byId[edges[i].source], b = byId[edges[i].target];
      var dx = b.x - a.x, dy = b.y - a.y, d = Math.sqrt(dx * dx + dy * dy) || 1;
      var rb = radius(b) + 3;
      edgeEls[i].setAttribute('x1', a.x); edgeEls[i].setAttribute('y1', a.y);
      edgeEls[i].setAttribute('x2', b.x - dx / d * rb); edgeEls[i].setAttribute('y2', b.y - dy / d * rb);
    }
    nodes.forEach(function (n) {
      n.c.setAttribute('cx', n.x); n.c.setAttribute('cy', n.y);
      n.t.setAttribute('x', n.x); n.t.setAttribute('y', n.y - radius(n) - 5);
    });
  }

  function pt(el, ev) {
    var m = el.getScreenCTM();
    if (!m) { return { x: ev.clientX, y: ev.clientY }; }
    var inv = m.inverse();
    return { x: inv.a * ev.clientX + inv.c * ev.clientY + inv.e, y: inv.b * ev.clientX + inv.d * ev.clientY + inv.f };
  }

  var drag = null, pan = null;
  svg.addEventListener('mousedown', function (ev) {
    var p = pt(view, ev), best = 900, hit = null;
    nodes.forEach(function (n) {
      var dx = n.x - p.x, dy = n.y - p.y, dd = dx * dx + dy * dy;
      if (dd < best) { best = dd; hit = n; }
    });
    if (hit) { drag = hit; hit.fixed = true; hit.moved = false; }
    else { var r = pt(svg, ev); pan = { x: r.x, y: r.y, tx: tx, ty: ty }; svg.style.cursor = 'grabbing'; }
  });
  window.addEventListener('mousemove', function (ev) {
    if (drag) {
      var p = pt(view, ev); drag.x = p.x; drag.y = p.y; drag.moved = true;
      tick(); drag.x = p.x; drag.y = p.y; paint();
    } else if (pan) {
      var r = pt(svg, ev); tx = pan.tx + (r.x - pan.x); ty = pan.ty + (r.y - pan.y); applyView();
    }
  });
  window.addEventListener('mouseup', function () {
    if (drag) { drag.fixed = false; drag = null; reheat(); }
    if (pan) { pan = null; svg.style.cursor = ''; }
  });

  svg.addEventListener('wheel', function (ev) {
    ev.preventDefault();
    var r = pt(svg, ev);
    var lx = (r.x - tx) / sc, ly = (r.y - ty) / sc;
    sc = Math.max(0.2, Math.min(4, sc * (ev.deltaY < 0 ? 1.12 : 1 / 1.12)));
    tx = r.x - lx * sc; ty = r.y - ly * sc; applyView();
  }, { passive: false });

  function zoomBy(f) {
    var cx = W / 2, cy = H / 2, lx = (cx - tx) / sc, ly = (cy - ty) / sc;
    sc = Math.max(0.2, Math.min(4, sc * f));
    tx = cx - lx * sc; ty = cy - ly * sc; applyView();
  }
  var bIn = document.getElementById('botsbrief-zin');
  var bOut = document.getElementById('botsbrief-zout');
  var bReset = document.getElementById('botsbrief-zreset');
  if (bIn) { bIn.addEventListener('click', function () { zoomBy(1.25); }); }
  if (bOut) { bOut.addEventListener('click', function () { zoomBy(1 / 1.25); }); }
  if (bReset) { bReset.addEventListener('click', function () { fitView(); }); }

  function reheat() { var f = 0; (function r() { tick(); paint(); if (f++ < 60) { requestAnimationFrame(r); } })(); }

  var k; for (k = 0; k < 350; k++) { tick(); }
  paint(); fitView();
};

(function () {
  var data = window.BOTSBRIEF_GRAPH || { nodes: [] };
  var wrap = document.getElementById('botsbrief-graph-wrap');
  var tools = document.getElementById('botsbrief-graph-tools');
  var btn = document.getElementById('botsbrief-toggle');
  if (!wrap || !btn) { return; }
  var key = 'botsbrief_graph_open';
  var pref = null;
  try { pref = window.localStorage.getItem(key); } catch (e) {}
  var open = pref === null ? (data.nodes.length <= 150) : (pref === '1');
  function apply() {
    wrap.style.display = open ? '' : 'none';
    if (tools) { tools.style.display = open ? '' : 'none'; }
    btn.textContent = open ? 'Hide' : 'Show';
    if (open) { window.botsbriefInitGraph(); }
  }
  btn.addEventListener('click', function () {
    open = !open;
    try { window.localStorage.setItem(key, open ? '1' : '0'); } catch (e) {}
    apply();
  });
  apply();
})();
JS;
}

/* -------------------------------------------------------------------------
 * Internal link audit (orphans, authority, opportunities) from the graph
 * ---------------------------------------------------------------------- */

