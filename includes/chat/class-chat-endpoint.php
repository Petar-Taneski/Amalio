<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AICHAT_Chat_Endpoint {

	private const NAMESPACE = 'aichat/v1';

	public function register_routes(): void {
		register_rest_route( self::NAMESPACE, '/chat', array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => array( $this, 'handle_chat' ),
			'permission_callback' => '__return_true',
			'args'                => array(
				'message'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'session_id' => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'language'   => array(
					'required'          => false,
					'type'              => 'string',
					'default'           => 'en',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'stream'     => array(
					'required' => false,
					'type'     => 'boolean',
					'default'  => true,
				),
			),
		) );

		register_rest_route( self::NAMESPACE, '/reindex', array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => array( $this, 'handle_reindex' ),
			'permission_callback' => function () {
				return current_user_can( 'manage_options' );
			},
		) );
	}

	public function handle_chat( WP_REST_Request $request ) {
		$message    = $request->get_param( 'message' );
		$session_id = $request->get_param( 'session_id' );
		$language   = $request->get_param( 'language' );
		$stream     = $request->get_param( 'stream' );

		if ( empty( $message ) ) {
			return new WP_Error( 'empty_message', __( 'Message cannot be empty.', 'wp-chatbot-plugin' ), array( 'status' => 400 ) );
		}

		$rate_limiter = new AICHAT_Rate_Limiter();
		if ( ! $rate_limiter->is_allowed( $session_id ) ) {
			return new WP_Error(
				'rate_limited',
				__( 'You have reached the message limit. Please try again later.', 'wp-chatbot-plugin' ),
				array( 'status' => 429 )
			);
		}

		$provider = AICHAT_Provider_Factory::create();
		if ( is_wp_error( $provider ) ) {
			return $provider;
		}

		$conversation = new AICHAT_Conversation();
		$conversation->save_message( $session_id, 'user', $message, $language );

		$history = $conversation->get_history( $session_id );

		$lang_instruction = $this->build_language_instruction( $language );

		$prompt_builder = new AICHAT_Prompt_Builder();
		$system_prompt  = $prompt_builder->build( $lang_instruction );

		if ( $stream ) {
			return $this->stream_response( $provider, $system_prompt, $history, $session_id, $language, $conversation );
		}

		$response_text = $provider->chat( $system_prompt, $history );

		if ( is_wp_error( $response_text ) ) {
			return $response_text;
		}

		$conversation->save_message( $session_id, 'assistant', $response_text, $language );

		return rest_ensure_response( array(
			'content'   => $response_text,
			'remaining' => $rate_limiter->get_remaining( $session_id ),
		) );
	}

	private function stream_response(
		AICHAT_Provider_Interface $provider,
		string $system_prompt,
		array $history,
		string $session_id,
		string $language,
		AICHAT_Conversation $conversation
	) {
		while ( ob_get_level() ) {
			ob_end_clean();
		}

		header( 'Content-Type: text/event-stream' );
		header( 'Cache-Control: no-cache' );
		header( 'Connection: keep-alive' );
		header( 'X-Accel-Buffering: no' );

		$full_response = $provider->chat_stream( $system_prompt, $history );

		if ( ! empty( $full_response ) ) {
			$conversation->save_message( $session_id, 'assistant', $full_response, $language );
		}

		exit;
	}

	private function build_language_instruction( string $language_code ): string {
		$detector = new AICHAT_Language_Detector();

		$name_map = array(
			'mk' => 'Macedonian', 'sq' => 'Albanian', 'en' => 'English',
			'sr' => 'Serbian', 'tr' => 'Turkish', 'de' => 'German',
			'fr' => 'French', 'it' => 'Italian', 'es' => 'Spanish',
		);

		$name = $name_map[ $language_code ] ?? 'English';

		$instruction = "LANGUAGE: The user is browsing in {$name} ({$language_code}).\n";
		$instruction .= "ALWAYS respond in {$name}.\n";

		$cyrillic = array( 'mk', 'sr', 'bg', 'ru', 'uk' );
		if ( in_array( $language_code, $cyrillic, true ) ) {
			$instruction .= "Use Cyrillic script for {$name}.\n";
		}

		$instruction .= "ALWAYS reply in {$name}, even if the user writes in a different language. You can understand any language, but you MUST respond only in {$name}.\n";
		$instruction .= "If the user writes in a language other than {$name}, respond to their question in {$name} and add a note at the end suggesting they can switch the website to their preferred language using the language selector on the site, if available.\n";

		return $instruction;
	}

	public function handle_reindex( WP_REST_Request $request ) {
		delete_transient( 'aichat_system_prompt' );
		delete_transient( 'aichat_site_structure' );

		$prompt_builder = new AICHAT_Prompt_Builder();
		$content_block  = $prompt_builder->crawl_and_cache();
		$prompt         = $prompt_builder->build( '' );

		$crawler = new AICHAT_Site_Crawler();
		$contact = $crawler->detect_contact_info();

		$auto_filled = array();
		if ( ! empty( $contact['email'] ) && empty( get_option( 'aichat_contact_email', '' ) ) ) {
			update_option( 'aichat_contact_email', $contact['email'] );
			$auto_filled[] = 'email: ' . $contact['email'];
		}
		if ( ! empty( $contact['phone'] ) && empty( get_option( 'aichat_contact_phone', '' ) ) ) {
			update_option( 'aichat_contact_phone', $contact['phone'] );
			$auto_filled[] = 'phone: ' . $contact['phone'];
		}

		$site_language = get_option( 'aichat_site_language', 'auto' );
		if ( 'auto' !== $site_language ) {
			$provider = AICHAT_Provider_Factory::create();

			if ( ! is_wp_error( $provider ) ) {
				$detector      = new AICHAT_Language_Detector();
				$language_name = $detector->code_to_name( $site_language );
				$translator_prompt = "You are a translator. Translate to {$language_name}. Return ONLY the translation.";

				$welcome_raw = get_option( 'aichat_welcome_message', '' );
				if ( '' !== trim( $welcome_raw ) ) {
					$translated_welcome = $provider->chat( $translator_prompt, array(
						array(
							'role'    => 'user',
							'content' => $welcome_raw,
						),
					) );
					if ( ! is_wp_error( $translated_welcome ) ) {
						set_transient( 'aichat_translated_welcome_' . $site_language, trim( $translated_welcome ), DAY_IN_SECONDS );
					}
				} else {
					delete_transient( 'aichat_translated_welcome_' . $site_language );
				}

				$disclaimer_raw = get_option( 'aichat_disclaimer_text', '' );
				if ( '' !== trim( $disclaimer_raw ) ) {
					$translated_disclaimer = $provider->chat( $translator_prompt, array(
						array(
							'role'    => 'user',
							'content' => $disclaimer_raw,
						),
					) );
					if ( ! is_wp_error( $translated_disclaimer ) ) {
						set_transient( 'aichat_translated_disclaimer_' . $site_language, trim( $translated_disclaimer ), DAY_IN_SECONDS );
					}
				} else {
					delete_transient( 'aichat_translated_disclaimer_' . $site_language );
				}

				$suggested_raw = get_option( 'aichat_suggested_questions', '' );
				if ( '' !== trim( $suggested_raw ) ) {
					$translated_suggested = $provider->chat( $translator_prompt, array(
						array(
							'role'    => 'user',
							'content' => $suggested_raw,
						),
					) );
					if ( ! is_wp_error( $translated_suggested ) ) {
						set_transient( 'aichat_translated_suggested_' . $site_language, trim( $translated_suggested ), DAY_IN_SECONDS );
					}
				} else {
					delete_transient( 'aichat_translated_suggested_' . $site_language );
				}
			}
		}

		$message = __( 'Content re-indexed successfully.', 'wp-chatbot-plugin' );
		if ( ! empty( $auto_filled ) ) {
			$message .= ' ' . sprintf(
				__( 'Auto-detected contact info: %s', 'wp-chatbot-plugin' ),
				implode( ', ', $auto_filled )
			);
		}

		return rest_ensure_response( array(
			'success'       => true,
			'prompt_length' => strlen( $prompt ),
			'message'       => $message,
		) );
	}
}
