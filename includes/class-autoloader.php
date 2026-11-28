<?php
/**
 * Autoloader for plugin classes.
 *
 * @package AI_Chat_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AICHAT_Autoloader
 *
 * Maps AICHAT_ prefixed class names to file paths.
 */
class AICHAT_Autoloader {

	/**
	 * Class name to subdirectory mapping.
	 *
	 * @var array<string, string>
	 */
	private static $subdirectories = array(
		'AICHAT_Provider_Interface'  => 'llm',
		'AICHAT_Gemini_Provider'     => 'llm',
		'AICHAT_Openai_Provider'     => 'llm',
		'AICHAT_Anthropic_Provider'  => 'llm',
		'AICHAT_Provider_Factory'    => 'llm',
		'AICHAT_Site_Crawler'       => 'content',
		'AICHAT_Prompt_Builder'     => 'content',
		'AICHAT_Navigation_Mapper'  => 'content',
		'AICHAT_Language_Detector'  => 'multilingual',
		'AICHAT_Chat_Endpoint'      => 'chat',
		'AICHAT_Conversation'       => 'chat',
		'AICHAT_Rate_Limiter'       => 'chat',
		'AICHAT_Admin_Page'         => 'admin',
		'AICHAT_Settings'           => 'admin',
	);

	/**
	 * Register the autoloader.
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Autoload a class.
	 *
	 * @param string $class_name The class name to load.
	 */
	public static function autoload( $class_name ) {
		if ( 0 !== strpos( $class_name, 'AICHAT_' ) ) {
			return;
		}

		$file_name = 'class-' . strtolower( str_replace( '_', '-', substr( $class_name, 7 ) ) ) . '.php';

		if ( isset( self::$subdirectories[ $class_name ] ) ) {
			$file_path = AICHAT_PLUGIN_DIR . 'includes/' . self::$subdirectories[ $class_name ] . '/' . $file_name;
		} else {
			$file_path = AICHAT_PLUGIN_DIR . 'includes/' . $file_name;
		}

		if ( file_exists( $file_path ) ) {
			require_once $file_path;
		}
	}
}
