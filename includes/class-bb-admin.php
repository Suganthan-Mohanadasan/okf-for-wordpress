<?php
/**
 * Single admin controller for BotsBrief. Registers the whole task-based menu
 * (Dashboard / Grade / AI Activity / Agent / Tools / Experimental / Settings),
 * mounts the React SPA on its pages (telling it which view to render and how to
 * reach the REST API), and enqueues the legacy CSS + knowledge-graph script on
 * the PHP-rendered pages. The SPA renders inside a Shadow DOM, so its Tailwind
 * never touches wp-admin.
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotsBrief_Admin {

	const PARENT = 'botsbrief';

	/** slug => page hook suffix, captured at menu registration for asset routing. */
	private static $hooks = array();

	/** React SPA pages. Each mounts the same bundle with a different view. */
	public static function spa_pages() {
		return array(
			self::PARENT           => array( 'title' => 'BotsBrief', 'menu' => 'Dashboard', 'view' => 'dashboard' ),
			'botsbrief-readiness'  => array( 'title' => 'Readiness', 'menu' => 'Readiness', 'view' => 'readiness' ),
			'botsbrief-activity'   => array( 'title' => 'Activity', 'menu' => 'Activity', 'view' => 'bots' ),
			'botsbrief-agent'      => array( 'title' => 'Agent', 'menu' => 'Agent', 'view' => 'agent' ),
			'botsbrief-onboarding' => array( 'title' => 'Welcome to BotsBrief', 'menu' => '', 'view' => 'onboarding' ),
		);
	}

	/** Legacy PHP-rendered pages. The design-system IA keeps only Settings here:
	 * the link graph + audit fold into Readiness (Graph tab) and the OKF bundle
	 * into Agent (Bundle tab), both served over REST to the SPA. */
	public static function legacy_pages() {
		return array(
			'botsbrief-settings' => array( 'title' => 'BotsBrief Settings', 'menu' => 'Settings', 'cb' => 'botsbrief_render_settings_page' ),
		);
	}

	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_onboard' ) );
	}

	/** One-shot redirect into the setup wizard on first activation. */
	public static function maybe_onboard() {
		if ( ! get_transient( 'botsbrief_activation_redirect' ) ) {
			return;
		}
		delete_transient( 'botsbrief_activation_redirect' );
		if ( wp_doing_ajax() || is_network_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( get_option( 'botsbrief_onboarded' ) ) {
			return;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=botsbrief-onboarding' ) );
		exit;
	}

	public static function menu() {
		$spa = self::spa_pages();

		// Top-level menu → the Dashboard SPA view. add_submenu_page with the
		// same slug relabels the first item to "Dashboard" (no duplicate).
		self::$hooks[ self::PARENT ] = add_menu_page(
			$spa[ self::PARENT ]['title'],
			'BotsBrief',
			'manage_options',
			self::PARENT,
			array( __CLASS__, 'render_spa' ),
			'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAzMiAzMiI+PGcgc3Ryb2tlPSIjYTdhYWFkIiBzdHJva2Utd2lkdGg9IjEuOCI+PGxpbmUgeDE9IjE2IiB5MT0iMTYiIHgyPSI3IiB5Mj0iNyIvPjxsaW5lIHgxPSIxNiIgeTE9IjE2IiB4Mj0iMjUiIHkyPSI3Ii8+PGxpbmUgeDE9IjE2IiB5MT0iMTYiIHgyPSI3IiB5Mj0iMjUiLz48bGluZSB4MT0iMTYiIHkxPSIxNiIgeDI9IjI1IiB5Mj0iMjUiLz48L2c+PGcgZmlsbD0iI2E3YWFhZCI+PGNpcmNsZSBjeD0iNyIgY3k9IjciIHI9IjMiLz48Y2lyY2xlIGN4PSIyNSIgY3k9IjciIHI9IjMiLz48Y2lyY2xlIGN4PSI3IiBjeT0iMjUiIHI9IjMiLz48Y2lyY2xlIGN4PSIyNSIgY3k9IjI1IiByPSIzIi8+PGNpcmNsZSBjeD0iMTYiIGN5PSIxNiIgcj0iNCIvPjwvZz48L3N2Zz4=',
			80
		);
		add_submenu_page( self::PARENT, $spa[ self::PARENT ]['title'], $spa[ self::PARENT ]['menu'], 'manage_options', self::PARENT, array( __CLASS__, 'render_spa' ) );

		// Remaining SPA pages, in IA order.
		foreach ( array( 'botsbrief-readiness', 'botsbrief-activity', 'botsbrief-agent' ) as $slug ) {
			self::$hooks[ $slug ] = add_submenu_page( self::PARENT, $spa[ $slug ]['title'], $spa[ $slug ]['menu'], 'manage_options', $slug, array( __CLASS__, 'render_spa' ) );
		}

		// The onboarding wizard: parenting it under options.php keeps the page
		// routable at admin.php?page=botsbrief-onboarding without ever listing
		// it in a menu (removing a registered submenu entry would instead
		// trip user_can_access_admin_page and 403 the wizard).
		self::$hooks['botsbrief-onboarding'] = add_submenu_page( 'options.php', $spa['botsbrief-onboarding']['title'], $spa['botsbrief-onboarding']['title'], 'manage_options', 'botsbrief-onboarding', array( __CLASS__, 'render_spa' ) );

		// Legacy PHP pages: Tools, Experimental, Settings.
		foreach ( self::legacy_pages() as $slug => $p ) {
			self::$hooks[ $slug ] = add_submenu_page( self::PARENT, $p['title'], $p['menu'], 'manage_options', $slug, $p['cb'] );
		}
	}

	/** Shared mount container; the SPA renders the right view (in a Shadow DOM). */
	public static function render_spa() {
		echo '<div class="wrap"><div id="botsbrief-admin-root"></div></div>';
	}

	public static function assets( $hook ) {
		$slug = array_search( $hook, self::$hooks, true );
		if ( false === $slug ) {
			return;
		}
		$spa = self::spa_pages();
		if ( isset( $spa[ $slug ] ) ) {
			self::enqueue_spa( $spa[ $slug ]['view'] );
			return;
		}
		// Legacy page (Settings): the shared admin CSS. The link graph now
		// renders inside the Readiness SPA from the /graph REST route.
		wp_register_style( 'botsbrief-admin', false, array(), BOTSBRIEF_VERSION );
		wp_enqueue_style( 'botsbrief-admin' );
		wp_add_inline_style( 'botsbrief-admin', botsbrief_admin_css() );
	}

	/** Enqueue the SPA bundle and tell it the view, REST root, nonce, and target URL. */
	private static function enqueue_spa( $view ) {
		$file = BOTSBRIEF_DIR . 'build/botsbrief-admin.js';
		if ( ! file_exists( $file ) ) {
			return;
		}
		wp_enqueue_script(
			'botsbrief-admin',
			plugins_url( 'build/botsbrief-admin.js', BOTSBRIEF_PLUGIN_FILE ),
			array(),
			(string) filemtime( $file ),
			true
		);
		wp_localize_script(
			'botsbrief-admin',
			'BotsBriefData',
			array(
				'view'    => $view,
				'rest'    => esc_url_raw( rest_url( 'botsbrief/v1' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'target'  => home_url( '/' ),
				'version' => 'v' . BOTSBRIEF_VERSION,
			)
		);
	}
}

BotsBrief_Admin::register();
