<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AICHAT_Conversation {

	private string $table_name;

	public function __construct() {
		global $wpdb;
		$this->table_name = $wpdb->prefix . 'aichat_conversations';
	}

	public function save_message( string $session_id, string $role, string $message, string $language, int $tokens = 0 ): void {
		global $wpdb;

		$wpdb->insert(
			$this->table_name,
			array(
				'session_id'  => $session_id,
				'role'        => $role,
				'message'     => $message,
				'language'    => $language,
				'tokens_used' => $tokens,
				'created_at'  => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s', '%s', '%d', '%s' )
		);
	}

	public function get_history( string $session_id, int $limit = 20 ): array {
		global $wpdb;

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT role, message FROM {$this->table_name} WHERE session_id = %s ORDER BY created_at ASC LIMIT %d",
				$session_id,
				$limit
			),
			ARRAY_A
		);

		if ( ! $results ) {
			return array();
		}

		return array_map( function ( $row ) {
			return array(
				'role'    => $row['role'],
				'content' => $row['message'],
			);
		}, $results );
	}

	public function cleanup_old_sessions(): void {
		global $wpdb;

		$timeout = (int) get_option( 'aichat_session_timeout', 30 );

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$this->table_name} WHERE created_at < DATE_SUB(NOW(), INTERVAL %d MINUTE)",
				$timeout
			)
		);
	}
}
