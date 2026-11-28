<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AICHAT_Navigation_Mapper {

	/**
	 * Build a structured text representation of the site's navigation
	 * for inclusion in the LLM system prompt.
	 */
	public function build_navigation_text(): string {
		$output  = "## SITE NAVIGATION\n\n";
		$output .= $this->build_menu_text();
		$output .= $this->build_page_hierarchy_text();
		return $output;
	}

	private function build_menu_text(): string {
		$locations = get_nav_menu_locations();
		if ( empty( $locations ) ) {
			return '';
		}

		$output = '';

		foreach ( $locations as $location => $menu_id ) {
			if ( ! $menu_id ) {
				continue;
			}

			$menu_items = wp_get_nav_menu_items( $menu_id );
			if ( ! $menu_items ) {
				continue;
			}

			$location_label = ucwords( str_replace( array( '-', '_' ), ' ', $location ) );
			$output        .= "### {$location_label} Menu\n";

			$tree = $this->items_to_tree( $menu_items );
			$output .= $this->render_tree( $tree, 0 );
			$output .= "\n";
		}

		return $output;
	}

	private function items_to_tree( array $items ): array {
		$lookup = array();
		$tree   = array();

		foreach ( $items as $item ) {
			$lookup[ $item->ID ] = array(
				'title'    => $item->title,
				'url'      => $this->relative_url( $item->url ),
				'children' => array(),
			);
		}

		foreach ( $items as $item ) {
			$parent = (int) $item->menu_item_parent;
			if ( 0 === $parent ) {
				$tree[] = &$lookup[ $item->ID ];
			} elseif ( isset( $lookup[ $parent ] ) ) {
				$lookup[ $parent ]['children'][] = &$lookup[ $item->ID ];
			}
		}

		return $tree;
	}

	private function render_tree( array $nodes, int $depth ): string {
		$output = '';
		$indent = str_repeat( '  ', $depth );

		foreach ( $nodes as $node ) {
			$output .= "{$indent}- {$node['title']} → {$node['url']}\n";

			if ( ! empty( $node['children'] ) ) {
				$output .= $this->render_tree( $node['children'], $depth + 1 );
			}
		}

		return $output;
	}

	private function build_page_hierarchy_text(): string {
		$pages = get_pages( array(
			'sort_column' => 'menu_order',
			'post_status' => 'publish',
		) );

		if ( empty( $pages ) ) {
			return '';
		}

		$output = "### Page Hierarchy\n";
		$tree   = $this->pages_to_tree( $pages, 0 );
		$output .= $this->render_page_tree( $tree, 0 );

		return $output;
	}

	private function pages_to_tree( array $pages, int $parent_id ): array {
		$branch = array();

		foreach ( $pages as $page ) {
			if ( (int) $page->post_parent === $parent_id ) {
				$branch[] = array(
					'title'    => $page->post_title,
					'url'      => $this->relative_url( get_permalink( $page->ID ) ),
					'children' => $this->pages_to_tree( $pages, $page->ID ),
				);
			}
		}

		return $branch;
	}

	private function render_page_tree( array $nodes, int $depth ): string {
		$output = '';
		$indent = str_repeat( '  ', $depth );

		foreach ( $nodes as $node ) {
			$output .= "{$indent}- {$node['title']} → {$node['url']}\n";

			if ( ! empty( $node['children'] ) ) {
				$output .= $this->render_page_tree( $node['children'], $depth + 1 );
			}
		}

		return $output;
	}

	/**
	 * Strip the home URL to produce a relative path.
	 */
	private function relative_url( string $url ): string {
		$home = home_url();
		if ( 0 === strpos( $url, $home ) ) {
			$path = substr( $url, strlen( $home ) );
			return $path ?: '/';
		}
		return $url;
	}
}
