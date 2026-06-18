<?php
/**
 * Layer 3, Act: register the site's read-only content tools as core Abilities
 * (WordPress 6.9+ Abilities API), and expose them over a self-contained MCP
 * server (JSON-RPC) at /wp-json/botsbrief/mcp. Read-only, gated behind the
 * enable_mcp setting, with an Origin check and basic rate limiting.
 *
 * The MCP server is hand-rolled rather than using the Composer-vendored
 * wordpress/mcp-adapter, so the plugin stays dependency-free and self-contained.
 * The same tools are registered as core abilities, so an adapter can bridge them
 * later without changing the tool definitions.
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotsBrief_Agent {

	const NS = 'botsbrief';

	public static function register() {
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_mcp_route' ) );
	}

	/** The read-only tool definitions, shared by the abilities and the MCP server. */
	public static function tools() {
		return array(
			'search-posts'     => array(
				'label'       => 'Search posts',
				'description' => "Search this site's published posts and pages by keyword. Returns id, title, and permalink.",
				'input'       => array(
					'type'       => 'object',
					'properties' => array(
						'query'    => array( 'type' => 'string', 'description' => 'The search keyword.' ),
						'per_page' => array( 'type' => 'integer', 'description' => 'How many results (1 to 20).' ),
					),
					'required'   => array( 'query' ),
				),
				'run'         => array( __CLASS__, 'run_search_posts' ),
			),
			'get-post-markdown' => array(
				'label'       => 'Get post markdown',
				'description' => 'Get the full clean Markdown of one published post or page by its numeric id.',
				'input'       => array(
					'type'       => 'object',
					'properties' => array(
						'id' => array( 'type' => 'integer', 'description' => 'The post or page id.' ),
					),
					'required'   => array( 'id' ),
				),
				'run'         => array( __CLASS__, 'run_get_post_markdown' ),
			),
		);
	}

	public static function run_search_posts( $args ) {
		return BotsBrief_Retrieve::search_posts( isset( $args['query'] ) ? $args['query'] : '', isset( $args['per_page'] ) ? $args['per_page'] : 5 );
	}

	public static function run_get_post_markdown( $args ) {
		$md = BotsBrief_Retrieve::get_post_markdown_by_id( isset( $args['id'] ) ? $args['id'] : 0 );
		return null === $md ? 'No published post or page found for that id.' : $md;
	}

	/** Register the tools as core abilities (forward-compatible with the MCP adapter). */
	public static function register_abilities() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		foreach ( self::tools() as $name => $t ) {
			wp_register_ability(
				self::NS . '/' . $name,
				array(
					'label'               => $t['label'],
					'description'         => $t['description'],
					'input_schema'        => $t['input'],
					'permission_callback' => function () {
						return current_user_can( 'read' );
					},
					'execute_callback'    => $t['run'],
					'meta'                => array( 'mcp' => array( 'public' => true ) ),
				)
			);
		}
	}

	/* -------------------------------------------------------------------------
	 * MCP server (JSON-RPC over HTTP) at /wp-json/botsbrief/mcp
	 * ---------------------------------------------------------------------- */

	public static function register_mcp_route() {
		register_rest_route(
			self::NS,
			'/mcp',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_mcp' ),
				'permission_callback' => array( __CLASS__, 'mcp_permission' ),
			)
		);
	}

	public static function mcp_url() {
		return rest_url( self::NS . '/mcp' );
	}

	public static function mcp_permission() {
		$s = botsbrief_get_settings();
		if ( empty( $s['enable_mcp'] ) ) {
			return new WP_Error( 'botsbrief_mcp_off', 'The BotsBrief MCP server is turned off.', array( 'status' => 404 ) );
		}
		// Read-only, but still gated: works with an application password or a
		// logged-in session. Never open to the world by default.
		if ( ! current_user_can( 'read' ) ) {
			return new WP_Error( 'botsbrief_mcp_auth', 'Authenticate with an application password to use the MCP server.', array( 'status' => 401 ) );
		}
		return true;
	}

	public static function handle_mcp( WP_REST_Request $request ) {
		$origin = $request->get_header( 'origin' );
		if ( $origin && ! self::origin_ok( $origin ) ) {
			return new WP_REST_Response( self::rpc_error( null, -32600, 'Origin not allowed.' ), 200 );
		}
		if ( ! self::rate_ok() ) {
			return new WP_REST_Response( self::rpc_error( null, -32000, 'Rate limit exceeded. Try again shortly.' ), 200 );
		}

		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			return new WP_REST_Response( self::rpc_error( null, -32700, 'Parse error.' ), 200 );
		}

		$id     = isset( $body['id'] ) ? $body['id'] : null;
		$method = isset( $body['method'] ) ? (string) $body['method'] : '';
		$params = isset( $body['params'] ) && is_array( $body['params'] ) ? $body['params'] : array();

		switch ( $method ) {
			case 'initialize':
				return new WP_REST_Response(
					self::rpc_result(
						$id,
						array(
							'protocolVersion' => '2024-11-05',
							'capabilities'    => array( 'tools' => array( 'listChanged' => false ) ),
							'serverInfo'      => array( 'name' => 'botsbrief-server', 'version' => BOTSBRIEF_VERSION ),
						)
					),
					200
				);

			case 'notifications/initialized':
			case 'initialized':
				return new WP_REST_Response( null, 202 ); // notification: no response body

			case 'ping':
				return new WP_REST_Response( self::rpc_result( $id, (object) array() ), 200 );

			case 'tools/list':
				$tools = array();
				foreach ( self::tools() as $name => $t ) {
					$tools[] = array(
						'name'        => $name,
						'description' => $t['description'],
						'inputSchema' => $t['input'],
					);
				}
				return new WP_REST_Response( self::rpc_result( $id, array( 'tools' => $tools ) ), 200 );

			case 'tools/call':
				$name = isset( $params['name'] ) ? (string) $params['name'] : '';
				$args = isset( $params['arguments'] ) && is_array( $params['arguments'] ) ? $params['arguments'] : array();
				$defs = self::tools();
				if ( ! isset( $defs[ $name ] ) ) {
					return new WP_REST_Response( self::rpc_error( $id, -32602, 'Unknown tool: ' . $name ), 200 );
				}
				$result = call_user_func( $defs[ $name ]['run'], $args );
				$text   = is_string( $result ) ? $result : wp_json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
				return new WP_REST_Response(
					self::rpc_result( $id, array( 'content' => array( array( 'type' => 'text', 'text' => $text ) ), 'isError' => false ) ),
					200
				);

			default:
				return new WP_REST_Response( self::rpc_error( $id, -32601, 'Method not found: ' . $method ), 200 );
		}
	}

	private static function rpc_result( $id, $result ) {
		return array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => $result );
	}

	private static function rpc_error( $id, $code, $message ) {
		return array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => array( 'code' => $code, 'message' => $message ) );
	}

	private static function origin_ok( $origin ) {
		return wp_parse_url( $origin, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST );
	}

	/** Crude per-IP limiter: 120 requests per minute, via a transient. */
	private static function rate_ok() {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key = 'botsbrief_mcp_rl_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= 120 ) {
			return false;
		}
		set_transient( $key, $n + 1, MINUTE_IN_SECONDS );
		return true;
	}

	/** Capability state for the admin UI. */
	public static function capabilities() {
		$s = botsbrief_get_settings();
		return array(
			array( 'key' => 'markdown', 'label' => 'Markdown endpoints', 'maturity' => 'Stable', 'note' => 'Serve any page as clean Markdown for agents to fetch.', 'enabled' => ! empty( $s['enable_markdown'] ) ),
			array( 'key' => 'mcp', 'label' => 'MCP server', 'maturity' => 'Read-only', 'note' => 'Expose your content as MCP tools agents can call.', 'enabled' => ! empty( $s['enable_mcp'] ) ),
			array( 'key' => 'llms_txt', 'label' => 'llms.txt', 'maturity' => 'Optional', 'note' => 'An optional content map at your site root.', 'enabled' => ! empty( $s['serve_llms_txt'] ) ),
			array( 'key' => 'webmcp', 'label' => 'WebMCP', 'maturity' => 'Experimental beta', 'note' => "In-browser agents can call your site's tools.", 'enabled' => ! empty( $s['enable_webmcp'] ) ),
		);
	}
}

BotsBrief_Agent::register();
