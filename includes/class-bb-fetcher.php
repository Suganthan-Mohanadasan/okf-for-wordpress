<?php
/**
 * Fetches the site as an AI crawler sees it and extracts the structural signals
 * the readiness checks need. There is no JS engine here, and that is correct: a
 * non-rendering crawler reads the same raw HTML that wp_remote_get returns, so
 * this is exactly the crawler's-eye view. Pure PHP, no external services.
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotsBrief_Fetcher {

	/** A realistic, current GPTBot UA. Configurable later via settings. */
	const DEFAULT_UA = 'Mozilla/5.0 (compatible; GPTBot/1.1; +https://openai.com/gptbot)';

	/** Words of the lead region the grounding checks examine (Petrovic: noise in the lead competes for budget). */
	const LEAD_WORDS = 800;

	/**
	 * GET a URL as a cookieless AI bot. Cookieless on purpose so a login or
	 * cookie wall reveals itself.
	 *
	 * @return array{code:int,headers:array<string,string>,body:string}|WP_Error
	 */
	public static function fetch( $url, $ua = null ) {
		$res = wp_remote_get(
			$url,
			array(
				'user-agent'  => $ua ? $ua : self::DEFAULT_UA,
				'timeout'     => 15,
				'redirection' => 3,
				'cookies'     => array(),
				'headers'     => array( 'Accept' => 'text/html' ),
				'sslverify'   => true,
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}

		$headers = array();
		foreach ( wp_remote_retrieve_headers( $res ) as $key => $value ) {
			$headers[ strtolower( $key ) ] = is_array( $value ) ? implode( ', ', $value ) : (string) $value;
		}

		return array(
			'code'    => (int) wp_remote_retrieve_response_code( $res ),
			'headers' => $headers,
			'body'    => (string) wp_remote_retrieve_body( $res ),
		);
	}

	/**
	 * Parse HTML once and pull every structural signal the checks need.
	 *
	 * @return array
	 */
	public static function analyse( $html ) {
		$empty = array(
			'main_text'         => '',
			'full_text'         => '',
			'main_words'        => 0,
			'h1_count'          => 0,
			'heading_levels'    => array(),
			'heading_texts'     => array(),
			'has_main'          => false,
			'anchor_chars'      => 0,
			'main_chars'        => 0,
			'meta_robots'       => '',
			'title'             => '',
			'meta_desc'         => '',
			'has_canonical'     => false,
			'html_lang'         => '',
			'has_author'        => false,
			'has_dates'         => false,
			'lists'             => 0,
			'tables'            => 0,
			'first_para'        => '',
			'first_para_offset' => 0,
			'paras'             => array(),
			'has_faq'           => false,
			// Grounding signals (SRO).
			'lead_anchor_ratio' => 0.0,
			'subhead_count'     => 0,
			'subheads_answered' => 0,
			'number_count'      => 0,
			'superlative_count' => 0,
			'sentence_count'    => 0,
			'pronoun_openers'   => 0,
		);
		if ( '' === trim( (string) $html ) ) {
			return $empty;
		}

		$dom  = new DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );

		$xpath = new DOMXPath( $dom );

		// --- head / document reads (before any removal) ---
		$title    = self::first_value( $xpath, '//title' );
		$metadesc = self::first_attr( $xpath, '//meta[translate(@name,"DESCRIPTION","description")="description"]/@content' );
		$canon    = (bool) $xpath->query( '//link[translate(@rel,"CANONICAL","canonical")="canonical"]' )->length;
		$lang     = self::first_attr( $xpath, '//html/@lang' );
		$robots   = strtolower( self::first_attr( $xpath, '//meta[translate(@name,"ROBOTS","robots")="robots"]/@content' ) );

		$h1_count       = (int) $xpath->query( '//h1' )->length;
		$heading_levels = array();
		$heading_texts  = array();
		foreach ( $xpath->query( '//*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6]' ) as $h ) {
			$heading_levels[] = (int) substr( $h->nodeName, 1 );
			$heading_texts[]  = self::normalise( $h->textContent );
		}

		$has_main = (bool) $xpath->query( '//main | //article' )->length;

		$has_author = (bool) $xpath->query(
			'//meta[translate(@name,"AUTHOR","author")="author"] | //*[@rel="author"] | //*[@itemprop="author"]'
			. ' | //*[contains(concat(" ",normalize-space(@class)," ")," author ") or contains(@class,"byline")]'
		)->length;

		$has_dates = (bool) $xpath->query(
			'//time[@datetime] | //meta[@property="article:published_time"] | //*[@itemprop="datePublished"]'
		)->length;

		$has_faq_schema = ( false !== stripos( $html, 'FAQPage' ) );

		// --- remove non-content, then measure full text ---
		foreach ( $xpath->query( '//script | //style | //noscript | //template | //svg' ) as $n ) {
			if ( $n->parentNode ) {
				$n->parentNode->removeChild( $n );
			}
		}
		$body      = $xpath->query( '//body' );
		$body_node = $body->length ? $body->item( 0 ) : $dom->documentElement;
		$full_text = self::normalise( $body_node ? $body_node->textContent : '' );

		// --- remove chrome, then measure the main region ---
		foreach ( $xpath->query( '//nav | //header | //footer | //aside | //form' ) as $n ) {
			if ( $n->parentNode ) {
				$n->parentNode->removeChild( $n );
			}
		}
		$main_q = $xpath->query( '//main | //article' );
		$root   = $main_q->length ? $main_q->item( 0 ) : $body_node;

		$main_text = self::normalise( $root ? $root->textContent : '' );

		$anchor_chars     = 0;
		$lists            = 0;
		$tables           = 0;
		$first_para       = '';
		$paras            = array();
		$subhead_count    = 0;
		$subheads_ans     = 0;
		$lead_anchor_rat  = 0.0;
		if ( $root ) {
			foreach ( $xpath->query( './/a', $root ) as $a ) {
				$anchor_chars += self::len( self::normalise( $a->textContent ) );
			}
			$lists  = (int) $xpath->query( './/ul | .//ol', $root )->length;
			$tables = (int) $xpath->query( './/table', $root )->length;
			foreach ( $xpath->query( './/p', $root ) as $p ) {
				$t = self::normalise( $p->textContent );
				if ( '' === $t ) {
					continue;
				}
				if ( '' === $first_para ) {
					$first_para = $t;
				}
				$paras[] = self::word_count( $t );
			}

			// Lead region: link density across the first LEAD_WORDS words (structural noise check).
			$lead = array( 'limit' => self::LEAD_WORDS, 'count' => 0, 'chars' => 0, 'anchor' => 0, 'done' => false );
			self::lead_walk( $root, false, $lead );
			$lead_anchor_rat = $lead['chars'] > 0 ? $lead['anchor'] / $lead['chars'] : 0.0;

			// Modular headers: each H2/H3 followed by a real content block (a direct answer).
			foreach ( $xpath->query( './/h2 | .//h3', $root ) as $h ) {
				$subhead_count++;
				$sib = $h->nextSibling;
				while ( $sib && XML_ELEMENT_NODE !== $sib->nodeType ) {
					$sib = $sib->nextSibling;
				}
				if ( $sib && self::word_count( self::normalise( $sib->textContent ) ) >= 8 ) {
					$subheads_ans++;
				}
			}
		}

		// First-paragraph offset in words (for "answer in the first 150 words").
		$first_para_offset = 0;
		if ( '' !== $first_para ) {
			$probe = function_exists( 'mb_substr' ) ? mb_substr( $first_para, 0, 50 ) : substr( $first_para, 0, 50 );
			$pos   = stripos( $main_text, $probe );
			if ( false !== $pos && $pos > 0 ) {
				$first_para_offset = self::word_count( substr( $main_text, 0, $pos ) );
			}
		}

		// Concreteness + self-containment heuristics over the main text.
		$number_count = preg_match_all( '/(?<![\w])\d[\d.,]*/', $main_text );
		$superlatives = 'best|greatest|amazing|incredible|ultimate|revolutionary|leading|premier|world-class|cutting-edge|unmatched|unbeatable|finest|top-notch|game-changing|state-of-the-art|exceptional|outstanding';
		$superl_count = preg_match_all( '/\b(?:' . $superlatives . ')\b/i', $main_text );

		$sentences       = preg_split( '/(?<=[.!?])\s+/', $main_text, -1, PREG_SPLIT_NO_EMPTY );
		$sentence_count  = is_array( $sentences ) ? count( $sentences ) : 0;
		$pronoun_openers = 0;
		if ( $sentences ) {
			foreach ( $sentences as $s ) {
				if ( preg_match( '/^(this|that|it|these|those|they|there|here)\b/i', trim( $s ) ) ) {
					$pronoun_openers++;
				}
			}
		}

		return array(
			'main_text'         => $main_text,
			'full_text'         => $full_text,
			'main_words'        => self::word_count( $main_text ),
			'h1_count'          => $h1_count,
			'heading_levels'    => $heading_levels,
			'heading_texts'     => $heading_texts,
			'has_main'          => $has_main,
			'anchor_chars'      => $anchor_chars,
			'main_chars'        => self::len( $main_text ),
			'meta_robots'       => $robots,
			'title'             => $title,
			'meta_desc'         => $metadesc,
			'has_canonical'     => $canon,
			'html_lang'         => trim( $lang ),
			'has_author'        => $has_author,
			'has_dates'         => $has_dates,
			'lists'             => $lists,
			'tables'            => $tables,
			'first_para'        => $first_para,
			'first_para_offset' => $first_para_offset,
			'paras'             => $paras,
			'has_faq'           => $has_faq_schema || ( $root && $xpath->query( './/dl | .//details', $root )->length ) || self::any_question( $heading_texts ),
			'lead_anchor_ratio' => $lead_anchor_rat,
			'subhead_count'     => $subhead_count,
			'subheads_answered' => $subheads_ans,
			'number_count'      => (int) $number_count,
			'superlative_count' => (int) $superl_count,
			'sentence_count'    => $sentence_count,
			'pronoun_openers'   => $pronoun_openers,
		);
	}

	/** Pre-order walk of the lead region, counting words and anchor-text chars up to a word cap. */
	private static function lead_walk( $node, $in_anchor, &$out ) {
		if ( $out['done'] || ! $node->childNodes ) {
			return;
		}
		foreach ( $node->childNodes as $child ) {
			if ( $out['done'] ) {
				return;
			}
			if ( XML_TEXT_NODE === $child->nodeType ) {
				$t = self::normalise( $child->textContent );
				if ( '' === $t ) {
					continue;
				}
				foreach ( preg_split( '/\s+/', $t ) as $w ) {
					if ( $out['count'] >= $out['limit'] ) {
						$out['done'] = true;
						return;
					}
					$len             = self::len( $w ) + 1;
					$out['count']   += 1;
					$out['chars']   += $len;
					if ( $in_anchor ) {
						$out['anchor'] += $len;
					}
				}
			} elseif ( XML_ELEMENT_NODE === $child->nodeType ) {
				self::lead_walk( $child, $in_anchor || 'a' === strtolower( $child->nodeName ), $out );
			}
		}
	}

	/**
	 * Coverage: fraction of the expected text's 8-word shingles present in the haystack.
	 *
	 * @return float 0..1
	 */
	public static function coverage( $expected, $haystack ) {
		$e = self::words( $expected );
		$h = ' ' . implode( ' ', self::words( $haystack ) ) . ' ';
		$n = 8;
		if ( count( $e ) < $n ) {
			if ( ! $e ) {
				return 1.0;
			}
			$found = 0;
			foreach ( $e as $w ) {
				if ( false !== strpos( $h, ' ' . $w . ' ' ) ) {
					$found++;
				}
			}
			return $found / count( $e );
		}
		$total = 0;
		$found = 0;
		for ( $i = 0; $i + $n <= count( $e ); $i++ ) {
			$total++;
			$shingle = ' ' . implode( ' ', array_slice( $e, $i, $n ) ) . ' ';
			if ( false !== strpos( $h, $shingle ) ) {
				$found++;
			}
		}
		return $total ? $found / $total : 1.0;
	}

	/**
	 * Fetch and parse robots.txt into UA groups.
	 *
	 * @return array{ok:bool,groups:array<int,array{agents:string[],disallows:string[],allows:string[]}>}
	 */
	public static function get_robots( $home_url ) {
		$res = self::fetch( trailingslashit( $home_url ) . 'robots.txt' );
		if ( is_wp_error( $res ) || 200 !== $res['code'] ) {
			return array( 'ok' => false, 'groups' => array() );
		}
		$groups  = array();
		$current = null;
		$started = false;
		foreach ( preg_split( '/\r\n|\r|\n/', $res['body'] ) as $line ) {
			$line = trim( preg_replace( '/#.*$/', '', $line ) );
			if ( '' === $line || false === strpos( $line, ':' ) ) {
				continue;
			}
			list( $field, $value ) = array_map( 'trim', explode( ':', $line, 2 ) );
			$field = strtolower( $field );
			if ( 'user-agent' === $field ) {
				if ( ! $current || $started ) {
					$current  = array( 'agents' => array(), 'disallows' => array(), 'allows' => array() );
					$groups[] = &$current;
					$started  = false;
				}
				$current['agents'][] = strtolower( $value );
			} elseif ( $current && 'disallow' === $field ) {
				$current['disallows'][] = $value;
				$started                = true;
			} elseif ( $current && 'allow' === $field ) {
				$current['allows'][] = $value;
				$started             = true;
			}
		}
		unset( $current );
		return array( 'ok' => true, 'groups' => $groups );
	}

	/** Is a bot fully blocked (Disallow: /) by its most-specific applicable group? */
	public static function robots_blocks_root( $robots, $ua_token ) {
		if ( empty( $robots['ok'] ) || empty( $robots['groups'] ) ) {
			return false;
		}
		$token   = strtolower( $ua_token );
		$matched = null;
		$wild    = null;
		foreach ( $robots['groups'] as $g ) {
			foreach ( $g['agents'] as $agent ) {
				if ( '*' === $agent ) {
					$wild = $g;
				} elseif ( false !== strpos( $token, $agent ) || false !== strpos( $agent, $token ) ) {
					$matched = $g;
				}
			}
		}
		$group = $matched ? $matched : $wild;
		if ( ! $group ) {
			return false;
		}
		return in_array( '/', $group['disallows'], true ) && ! in_array( '/', $group['allows'], true );
	}

	/* ---------------- helpers ---------------- */

	private static function first_value( $xpath, $expr ) {
		$q = $xpath->query( $expr );
		return $q->length ? self::normalise( $q->item( 0 )->textContent ) : '';
	}

	private static function first_attr( $xpath, $expr ) {
		$q = $xpath->query( $expr );
		return $q->length ? trim( (string) $q->item( 0 )->nodeValue ) : '';
	}

	private static function any_question( $texts ) {
		foreach ( $texts as $t ) {
			if ( '' !== $t && '?' === substr( $t, -1 ) ) {
				return true;
			}
		}
		return false;
	}

	public static function word_count( $text ) {
		$text = trim( (string) $text );
		return '' === $text ? 0 : count( preg_split( '/\s+/', $text ) );
	}

	private static function normalise( $text ) {
		return trim( preg_replace( '/\s+/', ' ', (string) $text ) );
	}

	private static function words( $text ) {
		$text = strtolower( self::normalise( $text ) );
		return '' === $text ? array() : preg_split( '/[^a-z0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY );
	}

	private static function len( $text ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
	}
}
