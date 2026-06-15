<?php
/**
 * Plugin Name:       BotsBrief
 * Plugin URI:        https://botsbrief.com/
 * Description:       Generate and auto-serve an Open Knowledge Format (OKF) bundle of your content for AI agents at /okf/.
 * Version:           1.3.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Suganthan Mohanadasan
 * Author URI:        https://suganthan.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       botsbrief
 */

// Block direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OKFWP_VERSION', '1.3.0' );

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

/** Compute the capped graph payload + the human note. Shared by the data
 * script (enqueued) and the card markup, so the two always agree. */
function okfwp_graph_build( $graph ) {
	$settings = okfwp_get_settings();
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
		$note = 'Showing the ' . (int) $shown . ' most connected of ' . (int) $total . ' concepts. The full set is always in your bundle.';
	} else {
		$linktext = $links > 0 ? ( (int) $links . ' internal ' . ( 1 === $links ? 'link' : 'links' ) ) : 'no internal links yet';
		$note     = (int) $shown . ' concepts and ' . $linktext . '.';
	}
	$note .= ' Drag a node, scroll to zoom, drag the background to pan, click a node to open the page.';

	return array( 'payload' => $payload, 'note' => $note );
}

/** The knowledge graph card markup. The data payload and viz script are
 * enqueued in okfwp_admin_assets, so this function prints no inline scripts. */
function okfwp_admin_graph( $graph ) {
	$built = okfwp_graph_build( $graph );
	$note  = $built['note'];

	$html  = '<div class="okfwp-card okfwp-graph-card">';
	$html .= '<div class="okfwp-graph-head"><h2>Your knowledge graph</h2><div class="okfwp-graph-actions">';
	$html .= '<div class="okfwp-graph-tools" id="okfwp-graph-tools">';
	$html .= '<button type="button" class="button" id="okfwp-zout" title="Zoom out" aria-label="Zoom out">&minus;</button>';
	$html .= '<button type="button" class="button" id="okfwp-zin" title="Zoom in" aria-label="Zoom in">+</button>';
	$html .= '<button type="button" class="button" id="okfwp-zreset">Reset</button>';
	$html .= '</div>';
	$html .= '<button type="button" class="button" id="okfwp-toggle">Hide</button>';
	$html .= '</div></div>';
	$html .= '<p class="okfwp-note">' . esc_html( $note ) . '</p>';
	$html .= '<div id="okfwp-graph-wrap">';
	$html .= '<svg id="okfwp-graph" class="okfwp-graph" role="img" aria-label="Knowledge graph of your content"></svg>';
	$html .= '<div class="okfwp-legend">';
	$html .= '<span><i class="okfwp-dot" style="background:#5291d7"></i> Post</span>';
	$html .= '<span><i class="okfwp-dot" style="background:#8ab4e8"></i> Page</span>';
	$html .= '<span><i class="okfwp-dot" style="background:#3f5b86"></i> Internal link</span>';
	$html .= '</div></div>';
	return $html;
}

/** Self-contained force-directed graph renderer (vanilla JS, no dependencies). */
function okfwp_graph_js() {
	return <<<'JS'
window.okfwpInitGraph = function () {
  if (window.__okfwpGraphReady) { return; }
  var data = window.OKFWP_GRAPH;
  var svg = document.getElementById('okfwp-graph');
  if (!svg || !data || !data.nodes || !data.nodes.length) { return; }
  window.__okfwpGraphReady = true;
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
  marker.setAttribute('id', 'okfwp-arrow');
  marker.setAttribute('viewBox', '0 0 10 10');
  marker.setAttribute('refX', '9'); marker.setAttribute('refY', '5');
  marker.setAttribute('markerWidth', '6'); marker.setAttribute('markerHeight', '6');
  marker.setAttribute('orient', 'auto-start-reverse');
  var mpath = document.createElementNS(NS, 'path');
  mpath.setAttribute('d', 'M0 0L10 5L0 10z'); mpath.setAttribute('fill', '#3f5b86');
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
    ln.setAttribute('marker-end', 'url(#okfwp-arrow)');
    gE.appendChild(ln); return ln;
  });

  nodes.forEach(function (n) {
    var g = document.createElementNS(NS, 'g');
    g.setAttribute('cursor', n.url ? 'pointer' : 'grab');
    var c = document.createElementNS(NS, 'circle');
    c.setAttribute('r', radius(n));
    c.setAttribute('fill', n.type === 'Page' ? '#8ab4e8' : '#5291d7');
    c.setAttribute('stroke', '#0f1115'); c.setAttribute('stroke-width', '1.5');
    var t = document.createElementNS(NS, 'text');
    t.textContent = n.title.length > 26 ? n.title.slice(0, 24) + '…' : n.title;
    t.setAttribute('fill', '#c9d4e0'); t.setAttribute('font-size', '11');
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
  var bIn = document.getElementById('okfwp-zin');
  var bOut = document.getElementById('okfwp-zout');
  var bReset = document.getElementById('okfwp-zreset');
  if (bIn) { bIn.addEventListener('click', function () { zoomBy(1.25); }); }
  if (bOut) { bOut.addEventListener('click', function () { zoomBy(1 / 1.25); }); }
  if (bReset) { bReset.addEventListener('click', function () { fitView(); }); }

  function reheat() { var f = 0; (function r() { tick(); paint(); if (f++ < 60) { requestAnimationFrame(r); } })(); }

  var k; for (k = 0; k < 350; k++) { tick(); }
  paint(); fitView();
};

(function () {
  var data = window.OKFWP_GRAPH || { nodes: [] };
  var wrap = document.getElementById('okfwp-graph-wrap');
  var tools = document.getElementById('okfwp-graph-tools');
  var btn = document.getElementById('okfwp-toggle');
  if (!wrap || !btn) { return; }
  var key = 'okfwp_graph_open';
  var pref = null;
  try { pref = window.localStorage.getItem(key); } catch (e) {}
  var open = pref === null ? (data.nodes.length <= 150) : (pref === '1');
  function apply() {
    wrap.style.display = open ? '' : 'none';
    if (tools) { tools.style.display = open ? '' : 'none'; }
    btn.textContent = open ? 'Hide' : 'Show';
    if (open) { window.okfwpInitGraph(); }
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

/**
 * Analyse the internal-link graph the bundle already builds.
 * Returns per-node metrics (inbound, outbound, PageRank), orphans, and
 * opportunities (pairs that share a tag but do not link to each other).
 */
function okfwp_link_audit( $graph ) {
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
function okfwp_audit_link( $node ) {
	$pid   = isset( $node['post_id'] ) ? (int) $node['post_id'] : 0;
	$title = esc_html( isset( $node['title'] ) ? $node['title'] : '' );
	if ( ! $pid ) {
		return $title;
	}
	return '<a href="' . esc_url( admin_url( 'post.php?post=' . $pid . '&action=edit' ) ) . '">' . $title . '</a>';
}

/** A small circled-i marker with a hover tooltip. Returns escaped HTML. */
function okfwp_help( $text ) {
	return '<span class="okfwp-help" title="' . esc_attr( $text ) . '">i</span>';
}

/** A small metric table (page, links in, links out, authority). Returns escaped HTML. */
function okfwp_audit_metric_table( $rows ) {
	$h = '<table class="okfwp-table"><thead><tr><th>Page</th><th title="How many of your other pages link to this one. More is better.">Links in</th><th title="How many other pages this one links to.">Links out</th><th title="Internal link weight, the same idea as Google PageRank but for your own site. Higher is stronger.">Authority</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$h .= '<tr><td>' . okfwp_audit_link( $r ) . '</td><td>' . (int) $r['inbound'] . '</td><td>' . (int) $r['outbound'] . '</td><td class="okfwp-mono">' . esc_html( number_format( (float) $r['rank'], 4 ) ) . '</td></tr>';
	}
	$h .= '</tbody></table>';
	return $h;
}

/** Build the audit page body. Returns escaped HTML. */
function okfwp_audit_body( $audit ) {
	$avg = $audit['concepts'] > 0 ? round( $audit['edges'] / $audit['concepts'], 1 ) : 0;

	$orphans_csv = esc_url( add_query_arg( array( 'action' => 'okfwp_audit_export', 'report' => 'orphans', '_wpnonce' => wp_create_nonce( 'okfwp_audit_export' ) ), admin_url( 'admin-post.php' ) ) );
	$opps_csv    = esc_url( add_query_arg( array( 'action' => 'okfwp_audit_export', 'report' => 'opportunities', '_wpnonce' => wp_create_nonce( 'okfwp_audit_export' ) ), admin_url( 'admin-post.php' ) ) );

	$h  = '<div class="okfwp-card">';
	$h .= '<h2>Internal link audit' . okfwp_help( 'Internal links are links from one of your pages to another. This screen finds pages that are hard to reach, pages that need more links, and easy links you could add.' ) . '</h2>';
	$h .= '<p class="okfwp-note">What the link graph behind your OKF bundle reveals. It counts links inside your published content, not menus, widgets, or related-post blocks. ' . (int) $audit['concepts'] . ' concepts, ' . (int) $audit['edges'] . ' internal links.</p>';
	$h .= '<div class="okfwp-stats">';
	$h .= '<div class="okfwp-stat" title="Pages with no internal link pointing to them"><div class="n okfwp-mono">' . count( $audit['orphans'] ) . '</div><div class="l">Orphans</div></div>';
	$h .= '<div class="okfwp-stat" title="Average internal links per page across the site"><div class="n okfwp-mono">' . esc_html( (string) $avg ) . '</div><div class="l">Avg links per page</div></div>';
	$h .= '<div class="okfwp-stat" title="Related pages that do not link to each other yet"><div class="n okfwp-mono">' . count( $audit['opps'] ) . '</div><div class="l">Opportunities</div></div>';
	$h .= '</div></div>';

	$h .= '<div class="okfwp-card"><h2>Orphan pages' . okfwp_help( 'A page with no internal links pointing to it. Harder for readers and search engines to reach. Fix it by adding a link from a related post.' ) . '</h2>';
	$h .= '<p class="okfwp-note">Nothing in your content links to these, so they are the hardest pages for readers and agents to reach. Add a link to each from a related post.</p>';
	if ( empty( $audit['orphans'] ) ) {
		$h .= '<p class="okfwp-note">None. Every page has at least one internal link pointing to it.</p>';
	} else {
		$h .= '<p style="margin:0 0 12px"><a class="button" href="' . $orphans_csv . '">Download orphans (CSV)</a></p>';
		$h .= '<table class="okfwp-table"><thead><tr><th>Page</th><th>Type</th><th title="How many other pages this one links to.">Links out</th></tr></thead><tbody>';
		foreach ( $audit['orphans'] as $r ) {
			$h .= '<tr><td>' . okfwp_audit_link( $r ) . '</td><td>' . esc_html( $r['type'] ) . '</td><td>' . (int) $r['outbound'] . '</td></tr>';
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

	$h .= '<div class="okfwp-card"><h2>Internal authority' . okfwp_help( 'How strongly your own site points to each page, scored with the same method as Google PageRank but using only your internal links. Higher means stronger.' ) . '</h2>';
	$h .= '<p class="okfwp-note">Low scores are pages your site barely links to, so they need more links pointing in. High scores are your hubs, where most of your internal links lead. The score weighs who links to a page, not just how many.</p>';
	$h .= '<h3 class="okfwp-h3">Weakest, link to these</h3>';
	$h .= okfwp_audit_metric_table( $weakest );
	$h .= '<h3 class="okfwp-h3">Hubs</h3>';
	$h .= okfwp_audit_metric_table( $hubs );
	$h .= '</div>';

	$h .= '<div class="okfwp-card"><h2>Link opportunities' . okfwp_help( 'Two pages that cover the same topic (they share a tag or category) but do not link to each other yet. Adding a link between them helps readers and search engines.' ) . '</h2>';
	$h .= '<p class="okfwp-note">Pairs of pages that share a tag or category but do not link to each other yet. The quickest internal links to add.</p>';
	if ( empty( $audit['opps'] ) ) {
		$h .= '<p class="okfwp-note">None found. Either everything related is already linked, or your posts need tags and categories for this to work.</p>';
	} else {
		$h .= '<p style="margin:0 0 12px"><a class="button" href="' . $opps_csv . '">Download opportunities (CSV)</a></p>';
		$h .= '<ul class="okfwp-opps">';
		foreach ( array_slice( $audit['opps'], 0, 50 ) as $o ) {
			$h .= '<li>' . okfwp_audit_link( $o['a'] ) . ' <span class="okfwp-dim">and</span> ' . okfwp_audit_link( $o['b'] ) . ' <span class="okfwp-dim">both cover</span> ' . esc_html( implode( ', ', $o['shared'] ) ) . '</li>';
		}
		$h .= '</ul>';
		if ( count( $audit['opps'] ) > 50 ) {
			$h .= '<p class="okfwp-note">Showing the top 50 by shared tags out of ' . (int) count( $audit['opps'] ) . '.</p>';
		}
	}
	$h .= '</div>';

	return $h;
}

/** Render the Link Audit admin page. */
function okfwp_render_audit_page() {
	$store = get_option( 'okfwp_bundle' );
	$needs = ! is_array( $store ) || empty( $store['graph']['nodes'] );
	if ( ! $needs ) {
		$first = reset( $store['graph']['nodes'] );
		if ( ! is_array( $first ) || ! isset( $first['post_id'] ) ) {
			$needs = true; // older bundle built before the audit fields existed
		}
	}
	if ( $needs ) {
		$store = okfwp_store_bundle();
	}

	$audit = okfwp_link_audit( $store['graph'] );

	echo '<div class="wrap okfwp">';
	// Admin CSS is enqueued via okfwp_admin_assets (admin_enqueue_scripts).
	echo okfwp_admin_header( OKFWP_VERSION ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted internal markup
	echo okfwp_audit_body( $audit ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_html/esc_url/intval internally
	echo '</div>';
}

/** Export an audit list (orphans or opportunities) as a CSV download. */
add_action( 'admin_post_okfwp_audit_export', 'okfwp_audit_export' );
function okfwp_audit_export() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Insufficient permissions.' );
	}
	check_admin_referer( 'okfwp_audit_export' );

	$report = ( isset( $_GET['report'] ) && 'opportunities' === sanitize_key( wp_unslash( $_GET['report'] ) ) ) ? 'opportunities' : 'orphans';

	$store = get_option( 'okfwp_bundle' );
	$needs = ! is_array( $store ) || empty( $store['graph']['nodes'] );
	if ( ! $needs ) {
		$first = reset( $store['graph']['nodes'] );
		if ( ! is_array( $first ) || ! isset( $first['post_id'] ) ) {
			$needs = true;
		}
	}
	if ( $needs ) {
		$store = okfwp_store_bundle();
	}
	$audit = okfwp_link_audit( $store['graph'] );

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

/**
 * Build the whole OKF bundle from published posts + pages.
 * Returns [ 'files' => [ ['path','content'], ... ], 'graph' => [...], 'stats' => [...] ].
 */
function okfwp_build_bundle() {
	$settings = okfwp_get_settings();
	$query    = new WP_Query( array(
		'post_type'      => okfwp_valid_post_types( $settings['post_types'] ),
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
		return empty( $settings['skip_noindex'] ) || ! okfwp_is_noindex( $p );
	} ) );

	// First pass: assign a stable concept id (filename) per post and map post ID -> id.
	$used          = array( 'index' => true, 'log' => true ); // reserve OKF root filenames
	$id_by_postid  = array();
	$concepts      = array();
	foreach ( $posts as $p ) {
		$id                       = okfwp_safe_id( $p->post_name ? $p->post_name : ( 'post-' . $p->ID ), $used );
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
		$desc  = okfwp_description( $p );
		$tags  = okfwp_tags( $p );
		$ts    = get_post_modified_time( 'c', true, $p ); // ISO 8601, UTC

		$body = okfwp_html_to_markdown( apply_filters( 'the_content', $p->post_content ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- intentionally applying WordPress core's the_content filter
		$body = okfwp_link_graph( $body, $c['id'], $id_by_postid, $edges );

		$fm      = okfwp_frontmatter( $type, $title, $desc, $c['permalink'], $tags, $ts );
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

	$files[] = array( 'path' => 'index.md', 'content' => okfwp_index_md( $entries ) );
	$log     = okfwp_log_md( $entries );
	if ( $log ) {
		$files[] = array( 'path' => 'log.md', 'content' => $log );
	}

	return array(
		'files' => $files,
		'graph' => array( 'nodes' => $nodes, 'edges' => $edges ),
		'stats' => array( 'posts' => count( $posts ), 'concepts' => count( $nodes ), 'edges' => count( $edges ) ),
		'llms'  => okfwp_llms_txt( $llms_pages, $llms_posts ),
	);
}

/** Build the llms.txt content: site name, blurb, bundle pointer, pages, posts. */
function okfwp_llms_txt( $pages, $posts ) {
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
function okfwp_description( $p ) {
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

/**
 * Rewrite internal links to <id>.md and collect graph edges (by reference).
 * Links are resolved through url_to_postid() so any form survives: pretty or
 * plain permalinks, relative paths, trailing slash or not, http or https.
 */
function okfwp_link_graph( $body, $source_id, $id_by_postid, &$edges ) {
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
	$site     = wp_parse_url( home_url(), PHP_URL_HOST );
	$settings = okfwp_get_settings();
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
		'graph'     => $bundle['graph'],
		'stats'     => $bundle['stats'],
		'llms'      => isset( $bundle['llms'] ) ? $bundle['llms'] : '',
		'generated' => gmdate( 'Y-m-d H:i:s' ),
	);
	update_option( 'okfwp_bundle', $store, false ); // do not autoload; it can be large
	return $store;
}

/** Pretty URLs: /okf/ and /okf/<file>.md route to the okf query var. */
function okfwp_add_rewrite_rules() {
	add_rewrite_rule( '^okf/?$', 'index.php?okf=index.md', 'top' );
	add_rewrite_rule( '^okf/([A-Za-z0-9._-]+)/?$', 'index.php?okf=$matches[1]', 'top' );
	add_rewrite_rule( '^llms\.txt$', 'index.php?okf_llms=1', 'top' );
}
add_action( 'init', function () {
	okfwp_add_rewrite_rules();
	// Flush once per version, so the /okf/ rules self-heal if the activation
	// flush was missed (manual file install, update over FTP, cached rules).
	if ( get_option( 'okfwp_rewrite_version' ) !== OKFWP_VERSION ) {
		flush_rewrite_rules();
		update_option( 'okfwp_rewrite_version', OKFWP_VERSION );
	}
} );

/** Make ?okf= a recognised query variable (works even without pretty permalinks). */
add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'okf';
	$vars[] = 'okf_llms';
	return $vars;
} );

/** Tell agents a Markdown bundle exists, via a discovery hint in the page head. */
add_action( 'wp_head', function () {
	$settings = okfwp_get_settings();
	if ( empty( $settings['serve_llms_txt'] ) ) {
		return;
	}
	echo '<link rel="alternate" type="text/markdown" href="' . esc_url( home_url( '/okf/index.md' ) ) . '" title="Open Knowledge Format bundle">' . "\n";
} );

/** Serve a bundle file when the okf query var is present. */
add_action( 'template_redirect', 'okfwp_maybe_serve', 0 ); // before redirect_canonical (10), so .md files do not get slash-redirected
function okfwp_maybe_serve() {
	if ( get_query_var( 'okf_llms' ) ) {
		$settings = okfwp_get_settings();
		if ( empty( $settings['serve_llms_txt'] ) ) {
			return; // feature off; let WordPress handle the request normally
		}
		$store = get_option( 'okfwp_bundle' );
		if ( ! is_array( $store ) || ! isset( $store['llms'] ) ) {
			$store = okfwp_store_bundle();
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=UTF-8' );
		header( 'X-Robots-Tag: all', true );
		header( 'Cache-Control: public, max-age=300' );
		echo $store['llms']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain-text llms.txt response body
		exit;
	}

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
	echo $store['files'][ $file ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- raw markdown is the response body by design (text/markdown)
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
