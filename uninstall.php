<?php
/**
 * Uninstall BotsBrief. Removes the plugin's options, the bot-activity table,
 * the per-post grade meta, and the scheduled prune event. Runs only when the
 * user deletes the plugin from the Plugins screen.
 *
 * @package BotsBrief
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Options.
foreach ( array(
	'botsbrief_settings',
	'botsbrief_bundle',
	'botsbrief_rewrite_version',
	'botsbrief_db_version',
	'botsbrief_migrated_v2',
) as $botsbrief_option ) {
	delete_option( $botsbrief_option );
}

// Per-post grade meta (across all posts).
foreach ( array(
	'_botsbrief_score',
	'_botsbrief_letter',
	'_botsbrief_graded',
	'_botsbrief_audit',
) as $botsbrief_meta_key ) {
	delete_post_meta_by_key( $botsbrief_meta_key );
}

// Scheduled events.
wp_clear_scheduled_hook( 'botsbrief_prune_hits' );

// The bot-activity table (the plugin's own table; the name is built from the
// trusted $wpdb->prefix, not from user input).
global $wpdb;
$botsbrief_table = $wpdb->prefix . 'botsbrief_hits';
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching -- dropping the plugin's own table on uninstall; no core API for this.
$wpdb->query( "DROP TABLE IF EXISTS {$botsbrief_table}" );
