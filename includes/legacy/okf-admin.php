<?php
/**
 * BotsBrief legacy module: admin menu, assets, settings, settings page, admin page, CSS.
 * Extracted verbatim from botsbrief.php (v1.3.0) during the v2 modular refactor.
 * No behaviour change. Functions keep their okfwp_* names; all are global.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/* -------------------------------------------------------------------------
 * Admin menu + page
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', function () {
	add_menu_page(
		'BotsBrief',
		'BotsBrief',
		'manage_options',
		'okf-for-wordpress',
		'okfwp_render_admin_page',
		'dashicons-share-alt',
		80
	);
	add_submenu_page( 'okf-for-wordpress', 'BotsBrief', 'Dashboard', 'manage_options', 'okf-for-wordpress', 'okfwp_render_admin_page' );
	add_submenu_page( 'okf-for-wordpress', 'BotsBrief Settings', 'Settings', 'manage_options', 'okf-settings', 'okfwp_render_settings_page' );
	add_submenu_page( 'okf-for-wordpress', 'BotsBrief Link Audit', 'Link Audit', 'manage_options', 'okf-link-audit', 'okfwp_render_audit_page' );
} );

add_action( 'admin_enqueue_scripts', 'okfwp_admin_assets' );

/** True only on the three BotsBrief admin screens. */
function okfwp_is_admin_page( $hook ) {
	foreach ( array( 'okf-for-wordpress', 'okf-settings', 'okf-link-audit' ) as $slug ) {
		if ( false !== strpos( (string) $hook, $slug ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Enqueue the admin CSS and (on the dashboard) the graph script + data.
 * Everything is attached to src-less registered handles via the inline
 * APIs, so nothing is printed as a raw <script>/<style> tag.
 */
function okfwp_admin_assets( $hook ) {
	if ( ! okfwp_is_admin_page( $hook ) ) {
		return;
	}

	wp_register_style( 'okfwp-admin', false, array(), OKFWP_VERSION );
	wp_enqueue_style( 'okfwp-admin' );
	wp_add_inline_style( 'okfwp-admin', okfwp_admin_css() );

	// The graph only renders on the dashboard (the top-level page).
	if ( 'toplevel_page_okf-for-wordpress' === $hook ) {
		$store = get_option( 'okfwp_bundle' );
		$graph = ( is_array( $store ) && isset( $store['graph'] ) ) ? $store['graph'] : array( 'nodes' => array(), 'edges' => array() );
		$built = okfwp_graph_build( $graph );
		$json  = wp_json_encode( $built['payload'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );

		wp_register_script( 'okfwp-graph', false, array(), OKFWP_VERSION, true );
		wp_enqueue_script( 'okfwp-graph' );
		wp_add_inline_script( 'okfwp-graph', 'window.OKFWP_GRAPH=' . $json . ';', 'before' );
		wp_add_inline_script( 'okfwp-graph', okfwp_graph_js() );
	}
}

/* -------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------- */

/** Default settings. */
function okfwp_default_settings() {
	return array(
		'post_types'   => array( 'post', 'page' ),
		'exclude_ids'  => array(),
		'skip_noindex'   => 1,
		'serve_llms_txt' => 1,
		'bundle_title' => '',
		'bundle_desc'  => '',
		'graph_cap'    => 150,
	);
}

/** Stored settings merged over the defaults. */
function okfwp_get_settings() {
	$s = get_option( 'okfwp_settings' );
	if ( ! is_array( $s ) ) {
		$s = array();
	}
	return array_merge( okfwp_default_settings(), $s );
}

/** Keep only real public post types, never attachments; fall back to post + page. */
function okfwp_valid_post_types( $wanted ) {
	$public = get_post_types( array( 'public' => true ) );
	unset( $public['attachment'] );
	$valid = array_values( array_intersect( array_map( 'sanitize_key', (array) $wanted ), array_keys( $public ) ) );
	return ! empty( $valid ) ? $valid : array( 'post', 'page' );
}

/** Is a post marked noindex by Rank Math or Yoast? */
function okfwp_is_noindex( $p ) {
	$rm = get_post_meta( $p->ID, 'rank_math_robots', true );
	if ( is_array( $rm ) && in_array( 'noindex', $rm, true ) ) {
		return true;
	}
	return '1' === (string) get_post_meta( $p->ID, '_yoast_wpseo_meta-robots-noindex', true );
}

/** Render the settings page. */
function okfwp_render_settings_page() {
	$saved = false;
	if ( isset( $_POST['okfwp_save_settings'] ) && check_admin_referer( 'okfwp_settings' ) ) {
		$pt  = ( isset( $_POST['post_types'] ) && is_array( $_POST['post_types'] ) ) ? array_map( 'sanitize_key', wp_unslash( $_POST['post_types'] ) ) : array();
		$ids = array();
		$raw = isset( $_POST['exclude_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['exclude_ids'] ) ) : '';
		foreach ( preg_split( '/[\s,]+/', (string) $raw ) as $tok ) {
			if ( is_numeric( $tok ) ) {
				$ids[] = (int) $tok;
			}
		}
		$settings = array(
			'post_types'   => okfwp_valid_post_types( $pt ),
			'exclude_ids'  => array_values( array_unique( $ids ) ),
			'skip_noindex'   => isset( $_POST['skip_noindex'] ) ? 1 : 0,
			'serve_llms_txt' => isset( $_POST['serve_llms_txt'] ) ? 1 : 0,
			'bundle_title' => sanitize_text_field( wp_unslash( isset( $_POST['bundle_title'] ) ? $_POST['bundle_title'] : '' ) ),
			'bundle_desc'  => sanitize_text_field( wp_unslash( isset( $_POST['bundle_desc'] ) ? $_POST['bundle_desc'] : '' ) ),
			'graph_cap'    => max( 10, min( 1000, isset( $_POST['graph_cap'] ) ? absint( wp_unslash( $_POST['graph_cap'] ) ) : 150 ) ),
		);
		update_option( 'okfwp_settings', $settings );
		okfwp_store_bundle();
		$saved = true;
	}

	$s    = okfwp_get_settings();
	$site = wp_parse_url( home_url(), PHP_URL_HOST );

	echo '<div class="wrap okfwp">';
	// Admin CSS is enqueued via okfwp_admin_assets (admin_enqueue_scripts).
	echo okfwp_admin_header( OKFWP_VERSION ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted internal markup

	if ( $saved ) {
		echo '<div class="notice notice-success is-dismissible"><p>Settings saved and bundle regenerated.</p></div>';
	}

	echo '<form method="post"><div class="okfwp-card" style="max-width:760px">';
	wp_nonce_field( 'okfwp_settings' );

	// Post types.
	echo '<div class="okfwp-field"><span class="head">Content to include</span><div class="okfwp-checks">';
	$types = get_post_types( array( 'public' => true ), 'objects' );
	unset( $types['attachment'] );
	foreach ( $types as $key => $obj ) {
		echo '<label><input type="checkbox" name="post_types[]" value="' . esc_attr( $key ) . '"' . checked( in_array( $key, $s['post_types'], true ), true, false ) . '> ' . esc_html( $obj->labels->name ) . ' <code>' . esc_html( $key ) . '</code></label>';
	}
	echo '</div><p class="desc">Which post types become OKF concepts. Only published items are ever included.</p></div>';

	// Exclude IDs.
	echo '<div class="okfwp-field"><label class="head" for="okfwp-exclude">Exclude specific posts or pages</label>';
	echo '<input type="text" id="okfwp-exclude" class="regular-text" name="exclude_ids" value="' . esc_attr( implode( ', ', $s['exclude_ids'] ) ) . '" placeholder="e.g. 12, 48, 109">';
	echo '<p class="desc">Comma separated post IDs to leave out. A post ID is the number in its edit URL.</p></div>';

	// Skip noindex.
	echo '<div class="okfwp-field"><label><input type="checkbox" name="skip_noindex" value="1"' . ( $s['skip_noindex'] ? ' checked' : '' ) . '> Skip content marked noindex</label>';
	echo '<p class="desc">Leaves out anything set to noindex in Rank Math or Yoast, so AI agents only see what you let search engines see.</p></div>';

	// llms.txt.
	echo '<div class="okfwp-field"><label><input type="checkbox" name="serve_llms_txt" value="1"' . checked( ! empty( $s['serve_llms_txt'] ), true, false ) . '> Serve an llms.txt file</label>';
	echo '<p class="desc">Publishes an llms.txt at your site root that points AI agents at your content and the OKF bundle, and adds a discovery hint to your pages. Turn it off if another plugin already provides llms.txt.</p></div>';

	// Bundle title.
	echo '<div class="okfwp-field"><label class="head" for="okfwp-title">Bundle title</label>';
	echo '<input type="text" id="okfwp-title" class="regular-text" name="bundle_title" value="' . esc_attr( $s['bundle_title'] ) . '" placeholder="Knowledge Bundle for ' . esc_attr( $site ) . '">';
	echo '<p class="desc">The heading at the top of <code>index.md</code>. Leave blank for the default.</p></div>';

	// Bundle description.
	echo '<div class="okfwp-field"><label class="head" for="okfwp-desc">Bundle description</label>';
	echo '<textarea id="okfwp-desc" class="large-text" rows="2" name="bundle_desc" placeholder="An OKF v0.1 bundle generated from ' . esc_attr( $site ) . '.">' . esc_textarea( $s['bundle_desc'] ) . '</textarea>';
	echo '<p class="desc">A line under the title telling agents what this bundle is. Leave blank for the default.</p></div>';

	// Graph cap.
	echo '<div class="okfwp-field"><label class="head" for="okfwp-cap">Graph node limit</label>';
	echo '<input type="number" id="okfwp-cap" class="small-text" name="graph_cap" min="10" max="1000" value="' . esc_attr( (int) $s['graph_cap'] ) . '">';
	echo '<p class="desc">How many concepts the dashboard graph draws at once, most connected first. The full set is always in the bundle.</p></div>';

	echo '<p><button class="button button-primary" name="okfwp_save_settings" value="1">Save settings</button></p>';
	echo '</div></form></div>';
}

function okfwp_render_admin_page() {
	$home    = home_url( '/' );
	$version = esc_html( OKFWP_VERSION );

	// Regenerate on demand, otherwise show the stored bundle.
	if ( isset( $_POST['okfwp_generate'] ) && check_admin_referer( 'okfwp_generate' ) ) {
		$store = okfwp_store_bundle();
	} else {
		$store = get_option( 'okfwp_bundle' );
	}

	// Older bundles were stored without the graph; refresh once so the map shows.
	if ( is_array( $store ) && ! empty( $store['files'] ) && empty( $store['graph'] ) ) {
		$store = okfwp_store_bundle();
	}

	$index_url = esc_url( $home . 'okf/' );
	$fallback  = esc_url( add_query_arg( 'okf', 'index.md', $home ) );

	echo '<div class="wrap okfwp">';
	// Admin CSS is enqueued via okfwp_admin_assets (admin_enqueue_scripts).
	echo okfwp_admin_header( $version ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted internal markup

	// Knowledge graph visualisation (full width).
	if ( is_array( $store ) && ! empty( $store['graph']['nodes'] ) ) {
		echo okfwp_admin_graph( $store['graph'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted internal markup (escaped within)
	}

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
	echo '<a class="okfwp-url okfwp-mono" href="' . esc_url( $index_url ) . '" target="_blank" rel="noopener">' . esc_html( $index_url ) . '</a>';
	echo '<p class="okfwp-note">On sites without pretty permalinks, use this address instead:</p>';
	echo '<a class="okfwp-url okfwp-mono" href="' . esc_url( $fallback ) . '" target="_blank" rel="noopener">' . esc_html( $fallback ) . '</a>';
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
	$x_icon  = '<svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>';
	$li_icon = '<svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.225 0z"/></svg>';
	echo '<p class="okfwp-social">';
	echo '<a href="https://x.com/suganthan" target="_blank" rel="noopener" title="X" aria-label="Suganthan on X">' . $x_icon . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static hardcoded SVG icon
	echo '<a href="https://www.linkedin.com/in/suganthan-mohanadasan/" target="_blank" rel="noopener" title="LinkedIn" aria-label="Suganthan on LinkedIn">' . $li_icon . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static hardcoded SVG icon
	echo '</p>';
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

	echo '<p class="okfwp-foot okfwp-mono">BotsBrief v' . esc_html( $version ) . ' &middot; Built by Suganthan Mohanadasan &middot; GPL v2 or later</p>';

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
		. '<div><p class="okfwp-kicker okfwp-mono">$ botsbrief serve</p>'
		. '<h1 class="okfwp-title">BotsBrief</h1>'
		. '<p class="okfwp-tag">Agent-ready bundles in the Open Knowledge Format, generated from your published content and served live at <code>/okf/</code>.</p></div>'
		. '<span class="okfwp-ver okfwp-mono">v' . esc_html( $version ) . '</span></div>';
}

/** Scoped admin styling, in the site accent. Enqueued via wp_add_inline_style. */
function okfwp_admin_css() {
	return <<<'CSS'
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
.okfwp-graph-card>h2:first-child{margin-top:0}
.okfwp-graph{width:100%;height:420px;display:block;background:#0f1115;border:1px solid #2a2f3a;border-radius:10px;margin-top:6px;cursor:grab;touch-action:none}
.okfwp-graph:active{cursor:grabbing}
.okfwp-legend{display:flex;gap:18px;flex-wrap:wrap;margin:11px 2px 0;font-size:12px;color:#646970}
.okfwp-legend span{display:inline-flex;align-items:center;gap:6px}
.okfwp-dot{display:inline-block;width:10px;height:10px;border-radius:50%}
.okfwp-social{display:flex;gap:14px;margin:14px 0 0;align-items:center}
.okfwp-social a{display:inline-flex;color:#50575e}
.okfwp-social a:hover{color:#2c5e9c}
.okfwp-social svg{display:block;width:18px;height:18px}
.okfwp-graph-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:6px}
.okfwp-graph-head h2{margin:0}
.okfwp-graph-actions{display:flex;gap:6px;align-items:center}
.okfwp-graph-tools{display:flex;gap:6px;align-items:center}
.okfwp-graph-tools .button{min-width:34px;text-align:center}
.okfwp-graph-tools #okfwp-zin,.okfwp-graph-tools #okfwp-zout{font-size:16px}
.okfwp-field{margin:0 0 22px}
.okfwp-field .head{display:block;font-weight:600;margin:0 0 6px}
.okfwp-field .desc{color:#646970;font-size:12px;margin:6px 0 0}
.okfwp-checks label{display:block;margin:5px 0}
.okfwp-checks code,.okfwp-field code{font-size:12px}
.okfwp-table{width:100%;border-collapse:collapse;font-size:13px;margin:6px 0 0}
.okfwp-table th{text-align:left;font-weight:600;color:#646970;border-bottom:1px solid #dcdcde;padding:6px 10px;font-size:11px;text-transform:uppercase;letter-spacing:.04em}
.okfwp-table td{border-bottom:1px solid #f0f0f1;padding:7px 10px;vertical-align:top}
.okfwp-table td a{text-decoration:none;font-weight:600}
.okfwp-h3{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#8c8f94;margin:18px 0 6px}
.okfwp-opps{list-style:none;margin:0;padding:0}
.okfwp-opps li{padding:8px 0;border-bottom:1px solid #f0f0f1;font-size:13px;line-height:1.5}
.okfwp-opps li:last-child{border-bottom:none}
.okfwp-opps a{text-decoration:none;font-weight:600}
.okfwp-dim{color:#8c8f94}
.okfwp-help{display:inline-flex;align-items:center;justify-content:center;width:15px;height:15px;border-radius:50%;border:1px solid #b4b9bf;color:#787c82;font-size:10px;font-weight:700;font-style:italic;line-height:1;cursor:help;vertical-align:middle;margin-left:6px}
.okfwp-table th[title]{cursor:help;text-decoration:underline dotted #c4c8cc;text-underline-offset:3px}
CSS;
}

