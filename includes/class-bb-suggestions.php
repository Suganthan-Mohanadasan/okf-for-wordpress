<?php
/**
 * Plain-English fix-it guidance for each check, written for a non-technical site
 * owner: what it means, why it matters (evidence-led, no hype), and how to fix it
 * (with a "this is a theme or developer job" fallback when it is not a setting).
 * Returned for warn/fail results; pass/na need no advice.
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BotsBrief_Suggestions {

	/**
	 * @return array{what:string,why:string,how:string}|null
	 */
	public static function get( $check_id, $status ) {
		if ( 'pass' === $status || 'na' === $status ) {
			return null;
		}
		$map = self::map();
		return isset( $map[ $check_id ] ) ? $map[ $check_id ] : null;
	}

	private static function map() {
		return array(
			'content_in_html' => array(
				'what' => 'Large parts of this page only appear after JavaScript runs.',
				'why'  => 'AI crawlers from OpenAI, Anthropic and Perplexity do not run JavaScript, so words that are not in the raw HTML cannot be read, quoted, or used to answer questions about you.',
				'how'  => 'Avoid page builders or themes that render the main text with JavaScript. If you use one, turn on its server-side rendering option, or ask your developer to confirm the article text is in the initial HTML.',
			),
			'single_h1' => array(
				'what' => 'This page does not have exactly one H1 heading.',
				'why'  => 'The H1 is the clearest title signal a machine reads. Zero leaves no title; several blur which line is the real one.',
				'how'  => 'Set one H1 per page, usually the post or page title. Most themes and SEO plugins do this automatically; if yours does not, your theme settings or developer can fix it.',
			),
			'heading_order' => array(
				'what' => 'The headings skip levels (for example an H2 followed straight by an H4).',
				'why'  => 'AI systems use the heading order to build an outline of your page. Skipped levels make that outline harder to follow.',
				'how'  => 'Use headings in order: H2 for sections, H3 for sub-points, and so on. In the editor, pick the heading level from the block toolbar rather than choosing by how big the text looks.',
			),
			'link_density' => array(
				'what' => 'A large share of this content is link text.',
				'why'  => 'The tools that pull text out of web pages drop blocks that are mostly links, treating them as menus rather than content.',
				'how'  => 'Keep the main body mostly prose. Move long link lists into a sidebar, footer, or a clearly separate section so the article reads as content.',
			),
			'boilerplate_ratio' => array(
				'what' => 'Navigation and boilerplate outweigh the real content on this page.',
				'why'  => 'When the actual content is a small fraction of the page, extractors are more likely to miss or discard it.',
				'how'  => 'Trim heavy headers, sidebars, and repeated blocks on content pages, or add more substantive body text so the real content is the bulk of the page.',
			),
			'semantic_main' => array(
				'what' => 'The content is not wrapped in a <main> or <article> element.',
				'why'  => 'Those elements tell a machine exactly where the real content starts, so it does not have to guess past your menus and widgets.',
				'how'  => 'This is a theme-level detail. A modern, well-built theme uses these elements; if yours does not, raise it with your theme author or developer.',
			),
			'content_depth' => array(
				'what' => 'This page has very little main content.',
				'why'  => 'Thin pages give an AI system too little to understand or quote with confidence.',
				'how'  => 'Add depth where it genuinely helps the reader: answer the obvious follow-up questions, add an example, or fold in related detail. Do not pad for the sake of word count.',
			),
			'robots_allows_ai' => array(
				'what' => 'Your robots.txt is telling specific AI crawlers to stay out.',
				'why'  => 'Blocked crawlers cannot read or cite your content. This is the one rule they reliably obey.',
				'how'  => 'Remove the Disallow rules for the listed AI crawlers in your robots.txt. If the block was deliberate, you can dismiss this.',
			),
			'not_noindex' => array(
				'what' => 'This page is marked noindex.',
				'why'  => 'AI answer features that are built on search indexes (such as AI Overviews and Copilot) skip noindexed pages.',
				'how'  => 'If this page should be found, remove the noindex setting in your SEO plugin for this page. If it is meant to stay private, leave it as is.',
			),
			'content_reachable_anon' => array(
				'what' => 'A logged-out visitor (which is how crawlers arrive) sees little or none of this content.',
				'why'  => 'If a login, paywall, or cookie wall hides the content, crawlers get the wall, not the page.',
				'how'  => 'Make sure the main content is visible without logging in or clicking a consent banner. If gating is intentional, consider showing a readable summary to logged-out visitors.',
			),
			'http_ok' => array(
				'what' => 'This URL does not return a clean 200 OK to crawlers.',
				'why'  => 'Redirect hops and error codes mean a crawler may never reach the real content.',
				'how'  => 'Link to and publish the final URL directly, and fix any redirect chains or error responses. Your SEO plugin or developer can help trace these.',
			),
			'answer_first' => array(
				'what' => 'This page does not open with a short, direct answer.',
				'why'  => 'AI systems lift concise opening statements as direct answers. A buried or missing lead gives them nothing clean to quote.',
				'how'  => 'Start the page with a one or two sentence answer to the main question, then expand on it below.',
			),
			'qa_structure' => array(
				'what' => 'The page has no question-style headings or FAQ section.',
				'why'  => 'People ask AI systems in questions, so content phrased as those questions maps directly onto what they are answering.',
				'how'  => 'Turn key sections into the questions your readers actually ask, or add a short FAQ block near the end.',
			),
			'scannable' => array(
				'what' => 'The content is hard to scan, with long paragraphs and no lists or tables.',
				'why'  => 'Lists and tables break facts into clean chunks that AI systems extract more reliably than dense prose.',
				'how'  => 'Break long passages into shorter paragraphs, and use a bullet list or table where you present steps, options, or comparisons.',
			),
			'descriptive_headings' => array(
				'what' => 'Some headings are generic, like "Introduction" or "Section 1".',
				'why'  => 'AI systems use headings to understand the page outline, and generic labels tell them nothing about the section.',
				'how'  => 'Rewrite generic headings to describe what the section actually covers.',
			),
			'lang_clear' => array(
				'what' => 'Paragraphs run very long.',
				'why'  => 'Very long paragraphs are harder for an AI system to parse into clean, quotable statements.',
				'how'  => 'Split long paragraphs so each one makes a single clear point.',
			),
			'title_meta' => array(
				'what' => 'The page is missing a clear title or meta description.',
				'why'  => 'These are the lines AI systems and search use to summarise and attribute your page.',
				'how'  => 'Set a descriptive title and a meta description for this page in your SEO plugin (Rank Math or Yoast).',
			),
			'author_visible' => array(
				'what' => 'There is no visible author on the page.',
				'why'  => 'A clear author is a trust and attribution signal that AI systems weigh.',
				'how'  => 'Show a byline on your posts. Most themes have an author setting, or your developer can add one.',
			),
			'dates_visible' => array(
				'what' => 'There is no visible published or updated date.',
				'why'  => 'AI systems use dates to judge how current and reliable a page is.',
				'how'  => 'Show the published or last updated date on your content. Most themes and SEO plugins can enable this.',
			),
			'html_lang' => array(
				'what' => 'The page does not declare its language.',
				'why'  => 'The lang attribute tells machines which language the page is in, so they handle and match it correctly.',
				'how'  => 'This comes from Settings, General, Site Language and is output by your theme. If it is missing, raise it with your theme author.',
			),
			'answer_first_150' => array(
				'what' => 'The direct answer is not in the first 150 words.',
				'why'  => 'Research by Dan Petrovic (Dejan.ai) on AI grounding shows models extract heavily from the opening of a page and pull the lead almost wholesale. An answer further down may never be read.',
				'how'  => 'Put a clear, direct answer to the page\'s main question immediately after the H1, then expand on it below.',
			),
			'clean_lead' => array(
				'what' => 'The lead of the page is crowded with links and navigation.',
				'why'  => 'Petrovic\'s grounding research shows structural noise in the lead is treated as content and competes with your actual answer for a limited extraction budget.',
				'how'  => 'Keep the first few hundred words as clean prose. Move menus, link lists, and long tables of contents out of the lead.',
			),
			'front_loaded' => array(
				'what' => 'The key content is not near the top, and the page may be long.',
				'why'  => 'Grounding plateaus at roughly 540 words per source (Dan Petrovic, Dejan.ai), so a long page gets only partial coverage and anything important near the end is likely missed.',
				'how'  => 'Lead with the most important points. If the page must be long, put the answer and the key facts first.',
			),
			'modular_headers' => array(
				'what' => 'Some subheadings are not followed by a direct answer.',
				'why'  => 'AI models split a page into sections to answer specific sub-queries, and a heading followed immediately by a factual answer maps onto that (Petrovic, Dejan.ai).',
				'how'  => 'Phrase each H2 or H3 as the question or claim, then answer it directly in the first sentence underneath.',
			),
			'concrete_details' => array(
				'what' => 'The page leans on promotional language rather than concrete detail.',
				'why'  => 'Research shows AI models filter out time sensitive promotional claims and keep verifiable specifics like prices, numbers, and steps.',
				'how'  => 'Add concrete data: specific figures, specifications, steps, and dates. Trim superlatives that carry no information.',
			),
			'self_contained' => array(
				'what' => 'Many sentences depend on the ones before them to make sense.',
				'why'  => 'Google pulls exact sentences rather than paraphrases (Petrovic, Dejan.ai), so a sentence that opens with "This" or "It" loses its meaning when extracted on its own.',
				'how'  => 'Make key sentences stand alone. Name the subject instead of opening with a back reference like "This" or "It".',
			),
		);
	}
}
