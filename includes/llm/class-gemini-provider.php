<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AICHAT_Gemini_Provider implements AICHAT_Provider_Interface {

	private string $api_key;
	private string $model;
	private string $base_url = 'https://generativelanguage.googleapis.com/v1beta/models/';

	/**
	 * Return the text-capable Gemini models available to this API key.
	 *
	 * The result is cached so loading the Amalio settings screen does not make a
	 * request to Google every time.
	 */
	public static function get_available_models( string $api_key ): array {
		if ( '' === $api_key ) {
			return array();
		}

		$cache_key = 'aichat_gemini_models_' . md5( $api_key );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached && is_array( $cached ) ) {
			return $cached;
		}

		$response = wp_remote_get( 'https://generativelanguage.googleapis.com/v1beta/models?key=' . rawurlencode( $api_key ), array(
			'timeout' => 15,
		) );

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return array();
		}

		$data   = json_decode( wp_remote_retrieve_body( $response ), true );
		$models = array();
		$skip   = array( 'image', 'tts', 'live', 'audio', 'embedding', 'robotics', 'computer', 'research' );

		foreach ( $data['models'] ?? array() as $model ) {
			$name    = $model['name'] ?? '';
			$model_id = str_replace( 'models/', '', $name );
			$methods = $model['supportedGenerationMethods'] ?? array();

			if ( '' === $model_id || ! in_array( 'generateContent', $methods, true ) ) {
				continue;
			}

			$lower_id = strtolower( $model_id );
			$specialized = false;
			foreach ( $skip as $term ) {
				if ( str_contains( $lower_id, $term ) ) {
					$specialized = true;
					break;
				}
			}

			if ( $specialized ) {
				continue;
			}

			$models[ $model_id ] = $model['displayName'] ?? $model_id;
		}

		asort( $models, SORT_NATURAL | SORT_FLAG_CASE );
		set_transient( $cache_key, $models, 6 * HOUR_IN_SECONDS );

		return $models;
	}

	public function __construct( string $api_key, string $model = '' ) {
		$this->api_key = $api_key;
		$this->model   = $model ?: get_option( 'aichat_model', 'gemini-2.5-flash' );
	}

	public function chat( string $system_prompt, array $messages ) {
		$url  = $this->base_url . $this->model . ':generateContent?key=' . $this->api_key;
		$body = $this->build_request_body( $system_prompt, $messages );

		$response = wp_remote_post( $url, array(
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode( $body ),
			'timeout' => 60,
		) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status = wp_remote_retrieve_response_code( $response );
		$data   = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $status !== 200 ) {
			$error_msg = $data['error']['message'] ?? 'Unknown Gemini API error';
			return new WP_Error( 'gemini_api_error', $error_msg, array( 'status' => $status ) );
		}

		return trim( $data['candidates'][0]['content']['parts'][0]['text'] ?? '' );
	}

	/**
	 * Stream chat response. Returns the full concatenated text for storage.
	 * Each chunk is echoed as SSE and flushed immediately to the client.
	 *
	 * @return string Full response text.
	 */
	public function chat_stream( string $system_prompt, array $messages ) {
		$url  = $this->base_url . $this->model . ':streamGenerateContent?alt=sse&key=' . $this->api_key;
		$body = $this->build_request_body( $system_prompt, $messages );

		$full_text = '';

		$ch = curl_init(); // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_init

		curl_setopt_array( $ch, array( // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt_array
			CURLOPT_URL            => $url,
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => wp_json_encode( $body ),
			CURLOPT_HTTPHEADER     => array( 'Content-Type: application/json' ),
			CURLOPT_RETURNTRANSFER => false,
			CURLOPT_TIMEOUT        => 120,
			CURLOPT_WRITEFUNCTION  => function ( $ch, $chunk ) use ( &$full_text ) {
				$lines = explode( "\n", $chunk );

				foreach ( $lines as $line ) {
					$line = trim( $line );

					if ( empty( $line ) || 0 !== strpos( $line, 'data: ' ) ) {
						continue;
					}

					$json_str = substr( $line, 6 );
					$data     = json_decode( $json_str, true );

					if ( ! $data ) {
						continue;
					}

					$text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';

					if ( '' !== $text ) {
						$full_text .= $text;

						echo 'data: ' . wp_json_encode( array( 'content' => $text ) ) . "\n\n";

						if ( ob_get_level() ) {
							ob_flush();
						}
						flush();
					}
				}

				return strlen( $chunk );
			},
		) );

		curl_exec( $ch ); // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_exec

		$error = curl_error( $ch ); // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_error

		if ( $error ) {
			echo 'data: ' . wp_json_encode( array( 'error' => $error ) ) . "\n\n";
		}

		echo "data: [DONE]\n\n";

		if ( ob_get_level() ) {
			ob_flush();
		}
		flush();

		curl_close( $ch ); // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_close

		return $full_text;
	}

	private function build_request_body( string $system_prompt, array $messages ): array {
		$contents = array();

		foreach ( $messages as $msg ) {
			$role = ( 'assistant' === $msg['role'] ) ? 'model' : 'user';

			$contents[] = array(
				'role'  => $role,
				'parts' => array( array( 'text' => $msg['content'] ) ),
			);
		}

		return array(
			'system_instruction' => array(
				'parts' => array( array( 'text' => $system_prompt ) ),
			),
			'contents'           => $contents,
			'generationConfig'   => array(
				'temperature'     => 0.7,
				'maxOutputTokens' => 2048,
			),
		);
	}
}
