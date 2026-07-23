<?php
/**
 * BotsBrief legacy module: admin menu, assets, settings, settings page, admin page, CSS.
 * Extracted verbatim from botsbrief.php (v1.3.0) during the v2 modular refactor.
 * No behaviour change. Functions keep their botsbrief_* names; all are global.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/* -------------------------------------------------------------------------
 * Admin menu, assets, and the SPA mount are owned by BotsBrief_Admin
 * (includes/class-bb-admin.php). This file keeps the legacy render functions
 * (Tools, Experimental, Settings), the admin CSS, and the settings store.
 * ---------------------------------------------------------------------- */

/* -------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------- */

/** Default settings. */
function botsbrief_default_settings() {
	return array(
		'post_types'   => array( 'post', 'page' ),
		'exclude_ids'  => array(),
		'skip_noindex'   => 1,
		'serve_llms_txt' => 1,
		'bundle_title' => '',
		'bundle_desc'  => '',
		'graph_cap'    => 150,
		'enable_markdown' => 0,
		'enable_mcp'      => 0,
		'enable_webmcp'   => 0,
		// Grade. Kept separate from the OKF bundle's post_types: grading is the
		// core product, the bundle an experimental feature, so they decouple.
		'grade_post_types' => array( 'post', 'page' ),
		'grade_ua'         => 'gptbot',
	);
}

/** Stored settings merged over the defaults. */
function botsbrief_get_settings() {
	$s = get_option( 'botsbrief_settings' );
	if ( ! is_array( $s ) ) {
		$s = array();
	}
	return array_merge( botsbrief_default_settings(), $s );
}

/** Keep only real public post types, never attachments; fall back to post + page. */
function botsbrief_valid_post_types( $wanted ) {
	$public = get_post_types( array( 'public' => true ) );
	unset( $public['attachment'] );
	$valid = array_values( array_intersect( array_map( 'sanitize_key', (array) $wanted ), array_keys( $public ) ) );
	return ! empty( $valid ) ? $valid : array( 'post', 'page' );
}

/** A known fetching-bot slug, or 'gptbot' if the value is not one we can simulate. */
function botsbrief_valid_bot_slug( $slug ) {
	$slug = sanitize_key( $slug );
	return isset( botsbrief_fetching_bots()[ $slug ] ) ? $slug : 'gptbot';
}

/** The full User-Agent string the grade self-fetch should send (configured bot, GPTBot fallback). */
function botsbrief_grade_ua() {
	$s  = botsbrief_get_settings();
	$ua = botsbrief_bot_ua( isset( $s['grade_ua'] ) ? $s['grade_ua'] : 'gptbot' );
	return '' !== $ua ? $ua : BotsBrief_Fetcher::DEFAULT_UA;
}

/** Is a post marked noindex by Rank Math or Yoast? */
function botsbrief_is_noindex( $p ) {
	$rm = get_post_meta( $p->ID, 'rank_math_robots', true );
	if ( is_array( $rm ) && in_array( 'noindex', $rm, true ) ) {
		return true;
	}
	return '1' === (string) get_post_meta( $p->ID, '_yoast_wpseo_meta-robots-noindex', true );
}

/**
 * Render the Settings page: a tabbed shell. Grading (the core product: which
 * post types to grade and the crawler to simulate) is the default tab; the OKF
 * bundle configuration is the second. Each tab saves independently, merging over
 * the stored settings so the other tab's keys and the agent toggles survive.
 */
function botsbrief_render_settings_page() {
	$tabs  = array( 'grade' => 'Grading', 'okf' => 'OKF Bundle' );
	$saved = false;
	$tab   = null;

	// Grade settings save (post types to grade + the crawler UA to simulate).
	if ( isset( $_POST['botsbrief_save_grade_settings'] ) && check_admin_referer( 'botsbrief_grade_settings' ) ) {
		$gpt = ( isset( $_POST['grade_post_types'] ) && is_array( $_POST['grade_post_types'] ) ) ? array_map( 'sanitize_key', wp_unslash( $_POST['grade_post_types'] ) ) : array();
		$ua  = isset( $_POST['grade_ua'] ) ? sanitize_key( wp_unslash( $_POST['grade_ua'] ) ) : 'gptbot';
		update_option(
			'botsbrief_settings',
			array_merge(
				botsbrief_get_settings(),
				array(
					'grade_post_types' => botsbrief_valid_post_types( $gpt ),
					'grade_ua'         => botsbrief_valid_bot_slug( $ua ),
				)
			)
		);
		$saved = true;
		$tab   = 'grade';
	}

	// OKF bundle settings save.
	if ( isset( $_POST['botsbrief_save_settings'] ) && check_admin_referer( 'botsbrief_settings' ) ) {
		$pt  = ( isset( $_POST['post_types'] ) && is_array( $_POST['post_types'] ) ) ? array_map( 'sanitize_key', wp_unslash( $_POST['post_types'] ) ) : array();
		$ids = array();
		$raw = isset( $_POST['exclude_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['exclude_ids'] ) ) : '';
		foreach ( preg_split( '/[\s,]+/', (string) $raw ) as $tok ) {
			if ( is_numeric( $tok ) ) {
				$ids[] = (int) $tok;
			}
		}
		$settings = array(
			'post_types'   => botsbrief_valid_post_types( $pt ),
			'exclude_ids'  => array_values( array_unique( $ids ) ),
			'skip_noindex'   => isset( $_POST['skip_noindex'] ) ? 1 : 0,
			'serve_llms_txt' => isset( $_POST['serve_llms_txt'] ) ? 1 : 0,
			'bundle_title' => sanitize_text_field( wp_unslash( isset( $_POST['bundle_title'] ) ? $_POST['bundle_title'] : '' ) ),
			'bundle_desc'  => sanitize_text_field( wp_unslash( isset( $_POST['bundle_desc'] ) ? $_POST['bundle_desc'] : '' ) ),
			'graph_cap'    => max( 10, min( 1000, isset( $_POST['graph_cap'] ) ? absint( wp_unslash( $_POST['graph_cap'] ) ) : 150 ) ),
		);
		// Merge over current settings so the grade settings and the agent toggles
		// (saved elsewhere) are not wiped when the OKF form is saved.
		update_option( 'botsbrief_settings', array_merge( botsbrief_get_settings(), $settings ) );
		botsbrief_store_bundle();
		$saved = true;
		$tab   = 'okf';
	}

	if ( null === $tab ) {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'grade'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	if ( ! isset( $tabs[ $tab ] ) ) {
		$tab = 'grade';
	}

	$s = botsbrief_get_settings();

	echo '<div class="wrap botsbrief">';
	// Admin CSS is enqueued by BotsBrief_Admin::assets (admin_enqueue_scripts).
	echo botsbrief_admin_header( 'Settings', 'Configure BotsBrief: what gets graded, the crawler it simulates, and the OKF bundle.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted internal markup
	echo botsbrief_admin_tabs( 'botsbrief-settings', $tabs, $tab ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped internally

	if ( $saved ) {
		$msg = ( 'okf' === $tab ) ? 'Settings saved and bundle regenerated.' : 'Grading settings saved.';
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
	}

	if ( 'okf' === $tab ) {
		botsbrief_render_okf_settings_form( $s );
	} else {
		botsbrief_render_grade_settings_form( $s );
	}

	botsbrief_admin_footer();
	echo '</div>'; // .wrap
}

/** The Grading tab: which published post types BotsBrief grades, and the crawler it simulates. */
function botsbrief_render_grade_settings_form( $s ) {
	echo '<form method="post"><div class="botsbrief-card" style="max-width:760px">';
	wp_nonce_field( 'botsbrief_grade_settings' );

	// Post types to grade (separate from the OKF bundle's content list).
	echo '<div class="botsbrief-field"><span class="head">Post types to grade</span><div class="botsbrief-checks">';
	$types    = get_post_types( array( 'public' => true ), 'objects' );
	unset( $types['attachment'] );
	$selected = ! empty( $s['grade_post_types'] ) ? (array) $s['grade_post_types'] : array( 'post', 'page' );
	foreach ( $types as $key => $obj ) {
		echo '<label><input type="checkbox" name="grade_post_types[]" value="' . esc_attr( $key ) . '"' . checked( in_array( $key, $selected, true ), true, false ) . '> ' . esc_html( $obj->labels->name ) . ' <code>' . esc_html( $key ) . '</code></label>';
	}
	echo '</div><p class="desc">Which published post types the AI readiness scan grades. Separate from the OKF bundle, so you can grade more (or less) than you bundle.</p></div>';

	// Crawler to simulate on the self-fetch.
	echo '<div class="botsbrief-field"><label class="head" for="botsbrief-grade-ua">Crawler to simulate</label>';
	echo '<select id="botsbrief-grade-ua" name="grade_ua">';
	$current = botsbrief_valid_bot_slug( isset( $s['grade_ua'] ) ? $s['grade_ua'] : 'gptbot' );
	foreach ( botsbrief_fetching_bots() as $slug => $label ) {
		echo '<option value="' . esc_attr( $slug ) . '"' . selected( $current, $slug, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select>';
	echo '<p class="desc">When BotsBrief fetches a page to grade it, this is the AI crawler it pretends to be. Some sites block specific bots, so switch this to see your pages as each one sees them. The robots.txt check always tests every known crawler regardless.</p></div>';

	echo '<p><button class="button button-primary" name="botsbrief_save_grade_settings" value="1">Save grading settings</button></p>';
	echo '</div></form>';
}

/** The OKF Bundle tab: the bundle configuration (post types, exclusions, title, graph). */
function botsbrief_render_okf_settings_form( $s ) {
	$site = wp_parse_url( home_url(), PHP_URL_HOST );

	echo '<form method="post"><div class="botsbrief-card" style="max-width:760px">';
	wp_nonce_field( 'botsbrief_settings' );

	// Post types.
	echo '<div class="botsbrief-field"><span class="head">Content to include</span><div class="botsbrief-checks">';
	$types = get_post_types( array( 'public' => true ), 'objects' );
	unset( $types['attachment'] );
	foreach ( $types as $key => $obj ) {
		echo '<label><input type="checkbox" name="post_types[]" value="' . esc_attr( $key ) . '"' . checked( in_array( $key, $s['post_types'], true ), true, false ) . '> ' . esc_html( $obj->labels->name ) . ' <code>' . esc_html( $key ) . '</code></label>';
	}
	echo '</div><p class="desc">Which post types become OKF concepts. Only published items are ever included.</p></div>';

	// Exclude IDs.
	echo '<div class="botsbrief-field"><label class="head" for="botsbrief-exclude">Exclude specific posts or pages</label>';
	echo '<input type="text" id="botsbrief-exclude" class="regular-text" name="exclude_ids" value="' . esc_attr( implode( ', ', $s['exclude_ids'] ) ) . '" placeholder="e.g. 12, 48, 109">';
	echo '<p class="desc">Comma separated post IDs to leave out. A post ID is the number in its edit URL.</p></div>';

	// Skip noindex.
	echo '<div class="botsbrief-field"><label><input type="checkbox" name="skip_noindex" value="1"' . ( $s['skip_noindex'] ? ' checked' : '' ) . '> Skip content marked noindex</label>';
	echo '<p class="desc">Leaves out anything set to noindex in Rank Math or Yoast, so AI agents only see what you let search engines see.</p></div>';

	// llms.txt.
	echo '<div class="botsbrief-field"><label><input type="checkbox" name="serve_llms_txt" value="1"' . checked( ! empty( $s['serve_llms_txt'] ), true, false ) . '> Serve an llms.txt file</label>';
	echo '<p class="desc">Publishes an llms.txt at your site root that points AI agents at your content and the OKF bundle, and adds a discovery hint to your pages. Turn it off if another plugin already provides llms.txt.</p></div>';

	// Bundle title.
	echo '<div class="botsbrief-field"><label class="head" for="botsbrief-title">Bundle title</label>';
	echo '<input type="text" id="botsbrief-title" class="regular-text" name="bundle_title" value="' . esc_attr( $s['bundle_title'] ) . '" placeholder="Knowledge Bundle for ' . esc_attr( $site ) . '">';
	echo '<p class="desc">The heading at the top of <code>index.md</code>. Leave blank for the default.</p></div>';

	// Bundle description.
	echo '<div class="botsbrief-field"><label class="head" for="botsbrief-desc">Bundle description</label>';
	echo '<textarea id="botsbrief-desc" class="large-text" rows="2" name="bundle_desc" placeholder="An OKF v0.1 bundle generated from ' . esc_attr( $site ) . '.">' . esc_textarea( $s['bundle_desc'] ) . '</textarea>';
	echo '<p class="desc">A line under the title telling agents what this bundle is. Leave blank for the default.</p></div>';

	// Graph cap.
	echo '<div class="botsbrief-field"><label class="head" for="botsbrief-cap">Graph node limit</label>';
	echo '<input type="number" id="botsbrief-cap" class="small-text" name="graph_cap" min="10" max="1000" value="' . esc_attr( (int) $s['graph_cap'] ) . '">';
	echo '<p class="desc">How many concepts the dashboard graph draws at once, most connected first. The full set is always in the bundle.</p></div>';

	echo '<p><button class="button button-primary" name="botsbrief_save_settings" value="1">Save settings</button></p>';
	echo '</div></form>';
}

/** A WordPress nav-tab bar for a tabbed admin page. Returns escaped HTML. */
function botsbrief_admin_tabs( $page, $tabs, $active ) {
	$h = '<h2 class="nav-tab-wrapper botsbrief-tabs">';
	foreach ( $tabs as $slug => $label ) {
		$url = add_query_arg( array( 'page' => $page, 'tab' => $slug ), admin_url( 'admin.php' ) );
		$cls = 'nav-tab' . ( $slug === $active ? ' nav-tab-active' : '' );
		$h  .= '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}
	$h .= '</h2>';
	return $h;
}

/**
 * Render the Experimental page: a tabbed home for optional, unproven, and
 * legacy features. OKF Bundle is the first tab; new experiments slot in as
 * further tabs.
 */
function botsbrief_render_experimental_page() {
	$tabs = array( 'okf' => 'OKF Bundle' );
	$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'okf'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! isset( $tabs[ $tab ] ) ) {
		$tab = 'okf';
	}

	echo '<div class="wrap botsbrief">';
	echo botsbrief_admin_header( 'Experimental', 'Optional and legacy features, kept off the main product path.' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted internal markup
	echo botsbrief_admin_tabs( 'botsbrief-experimental', $tabs, $tab ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped internally

	if ( 'okf' === $tab ) {
		botsbrief_render_okf_bundle_tab();
	}

	botsbrief_admin_footer();
	echo '</div>'; // .wrap
}

/** The OKF Bundle tab: the bundle (generate, serve, preview) plus its graph. */
function botsbrief_render_okf_bundle_tab() {
	$home = home_url( '/' );

	// Regenerate on demand, otherwise show the stored bundle.
	if ( isset( $_POST['botsbrief_generate'] ) && check_admin_referer( 'botsbrief_generate' ) ) {
		$store = botsbrief_store_bundle();
	} else {
		$store = get_option( 'botsbrief_bundle' );
	}

	// Older bundles were stored without the graph; refresh once so the map shows.
	if ( is_array( $store ) && ! empty( $store['files'] ) && empty( $store['graph'] ) ) {
		$store = botsbrief_store_bundle();
	}

	$index_url = esc_url( $home . 'okf/' );
	$fallback  = esc_url( add_query_arg( 'okf', 'index.md', $home ) );

	// The internal-link graph visual now lives on the Link Graph page, alongside
	// the link analysis it belongs with.

	echo '<div class="botsbrief-cols"><div class="botsbrief-main">';

	// Generate + status card.
	echo '<div class="botsbrief-card">';
	echo '<form method="post">';
	wp_nonce_field( 'botsbrief_generate' );
	echo '<button class="button button-primary button-hero" name="botsbrief_generate" value="1">Generate bundle now</button>';
	echo '</form>';

	if ( is_array( $store ) && ! empty( $store['files'] ) ) {
		$s = $store['stats'];
		echo '<div class="botsbrief-stats">';
		echo '<div class="botsbrief-stat"><div class="n botsbrief-mono">' . (int) $s['concepts'] . '</div><div class="l">Concepts</div></div>';
		echo '<div class="botsbrief-stat"><div class="n botsbrief-mono">' . (int) $s['posts'] . '</div><div class="l">Posts and pages</div></div>';
		echo '<div class="botsbrief-stat"><div class="n botsbrief-mono">' . (int) $s['edges'] . '</div><div class="l">Internal links</div></div>';
		echo '</div>';
		echo '<p class="botsbrief-note">Last generated <strong>' . esc_html( $store['generated'] ) . ' UTC</strong>. The bundle regenerates automatically whenever you publish, update, trash, or delete a post or page.</p>';
	} else {
		echo '<p class="botsbrief-note">No bundle generated yet. Click the button above to build your first one.</p>';
	}
	echo '</div>';

	// Serving card.
	echo '<div class="botsbrief-card"><h2>Serving</h2>';
	echo '<p class="botsbrief-note">Your bundle is served live here:</p>';
	echo '<a class="botsbrief-url botsbrief-mono" href="' . esc_url( $index_url ) . '" target="_blank" rel="noopener">' . esc_html( $index_url ) . '</a>';
	echo '<p class="botsbrief-note">On sites without pretty permalinks, use this address instead:</p>';
	echo '<a class="botsbrief-url botsbrief-mono" href="' . esc_url( $fallback ) . '" target="_blank" rel="noopener">' . esc_html( $fallback ) . '</a>';
	echo '</div>';

	// Preview card.
	if ( is_array( $store ) && ! empty( $store['files'] ) ) {
		echo '<div class="botsbrief-card"><h2>Preview</h2>';
		if ( isset( $store['files']['index.md'] ) ) {
			echo '<div><span class="botsbrief-file botsbrief-mono">index.md</span></div>';
			echo '<pre class="botsbrief-pre botsbrief-mono">' . esc_html( $store['files']['index.md'] ) . '</pre>';
		}
		$concept_files = 0;
		$first_shown   = false;
		foreach ( $store['files'] as $path => $content ) {
			if ( 'index.md' === $path || 'log.md' === $path ) {
				continue;
			}
			$concept_files++;
			if ( ! $first_shown ) {
				echo '<div><span class="botsbrief-file botsbrief-mono">' . esc_html( $path ) . '</span></div>';
				echo '<pre class="botsbrief-pre botsbrief-mono">' . esc_html( $content ) . '</pre>';
				$first_shown = true;
			}
		}
		$remaining = $concept_files - ( $first_shown ? 1 : 0 );
		if ( $remaining > 0 ) {
			echo '<p class="botsbrief-note">Plus ' . (int) $remaining . ' more concept ' . ( 1 === $remaining ? 'file' : 'files' ) . ', all served under <code>/okf/</code>.</p>';
		}
		echo '</div>';
	}

	echo '</div>'; // .botsbrief-main

	// Sidebar.
	echo '<div class="botsbrief-side">';

	echo '<div class="botsbrief-card">';
	echo '<p class="botsbrief-eyebrow">Learn more</p>';
	echo '<ul class="botsbrief-links">';
	echo '<li><a href="https://suganthan.com/okf-generator/" target="_blank" rel="noopener">OKF generator</a><small>The web version, run it on any URL</small></li>';
	echo '<li><a href="https://suganthan.com/blog/open-knowledge-format/" target="_blank" rel="noopener">What is the Open Knowledge Format?</a><small>The full explainer</small></li>';
	echo '<li><a href="https://suganthan.com/blog/how-to-make-website-agent-ready/" target="_blank" rel="noopener">Make your site ready for AI agents</a><small>The wider playbook</small></li>';
	echo '</ul>';
	echo '</div>';

	echo '</div>'; // .botsbrief-side
	echo '</div>'; // .botsbrief-cols
}

/** A universal developer-credit footer, shown on every BotsBrief admin page. */
function botsbrief_admin_footer() {
	echo '<div class="botsbrief-footer">';
	echo '<span>BotsBrief v' . esc_html( BOTSBRIEF_VERSION ) . ' · Built by Suganthan Mohanadasan · GPL v2 or later</span>';
	echo '<span class="botsbrief-footer-links">';
	echo '<a href="https://suganthan.com/" target="_blank" rel="noopener">suganthan.com</a>';
	echo '<a href="https://x.com/suganthan" target="_blank" rel="noopener" aria-label="Suganthan on X"><svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg></a>';
	echo '<a href="https://www.linkedin.com/in/suganthan-mohanadasan/" target="_blank" rel="noopener" aria-label="Suganthan on LinkedIn"><svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.225 0z"/></svg></a>';
	echo '</span></div>';
}

/** The branded page header (mark, title, subtitle, version). */
function botsbrief_admin_header( $title, $subtitle = '' ) {
	$mark = '<svg class="botsbrief-mark" viewBox="0 0 52 52" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
		. '<defs><linearGradient id="bb-badge-php" x1="0" y1="0" x2="1" y2="1">'
		. '<stop offset="0" stop-color="#eef2ff"/><stop offset="1" stop-color="#e0e7ff"/>'
		. '</linearGradient></defs>'
		. '<rect width="52" height="52" rx="14" fill="url(#bb-badge-php)" stroke="#d7defc" stroke-width="1"/>'
		. '<g transform="translate(10 10)">'
		. '<line x1="16" y1="16" x2="7" y2="7" stroke="#9db0f5" stroke-width="1.8"/>'
		. '<line x1="16" y1="16" x2="25" y2="7" stroke="#9db0f5" stroke-width="1.8"/>'
		. '<line x1="16" y1="16" x2="7" y2="25" stroke="#9db0f5" stroke-width="1.8"/>'
		. '<line x1="16" y1="16" x2="25" y2="25" stroke="#9db0f5" stroke-width="1.8"/>'
		. '<circle cx="7" cy="7" r="3" fill="#2b50e2"/>'
		. '<circle cx="25" cy="7" r="3" fill="#2b50e2"/>'
		. '<circle cx="7" cy="25" r="3" fill="#2b50e2"/>'
		. '<circle cx="25" cy="25" r="3" fill="#2b50e2"/>'
		. '<circle cx="16" cy="16" r="4" fill="#101935"/>'
		. '</g></svg>';

	$h  = '<div class="botsbrief-header">' . $mark . '<div>';
	$h .= '<h1 class="botsbrief-title">' . esc_html( $title ) . '</h1>';
	if ( '' !== $subtitle ) {
		$h .= '<p class="botsbrief-tag">' . esc_html( $subtitle ) . '</p>';
	}
	$h .= '</div><span class="botsbrief-ver botsbrief-mono">v' . esc_html( BOTSBRIEF_VERSION ) . '</span></div>';
	return $h;
}

/** Scoped admin styling, in the site accent. Enqueued via wp_add_inline_style. */
function botsbrief_admin_css() {
	return <<<'CSS'
.botsbrief{
  --bb-ink:#101935;--bb-ink-soft:#202a44;--bb-muted:#5a6478;--bb-muted-2:#8a93a6;
  --bb-accent:#2b50e2;--bb-accent-2:#5b7bff;--bb-accent-strong:#2444c6;
  --bb-soft:#f5f6f8;--bb-soft-2:#eef2ff;--bb-border:#e8eaf0;--bb-border-strong:#d7dbe4;
  --bb-rad:16px;--bb-rad-sm:10px;
  --bb-shadow:0 1px 2px rgba(16,23,42,.04);
  --bb-term-bg:#101935;--bb-term-text:#cfd8f0;--bb-term-line:#26335c;
  max-width:1080px;color:var(--bb-ink);
  font-family:'Hanken Grotesk Variable','Hanken Grotesk',system-ui,-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;
}
.botsbrief *{box-sizing:border-box}
.botsbrief-mono{font-family:'JetBrains Mono Variable','JetBrains Mono',ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}
/* Header: matches the SPA PageShell (bordered card, no accent rail). */
.botsbrief-header{display:flex;align-items:flex-start;gap:16px;background:#fff;border:1px solid var(--bb-border);border-radius:var(--bb-rad);padding:20px 24px;margin:18px 0 22px}
.botsbrief-mark{width:48px;height:48px;flex:none}
.botsbrief h1.botsbrief-title{font-size:30px;font-weight:800;letter-spacing:-.02em;margin:0;padding:0;line-height:1.08;color:var(--bb-ink)}
.botsbrief-tag{color:var(--bb-muted);margin:6px 0 0;font-size:14px;line-height:1.5;max-width:64ch}
.botsbrief-ver{margin-left:auto;background:rgba(44,94,156,.10);color:var(--bb-accent);border:0;border-radius:999px;padding:4px 12px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.02em}
/* Tabs: modern underline in the brand accent (no Mantine tabs to clone). */
.botsbrief .botsbrief-tabs{border-bottom:1px solid var(--bb-border);margin:0 0 22px;padding:0;display:flex;gap:4px}
.botsbrief .botsbrief-tabs .nav-tab{background:none;border:0;border-bottom:2px solid transparent;border-radius:8px 8px 0 0;margin:0 0 -1px;padding:9px 14px;font-size:14px;font-weight:600;color:var(--bb-muted);box-shadow:none;line-height:1.4}
.botsbrief .botsbrief-tabs .nav-tab:hover{background:var(--bb-soft);color:var(--bb-ink)}
.botsbrief .botsbrief-tabs .nav-tab:focus{box-shadow:none;outline:2px solid var(--bb-accent-2);outline-offset:1px}
.botsbrief .botsbrief-tabs .nav-tab-active,.botsbrief .botsbrief-tabs .nav-tab-active:hover{background:none;color:var(--bb-accent);border-bottom-color:var(--bb-accent)}
/* Layout. */
.botsbrief-cols{display:flex;gap:22px;align-items:flex-start;flex-wrap:wrap}
.botsbrief-main{flex:1 1 540px;min-width:0}
.botsbrief-side{flex:0 0 290px}
/* Cards: Mantine Card shadow="sm". */
.botsbrief-card{background:#fff;border:1px solid var(--bb-border);border-radius:var(--bb-rad);box-shadow:var(--bb-shadow);padding:20px 22px;margin:0 0 18px}
.botsbrief-card>h2:first-child{margin-top:0}
.botsbrief-card h2{font-size:18px;font-weight:800;letter-spacing:-.01em;color:var(--bb-ink);margin:0 0 10px}
.botsbrief-eyebrow{font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:var(--bb-muted-2);margin:0 0 12px;font-weight:700}
/* Stat tiles. */
.botsbrief-stats{display:flex;gap:10px;flex-wrap:wrap;margin:16px 0 4px}
.botsbrief-stat{flex:1 1 0;min-width:96px;background:var(--bb-soft);border:1px solid var(--bb-border);border-radius:var(--bb-rad-sm);padding:14px 16px}
.botsbrief-stat .n{font-size:26px;font-weight:800;color:var(--bb-accent);line-height:1}
.botsbrief-stat .l{font-size:11px;letter-spacing:.05em;text-transform:uppercase;color:var(--bb-muted);margin-top:7px}
/* Served URLs + bundle preview (terminal palette, matches the SPA Terminal). */
.botsbrief-url{display:block;background:var(--bb-soft);border:1px solid var(--bb-border);border-radius:8px;padding:9px 11px;margin:7px 0;word-break:break-all;color:var(--bb-accent-strong)}
.botsbrief-file{display:inline-block;background:var(--bb-accent);color:#fff;border-radius:8px 8px 0 0;padding:5px 12px;font-size:12px;font-weight:600}
.botsbrief-pre{background:var(--bb-term-bg);color:var(--bb-term-text);border-radius:0 var(--bb-rad-sm) var(--bb-rad-sm) var(--bb-rad-sm);padding:15px;overflow:auto;max-height:340px;white-space:pre-wrap;margin:0 0 18px;font-size:12.5px;line-height:1.6}
/* Notes, links, dev card. */
.botsbrief-note{color:var(--bb-muted);font-size:13px;line-height:1.55}
.botsbrief-links{list-style:none;margin:0;padding:0}
.botsbrief-links li{margin:0 0 13px}
.botsbrief-links li:last-child{margin-bottom:0}
.botsbrief-links a{text-decoration:none;font-weight:600;color:var(--bb-accent)}
.botsbrief-links small{display:block;font-size:12px;color:var(--bb-muted);font-weight:400;margin-top:1px}
.botsbrief-dev .name{font-size:15px;font-weight:700;margin:0 0 5px;color:var(--bb-ink)}
.botsbrief-dev .bio{color:var(--bb-muted);font-size:13px;margin:0 0 14px;line-height:1.5}
.botsbrief-foot{color:var(--bb-muted-2);font-size:12px;margin:6px 2px 0}
.botsbrief-footer{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin:44px 0 0;padding:16px 0 0;border-top:1px solid var(--bb-border);color:var(--bb-muted-2);font-size:12px}
.botsbrief-footer-links{display:flex;align-items:center;gap:14px}
.botsbrief-footer-links a{color:var(--bb-muted);text-decoration:none;display:inline-flex;align-items:center;font-size:12px}
.botsbrief-footer-links a:hover{color:var(--bb-accent)}
.botsbrief-footer-links svg{display:block}
/* Buttons: scoped overrides of the wp-admin button classes. */
.botsbrief .button{display:inline-block;background:#fff;border:1px solid var(--bb-border-strong);color:var(--bb-ink);border-radius:var(--bb-rad-sm);padding:5px 15px;height:auto;line-height:1.7;font-weight:600;text-decoration:none;box-shadow:none;transition:background .15s,border-color .15s,box-shadow .15s}
.botsbrief .button:hover{background:var(--bb-soft-2);border-color:var(--bb-accent-2);color:var(--bb-ink)}
.botsbrief .button:focus{box-shadow:0 0 0 3px rgba(44,94,156,.18);border-color:var(--bb-accent)}
.botsbrief .button-primary,.botsbrief .button.button-primary{background:var(--bb-accent);border-color:transparent;color:#fff}
.botsbrief .button-primary:hover,.botsbrief .button.button-primary:hover{background:var(--bb-accent-strong);border-color:transparent;color:#fff}
.botsbrief .button-hero{padding:9px 22px;font-size:14px}
/* Forms: match Mantine inputs. */
.botsbrief-field{margin:0 0 22px}
.botsbrief-field .head{display:block;font-weight:700;font-size:14px;margin:0 0 7px;color:var(--bb-ink)}
.botsbrief-field .desc{color:var(--bb-muted);font-size:12.5px;line-height:1.5;margin:6px 0 0}
.botsbrief .botsbrief-field input[type=text],.botsbrief .botsbrief-field input[type=number],.botsbrief .botsbrief-field textarea,.botsbrief .botsbrief-field select{border:1px solid var(--bb-border);border-radius:var(--bb-rad-sm);padding:7px 11px;background:#fff;color:var(--bb-ink);box-shadow:none;font-size:14px;line-height:1.5}
.botsbrief .botsbrief-field input[type=text]:focus,.botsbrief .botsbrief-field input[type=number]:focus,.botsbrief .botsbrief-field textarea:focus,.botsbrief .botsbrief-field select:focus{border-color:var(--bb-accent);box-shadow:0 0 0 3px rgba(44,94,156,.15);outline:none}
.botsbrief-checks{margin-top:2px}
.botsbrief-checks label{display:block;margin:7px 0;font-size:14px;color:var(--bb-ink-soft)}
.botsbrief input[type=checkbox]{accent-color:var(--bb-accent)}
.botsbrief input[type=checkbox]:checked{background:var(--bb-accent);border-color:var(--bb-accent)}
.botsbrief input[type=checkbox]:checked::before{color:#fff}
.botsbrief-checks code,.botsbrief-field code{font-size:12px;background:var(--bb-soft-2);color:var(--bb-accent-strong);padding:1px 6px;border-radius:5px}
/* Tables. */
.botsbrief-table{width:100%;border-collapse:collapse;font-size:13px;margin:6px 0 0}
.botsbrief-table th{text-align:left;font-weight:700;color:var(--bb-muted);border-bottom:1px solid var(--bb-border);padding:8px 10px;font-size:11px;text-transform:uppercase;letter-spacing:.04em}
.botsbrief-table td{border-bottom:1px solid var(--bb-soft-2);padding:9px 10px;vertical-align:top;color:var(--bb-ink-soft)}
.botsbrief-table tbody tr:hover{background:var(--bb-soft)}
.botsbrief-table td a{text-decoration:none;font-weight:600;color:var(--bb-accent)}
.botsbrief-h3{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--bb-muted-2);margin:18px 0 6px}
.botsbrief-opps{list-style:none;margin:0;padding:0}
.botsbrief-opps li{padding:9px 0;border-bottom:1px solid var(--bb-soft-2);font-size:13px;line-height:1.55}
.botsbrief-opps li:last-child{border-bottom:none}
.botsbrief-opps a{text-decoration:none;font-weight:600;color:var(--bb-accent)}
.botsbrief-dim{color:var(--bb-muted-2)}
.botsbrief-help{display:inline-flex;align-items:center;justify-content:center;width:15px;height:15px;border-radius:50%;border:1px solid var(--bb-border-strong);color:var(--bb-muted);font-size:10px;font-weight:700;font-style:italic;line-height:1;cursor:help;vertical-align:middle;margin-left:6px}
.botsbrief-table th[title]{cursor:help;text-decoration:underline dotted var(--bb-border-strong);text-underline-offset:3px}
/* Knowledge graph: already on the terminal ink; align the chrome. */
.botsbrief-graph-card>h2:first-child{margin-top:0}
.botsbrief-graph{width:100%;height:420px;display:block;background:var(--bb-term-bg);border:1px solid var(--bb-term-line);border-radius:var(--bb-rad);margin-top:6px;cursor:grab;touch-action:none}
.botsbrief-graph:active{cursor:grabbing}
.botsbrief-legend{display:flex;gap:18px;flex-wrap:wrap;margin:11px 2px 0;font-size:12px;color:var(--bb-muted)}
.botsbrief-legend span{display:inline-flex;align-items:center;gap:6px}
.botsbrief-dot{display:inline-block;width:10px;height:10px;border-radius:50%}
.botsbrief-graph-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:6px}
.botsbrief-graph-head h2{margin:0}
.botsbrief-graph-actions{display:flex;gap:6px;align-items:center}
.botsbrief-graph-tools{display:flex;gap:6px;align-items:center}
.botsbrief-graph-tools .button{min-width:34px;text-align:center}
.botsbrief-graph-tools #botsbrief-zin,.botsbrief-graph-tools #botsbrief-zout{font-size:16px}
/* Social. */
.botsbrief-social{display:flex;gap:14px;margin:14px 0 0;align-items:center}
.botsbrief-social a{display:inline-flex;color:var(--bb-muted)}
.botsbrief-social a:hover{color:var(--bb-accent)}
.botsbrief-social svg{display:block;width:18px;height:18px}
CSS;
}

