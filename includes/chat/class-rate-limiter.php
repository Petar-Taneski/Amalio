<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AICHAT_Rate_Limiter {

	public function is_allowed( string $session_id ): bool {
		$limit = (int) get_option( 'aichat_rate_limit', 30 );

		if ( $limit <= 0 ) {
			return true;
		}

		$count = $this->get_message_count( $session_id );

		return $count < $limit;
	}

	public function get_remaining( string $session_id ): int {
		$limit = (int) get_option( 'aichat_rate_limit', 30 );

		if ( $limit <= 0 ) {
			return PHP_INT_MAX;
		}

		$count = $this->get_message_count( $session_id );

		return max( 0, $limit - $count );
	}

	private function get_message_count( string $session_id ): int {
		global $wpdb;
		$table = $wpdb->prefix . 'aichat_conversations';

		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE session_id = %s AND role = 'user' AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)",
				$session_id
			)
		);

		return (int) $count;
	}
}
