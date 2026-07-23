<?php
/**
 * Orchestrates a readiness grade: fetch the page as a crawler, analyse it, run
 * the checks, and aggregate a 0..100 score with a letter grade. Pure PHP, one
 * self-fetch of the owner's own URL plus robots.txt. No external services.
 *
 * Fetching is separated from grading: grade_url() fetches then grades, while
 * grade_html() grades raw HTML directly (the editor draft path, and tests).
 *
 * Increment 1 scores the two implemented categories (Machine Readability,
 * Crawler Access). Answer Readiness and Identity are declared as pending and
 * shown but not scored, so the headline number renormalises over what is real.
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotsBrief_Grader {

	/** Category and check definitions. Weights are within-category. */
	public static function categories() {
		return array(
			'machine_readability' => array(
				'label'  => 'Machine Readability',
				'weight' => 30,
				'checks' => array(
					'content_in_html'   => 12,
					'single_h1'         => 4,
					'heading_order'     => 4,
					'link_density'      => 5,
					'boilerplate_ratio' => 5,
					'semantic_main'     => 4,
					'content_depth'     => 4,
				),
			),
			'crawler_access' => array(
				'label'  => 'Crawler Access',
				'weight' => 22,
				'checks' => array(
					'robots_allows_ai'       => 10,
					'not_noindex'            => 7,
					'content_reachable_anon' => 6,
					'http_ok'                => 4,
				),
			),
			'grounding_readiness' => array(
				'label'  => 'Grounding Readiness',
				'weight' => 23,
				'checks' => array(
					'answer_first_150' => 6,
					'clean_lead'       => 5,
					'modular_headers'  => 4,
					'front_loaded'     => 3,
					'concrete_details' => 3,
					'self_contained'   => 2,
				),
			),
			'answer_readiness' => array(
				'label'  => 'Answer Readiness',
				'weight' => 12,
				'checks' => array(
					'qa_structure'         => 4,
					'scannable'            => 3,
					'descriptive_headings' => 3,
					'lang_clear'           => 2,
				),
			),
			'identity' => array(
				'label'  => 'Identity and Freshness',
				'weight' => 13,
				'checks' => array(
					'title_meta'     => 4,
					'author_visible' => 4,
					'dates_visible'  => 4,
					'html_lang'      => 3,
				),
			),
		);
	}

	public static function labels() {
		return array(
			'content_in_html'        => 'Content is in the server HTML (no JavaScript needed)',
			'single_h1'              => 'Exactly one H1 heading',
			'heading_order'          => 'Headings do not skip levels',
			'link_density'           => 'Body is content, not mostly links',
			'boilerplate_ratio'      => 'Content outweighs navigation and chrome',
			'semantic_main'          => 'Content sits in a <main> or <article> region',
			'content_depth'          => 'Enough content to understand and quote',
			'robots_allows_ai'       => 'robots.txt allows AI crawlers',
			'not_noindex'            => 'Page is indexable (not noindex)',
			'content_reachable_anon' => 'Content is visible without login or cookie wall',
			'http_ok'                => 'Returns a clean 200 OK',
			'answer_first'           => 'Opens with a direct answer',
			'qa_structure'           => 'Uses question or FAQ structure',
			'scannable'              => 'Scannable with lists, tables, or short paragraphs',
			'descriptive_headings'   => 'Headings describe their sections',
			'lang_clear'             => 'Plain, parseable prose',
			'title_meta'             => 'Has a title and meta description',
			'author_visible'         => 'Author is visible',
			'dates_visible'          => 'Published or updated date is visible',
			'html_lang'              => 'Declares the page language',
			'answer_first_150'       => 'A direct answer in the opening 150 words',
			'clean_lead'             => 'Lead is free of structural noise',
			'modular_headers'        => 'Subheadings followed by a direct answer',
			'front_loaded'           => 'Key content is front-loaded',
			'concrete_details'       => 'Concrete details over promotional claims',
			'self_contained'         => 'Sentences make sense on their own',
		);
	}

	/**
	 * Grade a published URL (the site-scan path). Fetches as a crawler, then grades.
	 *
	 * @return array
	 */
	public function grade_url( $url ) {
		// Fetch as the crawler the owner chose to simulate (Settings → Grading).
		$resp = BotsBrief_Fetcher::fetch( $url, botsbrief_grade_ua() );
		if ( is_wp_error( $resp ) ) {
			return array(
				'url'     => $url,
				'error'   => $resp->get_error_message(),
				'score'   => null,
				'letter'  => null,
				'partial' => true,
			);
		}

		$expected = null;
		$pid      = url_to_postid( $url );
		if ( $pid > 0 ) {
			$post = get_post( $pid );
			if ( $post ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- applying WordPress core's the_content filter, not defining a plugin hook.
				$expected = wp_strip_all_tags( apply_filters( 'the_content', $post->post_content ) );
			}
		}

		$ctx = array(
			'url'           => $url,
			'code'          => (int) $resp['code'],
			'headers'       => $resp['headers'],
			'html'          => $resp['body'],
			'expected_text' => $expected,
			'a'             => BotsBrief_Fetcher::analyse( $resp['body'] ),
			'robots'        => BotsBrief_Fetcher::get_robots( home_url( '/' ) ),
			'home'          => home_url( '/' ),
		);

		return $this->grade_context( $ctx );
	}

	/**
	 * Grade raw HTML directly, no network. Used by the editor draft path and tests.
	 *
	 * @return array
	 */
	public function grade_html( $html, $expected = null, $robots = null ) {
		$ctx = array(
			'url'           => 'inline',
			'code'          => 200,
			'headers'       => array(),
			'html'          => (string) $html,
			'expected_text' => $expected,
			'a'             => BotsBrief_Fetcher::analyse( $html ),
			'robots'        => $robots ? $robots : array( 'ok' => false, 'groups' => array() ),
			'home'          => home_url( '/' ),
		);
		return $this->grade_context( $ctx );
	}

	/** Run the registered checks over a prepared context and aggregate the score. */
	private function grade_context( $ctx ) {
		$labels     = self::labels();
		$categories = array();
		$scored     = array();

		foreach ( self::categories() as $key => $cat ) {
			if ( ! empty( $cat['pending'] ) ) {
				$categories[] = array(
					'key'     => $key,
					'label'   => $cat['label'],
					'weight'  => $cat['weight'],
					'pending' => true,
					'score'   => null,
					'checks'  => array(),
				);
				continue;
			}

			$earned     = 0.0;
			$applicable = 0;
			$checks     = array();

			foreach ( $cat['checks'] as $id => $weight ) {
				if ( ! method_exists( 'BotsBrief_Checks', $id ) ) {
					continue;
				}
				$res    = call_user_func( array( 'BotsBrief_Checks', $id ), $ctx );
				$status = $res['status'];
				if ( 'na' !== $status ) {
					$applicable += $weight;
					$earned     += $weight * self::value( $status );
				}
				$checks[] = array(
					'id'         => $id,
					'label'      => isset( $labels[ $id ] ) ? $labels[ $id ] : $id,
					'weight'     => $weight,
					'status'     => $status,
					'detail'     => $res['detail'],
					'suggestion' => BotsBrief_Suggestions::get( $id, $status ),
				);
			}

			$cat_score = $applicable > 0 ? (int) round( ( $earned / $applicable ) * 100 ) : null;
			if ( null !== $cat_score ) {
				$scored[] = array( 'score' => $cat_score, 'weight' => $cat['weight'] );
			}
			$categories[] = array(
				'key'    => $key,
				'label'  => $cat['label'],
				'weight' => $cat['weight'],
				'score'  => $cat_score,
				'checks' => $checks,
			);
		}

		$wsum = 0;
		$acc  = 0.0;
		foreach ( $scored as $c ) {
			$acc  += $c['score'] * $c['weight'];
			$wsum += $c['weight'];
		}
		$overall = $wsum > 0 ? (int) round( $acc / $wsum ) : null;

		return array(
			'url'        => $ctx['url'],
			'fetched'    => array( 'code' => (int) $ctx['code'] ),
			'score'      => $overall,
			'letter'     => null === $overall ? null : self::letter( $overall ),
			'partial'    => false,
			'categories' => $categories,
		);
	}

	private static function value( $status ) {
		if ( 'pass' === $status ) {
			return 1.0;
		}
		if ( 'warn' === $status ) {
			return 0.5;
		}
		return 0.0;
	}

	public static function letter( $score ) {
		if ( $score >= 90 ) {
			return 'A';
		}
		if ( $score >= 75 ) {
			return 'B';
		}
		if ( $score >= 60 ) {
			return 'C';
		}
		if ( $score >= 40 ) {
			return 'D';
		}
		return 'F';
	}
}
