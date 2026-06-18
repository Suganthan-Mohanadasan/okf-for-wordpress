<?php
/**
 * BotsBrief legacy module: rewrite rules, /okf/ + /llms.txt serving, save/lifecycle hooks.
 * Extracted verbatim from botsbrief.php (v1.3.0) during the v2 modular refactor.
 * No behaviour change. Functions keep their botsbrief_* names; all are global.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Pretty URLs: /okf/ and /okf/<file>.md route to the okf query var. */
function botsbrief_add_rewrite_rules() {
	add_rewrite_rule( '^okf/?$', 'index.php?okf=index.md', 'top' );
	add_rewrite_rule( '^okf/([A-Za-z0-9._-]+)/?$', 'index.php?okf=$matches[1]', 'top' );
	add_rewrite_rule( '^llms\.txt$', 'index.php?okf_llms=1', 'top' );
}
add_action( 'init', function () {
	botsbrief_add_rewrite_rules();
	// Flush once per version, so the /okf/ rules self-heal if the activation
	// flush was missed (manual file install, update over FTP, cached rules).
	if ( get_option( 'botsbrief_rewrite_version' ) !== BOTSBRIEF_VERSION ) {
		flush_rewrite_rules();
		update_option( 'botsbrief_rewrite_version', BOTSBRIEF_VERSION );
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
	$settings = botsbrief_get_settings();
	if ( empty( $settings['serve_llms_txt'] ) ) {
		return;
	}
	echo '<link rel="alternate" type="text/markdown" href="' . esc_url( home_url( '/okf/index.md' ) ) . '" title="Open Knowledge Format bundle">' . "\n";
} );

/** Serve a bundle file when the okf query var is present. */
add_action( 'template_redirect', 'botsbrief_maybe_serve', 0 ); // before redirect_canonical (10), so .md files do not get slash-redirected
function botsbrief_maybe_serve() {
	if ( get_query_var( 'okf_llms' ) ) {
		$settings = botsbrief_get_settings();
		if ( empty( $settings['serve_llms_txt'] ) ) {
			return; // feature off; let WordPress handle the request normally
		}
		$store = get_option( 'botsbrief_bundle' );
		if ( ! is_array( $store ) || ! isset( $store['llms'] ) ) {
			$store = botsbrief_store_bundle();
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

	$store = get_option( 'botsbrief_bundle' );
	if ( ! is_array( $store ) || empty( $store['files'] ) ) {
		$store = botsbrief_store_bundle(); // lazy build on first request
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
add_action( 'save_post', 'botsbrief_on_save', 10, 2 );
function botsbrief_on_save( $post_id, $post ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! ( $post instanceof WP_Post ) || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return;
	}
	botsbrief_store_bundle();
}
add_action( 'trashed_post', 'botsbrief_store_bundle' );
add_action( 'untrashed_post', 'botsbrief_store_bundle' );
add_action( 'deleted_post', 'botsbrief_store_bundle' );

/** On activation: register rules, flush them, seed an initial bundle. */
register_activation_hook( BOTSBRIEF_PLUGIN_FILE, function () {
	botsbrief_add_rewrite_rules();
	flush_rewrite_rules();
	botsbrief_store_bundle();
} );

/** On deactivation: flush so the /okf/ rules are removed, and clear our cron. */
register_deactivation_hook( BOTSBRIEF_PLUGIN_FILE, function () {
	flush_rewrite_rules();
	wp_clear_scheduled_hook( 'botsbrief_prune_hits' );
} );
