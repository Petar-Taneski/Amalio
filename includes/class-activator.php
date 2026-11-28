<?php
/**
 * Fired during plugin activation.
 *
 * @package AI_Chat_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AICHAT_Activator
 */
class AICHAT_Activator {

	/**
	 * Run activation routines.
	 */
	public static function activate() {
		self::create_tables();
		self::set_defaults();

		// Flag for redirect to settings on first activation.
		set_transient( 'aichat_activated', true, 30 );
	}

	/**
	 * Create custom database tables.
	 */
	private static function create_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		$table_name      = $wpdb->prefix . 'aichat_conversations';

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			session_id varchar(64) NOT NULL,
			role varchar(16) NOT NULL DEFAULT 'user',
			message text NOT NULL,
			language varchar(10) NOT NULL DEFAULT 'en',
			tokens_used int(11) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_session_id (session_id),
			KEY idx_created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( 'aichat_db_version', AICHAT_VERSION );
	}

	/**
	 * Set default option values.
	 */
	private static function set_defaults() {
		$defaults = array(
			'aichat_provider'             => 'gemini',
			'aichat_model'                => 'gemini-2.5-flash',
			'aichat_rate_limit'           => 30,
			'aichat_session_timeout'      => 30,
			'aichat_system_prompt_prefix' => '',
			'aichat_included_post_types'  => array( 'page', 'post' ),
			'aichat_widget_position'      => 'bottom-right',
			'aichat_widget_color'         => '#0073aa',
			'aichat_welcome_message'      => '',
		);

		foreach ( $defaults as $key => $value ) {
			if ( false === get_option( $key ) ) {
				update_option( $key, $value );
			}
		}
	}
}
