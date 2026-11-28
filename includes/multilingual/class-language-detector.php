<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AICHAT_Language_Detector {

	private static array $locale_to_name = array(
		'mk' => 'Macedonian',
		'sq' => 'Albanian',
		'en' => 'English',
		'sr' => 'Serbian',
		'tr' => 'Turkish',
		'de' => 'German',
		'fr' => 'French',
		'it' => 'Italian',
		'es' => 'Spanish',
		'pt' => 'Portuguese',
		'ru' => 'Russian',
		'bg' => 'Bulgarian',
		'hr' => 'Croatian',
		'bs' => 'Bosnian',
		'sl' => 'Slovenian',
		'ro' => 'Romanian',
		'el' => 'Greek',
		'nl' => 'Dutch',
		'pl' => 'Polish',
		'uk' => 'Ukrainian',
		'ar' => 'Arabic',
		'zh' => 'Chinese',
		'ja' => 'Japanese',
		'ko' => 'Korean',
	);

	// 3-letter and custom slug fallbacks.
	private static array $slug_aliases = array(
		'mkd'        => 'mk',
		'sqi'        => 'sq',
		'alb'        => 'sq',
		'srp'        => 'sr',
		'tur'        => 'tr',
		'deu'        => 'de',
		'fra'        => 'fr',
		'macedonian' => 'mk',
		'albanian'   => 'sq',
		'serbian'    => 'sr',
		'turkish'    => 'tr',
		'english'    => 'en',
	);

	/**
	 * Get the current language as a 2-letter code.
	 *
	 * Checks TranslatePress → WPML → Polylang → URL → WP locale.
	 */
	public function get_current_language_code(): string {
		$raw = $this->detect_raw_code();
		return $this->normalize_code( $raw );
	}

	/**
	 * Get the current language as a human-readable name for the LLM.
	 */
	public function get_current_language_name(): string {
		$code = $this->get_current_language_code();
		return self::$locale_to_name[ $code ] ?? 'English';
	}

	public function code_to_name( string $code ): string {
		return self::$locale_to_name[ $code ] ?? 'English';
	}

	/**
	 * Build the language instruction block for the system prompt.
	 */
	public function get_language_instruction(): string {
		$name = $this->get_current_language_name();
		$code = $this->get_current_language_code();

		$instruction = "LANGUAGE: The user is browsing in {$name} ({$code}).\n";
		$instruction .= "ALWAYS respond in {$name}.\n";

		$cyrillic_langs = array( 'mk', 'sr', 'bg', 'ru', 'uk' );
		if ( in_array( $code, $cyrillic_langs, true ) ) {
			$instruction .= "Use Cyrillic script for {$name}.\n";
		}

		$instruction .= "If the user writes in a different language, switch to match them.\n";

		return $instruction;
	}

	private function detect_raw_code(): string {
		// 1. TranslatePress (primary for this site).
		if ( class_exists( 'TRP_Translate_Press' ) ) {
			global $TRP_LANGUAGE;
			if ( ! empty( $TRP_LANGUAGE ) ) {
				// TRP may return locale format like "mk_MK" or slug like "mk".
				return $TRP_LANGUAGE;
			}
		}

		// 2. WPML.
		if ( has_filter( 'wpml_current_language' ) ) {
			$lang = apply_filters( 'wpml_current_language', null );
			if ( $lang ) {
				return $lang;
			}
		}

		// 3. Polylang.
		if ( function_exists( 'pll_current_language' ) ) {
			$lang = pll_current_language( 'slug' );
			if ( $lang ) {
				return $lang;
			}
		}

		// 4. URL path prefix fallback.
		$path    = trim( wp_parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ), '/' );
		$segment = explode( '/', $path )[0] ?? '';

		if ( $segment && $this->is_known_code( $segment ) ) {
			return $segment;
		}

		// 5. WordPress locale.
		return get_locale();
	}

	private function normalize_code( string $raw ): string {
		$raw = strtolower( trim( $raw ) );

		// Handle locale format like mk_MK → mk.
		if ( str_contains( $raw, '_' ) ) {
			$raw = substr( $raw, 0, strpos( $raw, '_' ) );
		}

		// Check aliases (3-letter codes, custom slugs).
		if ( isset( self::$slug_aliases[ $raw ] ) ) {
			return self::$slug_aliases[ $raw ];
		}

		// Direct 2-letter code.
		if ( isset( self::$locale_to_name[ $raw ] ) ) {
			return $raw;
		}

		return 'en';
	}

	private function is_known_code( string $segment ): bool {
		$lower = strtolower( $segment );
		return isset( self::$locale_to_name[ $lower ] ) || isset( self::$slug_aliases[ $lower ] );
	}
}
