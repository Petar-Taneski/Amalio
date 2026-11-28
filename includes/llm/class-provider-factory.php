<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AICHAT_Provider_Factory {

	/**
	 * Create an LLM provider instance based on saved settings.
	 *
	 * @return AICHAT_Provider_Interface|WP_Error
	 */
	public static function create() {
		$provider = get_option( 'aichat_provider', 'gemini' );
		$api_key  = get_option( 'aichat_api_key', '' );

		if ( empty( $api_key ) ) {
			return new WP_Error( 'no_api_key', __( 'No API key configured. Go to Settings → AI Chat to add one.', 'wp-chatbot-plugin' ) );
		}

		switch ( $provider ) {
			case 'gemini':
				return new AICHAT_Gemini_Provider( $api_key );
			case 'openai':
				return new AICHAT_Openai_Provider( $api_key );
			case 'anthropic':
				return new AICHAT_Anthropic_Provider( $api_key );
			default:
				return new WP_Error( 'unknown_provider', __( 'Unknown LLM provider.', 'wp-chatbot-plugin' ) );
		}
	}
}
