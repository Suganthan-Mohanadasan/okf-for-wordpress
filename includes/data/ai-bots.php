<?php
/**
 * Canonical list of AI crawler / agent user agents.
 * Shared by the readiness grade (robots.txt check), the bot monitor, and the
 * grade's "simulate this crawler" self-fetch.
 *
 * `ua_token` is the case-insensitive substring matched in a robots User-agent
 * line or a request's User-Agent header. `ua_full` is the realistic User-Agent
 * string BotsBrief sends when fetching the site AS that crawler; bots that are
 * robots.txt opt-out tokens rather than distinct fetchers (Google-Extended,
 * Applebot-Extended) have no `ua_full` and are not offered as a simulated UA.
 * Re-verify quarterly; this list moves.
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return array<int,array{slug:string,label:string,ua_token:string,purpose:string,renders_js:bool,ua_full:string}>
 */
function botsbrief_ai_bots() {
	return array(
		array( 'slug' => 'gptbot',            'label' => 'OpenAI GPTBot',         'ua_token' => 'GPTBot',            'purpose' => 'training', 'renders_js' => false, 'ua_full' => 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.1; +https://openai.com/gptbot)' ),
		array( 'slug' => 'oai-searchbot',     'label' => 'OpenAI SearchBot',      'ua_token' => 'OAI-SearchBot',     'purpose' => 'search',   'renders_js' => false, 'ua_full' => 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; OAI-SearchBot/1.0; +https://openai.com/searchbot)' ),
		array( 'slug' => 'chatgpt-user',      'label' => 'ChatGPT-User',          'ua_token' => 'ChatGPT-User',      'purpose' => 'agent',    'renders_js' => false, 'ua_full' => 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; ChatGPT-User/1.0; +https://openai.com/bot)' ),
		array( 'slug' => 'claudebot',         'label' => 'Anthropic ClaudeBot',   'ua_token' => 'ClaudeBot',         'purpose' => 'training', 'renders_js' => false, 'ua_full' => 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; ClaudeBot/1.0; +claudebot@anthropic.com)' ),
		array( 'slug' => 'claude-user',       'label' => 'Anthropic Claude-User', 'ua_token' => 'Claude-User',       'purpose' => 'agent',    'renders_js' => false, 'ua_full' => 'Mozilla/5.0 (compatible; Claude-User/1.0; +Claude-User@anthropic.com)' ),
		array( 'slug' => 'perplexitybot',     'label' => 'PerplexityBot',         'ua_token' => 'PerplexityBot',     'purpose' => 'search',   'renders_js' => false, 'ua_full' => 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; PerplexityBot/1.0; +https://perplexity.ai/perplexitybot)' ),
		array( 'slug' => 'perplexity-user',   'label' => 'Perplexity-User',       'ua_token' => 'Perplexity-User',   'purpose' => 'agent',    'renders_js' => false, 'ua_full' => 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; Perplexity-User/1.0; +https://perplexity.ai/perplexity-user)' ),
		array( 'slug' => 'google-extended',   'label' => 'Google-Extended',       'ua_token' => 'Google-Extended',   'purpose' => 'training', 'renders_js' => false, 'ua_full' => '' ),
		array( 'slug' => 'applebot-extended', 'label' => 'Applebot-Extended',     'ua_token' => 'Applebot-Extended', 'purpose' => 'training', 'renders_js' => false, 'ua_full' => '' ),
		array( 'slug' => 'meta-externalagent','label' => 'Meta-ExternalAgent',    'ua_token' => 'meta-externalagent','purpose' => 'training', 'renders_js' => false, 'ua_full' => 'meta-externalagent/1.1 (+https://developers.facebook.com/docs/sharing/webmasters/crawler)' ),
		array( 'slug' => 'bytespider',        'label' => 'ByteDance Bytespider',  'ua_token' => 'Bytespider',        'purpose' => 'training', 'renders_js' => false, 'ua_full' => 'Mozilla/5.0 (Linux; Android 5.0) AppleWebKit/537.36 (KHTML, like Gecko) Mobile Safari/537.36 (compatible; Bytespider; spider-feedback@bytedance.com)' ),
		array( 'slug' => 'ccbot',             'label' => 'Common Crawl CCBot',    'ua_token' => 'CCBot',             'purpose' => 'training', 'renders_js' => false, 'ua_full' => 'CCBot/2.0 (https://commoncrawl.org/faq/)' ),
		array( 'slug' => 'amazonbot',         'label' => 'Amazonbot',             'ua_token' => 'Amazonbot',         'purpose' => 'search',   'renders_js' => false, 'ua_full' => 'Mozilla/5.0 (compatible; Amazonbot/0.1; +https://developer.amazon.com/support/amazonbot)' ),
		array( 'slug' => 'duckassistbot',     'label' => 'DuckAssistBot',         'ua_token' => 'DuckAssistBot',     'purpose' => 'search',   'renders_js' => false, 'ua_full' => 'Mozilla/5.0 (compatible; DuckAssistBot/1.0; +https://duckduckgo.com/duckassistbot.html)' ),
	);
}

/**
 * The realistic full User-Agent string for a bot slug, for the grade's
 * "simulate this crawler" self-fetch. Empty string if the slug is unknown or
 * is a robots-only opt-out token (no distinct fetcher).
 *
 * @param string $slug Bot slug from botsbrief_ai_bots().
 * @return string
 */
function botsbrief_bot_ua( $slug ) {
	$slug = sanitize_key( $slug );
	foreach ( botsbrief_ai_bots() as $bot ) {
		if ( $bot['slug'] === $slug ) {
			return (string) $bot['ua_full'];
		}
	}
	return '';
}

/**
 * Bots that fetch as themselves, so can be offered as a simulated crawler UA
 * (those with a non-empty ua_full). Keyed by slug => label.
 *
 * @return array<string,string>
 */
function botsbrief_fetching_bots() {
	$out = array();
	foreach ( botsbrief_ai_bots() as $bot ) {
		if ( '' !== (string) $bot['ua_full'] ) {
			$out[ $bot['slug'] ] = $bot['label'];
		}
	}
	return $out;
}
