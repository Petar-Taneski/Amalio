<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AICHAT_Site_Crawler {

	/**
	 * Crawl the selected published content types and return structured content.
	 *
	 * @return array Array of content blocks: [{title, url, type, excerpt, content}]
	 */
	public function crawl(): array {
		$excluded = get_option( 'aichat_excluded_pages', array() );
		$contents = array();

		$posts = get_posts( array(
			'post_type'      => $this->get_included_post_types(),
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'exclude'        => array_map( 'intval', (array) $excluded ),
		) );

		foreach ( $posts as $post ) {
			$contents[] = $this->extract_post( $post );
		}

		return $contents;
	}

	public function detect_contact_info(): array {
		$excluded = get_option( 'aichat_excluded_pages', array() );

		$posts = get_posts( array(
			'post_type'      => $this->get_included_post_types(),
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'exclude'        => array_map( 'intval', (array) $excluded ),
		) );

		$email = '';
		$phone = '';

		foreach ( $posts as $post ) {
			$html = $this->render_content( $post );

			if ( ! $email && preg_match( '/mailto:([a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,})/', $html, $m ) ) {
				$email = $m[1];
			}

			if ( ! $phone && preg_match( '/tel:([+0-9\s\-()]{7,})/', $html, $m ) ) {
				$phone = trim( $m[1] );
			}

			if ( $email && $phone ) {
				break;
			}
		}

		return array( 'email' => $email, 'phone' => $phone );
	}

	/**
	 * Return valid public content types selected in the Amalio settings.
	 */
	private function get_included_post_types(): array {
		$public_types = get_post_types( array( 'public' => true ), 'names' );
		unset( $public_types['attachment'] );

		$included = get_option( 'aichat_included_post_types', array( 'page', 'post' ) );
		$included = array_map( 'sanitize_key', (array) $included );
		$included = array_values( array_intersect( $included, array_values( $public_types ) ) );

		return empty( $included ) ? array( 'page', 'post' ) : $included;
	}

	private function extract_post( WP_Post $post ): array {
		$is_blog = ( 'post' === $post->post_type );

		$rendered = $this->render_content( $post );
		$links    = $is_blog ? array() : $this->extract_external_links( $rendered );

		return array(
			'id'             => $post->ID,
			'title'          => $post->post_title,
			'url'            => $this->relative_url( get_permalink( $post->ID ) ),
			'type'           => $post->post_type,
			'excerpt'        => $this->get_clean_excerpt( $post ),
			'content'        => $is_blog ? '' : $this->strip_to_text( $rendered ),
			'external_links' => $links,
		);
	}

	private function render_content( WP_Post $post ): string {
		$content = $post->post_content;

		if ( has_blocks( $content ) ) {
			$content = do_blocks( $content );
		}

		return do_shortcode( $content );
	}

	private function strip_to_text( string $html ): string {
		$text = wp_strip_all_tags( $html );
		$text = preg_replace( '/\s+/', ' ', $text );
		return trim( $text );
	}

	private function extract_external_links( string $html ): array {
		$links = array();
		$home  = home_url();

		if ( ! preg_match_all( '/<a\s[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', $html, $matches, PREG_SET_ORDER ) ) {
			return $links;
		}

		$seen = array();
		foreach ( $matches as $match ) {
			$url  = trim( $match[1] );
			$text = wp_strip_all_tags( trim( $match[2] ) );

			if ( empty( $url ) || '#' === $url[0] || empty( $text ) ) {
				continue;
			}

			if ( 0 === strpos( $url, '/' ) || 0 === strpos( $url, $home ) ) {
				continue;
			}

			if ( 0 !== strpos( $url, 'http' ) ) {
				continue;
			}

			if ( isset( $seen[ $url ] ) ) {
				continue;
			}

			$seen[ $url ] = true;
			$links[] = array( 'text' => $text, 'url' => $url );
		}

		return $links;
	}

	private function get_clean_excerpt( WP_Post $post ): string {
		if ( ! empty( $post->post_excerpt ) ) {
			return wp_strip_all_tags( $post->post_excerpt );
		}

		$content = $this->strip_to_text( $this->render_content( $post ) );
		$words   = explode( ' ', $content );

		if ( count( $words ) > 40 ) {
			return implode( ' ', array_slice( $words, 0, 40 ) ) . '...';
		}

		return $content;
	}

	private function relative_url( string $url ): string {
		$home = home_url();
		if ( 0 === strpos( $url, $home ) ) {
			$path = substr( $url, strlen( $home ) );
			return $path ?: '/';
		}
		return $url;
	}
}
