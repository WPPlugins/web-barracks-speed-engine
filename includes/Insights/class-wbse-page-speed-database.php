<?php
/**
 * Database schema and operations for Website Speed Insights.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Insights;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom table management and queries for PageSpeed performance metrics.

/**
 * Manages database tables and queries for pages and historical scan metrics.
 */
class PageSpeedDatabase {

	/**
	 * Database schema version.
	 */
	const DB_VERSION = '1.0.0';

	/**
	 * Option key storing schema version.
	 */
	const DB_VERSION_KEY = 'wbse_insights_db_version';

	/**
	 * Table name for pages inventory.
	 *
	 * @return string
	 */
	public static function pages_table() {
		global $wpdb;
		return esc_sql( $wpdb->prefix . 'wbse_insights_pages' );
	}

	/**
	 * Table name for historical scan records.
	 *
	 * @return string
	 */
	public static function history_table() {
		global $wpdb;
		return esc_sql( $wpdb->prefix . 'wbse_insights_history' );
	}

	/**
	 * Ensure database tables exist using dbDelta, gated by version.
	 *
	 * @param bool $force Force schema migration check.
	 * @return void
	 */
	public static function maybe_create_tables( $force = false ) {
		$installed_version = get_option( self::DB_VERSION_KEY, '0.0.0' );

		if ( ! $force && version_compare( (string) $installed_version, self::DB_VERSION, '>=' ) ) {
			return;
		}

		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		$pages_table     = self::pages_table();
		$history_table   = self::history_table();

		if ( ! function_exists( 'dbDelta' ) && file_exists( ABSPATH . 'wp-admin/includes/upgrade.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		$sql_pages = "CREATE TABLE {$pages_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			url varchar(2083) NOT NULL,
			path varchar(255) NOT NULL,
			title varchar(255) NOT NULL DEFAULT '',
			post_id bigint(20) unsigned DEFAULT 0,
			post_type varchar(50) DEFAULT 'page',
			desktop_score smallint(6) DEFAULT NULL,
			mobile_score smallint(6) DEFAULT NULL,
			desktop_status varchar(20) DEFAULT 'pending',
			mobile_status varchar(20) DEFAULT 'pending',
			desktop_error text DEFAULT NULL,
			mobile_error text DEFAULT NULL,
			desktop_metrics longtext DEFAULT NULL,
			mobile_metrics longtext DEFAULT NULL,
			desktop_field_data longtext DEFAULT NULL,
			mobile_field_data longtext DEFAULT NULL,
			desktop_opportunities longtext DEFAULT NULL,
			mobile_opportunities longtext DEFAULT NULL,
			desktop_scanned_at datetime DEFAULT NULL,
			mobile_scanned_at datetime DEFAULT NULL,
			last_scanned_at datetime DEFAULT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY path_idx (path(191)),
			KEY last_scanned (last_scanned_at)
		) {$charset_collate};";

		$sql_history = "CREATE TABLE {$history_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			page_id bigint(20) unsigned NOT NULL,
			strategy varchar(10) NOT NULL,
			score smallint(6) NOT NULL,
			metrics text DEFAULT NULL,
			scanned_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY page_strategy (page_id, strategy, scanned_at)
		) {$charset_collate};";

		if ( function_exists( 'dbDelta' ) ) {
			dbDelta( $sql_pages );
			dbDelta( $sql_history );
			update_option( self::DB_VERSION_KEY, self::DB_VERSION, false );
		}
	}

	/**
	 * Drop custom tables during plugin uninstall cleanup.
	 *
	 * @return void
	 */
	public static function drop_tables() {
		global $wpdb;

		$pages_table   = self::pages_table();
		$history_table = self::history_table();

		$wpdb->query( "DROP TABLE IF EXISTS {$history_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "DROP TABLE IF EXISTS {$pages_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		delete_option( self::DB_VERSION_KEY );
	}

	/**
	 * Summary numbers for the overview cards.
	 *
	 * @return array{
	 *     total: int,
	 *     scanned: int,
	 *     pending: int,
	 *     good: int,
	 *     moderate: int,
	 *     poor: int,
	 *     failed: int,
	 *     avg_overall: int|null,
	 *     avg_desktop: int|null,
	 *     avg_mobile: int|null,
	 *     last_scan: string|null,
	 *     cwv: array{lcp_good: int, inp_good: int, cls_good: int, total_cwv: int}
	 * }
	 */
	public static function get_summary() {
		global $wpdb;

		$table = self::pages_table();

		$total = (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( 0 === $total ) {
			return array(
				'total'       => 0,
				'scanned'     => 0,
				'pending'     => 0,
				'good'        => 0,
				'moderate'    => 0,
				'poor'        => 0,
				'failed'      => 0,
				'avg_overall' => null,
				'avg_desktop' => null,
				'avg_mobile'  => null,
				'last_scan'   => null,
				'cwv'         => array(
					'lcp_good'  => 0,
					'inp_good'  => 0,
					'cls_good'  => 0,
					'total_cwv' => 0,
				),
			);
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$scanned = (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$table} WHERE desktop_score IS NOT NULL OR mobile_score IS NOT NULL" );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$pending = (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$table} WHERE (desktop_status = 'pending' OR mobile_status = 'pending') AND desktop_score IS NULL AND mobile_score IS NULL" );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$failed = (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$table} WHERE desktop_status = 'failed' OR mobile_status = 'failed'" );

		// Good (both >= 90 or average >= 90)
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$good = (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$table} WHERE (desktop_score >= 90 AND (mobile_score >= 90 OR mobile_score IS NULL)) OR ((desktop_score + mobile_score) / 2 >= 90)" );

		// Poor (average < 50 or either < 50)
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$poor = (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$table} WHERE (desktop_score IS NOT NULL AND desktop_score < 50) OR (mobile_score IS NOT NULL AND mobile_score < 50)" );

		// Moderate (between 50 and 89, excluding good and poor)
		$moderate = max( 0, $scanned - $good - $poor );

		// Averages
		$avg_desktop = $wpdb->get_var( "SELECT AVG(desktop_score) FROM {$table} WHERE desktop_score IS NOT NULL" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$avg_mobile  = $wpdb->get_var( "SELECT AVG(mobile_score) FROM {$table} WHERE mobile_score IS NOT NULL" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$last_scan   = $wpdb->get_var( "SELECT MAX(last_scanned_at) FROM {$table} WHERE last_scanned_at IS NOT NULL" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$avg_d = null !== $avg_desktop ? (int) round( (float) $avg_desktop ) : null;
		$avg_m = null !== $avg_mobile ? (int) round( (float) $avg_mobile ) : null;

		$avg_overall = null;
		if ( null !== $avg_d && null !== $avg_m ) {
			$avg_overall = (int) round( ( $avg_d + $avg_m ) / 2 );
		} elseif ( null !== $avg_d ) {
			$avg_overall = $avg_d;
		} elseif ( null !== $avg_m ) {
			$avg_overall = $avg_m;
		}

		// Core Web Vitals aggregates from mobile metrics
		$rows = $wpdb->get_results( "SELECT mobile_metrics FROM {$table} WHERE mobile_metrics IS NOT NULL LIMIT 100", \ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$lcp_good = 0;
		$inp_good = 0;
		$cls_good = 0;
		$total_cwv = 0;

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$m = json_decode( $row['mobile_metrics'] ?? '', true );
				if ( ! is_array( $m ) ) {
					continue;
				}
				$total_cwv++;
				// LCP <= 2500ms
				if ( isset( $m['lcp']['value'] ) && (float) $m['lcp']['value'] <= 2500 ) {
					$lcp_good++;
				}
				// INP <= 200ms or TBT <= 200ms
				if ( isset( $m['inp']['value'] ) && (float) $m['inp']['value'] <= 200 ) {
					$inp_good++;
				} elseif ( isset( $m['tbt']['value'] ) && (float) $m['tbt']['value'] <= 200 ) {
					$inp_good++;
				}
				// CLS <= 0.1
				if ( isset( $m['cls']['value'] ) && (float) $m['cls']['value'] <= 0.1 ) {
					$cls_good++;
				}
			}
		}

		return array(
			'total'       => $total,
			'scanned'     => $scanned,
			'pending'     => $pending,
			'good'        => $good,
			'moderate'    => $moderate,
			'poor'        => $poor,
			'failed'      => $failed,
			'avg_overall' => $avg_overall,
			'avg_desktop' => $avg_d,
			'avg_mobile'  => $avg_m,
			'last_scan'   => $last_scan,
			'cwv'         => array(
				'lcp_good'  => $lcp_good,
				'inp_good'  => $inp_good,
				'cls_good'  => $cls_good,
				'total_cwv' => $total_cwv,
			),
		);
	}

	/**
	 * Retrieve paginated, filtered, and sorted pages.
	 *
	 * @param array{
	 *     filter?: string,
	 *     search?: string,
	 *     sort_by?: string,
	 *     order?: string,
	 *     page?: int,
	 *     per_page?: int
	 * } $args Query parameters.
	 * @return array{items: array<int, array<string, mixed>>, total: int, pages: int}
	 */
	public static function get_pages( array $args = array() ) {
		global $wpdb;

		$table    = self::pages_table();
		$filter   = sanitize_key( $args['filter'] ?? 'all' );
		$search   = sanitize_text_field( trim( (string) ( $args['search'] ?? '' ) ) );
		$sort_by  = sanitize_key( $args['sort_by'] ?? 'date' );
		$order    = strtoupper( sanitize_key( $args['order'] ?? 'DESC' ) ) === 'ASC' ? 'ASC' : 'DESC';
		$page     = max( 1, (int) ( $args['page'] ?? 1 ) );
		$per_page = max( 5, min( 100, (int) ( $args['per_page'] ?? 15 ) ) );
		$offset   = ( $page - 1 ) * $per_page;

		$where = array( '1=1' );

		// Filters
		if ( 'good' === $filter ) {
			$where[] = '((desktop_score >= 90 AND (mobile_score >= 90 OR mobile_score IS NULL)) OR ((desktop_score + mobile_score) / 2 >= 90))';
		} elseif ( 'moderate' === $filter || 'needs_improvement' === $filter ) {
			$where[] = '((desktop_score >= 50 AND desktop_score < 90) OR (mobile_score >= 50 AND mobile_score < 90))';
		} elseif ( 'poor' === $filter ) {
			$where[] = '((desktop_score IS NOT NULL AND desktop_score < 50) OR (mobile_score IS NOT NULL AND mobile_score < 50))';
		} elseif ( 'desktop_issues' === $filter ) {
			$where[] = '(desktop_score IS NOT NULL AND desktop_score < 90)';
		} elseif ( 'mobile_issues' === $filter ) {
			$where[] = '(mobile_score IS NOT NULL AND mobile_score < 90)';
		} elseif ( 'failed' === $filter ) {
			$where[] = "(desktop_status = 'failed' OR mobile_status = 'failed')";
		} elseif ( 'pending' === $filter || 'unscanned' === $filter ) {
			$where[] = '(desktop_score IS NULL AND mobile_score IS NULL)';
		}

		// Search
		if ( '' !== $search ) {
			$like    = '%' . $wpdb->esc_like( $search ) . '%';
			$where[] = $wpdb->prepare( '(title LIKE %s OR url LIKE %s OR path LIKE %s)', $like, $like, $like );
		}

		$where_clause = implode( ' AND ', $where );

		// Sorting
		$order_by = 'last_scanned_at';
		if ( 'score_high' === $sort_by ) {
			$order_by = 'COALESCE(desktop_score, mobile_score, 0)';
			$order    = 'DESC';
		} elseif ( 'score_low' === $sort_by ) {
			$order_by = 'COALESCE(desktop_score, mobile_score, 100)';
			$order    = 'ASC';
		} elseif ( 'title' === $sort_by ) {
			$order_by = 'title';
		} elseif ( 'url' === $sort_by ) {
			$order_by = 'path';
		} elseif ( 'mobile_score' === $sort_by ) {
			$order_by = 'COALESCE(mobile_score, -1)';
		} elseif ( 'desktop_score' === $sort_by ) {
			$order_by = 'COALESCE(desktop_score, -1)';
		}

		$total = (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$table} WHERE {$where_clause}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$sql = "SELECT id, url, path, title, post_id, post_type, desktop_score, mobile_score,
				desktop_status, mobile_status, desktop_error, mobile_error,
				desktop_scanned_at, mobile_scanned_at, last_scanned_at,
				desktop_metrics, mobile_metrics
				FROM {$table}
				WHERE {$where_clause}
				ORDER BY {$order_by} {$order}
				LIMIT %d OFFSET %d";

		$items = $wpdb->get_results( $wpdb->prepare( $sql, $per_page, $offset ), \ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		return array(
			'items'    => is_array( $items ) ? $items : array(),
			'total'    => $total,
			'pages'    => (int) ceil( $total / $per_page ),
			'page'     => $page,
			'per_page' => $per_page,
		);
	}

	/**
	 * Get full report data for a specific page.
	 *
	 * @param int $id Page ID.
	 * @return array<string, mixed>|null
	 */
	public static function get_page_report( $id ) {
		global $wpdb;
		self::maybe_create_tables();

		$table = self::pages_table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ), \ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( ! is_array( $row ) ) {
			return null;
		}

		// Also fetch history
		$hist_table = self::history_table();
		$history = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->prepare( "SELECT strategy, score, scanned_at FROM {$hist_table} WHERE page_id = %d ORDER BY scanned_at DESC LIMIT 20", (int) $id ),
			\ARRAY_A
		);

		$row['history'] = is_array( $history ) ? $history : array();

		return $row;
	}

	/**
	 * Record a scan result for a page.
	 *
	 * @param int                  $id Page ID.
	 * @param string               $strategy 'desktop' or 'mobile'.
	 * @param array<string, mixed> $result Result from PageSpeedClient.
	 * @return bool
	 */
	public static function update_scan_result( $id, $strategy, array $result ) {
		global $wpdb;

		$table = self::pages_table();
		$now   = current_time( 'mysql' );

		$prefix = ( 'mobile' === $strategy ) ? 'mobile_' : 'desktop_';

		if ( empty( $result['success'] ) ) {
			$data = array(
				$prefix . 'status'     => 'failed',
				$prefix . 'error'      => sanitize_text_field( $result['error'] ?? 'Unknown scan error.' ),
				$prefix . 'scanned_at' => $now,
				'last_scanned_at'      => $now,
				'updated_at'           => $now,
			);

			$updated = $wpdb->update( $table, $data, array( 'id' => (int) $id ) );
			return false !== $updated;
		}

		$score         = (int) ( $result['score'] ?? 0 );
		$metrics_json  = wp_json_encode( $result['metrics'] ?? array() );
		$field_json    = wp_json_encode( $result['field_data'] ?? array() );
		$opps_json     = wp_json_encode( $result['opportunities'] ?? array() );

		$data = array(
			$prefix . 'score'         => $score,
			$prefix . 'status'        => 'completed',
			$prefix . 'error'         => null,
			$prefix . 'metrics'       => $metrics_json,
			$prefix . 'field_data'     => $field_json,
			$prefix . 'opportunities' => $opps_json,
			$prefix . 'scanned_at'    => $now,
			'last_scanned_at'         => $now,
			'updated_at'              => $now,
		);

		$updated = $wpdb->update( $table, $data, array( 'id' => (int) $id ) );

		// Record in history table
		$hist_table = self::history_table();
		$wpdb->insert(
			$hist_table,
			array(
				'page_id'    => (int) $id,
				'strategy'   => $strategy,
				'score'      => $score,
				'metrics'    => $metrics_json,
				'scanned_at' => $now,
			)
		);

		return false !== $updated;
	}

	/**
	 * Reset all pages to pending status.
	 *
	 * @return void
	 */
	public static function reset_all_scans() {
		global $wpdb;
		self::maybe_create_tables();

		$table = self::pages_table();
		$wpdb->query( "UPDATE {$table} SET desktop_status = 'pending', mobile_status = 'pending'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Clear all stored page records and history.
	 *
	 * @return void
	 */
	public static function clear_all() {
		global $wpdb;
		self::maybe_create_tables();

		$pages_table   = self::pages_table();
		$history_table = self::history_table();

		$wpdb->query( "TRUNCATE TABLE {$pages_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "TRUNCATE TABLE {$history_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
