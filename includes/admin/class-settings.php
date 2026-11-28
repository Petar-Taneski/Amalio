<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AICHAT_Settings {

	public function register(): void {
		register_setting( 'aichat_settings', 'aichat_api_key', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		) );

		register_setting( 'aichat_settings', 'aichat_provider', array(
			'type'              => 'string',
			'default'           => 'gemini',
			'sanitize_callback' => 'sanitize_text_field',
		) );

		register_setting( 'aichat_settings', 'aichat_model', array(
			'type'              => 'string',
			'default'           => 'gemini-2.5-flash',
			'sanitize_callback' => 'sanitize_text_field',
		) );

		register_setting( 'aichat_settings', 'aichat_rate_limit', array(
			'type'              => 'integer',
			'default'           => 30,
			'sanitize_callback' => 'absint',
		) );

		register_setting( 'aichat_settings', 'aichat_session_timeout', array(
			'type'              => 'integer',
			'default'           => 30,
			'sanitize_callback' => 'absint',
		) );

		register_setting( 'aichat_settings', 'aichat_system_prompt_prefix', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_textarea_field',
		) );

		register_setting( 'aichat_settings', 'aichat_widget_position', array(
			'type'              => 'string',
			'default'           => 'bottom-right',
			'sanitize_callback' => 'sanitize_text_field',
		) );

		register_setting( 'aichat_settings', 'aichat_widget_color', array(
			'type'              => 'string',
			'default'           => '#0073aa',
			'sanitize_callback' => 'sanitize_hex_color',
		) );

		register_setting( 'aichat_settings', 'aichat_launcher_color', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
		) );

		register_setting( 'aichat_settings', 'aichat_send_button_color', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
		) );

		register_setting( 'aichat_settings', 'aichat_user_message_text_color', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
		) );

		register_setting( 'aichat_settings', 'aichat_bot_message_text_color', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
		) );

		register_setting( 'aichat_settings', 'aichat_header_text_color', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
		) );

		register_setting( 'aichat_settings', 'aichat_launcher_icon_color', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
		) );

		register_setting( 'aichat_settings', 'aichat_send_icon_color', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
		) );

		register_setting( 'aichat_settings', 'aichat_excluded_pages', array(
			'type'              => 'array',
			'default'           => array(),
			'sanitize_callback' => function ( $input ) {
				if ( ! is_array( $input ) ) {
					return array();
				}
				return array_map( 'absint', $input );
			},
		) );

		register_setting( 'aichat_settings', 'aichat_included_post_types', array(
			'type'              => 'array',
			'default'           => array( 'page', 'post' ),
			'sanitize_callback' => function ( $input ) {
				if ( ! is_array( $input ) ) {
					return array( 'page', 'post' );
				}

				$types = array_values( array_filter( array_map( 'sanitize_key', $input ) ) );
				return empty( $types ) ? array( 'page', 'post' ) : $types;
			},
		) );

		register_setting( 'aichat_settings', 'aichat_welcome_message', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_textarea_field',
		) );

		register_setting( 'aichat_settings', 'aichat_custom_knowledge', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'wp_kses_post',
		) );

		register_setting( 'aichat_settings', 'aichat_suggested_questions', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_textarea_field',
		) );

		register_setting( 'aichat_settings', 'aichat_contact_url', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		) );

		register_setting( 'aichat_settings', 'aichat_site_language', array(
			'type'              => 'string',
			'default'           => 'auto',
			'sanitize_callback' => 'sanitize_text_field',
		) );

		register_setting( 'aichat_settings', 'aichat_contact_email', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_email',
		) );

		register_setting( 'aichat_settings', 'aichat_contact_phone', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		) );

		register_setting( 'aichat_settings', 'aichat_sound_enabled', array(
			'type'              => 'boolean',
			'default'           => true,
			'sanitize_callback' => 'rest_sanitize_boolean',
		) );

		register_setting( 'aichat_settings', 'aichat_widget_title', array(
			'type'              => 'string',
			'default'           => 'Amalio',
			'sanitize_callback' => 'sanitize_text_field',
		) );

		register_setting( 'aichat_settings', 'aichat_widget_icon', array(
			'type'              => 'string',
			'default'           => 'chat',
			'sanitize_callback' => 'sanitize_text_field',
		) );

		register_setting( 'aichat_settings', 'aichat_widget_icon_custom', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		) );

		register_setting( 'aichat_settings', 'aichat_bot_avatar', array(
			'type'              => 'string',
			'default'           => 'none',
			'sanitize_callback' => 'sanitize_text_field',
		) );

		register_setting( 'aichat_settings', 'aichat_bot_avatar_custom', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		) );

		register_setting( 'aichat_settings', 'aichat_header_color', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
		) );

		register_setting( 'aichat_settings', 'aichat_bot_bubble_color', array(
			'type'              => 'string',
			'default'           => '#f0f0f0',
			'sanitize_callback' => 'sanitize_hex_color',
		) );

		register_setting( 'aichat_settings', 'aichat_open_animation', array(
			'type'              => 'string',
			'default'           => 'slide-up',
			'sanitize_callback' => 'sanitize_text_field',
		) );

		register_setting( 'aichat_settings', 'aichat_bubble_pulse', array(
			'type'              => 'boolean',
			'default'           => false,
			'sanitize_callback' => 'rest_sanitize_boolean',
		) );

		register_setting( 'aichat_settings', 'aichat_font_size', array(
			'type'              => 'string',
			'default'           => 'medium',
			'sanitize_callback' => 'sanitize_text_field',
		) );

		register_setting( 'aichat_settings', 'aichat_disclaimer_text', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		) );

		register_setting( 'aichat_settings', 'aichat_github_token', array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		) );
	}
}
