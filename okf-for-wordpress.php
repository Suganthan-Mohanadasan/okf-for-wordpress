<?php
/**
 * Plugin Name:       OKF for WordPress
 * Plugin URI:        https://suganthan.com/okf-generator/
 * Description:       Generate and auto-serve an Open Knowledge Format (OKF) bundle of your content for AI agents at /okf/.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Suganthan Mohanadasan
 * Author URI:        https://suganthan.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       okf-for-wordpress
 */

// Block direct access. Every WordPress plugin file starts with this.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OKFWP_VERSION', '0.1.0' );

/**
 * Phase 1: register an admin menu so we can see the plugin is installed,
 * active, and running. The real generator UI replaces this page in Phase 4.
 */
add_action( 'admin_menu', function () {
	add_menu_page(
		'OKF for WordPress',       // browser tab / page title
		'OKF',                     // label in the left admin menu
		'manage_options',          // only admins can see it
		'okf-for-wordpress',       // page slug (the ?page= value)
		'okfwp_render_admin_page', // function that prints the page
		'dashicons-share-alt',     // menu icon
		80                         // menu position
	);
} );

/**
 * Prints the admin page. Plain HTML for now.
 */
function okfwp_render_admin_page() {
	echo '<div class="wrap">';
	echo '<h1>OKF for WordPress</h1>';
	echo '<p><strong>Phase 1 is working.</strong> The plugin is installed and active.</p>';
	echo '<p>Next up: turning your published posts and pages into an Open Knowledge Format bundle, then serving it at <code>/okf/</code>.</p>';
	echo '<p style="color:#666">Version ' . esc_html( OKFWP_VERSION ) . '</p>';
	echo '</div>';
}
