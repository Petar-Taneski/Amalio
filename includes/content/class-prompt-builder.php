<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AICHAT_Prompt_Builder {

	private AICHAT_Site_Crawler $crawler;
	private AICHAT_Navigation_Mapper $nav_mapper;

	public function __construct() {
		$this->crawler    = new AICHAT_Site_Crawler();
		$this->nav_mapper = new AICHAT_Navigation_Mapper();
	}

	/**
	 * Build the full system prompt. Uses a transient cache — rebuilds only when
	 * content changes (cache is invalidated on save_post / menu update).
	 *
	 * @param string $language_instruction Language block from the detector.
	 * @return string Complete system prompt.
	 */
	public function crawl_and_cache(): string {
		$content_block = $this->build_content_block();
		set_transient( 'aichat_system_prompt', $content_block, DAY_IN_SECONDS );
		return $content_block;
	}

	public function build( string $language_instruction ): string {
		// Language instruction is dynamic per request, so we build the
		// content portion from cache and prepend language + role.
		$content_block = get_transient( 'aichat_system_prompt' );

		if ( false === $content_block ) {
			$content_block = "No content indexed yet. Please go to Settings → AI Chat → Knowledge Base and click 'Re-index Content'.";
		}

		$custom_prefix    = get_option( 'aichat_system_prompt_prefix', '' );
		$custom_knowledge = get_option( 'aichat_custom_knowledge', '' );

		$prompt  = $this->build_role_block();
		$prompt .= "\n";
		$prompt .= $language_instruction;
		$prompt .= "\n";

		if ( ! empty( $custom_prefix ) ) {
			$prompt .= $custom_prefix . "\n\n";
		}

		$prompt .= $content_block;

		$contact_email = get_option( 'aichat_contact_email', '' );
		$contact_phone = get_option( 'aichat_contact_phone', '' );
		$contact_url   = get_option( 'aichat_contact_url', '' );

		if ( $contact_email || $contact_phone || $contact_url ) {
			$prompt .= "\n## CONTACT ESCALATION\n";
			$prompt .= "When you cannot answer a question or the user needs direct help, suggest they contact the team:\n";
			if ( $contact_phone ) {
				$prompt .= "- Phone: {$contact_phone}\n";
			}
			if ( $contact_email ) {
				$prompt .= "- Email: {$contact_email}\n";
			}
			if ( $contact_url ) {
				$prompt .= "- Contact page: {$contact_url}\n";
			}
			$prompt .= "Include the relevant contact method(s) in your response when escalating.\n";
		}

		if ( ! empty( $custom_knowledge ) ) {
			$prompt .= "\n## ADDITIONAL KNOWLEDGE (provided by site admin)\n\n";
			$prompt .= $custom_knowledge . "\n";
		}

		return $prompt;
	}

	private function build_role_block(): string {
		$site_name = get_bloginfo( 'name' );
		$site_desc = get_bloginfo( 'description' );

		return <<<PROMPT
ROLE: You are the virtual assistant for {$site_name}.
{$site_desc}

RULES:
- Answer questions using ONLY the site content provided below.
- When referring to a page or section, ALWAYS include a clickable link using markdown format: [Page Title](URL)
- If the answer draws from multiple pages, list ALL sources at the end of your response under "Sources:" with markdown links.
- If you don't know the answer from the content below, say so politely and suggest the user contact the team directly for more information.
- Be concise and helpful. Don't repeat the entire page content — summarize and point to the link.
- For appointment booking, always direct to the booking page or provide the phone number.
- Never invent information that isn't in the site content below.
- NEVER return an empty response. Always say something helpful, even if it's just directing the user to the right page or contact info.
- Keep responses clean — no extra whitespace, no unnecessary blank lines.

SOURCE CITATION FORMAT:
When your answer uses info from one page, include the link inline naturally.
When your answer combines info from multiple pages, add a "Sources:" section at the end:
Sources:
- [Page Name 1](/url-1)
- [Page Name 2](/url-2)
PROMPT;
	}

	private function build_content_block(): string {
		$contents  = $this->crawler->crawl();
		$nav_text  = $this->nav_mapper->build_navigation_text();

		$output = $nav_text . "\n";

		// Separate pages from blog posts.
		$pages = array_filter( $contents, fn( $c ) => 'post' !== $c['type'] );
		$posts = array_filter( $contents, fn( $c ) => 'post' === $c['type'] );

		$all_external = array();

		if ( ! empty( $pages ) ) {
			$output .= "## SITE PAGES\n\n";
			foreach ( $pages as $page ) {
				$output .= "### {$page['title']}\n";
				$output .= "URL: {$page['url']}\n";
				if ( ! empty( $page['content'] ) ) {
					$output .= "{$page['content']}\n";
				}
				if ( ! empty( $page['external_links'] ) ) {
					foreach ( $page['external_links'] as $link ) {
						$all_external[ $link['url'] ] = $link['text'];
					}
				}
				$output .= "\n";
			}
		}

		if ( ! empty( $all_external ) ) {
			$output .= "## RELATED EXTERNAL LINKS (found on this site's pages)\n\n";
			foreach ( $all_external as $url => $text ) {
				$output .= "- {$text} → {$url}\n";
			}
			$output .= "\n";
		}

		if ( ! empty( $posts ) ) {
			$output .= "## BLOG & NEWS (titles only — link users to full articles)\n\n";
			foreach ( $posts as $post ) {
				$output .= "- {$post['title']} → {$post['url']}";
				if ( ! empty( $post['excerpt'] ) ) {
					$output .= " — {$post['excerpt']}";
				}
				$output .= "\n";
			}
		}

		// Repeat critical info at the end (high-attention zone).
		$output .= "\n## QUICK REFERENCE\n";
		$output .= "- Website: " . home_url() . "\n";
		$output .= "- Site Name: " . get_bloginfo( 'name' ) . "\n";

		return $output;
	}
}
