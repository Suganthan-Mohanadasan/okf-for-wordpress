<?php
/**
 * The individual readiness checks. Each is a pure function of the context the
 * grader prepares (the fetched HTML, its analysis, robots.txt, headers), so it
 * is trivial to reason about and test. Each returns:
 *   array{ status: 'pass'|'warn'|'fail'|'na', detail: string }
 *
 * Phase 2 increment 1 implements the two highest-weight, best-evidenced
 * categories: Machine Readability and Crawler Access. Answer Readiness and
 * Identity follow the same pattern.
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BB_Checks {

	/* ---------------- Machine Readability ---------------- */

	public static function content_in_html( $ctx ) {
		if ( empty( $ctx['expected_text'] ) ) {
			return self::r( 'na', 'Not a single post or page URL, so there is no stored text to compare against.' );
		}
		$cov = BB_Fetcher::coverage( $ctx['expected_text'], $ctx['a']['main_text'] );
		$pct = (int) round( $cov * 100 );
		if ( $cov >= 0.90 ) {
			return self::r( 'pass', "{$pct}% of this page's text is in the server HTML, so crawlers can read it without running JavaScript." );
		}
		if ( $cov >= 0.70 ) {
			return self::r( 'warn', "Only {$pct}% of this page's text is in the server HTML. Some content appears to need JavaScript, which AI crawlers do not run." );
		}
		return self::r( 'fail', "Just {$pct}% of this page's text is in the server HTML. Most of the page only appears after JavaScript runs, so AI crawlers see a near-empty page." );
	}

	public static function single_h1( $ctx ) {
		$n = (int) $ctx['a']['h1_count'];
		if ( 1 === $n ) {
			return self::r( 'pass', 'Exactly one H1 heading, which is the clear title signal machines expect.' );
		}
		if ( 0 === $n ) {
			return self::r( 'warn', 'No H1 heading found, so there is no clear top-level title for the page.' );
		}
		if ( 2 === $n ) {
			return self::r( 'warn', "Found {$n} H1 headings. One main H1 reads more clearly to machines." );
		}
		return self::r( 'fail', "Found {$n} H1 headings. Multiple H1s blur which line is the real title." );
	}

	public static function heading_order( $ctx ) {
		$levels = $ctx['a']['heading_levels'];
		if ( ! $levels ) {
			return self::r( 'warn', 'No headings found, so the page has no machine-readable structure to follow.' );
		}
		$skips = 0;
		for ( $i = 1; $i < count( $levels ); $i++ ) {
			if ( $levels[ $i ] - $levels[ $i - 1 ] > 1 ) {
				$skips++;
			}
		}
		if ( 0 === $skips ) {
			return self::r( 'pass', 'Headings step down one level at a time, so the structure is easy to follow.' );
		}
		if ( 1 === $skips ) {
			return self::r( 'warn', 'One place skips a heading level (for example H2 straight to H4), which muddles the outline.' );
		}
		return self::r( 'fail', "{$skips} places skip heading levels, so the document outline is hard to parse." );
	}

	public static function link_density( $ctx ) {
		$mc = (int) $ctx['a']['main_chars'];
		if ( $mc < 1 ) {
			return self::r( 'na', 'No main content text to measure.' );
		}
		$pct = (int) round( ( $ctx['a']['anchor_chars'] / $mc ) * 100 );
		if ( $pct < 30 ) {
			return self::r( 'pass', "Link text is {$pct}% of the body, so extractors will keep this as real content." );
		}
		if ( $pct <= 50 ) {
			return self::r( 'warn', "Link text is {$pct}% of the body. Dense linking makes extractors more likely to treat blocks as navigation." );
		}
		return self::r( 'fail', "Link text is {$pct}% of the body, so extractors are likely to drop it as a menu, not content." );
	}

	public static function boilerplate_ratio( $ctx ) {
		$ft = (int) BB_Checks_len( $ctx['a']['full_text'] );
		if ( $ft < 1 ) {
			return self::r( 'na', 'No visible text to measure.' );
		}
		$pct = (int) round( ( $ctx['a']['main_chars'] / $ft ) * 100 );
		if ( $pct >= 50 ) {
			return self::r( 'pass', "Main content is {$pct}% of the visible text, so the page is mostly substance, not chrome." );
		}
		if ( $pct >= 30 ) {
			return self::r( 'warn', "Main content is {$pct}% of the visible text. A lot of the page is navigation and boilerplate." );
		}
		return self::r( 'fail', "Main content is only {$pct}% of the visible text, so the real content is buried in chrome." );
	}

	public static function semantic_main( $ctx ) {
		if ( $ctx['a']['has_main'] ) {
			return self::r( 'pass', 'The content sits in a <main> or <article> element, so the main region is easy to identify.' );
		}
		return self::r( 'warn', 'No <main> or <article> wrapper, so machines have to guess where the real content starts.' );
	}

	public static function content_depth( $ctx ) {
		$wc = self::wc( $ctx['a']['main_text'] );
		if ( $wc >= 300 ) {
			return self::r( 'pass', "Around {$wc} words of main content, enough for an AI system to understand and quote." );
		}
		if ( $wc >= 120 ) {
			return self::r( 'warn', "Around {$wc} words of main content, which is on the thin side for a citable answer." );
		}
		return self::r( 'fail', "Only around {$wc} words of main content, too thin for an AI system to rely on." );
	}

	/* ---------------- Crawler Access ---------------- */

	public static function robots_allows_ai( $ctx ) {
		$robots = $ctx['robots'];
		if ( empty( $robots['ok'] ) ) {
			return self::r( 'pass', 'No robots.txt rules block AI crawlers (none found, which means nothing is disallowed).' );
		}
		$blocked = array();
		foreach ( botsbrief_ai_bots() as $bot ) {
			if ( BB_Fetcher::robots_blocks_root( $robots, $bot['ua_token'] ) ) {
				$blocked[] = $bot['label'];
			}
		}
		$total = count( botsbrief_ai_bots() );
		if ( ! $blocked ) {
			return self::r( 'pass', 'robots.txt lets the major AI crawlers in.' );
		}
		$names = implode( ', ', array_slice( $blocked, 0, 4 ) );
		if ( count( $blocked ) <= $total / 2 ) {
			return self::r( 'warn', 'robots.txt blocks some AI crawlers: ' . $names . '.' );
		}
		return self::r( 'fail', 'robots.txt blocks most AI crawlers, including ' . $names . '.' );
	}

	public static function not_noindex( $ctx ) {
		$meta = isset( $ctx['a']['meta_robots'] ) ? $ctx['a']['meta_robots'] : '';
		$head = isset( $ctx['headers']['x-robots-tag'] ) ? strtolower( $ctx['headers']['x-robots-tag'] ) : '';
		if ( false !== strpos( $meta, 'noindex' ) || false !== strpos( $head, 'noindex' ) ) {
			return self::r( 'fail', 'This page is set to noindex, so AI systems built on search indexes will skip it. If that is deliberate, you can ignore this.' );
		}
		return self::r( 'pass', 'The page is indexable, so search-based AI systems can include it.' );
	}

	public static function content_reachable_anon( $ctx ) {
		if ( 200 !== (int) $ctx['code'] ) {
			return self::r( 'fail', 'A logged-out crawler did not get a normal page back (HTTP ' . (int) $ctx['code'] . ').' );
		}
		$mc = (int) $ctx['a']['main_chars'];
		if ( $mc > 200 ) {
			return self::r( 'pass', 'A logged-out crawler sees the full content, so nothing is hidden behind a login or cookie wall.' );
		}
		return self::r( 'warn', 'A logged-out crawler sees very little content, which can mean a login, paywall, or cookie wall is hiding it.' );
	}

	public static function http_ok( $ctx ) {
		$code = (int) $ctx['code'];
		if ( 200 === $code ) {
			return self::r( 'pass', 'The page returns a clean 200 OK to crawlers.' );
		}
		if ( $code >= 300 && $code < 400 ) {
			return self::r( 'warn', 'The page redirects (HTTP ' . $code . '), which adds a hop crawlers may not always follow.' );
		}
		return self::r( 'fail', 'The page returns HTTP ' . $code . ' to crawlers, so they cannot read it.' );
	}

	private static function r( $status, $detail ) {
		return array( 'status' => $status, 'detail' => $detail );
	}

	private static function wc( $text ) {
		$text = trim( (string) $text );
		if ( '' === $text ) {
			return 0;
		}
		return count( preg_split( '/\s+/', $text ) );
	}
}

/** Small helper mirrored from the fetcher for multibyte-safe length. */
function BB_Checks_len( $text ) {
	return function_exists( 'mb_strlen' ) ? mb_strlen( (string) $text ) : strlen( (string) $text );
}
