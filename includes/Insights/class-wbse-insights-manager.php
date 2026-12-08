<?php
/**
 * Insights Manager and AJAX controller for Website Speed Insights.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Insights;

use WebBarracks\SpeedEngine\Capabilities;
use WebBarracks\SpeedEngine\Contracts\ModuleInterface;
use WebBarracks\SpeedEngine\Logger;
use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Direct queries on custom PageSpeed analytics tables.

/**
 * Handles API actions and hooks for Website Speed Insights.
 */
class InsightsManager implements ModuleInterface {

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Capabilities instance.
	 *
	 * @var Capabilities
	 */
	private $capabilities;

	/**
	 * Constructor.
	 *
	 * @param Settings     $settings Settings.
	 * @param Logger       $logger Logger.
	 * @param Capabilities $capabilities Capabilities.
	 */
	public function __construct( Settings $settings, Logger $logger, Capabilities $capabilities ) {
		$this->settings     = $settings;
		$this->logger       = $logger;
		$this->capabilities = $capabilities;
	}

	/**
	 * Unique module identifier.
	 *
	 * @return string
	 */
	public function get_id(): string {
		return 'insights';
	}

	/**
	 * Human-readable module name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return __( 'Website Speed Insights', 'web-barracks-speed-engine' );
	}

	/**
	 * Whether insights module is enabled.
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
		$this->register();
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
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		// Ensure DB tables exist on admin load
		if ( is_admin() ) {
			add_action( 'admin_init', array( PageSpeedDatabase::class, 'maybe_create_tables' ) );
		}

		// AJAX endpoints
		add_action( 'wp_ajax_wbse_insights_discover', array( $this, 'ajax_discover_pages' ) );
		add_action( 'wp_ajax_wbse_insights_scan_batch', array( $this, 'ajax_scan_batch' ) );
		add_action( 'wp_ajax_wbse_insights_get_pages', array( $this, 'ajax_get_pages' ) );
		add_action( 'wp_ajax_wbse_insights_get_summary', array( $this, 'ajax_get_summary' ) );
		add_action( 'wp_ajax_wbse_insights_get_report', array( $this, 'ajax_get_report' ) );
		add_action( 'wp_ajax_wbse_insights_save_browser_scan', array( $this, 'ajax_save_browser_scan' ) );
		add_action( 'wp_ajax_wbse_insights_reset_all', array( $this, 'ajax_reset_all' ) );
	}

	/**
	 * AJAX: Discover public frontend pages.
	 *
	 * @return void
	 */
	public function ajax_discover_pages() {
		check_ajax_referer( 'wbse_admin_ajax', 'nonce' );
		$this->assert_manage();

		$result = PageDiscovery::discover_all();
		$summary = PageSpeedDatabase::get_summary();

		wp_send_json_success(
			array(
				'message'   => sprintf(
					/* translators: 1: total discovered, 2: new added */
					__( 'Discovered %1$d public pages (%2$d new added).', 'web-barracks-speed-engine' ),
					$result['total_discovered'],
					$result['new_added']
				),
				'discovery' => $result,
				'summary'   => $summary,
			)
		);
	}

	/**
	 * AJAX: Scan a batch of pages or single page.
	 *
	 * @return void
	 */
	public function ajax_scan_batch() {
		check_ajax_referer( 'wbse_admin_ajax', 'nonce' );
		$this->assert_manage();

		$page_id  = isset( $_POST['page_id'] ) ? (int) $_POST['page_id'] : 0;
		$strategy = sanitize_key( wp_unslash( $_POST['strategy'] ?? 'both' ) ); // 'desktop', 'mobile', or 'both'

		global $wpdb;
		$table = PageSpeedDatabase::pages_table();

		// If no page_id is given, pick the next pending or oldest unscanned page
		if ( $page_id <= 0 ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$row = $wpdb->get_row( "SELECT id, url FROM {$table} WHERE desktop_status = 'pending' OR mobile_status = 'pending' ORDER BY id ASC LIMIT 1", \ARRAY_A );

			if ( ! is_array( $row ) ) {
				// No pending pages left!
				wp_send_json_success(
					array(
						'finished' => true,
						'message'  => __( 'All pages have been analyzed!', 'web-barracks-speed-engine' ),
						'summary'  => PageSpeedDatabase::get_summary(),
					)
				);
			}

			$page_id = (int) $row['id'];
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$page = $wpdb->get_row( $wpdb->prepare( "SELECT id, url, title FROM {$table} WHERE id = %d LIMIT 1", $page_id ), \ARRAY_A );

		if ( ! is_array( $page ) ) {
			wp_send_json_error( array( 'message' => __( 'Page not found in inventory.', 'web-barracks-speed-engine' ) ) );
		}

		$api_key = (string) $this->settings->get( 'pagespeed_api_key', '' );
		$url     = $page['url'];

		$strategies_to_run = array();
		if ( 'desktop' === $strategy ) {
			$strategies_to_run[] = 'desktop';
		} elseif ( 'mobile' === $strategy ) {
			$strategies_to_run[] = 'mobile';
		} else {
			$strategies_to_run = array( 'mobile', 'desktop' );
		}

		$results = array();
		foreach ( $strategies_to_run as $strat ) {
			$res = PageSpeedClient::analyze( $url, $strat, $api_key );
			PageSpeedDatabase::update_scan_result( $page_id, $strat, $res );
			$results[ $strat ] = $res;
		}

		// Re-fetch updated row
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$updated_row = $wpdb->get_row( $wpdb->prepare( "SELECT id, url, title, desktop_score, mobile_score, desktop_status, mobile_status, last_scanned_at FROM {$table} WHERE id = %d", $page_id ), \ARRAY_A );

		// Check remaining pending count
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$pending_count = (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$table} WHERE desktop_status = 'pending' OR mobile_status = 'pending'" );

		// Check scan success and collect notices
		$has_success      = false;
		$error_messages   = array();
		$fallback_notices = array();
		foreach ( $results as $strat => $res ) {
			if ( ! empty( $res['success'] ) ) {
				$has_success = true;
			} else {
				$error_messages[] = $strat . ': ' . ( $res['error'] ?? __( 'Scan failed.', 'web-barracks-speed-engine' ) );
			}
			if ( ! empty( $res['fallback_notice'] ) ) {
				$fallback_notices[] = $res['fallback_notice'];
			}
		}

		if ( ! $has_success ) {
			wp_send_json_error(
				array(
					'message'       => implode( '; ', $error_messages ),
					'page_id'       => $page_id,
					'page'          => $updated_row,
					'results'       => $results,
					'pending_count' => $pending_count,
					'summary'       => PageSpeedDatabase::get_summary(),
				)
			);
		}

		wp_send_json_success(
			array(
				'page_id'          => $page_id,
				'page'             => $updated_row,
				'results'          => $results,
				'fallback_notices' => array_unique( $fallback_notices ),
				'pending_count'    => $pending_count,
				'finished'         => ( $pending_count === 0 ),
				'summary'          => PageSpeedDatabase::get_summary(),
			)
		);
	}

	/**
	 * AJAX: Get paginated/filtered pages list.
	 *
	 * @return void
	 */
	public function ajax_get_pages() {
		check_ajax_referer( 'wbse_admin_ajax', 'nonce' );
		$this->assert_manage();

		$filter   = sanitize_key( wp_unslash( $_POST['filter'] ?? 'all' ) );
		$search   = sanitize_text_field( wp_unslash( $_POST['search'] ?? '' ) );
		$sort_by  = sanitize_key( wp_unslash( $_POST['sort_by'] ?? 'date' ) );
		$order    = sanitize_key( wp_unslash( $_POST['order'] ?? 'desc' ) );
		$page     = isset( $_POST['page'] ) ? max( 1, absint( wp_unslash( $_POST['page'] ) ) ) : 1;
		$per_page = isset( $_POST['per_page'] ) ? max( 5, min( 100, absint( wp_unslash( $_POST['per_page'] ) ) ) ) : 10;

		$data = PageSpeedDatabase::get_pages(
			array(
				'filter'   => $filter,
				'search'   => $search,
				'sort_by'  => $sort_by,
				'order'    => $order,
				'page'     => $page,
				'per_page' => $per_page,
			)
		);

		wp_send_json_success( $data );
	}

	/**
	 * AJAX: Get dashboard summary statistics.
	 *
	 * @return void
	 */
	public function ajax_get_summary() {
		check_ajax_referer( 'wbse_admin_ajax', 'nonce' );
		$this->assert_manage();

		wp_send_json_success( PageSpeedDatabase::get_summary() );
	}

	/**
	 * AJAX: Get full report for a specific page.
	 *
	 * @return void
	 */
	public function ajax_get_report() {
		check_ajax_referer( 'wbse_admin_ajax', 'nonce' );
		$this->assert_manage();

		$page_id = isset( $_POST['page_id'] ) ? absint( wp_unslash( $_POST['page_id'] ) ) : 0;
		if ( $page_id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid page ID.', 'web-barracks-speed-engine' ) ) );
		}

		$report = PageSpeedDatabase::get_page_report( $page_id );
		if ( ! is_array( $report ) ) {
			wp_send_json_error( array( 'message' => __( 'Report not found.', 'web-barracks-speed-engine' ) ) );
		}

		// Decode JSON fields for convenient JS consumption
		$report['desktop_metrics']       = json_decode( $report['desktop_metrics'] ?? '', true );
		$report['mobile_metrics']        = json_decode( $report['mobile_metrics'] ?? '', true );
		$report['desktop_field_data']     = json_decode( $report['desktop_field_data'] ?? '', true );
		$report['mobile_field_data']      = json_decode( $report['mobile_field_data'] ?? '', true );
		$report['desktop_opportunities'] = json_decode( $report['desktop_opportunities'] ?? '', true );
		$report['mobile_opportunities']  = json_decode( $report['mobile_opportunities'] ?? '', true );

		wp_send_json_success( $report );
	}

	/**
	 * AJAX: Save client-side Chrome Browser Speed Test results.
	 *
	 * When the Google API key is not configured, tests are measured directly
	 * via the user's Chrome browser Navigation Timing & Performance APIs.
	 *
	 * @return void
	 */
	public function ajax_save_browser_scan() {
		check_ajax_referer( 'wbse_admin_ajax', 'nonce' );
		$this->assert_manage();

		$page_id = isset( $_POST['page_id'] ) ? (int) $_POST['page_id'] : 0;
		if ( $page_id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid page ID for browser scan.', 'web-barracks-speed-engine' ) ) );
		}

		global $wpdb;
		$table = PageSpeedDatabase::pages_table();
		$page  = $wpdb->get_row( $wpdb->prepare( "SELECT id, url, title FROM {$table} WHERE id = %d LIMIT 1", $page_id ), \ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( ! is_array( $page ) ) {
			wp_send_json_error( array( 'message' => __( 'Page not found in inventory.', 'web-barracks-speed-engine' ) ) );
		}

		// Decode and thoroughly sanitize desktop and mobile payload sent from Chrome browser.
		$raw_desktop  = isset( $_POST['desktop'] ) ? json_decode( wp_unslash( $_POST['desktop'] ), true ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated by json_decode and sanitized below.
		$raw_mobile   = isset( $_POST['mobile'] ) ? json_decode( wp_unslash( $_POST['mobile'] ), true ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated by json_decode and sanitized below.
		$desktop_data = self::sanitize_scan_payload( $raw_desktop );
		$mobile_data  = self::sanitize_scan_payload( $raw_mobile );

		$results = array();
		if ( is_array( $desktop_data ) ) {
			PageSpeedDatabase::update_scan_result( $page_id, 'desktop', $desktop_data );
			$results['desktop'] = $desktop_data;
		}
		if ( is_array( $mobile_data ) ) {
			PageSpeedDatabase::update_scan_result( $page_id, 'mobile', $mobile_data );
			$results['mobile'] = $mobile_data;
		}

		// Re-fetch updated row
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$updated_row = $wpdb->get_row( $wpdb->prepare( "SELECT id, url, title, desktop_score, mobile_score, desktop_status, mobile_status, last_scanned_at FROM {$table} WHERE id = %d", $page_id ), \ARRAY_A );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$pending_count = (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$table} WHERE desktop_status = 'pending' OR mobile_status = 'pending'" );

		wp_send_json_success(
			array(
				'page_id'       => $page_id,
				'page'          => $updated_row,
				'results'       => $results,
				'pending_count' => $pending_count,
				'finished'      => ( $pending_count === 0 ),
				'summary'       => PageSpeedDatabase::get_summary(),
				'engine'        => 'chrome_browser',
			)
		);
	}

	/**
	 * AJAX: Reset all scans or re-queue inventory.
	 *
	 * @return void
	 */
	public function ajax_reset_all() {
		check_ajax_referer( 'wbse_admin_ajax', 'nonce' );
		$this->assert_manage();

		$action_type = sanitize_key( wp_unslash( $_POST['reset_type'] ?? 'queue' ) );

		if ( 'clear_all' === $action_type ) {
			PageSpeedDatabase::clear_all();
			wp_send_json_success( array( 'message' => __( 'Speed insights inventory cleared successfully.', 'web-barracks-speed-engine' ) ) );
		} else {
			PageSpeedDatabase::reset_all_scans();
			wp_send_json_success( array( 'message' => __( 'All pages marked as pending for re-scan.', 'web-barracks-speed-engine' ) ) );
		}
	}

	/**
	 * Verify user permissions.
	 *
	 * @return void
	 */
	private function assert_manage() {
		if ( ! $this->capabilities->current_user_can_manage() ) {
			wp_die(
				esc_html__( 'Sorry, you are not allowed to access Speed Insights.', 'web-barracks-speed-engine' ),
				esc_html__( 'Forbidden', 'web-barracks-speed-engine' ),
				array( 'response' => 403 )
			);
		}
	}

	/**
	 * Recursively sanitize decoded scan payload metrics and field data.
	 *
	 * @param mixed $data Unsanitized decoded JSON data.
	 * @return array<string, mixed>|null
	 */
	public static function sanitize_scan_payload( $data ) {
		if ( ! is_array( $data ) ) {
			return null;
		}

		$clean = array();
		foreach ( $data as $k => $v ) {
			$clean_key = sanitize_key( (string) $k );
			if ( is_array( $v ) ) {
				$clean[ $clean_key ] = self::sanitize_scan_payload( $v );
			} elseif ( is_numeric( $v ) ) {
				$clean[ $clean_key ] = is_float( $v + 0 ) ? (float) $v : (int) $v;
			} elseif ( is_bool( $v ) ) {
				$clean[ $clean_key ] = (bool) $v;
			} elseif ( is_string( $v ) ) {
				$clean[ $clean_key ] = sanitize_text_field( $v );
			}
		}

		return $clean;
	}
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
