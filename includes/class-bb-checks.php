<?php
/**
 * The individual readiness checks. Each is a pure function of the context the
 * grader prepares (the fetched HTML, its analysis, robots.txt, headers), so it
 * is trivial to reason about and test. Each returns:
 *   array{ status: 'pass'|'warn'|'fail'|'na', detail: string }
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotsBrief_Checks {

	/* ---------------- Machine Readability ---------------- */

	public static function content_in_html( $ctx ) {
		if ( empty( $ctx['expected_text'] ) ) {
			return self::r( 'na', 'Not a single post or page URL, so there is no stored text to compare against.' );
		}
		$cov = BotsBrief_Fetcher::coverage( $ctx['expected_text'], $ctx['a']['main_text'] );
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
			return self::r( 'pass', 'Exactly one H1 heading, the clear title signal machines expect.' );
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
		$ft = (int) self::len( $ctx['a']['full_text'] );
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
		$wc = BotsBrief_Fetcher::word_count( $ctx['a']['main_text'] );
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
			return self::r( 'pass', 'No robots.txt rules block AI crawlers.' );
		}
		$blocked = array();
		$bots    = botsbrief_ai_bots();
		foreach ( $bots as $bot ) {
			if ( BotsBrief_Fetcher::robots_blocks_root( $robots, $bot['ua_token'] ) ) {
				$blocked[] = $bot['label'];
			}
		}
		if ( ! $blocked ) {
			return self::r( 'pass', 'robots.txt lets the major AI crawlers in.' );
		}
		$names = implode( ', ', array_slice( $blocked, 0, 4 ) );
		if ( count( $blocked ) <= count( $bots ) / 2 ) {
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
		if ( (int) $ctx['a']['main_chars'] > 200 ) {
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

	/* ---------------- Answer Readiness ---------------- */

	public static function answer_first( $ctx ) {
		$wc = BotsBrief_Fetcher::word_count( $ctx['a']['first_para'] );
		if ( 0 === $wc ) {
			return self::r( 'fail', 'The page does not open with a paragraph, so there is no direct answer for an AI system to lift.' );
		}
		if ( $wc >= 12 && $wc <= 90 ) {
			return self::r( 'pass', 'The page opens with a concise lead paragraph, which is ideal for a direct answer.' );
		}
		if ( $wc > 90 ) {
			return self::r( 'warn', 'The opening paragraph is long, so the direct answer is buried. A short lead reads better to AI systems.' );
		}
		return self::r( 'warn', 'The opening paragraph is very short, so it may not give a complete answer.' );
	}

	public static function qa_structure( $ctx ) {
		if ( $ctx['a']['has_faq'] ) {
			return self::r( 'pass', 'The page uses question-style headings or an FAQ block, which maps cleanly to how people ask AI systems.' );
		}
		return self::r( 'warn', 'No question-style headings or FAQ found. Phrasing some sections as the questions people ask helps AI answer with your content.' );
	}

	public static function scannable( $ctx ) {
		$lists = (int) $ctx['a']['lists'] + (int) $ctx['a']['tables'];
		$paras = $ctx['a']['paras'];
		if ( $lists >= 1 ) {
			return self::r( 'pass', 'The page uses lists or tables, which break information into extractable chunks.' );
		}
		if ( ! $paras ) {
			return self::r( 'warn', 'No paragraphs or lists detected, so the content is hard to scan.' );
		}
		if ( self::median( $paras ) <= 100 ) {
			return self::r( 'pass', 'Paragraphs are a readable length, so the content scans well.' );
		}
		return self::r( 'warn', 'Paragraphs are long and there are no lists or tables, so the content is dense to scan.' );
	}

	public static function descriptive_headings( $ctx ) {
		$texts = $ctx['a']['heading_texts'];
		if ( ! $texts ) {
			return self::r( 'na', 'No headings to assess.' );
		}
		$generic = 0;
		foreach ( $texts as $t ) {
			if ( self::is_generic_heading( $t ) ) {
				$generic++;
			}
		}
		if ( 0 === $generic ) {
			return self::r( 'pass', 'Headings describe their sections, which helps an AI system understand the page outline.' );
		}
		return self::r( 'warn', "{$generic} heading(s) are generic (like 'Introduction' or 'Section 1'). Descriptive headings tell an AI system what each section is about." );
	}

	public static function lang_clear( $ctx ) {
		$paras = $ctx['a']['paras'];
		if ( ! $paras ) {
			return self::r( 'na', 'No paragraphs to assess.' );
		}
		if ( self::median( $paras ) <= 120 ) {
			return self::r( 'pass', 'Sentences and paragraphs are a parseable length.' );
		}
		return self::r( 'warn', 'Paragraphs run very long, which makes the prose harder for an AI system to parse cleanly.' );
	}

	/* ---------------- Identity and Freshness ---------------- */

	public static function title_meta( $ctx ) {
		$t  = trim( (string) $ctx['a']['title'] );
		$md = trim( (string) $ctx['a']['meta_desc'] );
		$tl = self::len( $t );
		$ht = ( '' !== $t && $tl >= 10 && $tl <= 80 );
		$hm = ( '' !== $md );
		if ( $ht && $hm ) {
			return self::r( 'pass', 'The page has a sensible title and a meta description.' );
		}
		if ( $ht || $hm ) {
			return self::r( 'warn', 'The page is missing a clear title or a meta description.' );
		}
		return self::r( 'fail', 'The page has neither a usable title nor a meta description, so AI systems have little to summarise it with.' );
	}

	public static function author_visible( $ctx ) {
		if ( $ctx['a']['has_author'] ) {
			return self::r( 'pass', 'An author is visible, which is a trust signal AI systems use.' );
		}
		return self::r( 'warn', 'No visible author. A byline helps AI systems attribute and trust the content.' );
	}

	public static function dates_visible( $ctx ) {
		if ( $ctx['a']['has_dates'] ) {
			return self::r( 'pass', 'A published or updated date is visible, which signals freshness.' );
		}
		return self::r( 'warn', 'No visible date. A published or updated date helps AI systems judge how current the page is.' );
	}

	public static function html_lang( $ctx ) {
		if ( '' !== trim( (string) $ctx['a']['html_lang'] ) ) {
			return self::r( 'pass', 'The page declares its language, so AI systems handle it correctly.' );
		}
		return self::r( 'warn', 'The <html> tag has no lang attribute, so the page language is left for machines to guess.' );
	}

	/* ---------------- Grounding Readiness (based on Dan Petrovic's grounding research, Dejan.ai) ---------------- */

	public static function answer_first_150( $ctx ) {
		$wc = BotsBrief_Fetcher::word_count( $ctx['a']['first_para'] );
		if ( 0 === $wc ) {
			return self::r( 'fail', 'No opening paragraph, so there is no answer in the lead for an AI model to extract.' );
		}
		$offset = (int) $ctx['a']['first_para_offset'];
		if ( $offset <= 150 && $wc >= 12 ) {
			return self::r( 'pass', 'The answer is in the first 150 words, where extractive models pull from almost wholesale.' );
		}
		if ( $offset <= 150 ) {
			return self::r( 'warn', 'There is content in the first 150 words, but the opener is very short for a complete answer.' );
		}
		return self::r( 'fail', "The first real paragraph starts around word {$offset}, past the lead window models extract from." );
	}

	public static function clean_lead( $ctx ) {
		$pct = (int) round( ( (float) $ctx['a']['lead_anchor_ratio'] ) * 100 );
		if ( $pct < 20 ) {
			return self::r( 'pass', "The lead is {$pct}% link text, so it reads as content rather than navigation." );
		}
		if ( $pct <= 40 ) {
			return self::r( 'warn', "The lead is {$pct}% link text. Menus and link lists in the lead compete with your content for the model's limited budget." );
		}
		return self::r( 'fail', "The lead is {$pct}% link text, so structural noise crowds out your content in the part models read first." );
	}

	public static function front_loaded( $ctx ) {
		$words  = (int) $ctx['a']['main_words'];
		$offset = (int) $ctx['a']['first_para_offset'];
		if ( $words < 120 ) {
			return self::r( 'na', 'Too little content to judge front-loading.' );
		}
		if ( $offset <= 150 ) {
			return self::r( 'pass', 'The key content is front-loaded, so it fits inside the budget models extract per source.' );
		}
		if ( $words > 2500 ) {
			return self::r( 'fail', "This page is long (around {$words} words) and the answer is not front-loaded, so most of it falls outside the extraction budget." );
		}
		return self::r( 'warn', 'Front-load the key points. Extraction plateaus well before the end of a long page, so what comes first counts most.' );
	}

	public static function modular_headers( $ctx ) {
		$n = (int) $ctx['a']['subhead_count'];
		if ( $n < 1 ) {
			return self::r( 'warn', 'No subheadings, so the page is not broken into answerable sections.' );
		}
		$ratio = $ctx['a']['subheads_answered'] / $n;
		if ( $ratio >= 0.8 ) {
			return self::r( 'pass', 'Subheadings are followed directly by a substantive answer, which matches how models parse for sub-queries.' );
		}
		if ( $ratio >= 0.5 ) {
			return self::r( 'warn', 'Some subheadings are not followed by a direct answer, so those sections are harder to extract cleanly.' );
		}
		return self::r( 'fail', 'Most subheadings are not followed by a direct answer, so the page does not map onto the questions models ask.' );
	}

	public static function concrete_details( $ctx ) {
		$numbers      = (int) $ctx['a']['number_count'];
		$lists        = (int) $ctx['a']['lists'] + (int) $ctx['a']['tables'];
		$words        = max( 1, (int) $ctx['a']['main_words'] );
		$superl_per_k = ( $ctx['a']['superlative_count'] / $words ) * 1000;
		$concrete     = ( $numbers >= 5 ) || ( $lists >= 1 && $numbers >= 2 );
		if ( $superl_per_k >= 8 ) {
			return self::r( 'warn', 'The page is heavy on promotional language. Models filter that out and keep verifiable, concrete facts.' );
		}
		if ( $concrete ) {
			return self::r( 'pass', 'The page leans on concrete details (numbers, specifics) rather than promotional claims.' );
		}
		return self::r( 'warn', 'Few concrete details (numbers, specs, steps). Specifics are what models extract and trust.' );
	}

	public static function self_contained( $ctx ) {
		$s = (int) $ctx['a']['sentence_count'];
		if ( $s < 5 ) {
			return self::r( 'na', 'Too few sentences to assess.' );
		}
		$ratio = $ctx['a']['pronoun_openers'] / $s;
		$pct   = (int) round( $ratio * 100 );
		if ( $ratio < 0.12 ) {
			return self::r( 'pass', 'Sentences mostly stand on their own, so they keep their meaning when extracted in isolation.' );
		}
		if ( $ratio < 0.2 ) {
			return self::r( 'warn', "About {$pct}% of sentences open with a back-reference (This, It, They), which loses meaning when a model lifts them alone." );
		}
		return self::r( 'fail', "Around {$pct}% of sentences open with a back-reference, so many lose their meaning when extracted on their own." );
	}

	/* ---------------- helpers ---------------- */

	private static function r( $status, $detail ) {
		return array( 'status' => $status, 'detail' => $detail );
	}

	private static function median( $arr ) {
		if ( ! $arr ) {
			return 0;
		}
		sort( $arr );
		$n = count( $arr );
		$m = intdiv( $n, 2 );
		return ( 0 === $n % 2 ) ? ( $arr[ $m - 1 ] + $arr[ $m ] ) / 2 : $arr[ $m ];
	}

	private static function is_generic_heading( $text ) {
		$t = strtolower( trim( $text ) );
		$exact = array( 'introduction', 'intro', 'overview', 'conclusion', 'summary', 'untitled', 'read more', 'more', 'contents', 'table of contents' );
		if ( in_array( $t, $exact, true ) ) {
			return true;
		}
		return (bool) preg_match( '/^(section|part|step|chapter)\s*\d+$/', $t );
	}

	private static function len( $text ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( (string) $text ) : strlen( (string) $text );
	}
}
