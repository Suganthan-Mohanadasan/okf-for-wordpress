<?php
/**
 * Site scan: grade every published post and page (content-scope, so no
 * self-fetch and no loopback), store the score per post, and serve a worst-first
 * overview plus a site summary. Driven in batches from the Readiness page; large
 * sites can move this to WP Cron later.
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotsBrief_Scan {

	const META_SCORE  = '_botsbrief_score';
	const META_LETTER = '_botsbrief_letter';
	const META_TS     = '_botsbrief_graded';

	public static function register() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'deleted_post', array( __CLASS__, 'clear_meta' ) );
	}

	public static function routes() {
		register_rest_route(
			'botsbrief/v1',
			'/scan',
			array(
				'methods'             => 'POST',
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
				'args'                => array(
					'offset' => array( 'type' => 'integer', 'default' => 0 ),
					'size'   => array( 'type' => 'integer', 'default' => 10 ),
				),
				'callback'            => array( __CLASS__, 'rest_scan' ),
			)
		);
		register_rest_route(
			'botsbrief/v1',
			'/scan-results',
			array(
				'methods'             => 'GET',
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
				'callback'            => array( __CLASS__, 'rest_results' ),
			)
		);
	}

	/** The post types the grade scans (its own setting, separate from the OKF bundle). */
	public static function grade_post_types() {
		$s = botsbrief_get_settings();
		return ! empty( $s['grade_post_types'] ) ? (array) $s['grade_post_types'] : array( 'post', 'page' );
	}

	/** Published, gradable post IDs (the configured grade post types). */
	public static function gradable_ids() {
		$types = self::grade_post_types();
		$q     = new WP_Query(
			array(
				'post_type'      => $types,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		return array_map( 'intval', $q->posts );
	}

	/** Grade one post content-scope and store the score. */
	public static function grade_and_store( $id ) {
		$post = get_post( $id );
		if ( ! ( $post instanceof WP_Post ) ) {
			return null;
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- applying WordPress core's the_content filter, not defining a plugin hook.
		$html   = apply_filters( 'the_content', $post->post_content );
		$res    = ( new BotsBrief_Grader() )->grade_html( $html, wp_strip_all_tags( $html ) );
		$score  = isset( $res['score'] ) && null !== $res['score'] ? (int) $res['score'] : null;
		$letter = isset( $res['letter'] ) ? (string) $res['letter'] : '';
		update_post_meta( $id, self::META_SCORE, null === $score ? '' : $score );
		update_post_meta( $id, self::META_LETTER, $letter );
		update_post_meta( $id, self::META_TS, time() );
		return array(
			'id'     => $id,
			'title'  => get_the_title( $post ),
			'score'  => $score,
			'letter' => $letter,
			'edit'   => get_edit_post_link( $id, 'raw' ),
		);
	}

	public static function rest_scan( $req ) {
		$offset = max( 0, (int) $req->get_param( 'offset' ) );
		$size   = max( 1, min( 25, (int) $req->get_param( 'size' ) ) );
		$ids    = self::gradable_ids();
		$total  = count( $ids );
		$slice  = array_slice( $ids, $offset, $size );
		$batch  = array();
		foreach ( $slice as $id ) {
			$r = self::grade_and_store( $id );
			if ( $r ) {
				$batch[] = $r;
			}
		}
		$scanned = min( $total, $offset + count( $slice ) );
		return array(
			'total'   => $total,
			'scanned' => $scanned,
			'done'    => $scanned >= $total,
			'batch'   => $batch,
		);
	}

	public static function rest_results() {
		return array(
			'results' => self::results(),
			'summary' => self::summary(),
		);
	}

	/** Stored scores, worst first. */
	public static function results( $limit = 200 ) {
		$q   = new WP_Query(
			array(
				'post_type'      => self::grade_post_types(),
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'meta_key'       => self::META_SCORE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'orderby'        => 'meta_value_num',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		$out = array();
		foreach ( $q->posts as $p ) {
			$score = get_post_meta( $p->ID, self::META_SCORE, true );
			if ( '' === $score ) {
				continue;
			}
			$out[] = array(
				'id'     => $p->ID,
				'title'  => get_the_title( $p ),
				'score'  => (int) $score,
				'letter' => (string) get_post_meta( $p->ID, self::META_LETTER, true ),
				'edit'   => get_edit_post_link( $p->ID, 'raw' ),
				'url'    => get_permalink( $p ),
				'type'   => $p->post_type,
			);
		}
		return $out;
	}

	/** Site rollup for the Dashboard. */
	public static function summary() {
		$ids      = self::gradable_ids();
		$total    = count( $ids );
		$scored   = 0;
		$sum      = 0;
		$needwork = 0;
		$worst    = null;
		foreach ( $ids as $id ) {
			$s = get_post_meta( $id, self::META_SCORE, true );
			if ( '' === $s ) {
				continue;
			}
			$s = (int) $s;
			$scored++;
			$sum += $s;
			if ( $s < 75 ) {
				$needwork++;
			}
			if ( null === $worst || $s < $worst['score'] ) {
				$worst = array( 'id' => $id, 'title' => get_the_title( $id ), 'score' => $s );
			}
		}
		return array(
			'total'      => $total,
			'scored'     => $scored,
			'average'    => $scored ? (int) round( $sum / $scored ) : null,
			'needs_work' => $needwork,
			'worst'      => $worst,
		);
	}

	public static function clear_meta( $id ) {
		delete_post_meta( $id, self::META_SCORE );
		delete_post_meta( $id, self::META_LETTER );
		delete_post_meta( $id, self::META_TS );
	}
}

BotsBrief_Scan::register();
