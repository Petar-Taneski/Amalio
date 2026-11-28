<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AICHAT_Anthropic_Provider implements AICHAT_Provider_Interface {

	private string $api_key;
	private string $model;

	public function __construct( string $api_key, string $model = '' ) {
		$this->api_key = $api_key;
		$this->model   = $model ?: get_option( 'aichat_model', 'claude-sonnet-4-20250514' );
	}

	public function chat( string $system_prompt, array $messages ) {
		$body = $this->build_request_body( $system_prompt, $messages );

		$response = wp_remote_post( 'https://api.anthropic.com/v1/messages', array(
			'headers' => array(
				'Content-Type'      => 'application/json',
				'x-api-key'         => $this->api_key,
				'anthropic-version' => '2023-06-01',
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
			$error_msg = $data['error']['message'] ?? 'Unknown Anthropic API error';
			return new WP_Error( 'anthropic_api_error', $error_msg, array( 'status' => $status ) );
		}

		$text = '';
		foreach ( ( $data['content'] ?? array() ) as $block ) {
			if ( 'text' === ( $block['type'] ?? '' ) ) {
				$text .= $block['text'];
			}
		}

		return trim( $text );
	}

	public function chat_stream( string $system_prompt, array $messages ) {
		$body           = $this->build_request_body( $system_prompt, $messages );
		$body['stream'] = true;

		$full_text = '';

		$ch = curl_init(); // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_init

		curl_setopt_array( $ch, array( // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt_array
			CURLOPT_URL            => 'https://api.anthropic.com/v1/messages',
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => wp_json_encode( $body ),
			CURLOPT_HTTPHEADER     => array(
				'Content-Type: application/json',
				'x-api-key: ' . $this->api_key,
				'anthropic-version: 2023-06-01',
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
					$data     = json_decode( $json_str, true );

					if ( ! $data ) {
						continue;
					}

					$type = $data['type'] ?? '';

					if ( 'content_block_delta' === $type && 'text_delta' === ( $data['delta']['type'] ?? '' ) ) {
						$text = $data['delta']['text'] ?? '';

						if ( '' !== $text ) {
							$full_text .= $text;

							echo 'data: ' . wp_json_encode( array( 'content' => $text ) ) . "\n\n";

							if ( ob_get_level() ) {
								ob_flush();
							}
							flush();
						}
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
		$api_messages = array();

		foreach ( $messages as $msg ) {
			$api_messages[] = array(
				'role'    => $msg['role'],
				'content' => $msg['content'],
			);
		}

		return array(
			'model'      => $this->model,
			'system'     => $system_prompt,
			'messages'   => $api_messages,
			'max_tokens' => 2048,
		);
	}
}
