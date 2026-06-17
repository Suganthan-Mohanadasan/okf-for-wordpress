<?php
/**
 * Registers the SPA-backed admin pages (Grade, AI Activity), mounts the shared
 * bundle, and tells it which view to render plus how to reach the REST API. The
 * SPA renders inside a Shadow DOM, so its styles never touch wp-admin.
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BB_Admin {

	const PARENT = 'okf-for-wordpress';

	public static function pages() {
		return array(
			'botsbrief-grade'    => array(
				'title' => 'AI Readiness Grade',
				'menu'  => 'Grade',
				'view'  => 'grade',
			),
			'botsbrief-activity' => array(
				'title' => 'AI Activity',
				'menu'  => 'AI Activity',
				'view'  => 'bots',
			),
		);
	}

	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function menu() {
		foreach ( self::pages() as $slug => $p ) {
			add_submenu_page( self::PARENT, $p['title'], $p['menu'], 'manage_options', $slug, array( __CLASS__, 'render' ) );
		}
	}

	public static function render() {
		// Shared mount container; the SPA renders the right view (in a Shadow DOM).
		echo '<div class="wrap"><div id="botsbrief-admin-root"></div></div>';
	}

	public static function assets() {
		// Only a read of the routing param to decide which asset/view to load.
		$page  = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$pages = self::pages();
		if ( ! isset( $pages[ $page ] ) ) {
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
		wp_localize_script(
			'botsbrief-admin',
			'BotsBriefData',
			array(
				'view'   => $pages[ $page ]['view'],
				'rest'   => esc_url_raw( rest_url( 'botsbrief/v1' ) ),
				'nonce'  => wp_create_nonce( 'wp_rest' ),
				'target' => home_url( '/' ),
			)
		);
	}
}

BB_Admin::register();
