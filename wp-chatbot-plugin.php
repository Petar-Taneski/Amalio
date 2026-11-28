<?php
/**
 * Plugin Name:       Amalio
 * Plugin URI:        https://example.com/ai-chat-assistant
 * Description:       Amalio - AI-powered chatbot trained on your site content. Guides visitors, answers questions, supports multiple languages.
 * Version:           1.1.6
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Amala Solutions
 * Author URI:        https://amalasolutions.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-chatbot-plugin
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AICHAT_VERSION', '1.1.6' );
define( 'AICHAT_PLUGIN_FILE', __FILE__ );
define( 'AICHAT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AICHAT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AICHAT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once AICHAT_PLUGIN_DIR . 'includes/class-autoloader.php';

AICHAT_Autoloader::register();

register_activation_hook( __FILE__, array( 'AICHAT_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'AICHAT_Deactivator', 'deactivate' ) );

/**
 * Returns the main plugin instance.
 *
 * @return AICHAT_Plugin
 */
function aichat() {
	return AICHAT_Plugin::get_instance();
}

aichat();

if ( file_exists( AICHAT_PLUGIN_DIR . 'plugin-update-checker/plugin-update-checker.php' ) ) {
	require_once AICHAT_PLUGIN_DIR . 'plugin-update-checker/plugin-update-checker.php';

	$aichat_github_repo  = 'Petar-Taneski/Amalio';
	$aichat_github_token = get_option( 'aichat_github_token', '' );

	$aichat_update_checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
		'https://github.com/' . $aichat_github_repo . '/',
		__FILE__,
		'wp-chatbot-plugin'
	);

	if ( ! empty( $aichat_github_token ) ) {
		$aichat_update_checker->setAuthentication( $aichat_github_token );
	}

	$aichat_update_checker->setBranch( 'main' );
	$aichat_update_checker->getVcsApi()->enableReleaseAssets();
}
