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
 * v2 modular bootstrap. The v1.3.0 code was split into includes/legacy/*
 * verbatim during the refactor; behaviour is unchanged. New v2 modules
 * (grade, monitor, agent) load here as they are built.
 * ---------------------------------------------------------------------- */

define( 'OKFWP_PLUGIN_FILE', __FILE__ );
define( 'OKFWP_DIR', plugin_dir_path( __FILE__ ) );

require_once OKFWP_DIR . 'includes/legacy/okf-admin.php';
require_once OKFWP_DIR . 'includes/legacy/okf-graph.php';
require_once OKFWP_DIR . 'includes/legacy/okf-audit.php';
require_once OKFWP_DIR . 'includes/legacy/okf-bundle.php';
require_once OKFWP_DIR . 'includes/legacy/okf-serve.php';

// v2 Layer 1: the readiness grade (engine).
require_once OKFWP_DIR . 'includes/data/ai-bots.php';
require_once OKFWP_DIR . 'includes/class-bb-fetcher.php';
require_once OKFWP_DIR . 'includes/class-bb-checks.php';
require_once OKFWP_DIR . 'includes/class-bb-suggestions.php';
require_once OKFWP_DIR . 'includes/class-bb-grader.php';
// v2 Layer 2 (Retrieve) + Layer 3 (Act): markdown endpoints, abilities, the MCP
// server, and the WebMCP beta. Loaded before REST, which reads their state.
require_once OKFWP_DIR . 'includes/class-bb-retrieve.php';
require_once OKFWP_DIR . 'includes/class-bb-agent.php';
require_once OKFWP_DIR . 'includes/class-bb-webmcp.php';
require_once OKFWP_DIR . 'includes/class-bb-editor.php';
require_once OKFWP_DIR . 'includes/class-bb-rest.php';
require_once OKFWP_DIR . 'includes/class-bb-bot-monitor.php';
require_once OKFWP_DIR . 'includes/class-bb-scan.php';
if ( is_admin() ) {
	require_once OKFWP_DIR . 'includes/class-bb-admin.php';
}

