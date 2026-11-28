<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AICHAT_Openai_Provider implements AICHAT_Provider_Interface {

	private string $api_key;
	private string $model;

	public function __construct( string $api_key, string $model = '' ) {
		$this->api_key = $api_key;
		$this->model   = $model ?: get_option( 'aichat_model', 'gpt-4.1-mini' );
	}

	public function chat( string $system_prompt, array $messages ) {
		$body = $this->build_request_body( $system_prompt, $messages );

		$response = wp_remote_post( 'https://api.openai.com/v1/chat/completions', array(
			'headers' => array(
				'Content-Type'  => 'application/json',
				'Authorization' => 'Bearer ' . $this->api_key,
			),
			'body'    => wp_json_encode( $body ),
			'timeout' => 60,
		) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status = wp_remote_retrieve_response_code( $response );
		$data   = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $status !== 200 ) {
			$error_msg = $data['error']['message'] ?? 'Unknown OpenAI API error';
			return new WP_Error( 'openai_api_error', $error_msg, array( 'status' => $status ) );
		}

		return trim( $data['choices'][0]['message']['content'] ?? '' );
	}

	public function chat_stream( string $system_prompt, array $messages ) {
		$body           = $this->build_request_body( $system_prompt, $messages );
		$body['stream'] = true;

		$full_text = '';

		$ch = curl_init(); // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_init

		curl_setopt_array( $ch, array( // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt_array
			CURLOPT_URL            => 'https://api.openai.com/v1/chat/completions',
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => wp_json_encode( $body ),
			CURLOPT_HTTPHEADER     => array(
				'Content-Type: application/json',
				'Authorization: Bearer ' . $this->api_key,
			),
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

					if ( '[DONE]' === $json_str ) {
						continue;
					}

					$data = json_decode( $json_str, true );

					if ( ! $data ) {
						continue;
					}

					$text = $data['choices'][0]['delta']['content'] ?? '';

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
		$api_messages = array(
			array( 'role' => 'system', 'content' => $system_prompt ),
		);

		foreach ( $messages as $msg ) {
			$api_messages[] = array(
				'role'    => $msg['role'],
				'content' => $msg['content'],
			);
		}

		return array(
			'model'       => $this->model,
			'messages'    => $api_messages,
			'temperature' => 0.7,
			'max_tokens'  => 2048,
		);
	}
}
