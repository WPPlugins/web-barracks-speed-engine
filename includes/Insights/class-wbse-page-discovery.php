<?php
/**
 * Automatically discovers eligible public WordPress frontend pages.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Insights;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Direct inventory queries on custom PageSpeed analytics tables.

/**
 * Discovers and indexes public site URLs for speed analysis.
 */
class PageDiscovery {

	/**
	 * Maximum pages to index in a single discovery cycle.
	 */
	const MAX_DISCOVERY_LIMIT = 500;

	/**
	 * Scan the site and populate the database inventory.
	 *
	 * @return array{total_discovered: int, new_added: int, updated: int}
	 */
	public static function discover_all() {
		global $wpdb;
		PageSpeedDatabase::maybe_create_tables();

		$table = PageSpeedDatabase::pages_table();

		$urls       = array(); // [ canonical_path => [ 'url' => ..., 'title' => ..., 'post_id' => ..., 'post_type' => ... ] ]
		$home_url   = home_url( '/' );
		$home_path  = '/';
		$site_title = get_bloginfo( 'name' );

		// 1. Homepage / Front page
		$urls[ $home_path ] = array(
			'url'       => $home_url,
			'path'      => $home_path,
			'title'     => ! empty( $site_title ) ? $site_title . ' (' . __( 'Homepage', 'web-barracks-speed-engine' ) . ')' : __( 'Homepage', 'web-barracks-speed-engine' ),
			'post_id'   => (int) get_option( 'page_on_front', 0 ),
			'post_type' => 'front_page',
		);

		// 2. Discover public post types
		$post_types = get_post_types( array( 'public' => true ), 'names' );
		unset( $post_types['attachment'] );

		if ( ! empty( $post_types ) ) {
			$posts = get_posts(
				array(
					'post_type'              => array_values( $post_types ),
					'post_status'            => 'publish',
					'has_password'           => false,
					'posts_per_page'         => self::MAX_DISCOVERY_LIMIT,
					'orderby'                => 'modified',
					'order'                  => 'DESC',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);

			if ( is_array( $posts ) ) {
				foreach ( $posts as $post ) {
					// Skip password-protected posts
					if ( ! empty( $post->post_password ) ) {
						continue;
					}

					$permalink = get_permalink( $post );
					if ( ! is_string( $permalink ) || '' === $permalink ) {
						continue;
					}

					$canonical = self::normalize_url( $permalink );
					if ( '' === $canonical ) {
						continue;
					}

					$path = self::url_to_path( $canonical );

					// Skip if already found (e.g. front page) or feed/ineligible
					if ( isset( $urls[ $path ] ) || self::is_ineligible_path( $path ) ) {
						continue;
					}

					$urls[ $path ] = array(
						'url'       => $canonical,
						'path'      => $path,
						'title'     => ! empty( $post->post_title ) ? $post->post_title : __( '(No title)', 'web-barracks-speed-engine' ),
						'post_id'   => (int) $post->ID,
						'post_type' => $post->post_type,
					);
				}
			}
		}

		// 3. Batch insert or update into database
		$new_added = 0;
		$updated   = 0;
		$now       = current_time( 'mysql' );

		foreach ( $urls as $path => $item ) {
			// Check if page already exists in table
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$existing = $wpdb->get_row( $wpdb->prepare( "SELECT id, title, url FROM {$table} WHERE path = %s LIMIT 1", $path ), \ARRAY_A );

			if ( is_array( $existing ) ) {
				// Update title or URL if changed, preserve scores!
				if ( $existing['title'] !== $item['title'] || $existing['url'] !== $item['url'] ) {
					$wpdb->update(
						$table,
						array(
							'title'      => $item['title'],
							'url'        => $item['url'],
							'updated_at' => $now,
						),
						array( 'id' => (int) $existing['id'] )
					);
					$updated++;
				}
			} else {
				// Insert new discovered page
				$wpdb->insert(
					$table,
					array(
						'url'            => $item['url'],
						'path'           => $item['path'],
						'title'          => $item['title'],
						'post_id'        => (int) $item['post_id'],
						'post_type'      => $item['post_type'],
						'desktop_status' => 'pending',
						'mobile_status'  => 'pending',
						'created_at'     => $now,
						'updated_at'     => $now,
					)
				);
				$new_added++;
			}
		}

		return array(
			'total_discovered' => count( $urls ),
			'new_added'        => $new_added,
			'updated'          => $updated,
		);
	}

	/**
	 * Normalize a URL to its canonical form without unnecessary query strings.
	 *
	 * @param string $url URL to normalize.
	 * @return string
	 */
	public static function normalize_url( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}

		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return '';
		}

		$scheme = $parts['scheme'] ?? 'https';
		$host   = $parts['host'];
		$port   = isset( $parts['port'] ) ? ':' . $parts['port'] : '';
		$path   = $parts['path'] ?? '/';

		// Ensure leading slash
		if ( '' === $path || '/' !== $path[0] ) {
			$path = '/' . $path;
		}

		return $scheme . '://' . $host . $port . $path;
	}

	/**
	 * Extract relative path from a full canonical URL.
	 *
	 * @param string $url Full URL.
	 * @return string Relative path starting with /.
	 */
	public static function url_to_path( $url ) {
		$parts = wp_parse_url( $url );
		$path  = $parts['path'] ?? '/';
		if ( '' === $path || '/' !== $path[0] ) {
			$path = '/' . $path;
		}
		return $path;
	}

	/**
	 * Check if a path is ineligible for public speed testing.
	 *
	 * @param string $path URL path.
	 * @return bool
	 */
	public static function is_ineligible_path( $path ) {
		$ineligible = array(
			'wp-admin',
			'wp-login',
			'wp-content',
			'wp-includes',
			'wp-json',
			'/feed',
			'/xmlrpc.php',
			'/trackback',
			'cart',
			'checkout',
			'my-account',
		);

		foreach ( $ineligible as $term ) {
			if ( false !== stripos( $path, $term ) ) {
				return true;
			}
		}

		return false;
	}
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
