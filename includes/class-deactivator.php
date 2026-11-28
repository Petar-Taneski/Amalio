<?php
/**
 * Fired during plugin deactivation.
 *
 * @package AI_Chat_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AICHAT_Deactivator
 */
class AICHAT_Deactivator {

	/**
	 * Run deactivation routines.
	 *
	 * Clean up transients but preserve settings and data.
	 */
	public static function deactivate() {
		delete_transient( 'aichat_system_prompt' );
		delete_transient( 'aichat_site_structure' );
		delete_transient( 'aichat_activated' );
	}
}
