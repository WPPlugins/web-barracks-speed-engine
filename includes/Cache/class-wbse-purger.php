<?php
/**
 * Removes stale public cache files.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Cache;

use WebBarracks\SpeedEngine\Contracts\ModuleInterface;
use WebBarracks\SpeedEngine\Logger;
use WebBarracks\SpeedEngine\Paths;
use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/wbse-cache-runtime.php';

/**
 * Purges files after content changes and from the admin tools.
 */
class Purger implements ModuleInterface {

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * @param Settings $settings Settings service.
	 * @param Logger   $logger Logger.
	 */
	public function __construct( Settings $settings, Logger $logger ) {
		$this->settings = $settings;
		$this->logger   = $logger;
	}

	/**
	 * Unique module identifier.
	 *
	 * @return string
	 */
	public function get_id(): string {
		return 'purger';
	}

	/**
	 * Human-readable module name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return __( 'Cache Purger', 'web-barracks-speed-engine' );
	}

	/**
	 * Whether cache purging is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled(): bool {
		$enabled = (bool) $this->settings->get( 'page_cache', false );

		return (bool) apply_filters( 'wbse_module_enabled_purger', $enabled );
	}

	/**
	 * Register module hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		$this->register();
	}

	/**
	 * Get module settings.
	 *
	 * @return array<string, mixed>
	 */
	public function get_settings(): array {
		return array(
			'enabled'          => $this->is_enabled(),
			'purge_on_upgrade' => (bool) $this->settings->get( 'purge_on_upgrade', true ),
		);
	}

	/**
	 * Attach content hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'save_post', array( $this, 'after_post' ), 20 );
		add_action( 'deleted_post', array( $this, 'after_post' ) );
		add_action( 'wp_trash_post', array( $this, 'after_post' ) );
		add_action( 'untrashed_post', array( $this, 'after_post' ) );
		add_action( 'comment_post', array( $this, 'after_comment' ), 20 );
		add_action( 'transition_comment_status', array( $this, 'after_comment_status' ), 20, 3 );
		add_action( 'edited_term', array( $this, 'after_term' ), 20, 3 );
		add_action( 'delete_term', array( $this, 'after_term' ), 20, 3 );
		add_action( 'switch_theme', array( $this, 'purge_all' ) );
		add_action( 'wp_update_nav_menu', array( $this, 'purge_all' ) );
		add_action( 'upgrader_process_complete', array( $this, 'after_upgrade' ), 20, 2 );
	}

	/**
	 * Purge all caches after WordPress core, plugin, or theme upgrade if enabled.
	 *
	 * @param mixed $upgrader Upgrader instance.
	 * @param array<string, mixed> $extra Hook context.
	 * @return void
	 */
	public function after_upgrade( $upgrader = null, array $extra = array() ) {
		$all = $this->settings->all();
		if ( ! empty( $all['purge_on_upgrade'] ) ) {
			$this->purge_all();
		}
	}

	/**
	 * Purge the entire disk cache directory.
	 *
	 * @return bool
	 */
	public function purge_all() {
		do_action( 'wbse_before_purge_all' );

		$root = Paths::cache_root();
		$res  = Storage::clear_directory( $root );

		$this->logger->info( 'Purged all cached pages.' );

		do_action( 'wbse_after_purge_all', $res );

		return $res;
	}

	/**
	 * Clear cache files affected by a post.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public function after_post( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$status = get_post_status( $post_id );

		if ( 'publish' !== $status && 'trash' !== $status ) {
			return;
		}

		$urls = $this->urls_for_post( (int) $post_id );
		$urls = (array) apply_filters( 'wbse_urls_to_purge_for_post', $urls, $post_id );

		$this->delete_urls( $urls );
	}

	/**
	 * Clear cache when a comment is added or updated.
	 *
	 * @param int $comment_id Comment ID.
	 * @return void
	 */
	public function after_comment( $comment_id ) {
		$comment = get_comment( $comment_id );

		if ( $comment instanceof \WP_Comment && 1 === (int) $comment->comment_approved ) {
			$this->after_post( (int) $comment->comment_post_ID );
		}
	}

	/**
	 * Clear cache on comment status transition.
	 *
	 * @param string      $new_status New status.
	 * @param string      $old_status Old status.
	 * @param \WP_Comment $comment Comment.
	 * @return void
	 */
	public function after_comment_status( $new_status, $old_status, $comment ) {
		unset( $new_status, $old_status );

		if ( $comment instanceof \WP_Comment ) {
			$this->after_post( (int) $comment->comment_post_ID );
		}
	}

	/**
	 * Clear a term archive and the home page.
	 *
	 * @param int    $term_id Term ID.
	 * @param int    $tt_id Term taxonomy ID.
	 * @param string $taxonomy Taxonomy name.
	 * @return void
	 */
	public function after_term( $term_id, $tt_id, $taxonomy ) {
		unset( $tt_id );
		$urls = array( home_url( '/' ) );
		$link = get_term_link( (int) $term_id, (string) $taxonomy );

		if ( ! is_wp_error( $link ) && is_string( $link ) ) {
			$urls[] = $link;
		}

		$this->delete_urls( $urls );
	}

	/**
	 * Public URLs affected by one post.
	 *
	 * @param int $post_id Post ID.
	 * @return string[]
	 */
	public function urls_for_post( $post_id ) {
		$all       = $this->settings->all();
		$urls      = array();
		$permalink = get_permalink( $post_id );

		if ( is_string( $permalink ) && '' !== $permalink ) {
			$urls[] = $permalink;
		}

		if ( ! isset( $all['purge_front_page'] ) || ! empty( $all['purge_front_page'] ) ) {
			$urls[] = home_url( '/' );
		}

		if ( ! isset( $all['purge_home_page'] ) || ! empty( $all['purge_home_page'] ) ) {
			$posts_page = (int) get_option( 'page_for_posts' );
			if ( $posts_page > 0 ) {
				$page = get_permalink( $posts_page );
				if ( is_string( $page ) ) {
					$urls[] = $page;
				}
			}
		}

		$post_type = get_post_type( $post_id );

		if ( ( ! isset( $all['purge_post_type'] ) || ! empty( $all['purge_post_type'] ) ) && is_string( $post_type ) ) {
			$archive = get_post_type_archive_link( $post_type );
			if ( is_string( $archive ) && '' !== $archive ) {
				$urls[] = $archive;
			}
		}

		if ( ! isset( $all['purge_archive'] ) || ! empty( $all['purge_archive'] ) ) {
			$author = (int) get_post_field( 'post_author', $post_id );
			if ( $author > 0 ) {
				$urls[] = get_author_posts_url( $author );
			}
		}

		if ( ( ! isset( $all['purge_term'] ) || ! empty( $all['purge_term'] ) ) && is_string( $post_type ) ) {
			foreach ( get_object_taxonomies( $post_type ) as $taxonomy ) {
				$terms = get_the_terms( $post_id, $taxonomy );
				if ( is_array( $terms ) ) {
					foreach ( $terms as $term ) {
						$link = get_term_link( $term );
						if ( ! is_wp_error( $link ) && is_string( $link ) ) {
							$urls[] = $link;
						}
					}
				}
			}
		}

		return array_values( array_unique( array_filter( $urls ) ) );
	}

	/**
	 * Delete the desktop and mobile files for each URL.
	 *
	 * @param string[] $urls Absolute URLs.
	 * @return void
	 */
	public function delete_urls( array $urls ) {
		$config = ConfigFile::build( $this->settings->all() );
		$root   = Paths::cache_root();

		do_action( 'wbse_before_purge_cache', $urls );

		$deleted_count = 0;

		foreach ( $urls as $url ) {
			if ( ! is_string( $url ) || '' === $url ) {
				continue;
			}

			foreach ( array( false, true ) as $mobile ) {
				$server            = wbse_cache_server_from_url( $url );
				$variant           = $config;
				$variant['mobile'] = $mobile;

				if ( $mobile ) {
					$server['HTTP_USER_AGENT'] = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile';
				}

				$decision = wbse_cache_decision( $server, array(), $variant );

				if ( ! empty( $decision['relative'] ) ) {
					if ( Storage::delete_file( $root, (string) $decision['relative'] ) ) {
						$deleted_count++;
					}
				}
			}
		}

		do_action( 'wbse_after_purge_cache', $deleted_count, $urls );
	}
}
