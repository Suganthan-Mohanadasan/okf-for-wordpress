<?php
/**
 * Canonical list of AI crawler / agent user agents.
 * Shared by the readiness grade (robots.txt check) and, later, the bot monitor.
 * `ua_token` is the case-insensitive substring matched in a robots User-agent
 * line or a request's User-Agent header. Re-verify quarterly; this list moves.
 *
 * @package BotsBrief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return array<int,array{slug:string,label:string,ua_token:string,purpose:string,renders_js:bool}>
 */
function botsbrief_ai_bots() {
	return array(
		array( 'slug' => 'gptbot',            'label' => 'OpenAI GPTBot',         'ua_token' => 'GPTBot',            'purpose' => 'training', 'renders_js' => false ),
		array( 'slug' => 'oai-searchbot',     'label' => 'OpenAI SearchBot',      'ua_token' => 'OAI-SearchBot',     'purpose' => 'search',   'renders_js' => false ),
		array( 'slug' => 'chatgpt-user',      'label' => 'ChatGPT-User',          'ua_token' => 'ChatGPT-User',      'purpose' => 'agent',    'renders_js' => false ),
		array( 'slug' => 'claudebot',         'label' => 'Anthropic ClaudeBot',   'ua_token' => 'ClaudeBot',         'purpose' => 'training', 'renders_js' => false ),
		array( 'slug' => 'claude-user',       'label' => 'Anthropic Claude-User', 'ua_token' => 'Claude-User',       'purpose' => 'agent',    'renders_js' => false ),
		array( 'slug' => 'perplexitybot',     'label' => 'PerplexityBot',         'ua_token' => 'PerplexityBot',     'purpose' => 'search',   'renders_js' => false ),
		array( 'slug' => 'perplexity-user',   'label' => 'Perplexity-User',       'ua_token' => 'Perplexity-User',   'purpose' => 'agent',    'renders_js' => false ),
		array( 'slug' => 'google-extended',   'label' => 'Google-Extended',       'ua_token' => 'Google-Extended',   'purpose' => 'training', 'renders_js' => false ),
		array( 'slug' => 'applebot-extended', 'label' => 'Applebot-Extended',     'ua_token' => 'Applebot-Extended', 'purpose' => 'training', 'renders_js' => false ),
		array( 'slug' => 'meta-externalagent','label' => 'Meta-ExternalAgent',    'ua_token' => 'meta-externalagent','purpose' => 'training', 'renders_js' => false ),
		array( 'slug' => 'bytespider',        'label' => 'ByteDance Bytespider',  'ua_token' => 'Bytespider',        'purpose' => 'training', 'renders_js' => false ),
		array( 'slug' => 'ccbot',             'label' => 'Common Crawl CCBot',    'ua_token' => 'CCBot',             'purpose' => 'training', 'renders_js' => false ),
		array( 'slug' => 'amazonbot',         'label' => 'Amazonbot',             'ua_token' => 'Amazonbot',         'purpose' => 'search',   'renders_js' => false ),
		array( 'slug' => 'duckassistbot',     'label' => 'DuckAssistBot',         'ua_token' => 'DuckAssistBot',     'purpose' => 'search',   'renders_js' => false ),
	);
}
