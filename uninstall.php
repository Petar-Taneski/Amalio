<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package AI_Chat_Assistant
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Remove custom tables.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}aichat_conversations" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

// Remove options.
$options = array(
	'aichat_api_key',
	'aichat_provider',
	'aichat_model',
	'aichat_rate_limit',
	'aichat_session_timeout',
	'aichat_system_prompt_prefix',
	'aichat_included_post_types',
	'aichat_excluded_pages',
	'aichat_widget_position',
	'aichat_widget_color',
	'aichat_welcome_message',
	'aichat_content_hash',
	'aichat_db_version',
	'aichat_github_token',
);

foreach ( $options as $option ) {
	delete_option( $option );
}

// Remove transients.
delete_transient( 'aichat_system_prompt' );
delete_transient( 'aichat_site_structure' );
