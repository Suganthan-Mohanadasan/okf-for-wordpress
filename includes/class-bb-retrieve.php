<?php
/**
 * Layer 2, Retrieve: serve any published post or page as clean Markdown, via a
 * `?botsbrief_md=1` query var and `Accept: text/markdown` content negotiation, and
 * advertise it. Also holds the read-only content tool helpers shared with the
 * agent layer (search posts, get a post's Markdown). Reuses the v1.3 Markdown
 * engine (botsbrief_html_to_markdown + the frontmatter/description helpers).
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotsBrief_Retrieve {

	public static function register() {
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		// Priority 0: before redirect_canonical, so the markdown response is not slash-redirected.
		add_action( 'template_redirect', array( __CLASS__, 'maybe_serve' ), 0 );
		add_action( 'template_redirect', array( __CLASS__, 'advertise_header' ), 1 );
		add_action( 'wp_head', array( __CLASS__, 'advertise_head' ) );
	}

	private static function enabled() {
		$s = botsbrief_get_settings();
		return ! empty( $s['enable_markdown'] );
	}

	public static function query_vars( $vars ) {
		$vars[] = 'botsbrief_md';
		return $vars;
	}

	/** True when the client asked for Markdown over HTML in the Accept header. */
	private static function accept_markdown() {
		$accept = isset( $_SERVER['HTTP_ACCEPT'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) ) ) : '';
		return '' !== $accept && false !== strpos( $accept, 'text/markdown' );
	}

	/** Render a single post or page as Markdown: YAML frontmatter, H1, body. */
	public static function post_markdown( $post ) {
		$title = get_the_title( $post );
		$url   = get_permalink( $post );
		$desc  = botsbrief_description( $post );
		$tags  = botsbrief_tags( $post );
		$ts    = get_post_time( 'c', true, $post );
		$type  = ( 'page' === $post->post_type ) ? 'page' : 'article';
		$fm    = botsbrief_frontmatter( $type, $title, $desc, $url, $tags, $ts );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- applying WordPress core's the_content filter, not defining a plugin hook.
		$html  = apply_filters( 'the_content', $post->post_content );
		$body  = botsbrief_html_to_markdown( $html );
		return $fm . "\n\n# " . $title . "\n\n" . $body . "\n";
	}

	/** Serve Markdown for the current singular post when asked. */
	public static function maybe_serve() {
		if ( ! self::enabled() || ! is_singular() ) {
			return;
		}
		$wants = get_query_var( 'botsbrief_md' ) || self::accept_markdown();
		if ( ! $wants ) {
			return;
		}
		$post = get_queried_object();
		if ( ! ( $post instanceof WP_Post ) || 'publish' !== $post->post_status ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: text/markdown; charset=UTF-8' );
		header( 'Vary: Accept', false ); // crucial so caches do not serve markdown to browsers
		header( 'X-Robots-Tag: all', true );
		header( 'Cache-Control: public, max-age=300' );
		echo self::post_markdown( $post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- raw markdown is the response body by design
		exit;
	}

	/** RFC 8288 Link header advertising the markdown alternate on the HTML response. */
	public static function advertise_header() {
		if ( headers_sent() || ! self::enabled() || ! is_singular() || get_query_var( 'botsbrief_md' ) ) {
			return;
		}
		$url = add_query_arg( 'botsbrief_md', '1', get_permalink() );
		header( 'Link: <' . esc_url_raw( $url ) . '>; rel="alternate"; type="text/markdown"', false );
		header( 'Vary: Accept', false );
	}

	/** <link rel="alternate"> hint in the head. */
	public static function advertise_head() {
		if ( ! self::enabled() || ! is_singular() || get_query_var( 'botsbrief_md' ) ) {
			return;
		}
		$url = add_query_arg( 'botsbrief_md', '1', get_permalink() );
		echo '<link rel="alternate" type="text/markdown" href="' . esc_url( $url ) . '">' . "\n";
	}

	/* -------------------------------------------------------------------------
	 * Read-only content tools (shared by the abilities + the MCP server).
	 * ---------------------------------------------------------------------- */

	/** Search published posts and pages by keyword. Returns [{id,title,permalink}]. */
	public static function search_posts( $query, $per_page = 5 ) {
		$per_page = max( 1, min( 20, (int) $per_page ) );
		$q        = new WP_Query(
			array(
				's'              => (string) $query,
				'post_type'      => array( 'post', 'page' ),
				'post_status'    => 'publish',
				'posts_per_page' => $per_page,
				'no_found_rows'  => true,
			)
		);
		$out = array();
		foreach ( $q->posts as $p ) {
			$out[] = array(
				'id'        => $p->ID,
				'title'     => get_the_title( $p ),
				'permalink' => get_permalink( $p ),
			);
		}
		return $out;
	}

	/** Full Markdown of one published post or page by id, or null if not available. */
	public static function get_post_markdown_by_id( $id ) {
		$p = get_post( (int) $id );
		if ( ! ( $p instanceof WP_Post ) || 'publish' !== $p->post_status || ! in_array( $p->post_type, array( 'post', 'page' ), true ) ) {
			return null;
		}
		return self::post_markdown( $p );
	}
}

BotsBrief_Retrieve::register();
