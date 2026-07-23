<?php
/**
 * Plugin Name:       BotsBrief
 * Plugin URI:        https://botsbrief.com/
 * Description:       Grade how ready your content is for AI crawlers and agents, see which bots read your site, and make it usable by agents.
 * Version:           2.0.0
 * Requires at least: 6.9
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

define( 'BOTSBRIEF_VERSION', '2.0.0' );

/* -------------------------------------------------------------------------
 * v2 modular bootstrap. The v1.3.0 code was split into includes/legacy/*
 * verbatim during the refactor; behaviour is unchanged. New v2 modules
 * (grade, monitor, agent) load here as they are built.
 * ---------------------------------------------------------------------- */

define( 'BOTSBRIEF_PLUGIN_FILE', __FILE__ );
define( 'BOTSBRIEF_DIR', plugin_dir_path( __FILE__ ) );

/**
 * One-time migration of the v1.3 option keys (the old okfwp_* prefix) to the
 * botsbrief_* prefix. Runs on plugins_loaded rather than activation, because a
 * WordPress.org auto-update does not re-fire the activation hook, so an existing
 * install updating to the renamed build would otherwise silently lose its
 * settings. Guarded by a sentinel so it only does work once.
 */
function botsbrief_maybe_migrate() {
	if ( get_option( 'botsbrief_migrated_v2' ) ) {
		return;
	}
	$map = array(
		'okfwp_settings'        => 'botsbrief_settings',
		'okfwp_bundle'          => 'botsbrief_bundle',
		'okfwp_rewrite_version' => 'botsbrief_rewrite_version',
	);
	foreach ( $map as $old => $new ) {
		$value = get_option( $old, null );
		if ( null !== $value && false === get_option( $new, false ) ) {
			// The bundle can be large, so keep it out of the autoload cache.
			update_option( $new, $value, 'okfwp_bundle' !== $old );
		}
		delete_option( $old );
	}
	update_option( 'botsbrief_migrated_v2', 1 );
}
add_action( 'plugins_loaded', 'botsbrief_maybe_migrate' );

require_once BOTSBRIEF_DIR . 'includes/legacy/okf-admin.php';
require_once BOTSBRIEF_DIR . 'includes/legacy/okf-graph.php';
require_once BOTSBRIEF_DIR . 'includes/legacy/okf-audit.php';
require_once BOTSBRIEF_DIR . 'includes/legacy/okf-bundle.php';
require_once BOTSBRIEF_DIR . 'includes/legacy/okf-serve.php';

// v2 Layer 1: the readiness grade (engine).
require_once BOTSBRIEF_DIR . 'includes/data/ai-bots.php';
require_once BOTSBRIEF_DIR . 'includes/class-bb-fetcher.php';
require_once BOTSBRIEF_DIR . 'includes/class-bb-checks.php';
require_once BOTSBRIEF_DIR . 'includes/class-bb-suggestions.php';
require_once BOTSBRIEF_DIR . 'includes/class-bb-grader.php';
// v2 Layer 2 (Retrieve) + Layer 3 (Act): markdown endpoints, abilities, the MCP
// server, and the WebMCP beta. Loaded before REST, which reads their state.
require_once BOTSBRIEF_DIR . 'includes/class-bb-retrieve.php';
require_once BOTSBRIEF_DIR . 'includes/class-bb-agent.php';
require_once BOTSBRIEF_DIR . 'includes/class-bb-webmcp.php';
require_once BOTSBRIEF_DIR . 'includes/class-bb-editor.php';
require_once BOTSBRIEF_DIR . 'includes/class-bb-rest.php';
require_once BOTSBRIEF_DIR . 'includes/class-bb-bot-monitor.php';
require_once BOTSBRIEF_DIR . 'includes/class-bb-scan.php';
if ( is_admin() ) {
	require_once BOTSBRIEF_DIR . 'includes/class-bb-admin.php';
}

// First-run onboarding: flag the activation so the next admin load can
// redirect into the setup wizard (single activations only, never bulk).
register_activation_hook( BOTSBRIEF_PLUGIN_FILE, function () {
	if ( isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check on a core admin flag.
		return;
	}
	set_transient( 'botsbrief_activation_redirect', 1, 60 );
} );

