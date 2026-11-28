<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface AICHAT_Provider_Interface {

	/**
	 * Send a chat completion request and return the full response text.
	 *
	 * @param string $system_prompt System instructions and site context.
	 * @param array  $messages      Conversation history [{role, content}, ...].
	 * @return string|WP_Error Response text or error.
	 */
	public function chat( string $system_prompt, array $messages );

	/**
	 * Send a streaming chat request — outputs SSE chunks directly.
	 *
	 * Must be called before any other output. Sends headers and flushes.
	 *
	 * @param string $system_prompt System instructions and site context.
	 * @param array  $messages      Conversation history.
	 */
	public function chat_stream( string $system_prompt, array $messages );
}
