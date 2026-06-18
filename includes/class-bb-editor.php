<?php
/**
 * Phase 3: enqueue the block-editor sidebar (the per-post AI readiness grade).
 * The script uses WordPress's own editor globals, so it needs no build step;
 * apiFetch carries the REST nonce automatically.
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotsBrief_Editor {

	public static function register() {
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue' ) );
	}

	public static function enqueue() {
		// Only on gradable post types.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && isset( $screen->post_type ) && ! in_array( $screen->post_type, array( 'post', 'page' ), true ) ) {
			return;
		}
		$file = BOTSBRIEF_DIR . 'assets/editor-sidebar.js';
		if ( ! file_exists( $file ) ) {
			return;
		}
		wp_enqueue_script(
			'botsbrief-editor',
			plugins_url( 'assets/editor-sidebar.js', BOTSBRIEF_PLUGIN_FILE ),
			array( 'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-api-fetch' ),
			(string) filemtime( $file ),
			true
		);
	}
}

BotsBrief_Editor::register();
