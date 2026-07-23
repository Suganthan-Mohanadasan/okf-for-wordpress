<?php
/**
 * Internal REST API for the readiness grade, namespace botsbrief/v1. Cookie
 * authenticated and capability gated (the WordPress REST nonce handles CSRF).
 * Separate from the public OKF endpoints and the future MCP server.
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotsBrief_REST {

	const NS = 'botsbrief/v1';

	public static function register() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		// Grade any URL or post (admin / site scan).
		register_rest_route(
			self::NS,
			'/grade',
			array(
				'methods'             => array( 'GET', 'POST' ),
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
				'args'                => array(
					'url'     => array( 'type' => 'string' ),
					'post_id' => array( 'type' => 'integer' ),
				),
				'callback'            => array( __CLASS__, 'grade' ),
			)
		);

		// Grade a single post (the block editor sidebar).
		register_rest_route(
			self::NS,
			'/grade-post',
			array(
				'methods'             => 'POST',
				'permission_callback' => function ( $req ) {
					$pid = absint( $req->get_param( 'post_id' ) );
					return $pid && current_user_can( 'edit_post', $pid );
				},
				'args'                => array(
					'post_id' => array(
						'type'     => 'integer',
						'required' => true,
					),
				),
				'callback'            => array( __CLASS__, 'grade_post' ),
			)
		);

		// AI bot activity for the AI Activity dashboard.
		register_rest_route(
			self::NS,
			'/bots',
			array(
				'methods'             => 'GET',
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
				'args'                => array(
					'days' => array(
						'type'    => 'integer',
						'default' => 30,
					),
				),
				'callback'            => function ( $req ) {
					$days = absint( $req->get_param( 'days' ) );
					$days = $days > 0 ? min( 90, $days ) : 30;
					return BotsBrief_Bot_Monitor::dashboard( $days );
				},
			)
		);

		// Agent capabilities: state + toggle (Layer 3 enable, not grade).
		register_rest_route(
			self::NS,
			'/agent',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => function () {
						return current_user_can( 'manage_options' );
					},
					'callback'            => array( __CLASS__, 'agent_state' ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => function () {
						return current_user_can( 'manage_options' );
					},
					'args'                => array(
						'key'     => array( 'type' => 'string', 'required' => true ),
						'enabled' => array( 'type' => 'boolean', 'required' => true ),
					),
					'callback'            => array( __CLASS__, 'agent_toggle' ),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/onboarding',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => function () {
						return current_user_can( 'manage_options' );
					},
					'callback'            => array( __CLASS__, 'onboarding_state' ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => function () {
						return current_user_can( 'manage_options' );
					},
					'callback'            => array( __CLASS__, 'onboarding_save' ),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/graph',
			array(
				'methods'             => 'GET',
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
				'callback'            => array( __CLASS__, 'graph_state' ),
			)
		);

		register_rest_route(
			self::NS,
			'/bundle',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => function () {
						return current_user_can( 'manage_options' );
					},
					'callback'            => array( __CLASS__, 'bundle_state' ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => function () {
						return current_user_can( 'manage_options' );
					},
					'callback'            => array( __CLASS__, 'bundle_generate' ),
				),
			)
		);
	}

	/** Everything the setup wizard needs to render, in one fetch. */
	public static function onboarding_state() {
		$s     = botsbrief_get_settings();
		$types = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $key => $obj ) {
			if ( 'attachment' === $key ) {
				continue;
			}
			$counts  = wp_count_posts( $key );
			$types[] = array(
				'key'       => $key,
				'label'     => $obj->labels->name,
				'published' => isset( $counts->publish ) ? (int) $counts->publish : 0,
			);
		}
		$fetching = botsbrief_fetching_bots();
		$bots     = array();
		foreach ( botsbrief_ai_bots() as $bot ) {
			if ( ! isset( $fetching[ $bot['slug'] ] ) ) {
				continue;
			}
			$bots[] = array(
				'slug'    => $bot['slug'],
				'label'   => $bot['label'],
				'purpose' => $bot['purpose'],
			);
		}
		return array(
			'post_types' => $types,
			'bots'       => $bots,
			'settings'   => array(
				'grade_post_types' => (array) $s['grade_post_types'],
				'grade_ua'         => (string) $s['grade_ua'],
			),
		);
	}

	/** Persist the wizard's choices and mark onboarding complete. */
	public static function onboarding_save( $req ) {
		$settings = botsbrief_get_settings();

		$types = $req->get_param( 'grade_post_types' );
		if ( is_array( $types ) ) {
			$settings['grade_post_types'] = botsbrief_valid_post_types( array_map( 'sanitize_key', $types ) );
		}
		$ua = $req->get_param( 'grade_ua' );
		if ( is_string( $ua ) && '' !== $ua ) {
			$settings['grade_ua'] = botsbrief_valid_bot_slug( sanitize_key( $ua ) );
		}
		$caps = $req->get_param( 'capabilities' );
		if ( is_array( $caps ) ) {
			$map = array(
				'markdown' => 'enable_markdown',
				'mcp'      => 'enable_mcp',
				'llms_txt' => 'serve_llms_txt',
			);
			foreach ( $map as $key => $setting ) {
				if ( array_key_exists( $key, $caps ) ) {
					$settings[ $setting ] = ! empty( $caps[ $key ] ) ? 1 : 0;
				}
			}
		}
		update_option( 'botsbrief_settings', $settings );
		update_option( 'botsbrief_onboarded', 1 );
		return array( 'ok' => true );
	}

	/** The internal-link graph + audit for the Readiness Graph tab. */
	public static function graph_state() {
		$store = get_option( 'botsbrief_bundle' );
		$graph = ( is_array( $store ) && isset( $store['graph'] ) ) ? $store['graph'] : array( 'nodes' => array(), 'edges' => array() );
		$built = botsbrief_graph_build( $graph );
		$audit = botsbrief_link_audit( $graph );

		// Trim the audit for transport: the SPA needs orphans and the top
		// linking opportunities, not every per-node row.
		$orphans = array_map(
			function ( $r ) {
				return array(
					'title'    => $r['title'],
					'url'      => $r['url'],
					'post_id'  => $r['post_id'],
					'outbound' => $r['outbound'],
				);
			},
			$audit['orphans']
		);

		return array(
			'graph'       => $built['payload'],
			'concepts'    => $audit['concepts'],
			'edges'       => $audit['edges'],
			'orphans'     => $orphans,
			'opps'        => array_slice( $audit['opps'], 0, 12 ),
			'orphans_csv' => ( count( $orphans ) > 0 ) ? add_query_arg(
				array(
					'action'   => 'botsbrief_audit_export',
					'report'   => 'orphans',
					'_wpnonce' => wp_create_nonce( 'botsbrief_audit_export' ),
				),
				admin_url( 'admin-post.php' )
			) : '',
			'built'       => is_array( $store ) && ! empty( $store['files'] ),
		);
	}

	/** OKF bundle status for the Agent Bundle tab. */
	public static function bundle_state() {
		$store = get_option( 'botsbrief_bundle' );
		$built = is_array( $store ) && ! empty( $store['files'] );
		return array(
			'built'        => $built,
			'stats'        => $built ? $store['stats'] : null,
			'generated'    => $built ? $store['generated'] : null,
			'index_url'    => home_url( '/okf/' ),
			'fallback_url' => add_query_arg( 'okf', 'index.md', home_url( '/' ) ),
			'files'        => $built ? count( $store['files'] ) : 0,
		);
	}

	/** Regenerate the OKF bundle, then report the fresh state. */
	public static function bundle_generate() {
		botsbrief_store_bundle();
		return self::bundle_state();
	}

	public static function agent_state() {
		return array(
			'capabilities' => BotsBrief_Agent::capabilities(),
			'mcp_url'      => BotsBrief_Agent::mcp_url(),
		);
	}

	public static function agent_toggle( $req ) {
		$map = array(
			'markdown' => 'enable_markdown',
			'mcp'      => 'enable_mcp',
			'llms_txt' => 'serve_llms_txt',
			'webmcp'   => 'enable_webmcp',
		);
		$key = (string) $req->get_param( 'key' );
		if ( ! isset( $map[ $key ] ) ) {
			return new WP_Error( 'bb_bad_key', 'Unknown capability.', array( 'status' => 400 ) );
		}
		$settings                 = botsbrief_get_settings();
		$settings[ $map[ $key ] ] = $req->get_param( 'enabled' ) ? 1 : 0;
		update_option( 'botsbrief_settings', $settings );
		return self::agent_state();
	}

	public static function grade( $req ) {
		$grader = new BotsBrief_Grader();
		$pid    = absint( $req->get_param( 'post_id' ) );
		if ( $pid ) {
			return self::for_post( $grader, $pid );
		}
		$url = $req->get_param( 'url' );
		if ( $url ) {
			// Only ever fetch the site's own pages. This is a server-side fetch,
			// so an arbitrary host would be an SSRF vector even behind the admin gate.
			$url  = esc_url_raw( $url );
			$host = wp_parse_url( $url, PHP_URL_HOST );
			if ( ! $host || strtolower( $host ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
				return new WP_Error( 'botsbrief_bad_url', 'BotsBrief only grades pages on this site.', array( 'status' => 400 ) );
			}
		} else {
			$url = home_url( '/' );
		}
		return array_merge( array( 'mode' => 'url' ), $grader->grade_url( $url ) );
	}

	public static function grade_post( $req ) {
		$pid  = absint( $req->get_param( 'post_id' ) );
		$post = get_post( $pid );
		if ( ! $post ) {
			return new WP_Error( 'bb_no_post', 'Post not found.', array( 'status' => 404 ) );
		}
		// Grade the live editor content when provided, else the saved post.
		// Content-scope only (no self-fetch, so no loopback); the url-scope checks
		// run in the site scan after publish.
		$raw  = $req->get_param( 'content' );
		$src  = ( null !== $raw && '' !== $raw ) ? (string) $raw : $post->post_content;
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- applying WordPress core's the_content filter, not defining a plugin hook.
		$html = apply_filters( 'the_content', $src );
		$res  = ( new BotsBrief_Grader() )->grade_html( $html, wp_strip_all_tags( $html ) );
		$res['mode'] = 'content';
		return $res;
	}

	private static function for_post( $grader, $pid ) {
		$post = get_post( $pid );
		if ( ! $post ) {
			return new WP_Error( 'bb_no_post', 'Post not found.', array( 'status' => 404 ) );
		}
		if ( 'publish' === $post->post_status && '' !== get_permalink( $post ) ) {
			return array_merge( array( 'mode' => 'url' ), $grader->grade_url( get_permalink( $post ) ) );
		}
		// Draft or non-public: grade the rendered content only. Page-level checks
		// (title, language, access) are reported once the post is published.
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- applying WordPress core's the_content filter, not defining a plugin hook.
		$html     = apply_filters( 'the_content', $post->post_content );
		$expected = wp_strip_all_tags( $html );
		$res      = $grader->grade_html( $html, $expected );
		$res['mode'] = 'content';
		return $res;
	}
}

BotsBrief_REST::register();
