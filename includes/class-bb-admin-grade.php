<?php
/**
 * Mounts the shadcn admin SPA on a wp-admin page and feeds it the REST endpoint
 * plus a nonce. The SPA renders inside a Shadow DOM, so its styles never touch
 * wp-admin and wp-admin's styles never reach it.
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BB_Admin_Grade {

	const SLUG = 'botsbrief-grade';

	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function menu() {
		add_submenu_page(
			'okf-for-wordpress',
			'AI Readiness Grade',
			'Grade',
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	public static function render() {
		// The SPA mounts into this container (in a Shadow DOM).
		echo '<div class="wrap"><div id="botsbrief-admin-root"></div></div>';
	}

	public static function assets( $hook ) {
		if ( ! is_string( $hook ) || false === strpos( $hook, self::SLUG ) ) {
			return;
		}
		$file = OKFWP_DIR . 'build/botsbrief-admin.js';
		if ( ! file_exists( $file ) ) {
			return;
		}
		wp_enqueue_script(
			'botsbrief-admin',
			plugins_url( 'build/botsbrief-admin.js', OKFWP_PLUGIN_FILE ),
			array(),
			(string) filemtime( $file ),
			true
		);
		// The SPA reads window.BotsBriefData: where to fetch the grade, the REST
		// nonce, and which URL to grade (the site home for now).
		wp_localize_script(
			'botsbrief-admin',
			'BotsBriefData',
			array(
				'restUrl' => esc_url_raw( rest_url( 'botsbrief/v1/grade' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'target'  => home_url( '/' ),
			)
		);
	}
}

BB_Admin_Grade::register();
