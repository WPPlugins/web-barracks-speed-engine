<?php
/**
 * Database cleaner and table optimization.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Database;

use WebBarracks\SpeedEngine\Contracts\ModuleInterface;
use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Calculates database overhead and performs cleaning of revisions, drafts, comments, and transients.
 */
class DatabaseCleaner implements ModuleInterface {

	/**
	 * Settings instance.
	 *
	 * @var Settings|null
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings|null $settings Settings service.
	 */
	public function __construct( ?Settings $settings = null ) {
		$this->settings = $settings;
	}

	/**
	 * Unique module identifier.
	 *
	 * @return string
	 */
	public function get_id(): string {
		return 'database';
	}

	/**
	 * Human-readable module name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return __( 'Database Optimization', 'web-barracks-speed-engine' );
	}

	/**
	 * Whether database optimization is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled(): bool {
		return true;
	}

	/**
	 * Register module hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		// Handled via admin actions and AJAX.
	}

	/**
	 * Get module settings.
	 *
	 * @return array<string, mixed>
	 */
	public function get_settings(): array {
		return array(
			'enabled' => $this->is_enabled(),
		);
	}

	/**
	 * Retrieve counts of cleanable database items.
	 *
	 * @return array<string, int>
	 */
	public static function get_counts() {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Direct count queries needed for database overhead and cleanup statistics.
		global $wpdb;

		$counts = array(
			'revisions'          => 0,
			'auto_drafts'        => 0,
			'trashed_posts'      => 0,
			'spam_comments'      => 0,
			'trashed_comments'   => 0,
			'expired_transients' => 0,
			'all_transients'     => 0,
			'tables_overhead'    => 0,
			'tables_count'       => 0,
		);

		// Post Revisions.
		$counts['revisions'] = (int) $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'revision'" );

		// Auto Drafts.
		$counts['auto_drafts'] = (int) $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = 'auto-draft'" );

		// Trashed Posts.
		$counts['trashed_posts'] = (int) $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = 'trash'" );

		// Spam Comments.
		$counts['spam_comments'] = (int) $wpdb->get_var( "SELECT COUNT(comment_ID) FROM {$wpdb->comments} WHERE comment_approved = 'spam'" );

		// Trashed Comments.
		$counts['trashed_comments'] = (int) $wpdb->get_var( "SELECT COUNT(comment_ID) FROM {$wpdb->comments} WHERE comment_approved = 'trash'" );

		// Expired Transients.
		$counts['expired_transients'] = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(option_id) FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d",
				'_transient_timeout_%',
				time()
			)
		);

		// All Transients.
		$counts['all_transients'] = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(option_id) FROM {$wpdb->options} WHERE option_name LIKE %s",
				'_transient_%'
			)
		);

		// Database Tables Overhead and Total Count.
		$tables = $wpdb->get_results( 'SHOW TABLE STATUS', ARRAY_A );
		if ( is_array( $tables ) ) {
			$counts['tables_count'] = count( $tables );
			foreach ( $tables as $table ) {
				$free = (int) ( $table['Data_free'] ?? 0 );
				if ( $free > 0 ) {
					$counts['tables_overhead'] += $free;
				}
			}
		}

		// phpcs:enable WordPress.DB.DirectDatabaseQuery
		return (array) apply_filters( 'wbse_database_counts', $counts );
	}

	/**
	 * Perform cleaning for a specific item.
	 *
	 * @param string $target Target identifier.
	 * @return int Number of affected rows/items.
	 */
	public static function clean( $target ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Direct delete and optimization queries needed for maintenance actions.
		global $wpdb;

		do_action( 'wbse_before_database_clean', $target );

		$affected    = 0;
		$batch_limit = (int) apply_filters( 'wbse_database_clean_batch_size', 500, $target );
		if ( $batch_limit <= 0 ) {
			$batch_limit = 500;
		}

		switch ( $target ) {
			case 'revisions':
				$ids = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'revision' LIMIT %d",
						$batch_limit
					)
				);
				foreach ( $ids as $id ) {
					wp_delete_post_revision( (int) $id );
					$affected++;
				}
				break;

			case 'auto_drafts':
				$ids = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'auto-draft' LIMIT %d",
						$batch_limit
					)
				);
				foreach ( $ids as $id ) {
					wp_delete_post( (int) $id, true );
					$affected++;
				}
				break;

			case 'trashed_posts':
				$ids = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'trash' LIMIT %d",
						$batch_limit
					)
				);
				foreach ( $ids as $id ) {
					wp_delete_post( (int) $id, true );
					$affected++;
				}
				break;

			case 'spam_comments':
				$ids = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT comment_ID FROM {$wpdb->comments} WHERE comment_approved = 'spam' LIMIT %d",
						$batch_limit
					)
				);
				foreach ( $ids as $id ) {
					wp_delete_comment( (int) $id, true );
					$affected++;
				}
				break;

			case 'trashed_comments':
				$ids = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT comment_ID FROM {$wpdb->comments} WHERE comment_approved = 'trash' LIMIT %d",
						$batch_limit
					)
				);
				foreach ( $ids as $id ) {
					wp_delete_comment( (int) $id, true );
					$affected++;
				}
				break;

			case 'expired_transients':
				$expired = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d LIMIT %d",
						'_transient_timeout_%',
						time(),
						$batch_limit
					)
				);
				foreach ( $expired as $timeout_key ) {
					$key = str_replace( '_transient_timeout_', '', $timeout_key );
					delete_transient( $key );
					$affected++;
				}
				break;

			case 'all_transients':
				$affected = (int) $wpdb->query(
					$wpdb->prepare(
						"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
						'_transient_%',
						'_site_transient_%'
					)
				);
				break;

			case 'tables':
			case 'optimize_tables':
				$tables = $wpdb->get_results( 'SHOW TABLE STATUS', ARRAY_A );
				if ( is_array( $tables ) ) {
					foreach ( $tables as $table ) {
						if ( ! empty( $table['Name'] ) ) {
							$table_name = esc_sql( sanitize_key( $table['Name'] ) );
							if ( 0 !== strpos( $table_name, $wpdb->prefix ) ) {
								continue;
							}
							$wpdb->query( "OPTIMIZE TABLE `{$table_name}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							$affected++;
						}
					}
				}
				break;
		}

		do_action( 'wbse_after_database_clean', $target, $affected );

		// phpcs:enable WordPress.DB.DirectDatabaseQuery
		return $affected;
	}

	/**
	 * Run all clean operations.
	 *
	 * @return array<string, int>
	 */
	public static function clean_all() {
		$results = array();
		$targets = array( 'revisions', 'auto_drafts', 'trashed_posts', 'spam_comments', 'trashed_comments', 'expired_transients', 'tables' );
		$targets = (array) apply_filters( 'wbse_database_clean_targets', $targets );

		foreach ( $targets as $target ) {
			$results[ $target ] = self::clean( $target );
		}

		return $results;
	}
}
