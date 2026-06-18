<?php
/**
 * Layer 3 beta, WebMCP: enqueue an in-browser bridge that registers the site's
 * read-only tools on document.modelContext, so in-browser agents (today only
 * Gemini in Chrome) can call them. Off by default; a clearly labelled beta.
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BB_WebMCP {

	public static function register() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	public static function enqueue() {
		$s = okfwp_get_settings();
		if ( empty( $s['enable_webmcp'] ) ) {
			return;
		}
		$file = OKFWP_DIR . 'assets/webmcp-bridge.js';
		if ( ! file_exists( $file ) ) {
			return;
		}
		wp_enqueue_script(
			'botsbrief-webmcp',
			plugins_url( 'assets/webmcp-bridge.js', OKFWP_PLUGIN_FILE ),
			array(),
			(string) filemtime( $file ),
			true
		);
	}
}

BB_WebMCP::register();
