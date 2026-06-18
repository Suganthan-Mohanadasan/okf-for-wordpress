<?php
/**
 * The AI bot activity monitor. Logs every front-end request from a known AI
 * crawler or agent into a local table, then aggregates it for the dashboard.
 * Pure PHP, local only, no external services.
 *
 * Honest limitation: full-page caching (a cache plugin or a CDN edge) serves
 * pages without running PHP, so those hits are not logged. This catches the many
 * cold, uncached URLs bots crawl, so the pattern holds even where the absolute
 * count undercounts. The UI says so.
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotsBrief_Bot_Monitor {

	const DB_VERSION  = '1';
	const OPT_VERSION = 'botsbrief_db_version';
	const RETAIN_DAYS = 90;

	public static function register() {
		add_action( 'plugins_loaded', array( __CLASS__, 'maybe_install' ) );
		add_action( 'init', array( __CLASS__, 'log_request' ), 1 );
		add_action( 'botsbrief_prune_hits', array( __CLASS__, 'prune' ) );
	}

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'botsbrief_hits';
	}

	/** Create or update the hits table, and schedule pruning. */
	public static function maybe_install() {
		if ( get_option( self::OPT_VERSION ) === self::DB_VERSION ) {
			return;
		}
		global $wpdb;
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			"CREATE TABLE {$table} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				bot_slug VARCHAR(40) NOT NULL,
				ua_hash CHAR(32) NOT NULL,
				request_uri VARCHAR(255) NOT NULL,
				status_code SMALLINT NULL,
				hit_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				KEY bot_at (bot_slug, hit_at),
				KEY at (hit_at)
			) {$charset};"
		);
		update_option( self::OPT_VERSION, self::DB_VERSION, false );
		if ( ! wp_next_scheduled( 'botsbrief_prune_hits' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'botsbrief_prune_hits' );
		}
	}

	/** Log a front-end request if it is from a known AI bot. Cheap: one substring
	 *  scan per request, and a DB write only when a bot is matched. */
	public static function log_request() {
		if ( is_admin() || wp_doing_cron() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( '' === $ua ) {
			return;
		}
		$slug = self::match_bot( $ua );
		if ( ! $slug ) {
			return;
		}
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- writing one row to the plugin's own activity table on a bot hit.
		$wpdb->insert(
			self::table(),
			array(
				'bot_slug'    => $slug,
				'ua_hash'     => md5( $ua ),
				'request_uri' => substr( $uri, 0, 255 ),
				'status_code' => null,
				'hit_at'      => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s', '%d', '%s' )
		);
	}

	/** Return the bot slug whose ua_token appears in the UA string, or null. */
	public static function match_bot( $ua ) {
		foreach ( botsbrief_ai_bots() as $bot ) {
			if ( false !== stripos( $ua, $bot['ua_token'] ) ) {
				return $bot['slug'];
			}
		}
		return null;
	}

	public static function prune() {
		global $wpdb;
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( self::RETAIN_DAYS * DAY_IN_SECONDS ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- pruning the plugin's own activity table; a scheduled write, not cacheable.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table() . ' WHERE hit_at < %s', $cutoff ) );
	}

	/* ---------------- aggregations for the dashboard ---------------- */

	private static function since( $days ) {
		return gmdate( 'Y-m-d H:i:s', time() - ( (int) $days * DAY_IN_SECONDS ) );
	}

	public static function count_since( $days ) {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- reading the plugin's own activity table for the admin dashboard; time-windowed, not cacheable.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE hit_at >= %s", self::since( $days ) ) );
	}

	/** Per-agent rolled up over a window: hits, first and last seen. */
	public static function per_agent( $days = 30 ) {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- reading the plugin's own activity table for the admin dashboard; time-windowed, not cacheable.
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT bot_slug, COUNT(*) AS hits, MIN(hit_at) AS first_seen, MAX(hit_at) AS last_seen
				 FROM {$table} WHERE hit_at >= %s GROUP BY bot_slug ORDER BY hits DESC",
				self::since( $days )
			),
			ARRAY_A
		);
		$meta = array();
		foreach ( botsbrief_ai_bots() as $b ) {
			$meta[ $b['slug'] ] = $b;
		}
		$out = array();
		foreach ( (array) $rows as $r ) {
			$m     = isset( $meta[ $r['bot_slug'] ] ) ? $meta[ $r['bot_slug'] ] : array();
			$out[] = array(
				'slug'       => $r['bot_slug'],
				'label'      => isset( $m['label'] ) ? $m['label'] : $r['bot_slug'],
				'purpose'    => isset( $m['purpose'] ) ? $m['purpose'] : 'unknown',
				'hits'       => (int) $r['hits'],
				'first_seen' => $r['first_seen'],
				'last_seen'  => $r['last_seen'],
			);
		}
		return $out;
	}

	/** Daily totals over a window, zero-filled, for the chart. */
	public static function timeseries( $days = 30 ) {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- reading the plugin's own activity table for the admin dashboard; time-windowed, not cacheable.
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE(hit_at) AS d, COUNT(*) AS c FROM {$table} WHERE hit_at >= %s GROUP BY DATE(hit_at)",
				self::since( $days )
			),
			ARRAY_A
		);
		$by = array();
		foreach ( (array) $rows as $r ) {
			$by[ $r['d'] ] = (int) $r['c'];
		}
		$out = array();
		for ( $i = (int) $days - 1; $i >= 0; $i-- ) {
			$day   = gmdate( 'Y-m-d', time() - ( $i * DAY_IN_SECONDS ) );
			$out[] = array( 'date' => $day, 'total' => isset( $by[ $day ] ) ? $by[ $day ] : 0 );
		}
		return $out;
	}

	public static function top_pages( $days = 30, $limit = 10 ) {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- reading the plugin's own activity table for the admin dashboard; time-windowed, not cacheable.
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT request_uri AS uri, COUNT(*) AS hits FROM {$table} WHERE hit_at >= %s
				 GROUP BY request_uri ORDER BY hits DESC LIMIT %d",
				self::since( $days ),
				$limit
			),
			ARRAY_A
		);
		return array_map(
			function ( $r ) {
				return array(
					'uri'  => $r['uri'],
					'hits' => (int) $r['hits'],
				);
			},
			(array) $rows
		);
	}

	/** True if a known full-page cache is active, so counts likely undercount. */
	public static function caching_active() {
		return (
			defined( 'WP_CACHE' ) && WP_CACHE
		) || function_exists( 'rocket_clean_domain' )
			|| defined( 'W3TC' )
			|| defined( 'WPCACHEHOME' )
			|| defined( 'LSCWP_V' )
			|| class_exists( 'WpFastestCache' );
	}

	/** The most recent individual hits, newest first, for the activity log. */
	public static function recent_hits( $limit = 100 ) {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- reading the plugin's own activity table for the admin log; not cacheable.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT bot_slug, request_uri, hit_at FROM {$table} ORDER BY hit_at DESC, id DESC LIMIT %d", $limit ), ARRAY_A );
		$meta = array();
		foreach ( botsbrief_ai_bots() as $b ) {
			$meta[ $b['slug'] ] = $b;
		}
		return array_map(
			function ( $r ) use ( $meta ) {
				$m = isset( $meta[ $r['bot_slug'] ] ) ? $meta[ $r['bot_slug'] ] : array();
				return array(
					'slug'    => $r['bot_slug'],
					'label'   => isset( $m['label'] ) ? $m['label'] : $r['bot_slug'],
					'purpose' => isset( $m['purpose'] ) ? $m['purpose'] : 'unknown',
					'uri'     => $r['request_uri'],
					'at'      => $r['hit_at'],
				);
			},
			(array) $rows
		);
	}

	/** The full payload the AI Activity view consumes. */
	public static function dashboard( $days = 30 ) {
		$agents = self::per_agent( $days );
		$busiest = ! empty( $agents ) ? $agents[0] : null;
		return array(
			'range'           => (int) $days,
			'total_7'         => self::count_since( 7 ),
			'total_30'        => self::count_since( 30 ),
			'distinct_agents' => count( $agents ),
			'busiest'         => $busiest,
			'caching'         => (bool) self::caching_active(),
			'agents'          => $agents,
			'timeseries'      => self::timeseries( $days ),
			'top_pages'       => self::top_pages( $days, 50 ),
			'recent'          => self::recent_hits( 100 ),
		);
	}
}

BotsBrief_Bot_Monitor::register();
