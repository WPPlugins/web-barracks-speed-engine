<?php
/**
 * Settings actions and the settings screen.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Admin;

use WebBarracks\SpeedEngine\Cache\Lifecycle;
use WebBarracks\SpeedEngine\Cache\Preloader;
use WebBarracks\SpeedEngine\Cache\Purger;
use WebBarracks\SpeedEngine\Cache\Storage;
use WebBarracks\SpeedEngine\Capabilities;
use WebBarracks\SpeedEngine\Logger;
use WebBarracks\SpeedEngine\Paths;
use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Saves, imports, exports, and resets settings.
 */
class Admin {

	/**
	 * Largest accepted settings file, in bytes.
	 */
	const MAX_IMPORT_BYTES = 102400;

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Capability checks.
	 *
	 * @var Capabilities
	 */
	private $capabilities;

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Purger instance.
	 *
	 * @var Purger
	 */
	private $purger;

	/**
	 * Preloader instance.
	 *
	 * @var Preloader
	 */
	private $preloader;

	/**
	 * @param Settings       $settings Settings service.
	 * @param Capabilities   $capabilities Capability checks.
	 * @param Logger         $logger Logger.
	 * @param Purger|null    $purger Cache purger.
	 * @param Preloader|null $preloader Cache preloader.
	 */
	public function __construct( Settings $settings, Capabilities $capabilities, Logger $logger, $purger = null, $preloader = null ) {
		$this->settings     = $settings;
		$this->capabilities = $capabilities;
		$this->logger       = $logger;
		$this->purger       = $purger instanceof Purger ? $purger : new Purger( $settings, $logger );
		$this->preloader    = $preloader instanceof Preloader ? $preloader : new Preloader( $settings );
	}

	/**
	 * Attach admin hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_init', array( $this, 'handle_post' ) );
		add_action( 'admin_post_wbse_export_settings', array( $this, 'export_settings' ) );
		add_action( 'admin_post_wbse_purge_cache', array( $this, 'purge_cache' ) );
		add_action( 'admin_post_wbse_preload_now', array( $this, 'preload_now' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBSE_FILE ), array( $this, 'action_links' ) );

		// AJAX endpoints.
		add_action( 'wp_ajax_wbse_save_settings', array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_wbse_purge_cache', array( $this, 'ajax_purge_cache' ) );
		add_action( 'wp_ajax_wbse_clean_database', array( $this, 'ajax_clean_database' ) );
		add_action( 'wp_ajax_wbse_apply_preset', array( $this, 'ajax_apply_preset' ) );
		add_action( 'wp_ajax_wbse_purge_cloudflare', array( $this, 'ajax_purge_cloudflare' ) );
		add_action( 'wp_ajax_wbse_test_object_cache', array( $this, 'ajax_test_object_cache' ) );
		add_action( 'wp_ajax_wbse_import_settings', array( $this, 'ajax_import_settings' ) );
	}

	/**
	 * Plugin row links.
	 *
	 * @param array<int, string> $links Existing links.
	 * @return array<int, string>
	 */
	public function action_links( $links ) {
		if ( ! is_array( $links ) ) {
			$links = array();
		}

		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=wbse-settings' ) ),
			esc_html__( 'Settings', 'web-barracks-speed-engine' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	/**
	 * Load CSS and JavaScript only on this plugin's screens.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		$hook        = (string) $hook;
		$is_settings = false !== strpos( $hook, 'wbse-settings' );

		if ( false === strpos( $hook, 'wbse-dashboard' ) && ! $is_settings ) {
			return;
		}

		// FilePond stylesheet.
		wp_enqueue_style(
			'wbse-filepond',
			WBSE_URL . 'assets/css/filepond.min.css',
			array(),
			'4.30.4'
		);

		// NiceSelect stylesheet.
		wp_enqueue_style(
			'wbse-nice-select',
			WBSE_URL . 'assets/css/nice-select.css',
			array(),
			'1.1.0'
		);

		wp_enqueue_style(
			'wbse-admin',
			WBSE_URL . 'assets/css/wbse-admin.css',
			array( 'wbse-filepond', 'wbse-nice-select' ),
			WBSE_VERSION . '.' . (string) filemtime( WBSE_PATH . 'assets/css/wbse-admin.css' )
		);

		wp_enqueue_style(
			'wbse-admin-responsive',
			WBSE_URL . 'assets/css/wbse-admin-responsive.css',
			array( 'wbse-admin' ),
			WBSE_VERSION . '.' . (string) filemtime( WBSE_PATH . 'assets/css/wbse-admin-responsive.css' )
		);

		// FilePond JavaScript library.
		wp_enqueue_script(
			'wbse-filepond',
			WBSE_URL . 'assets/js/filepond.min.js',
			array(),
			'4.30.4',
			true
		);

		// NiceSelect jQuery plugin.
		wp_enqueue_script(
			'wbse-nice-select',
			WBSE_URL . 'assets/js/jquery.nice-select.min.js',
			array( 'jquery' ),
			'1.1.0',
			true
		);

		wp_enqueue_script(
			'wbse-admin',
			WBSE_URL . 'assets/js/wbse-admin.js',
			array( 'jquery', 'wbse-filepond', 'wbse-nice-select' ),
			WBSE_VERSION . '.' . (string) filemtime( WBSE_PATH . 'assets/js/wbse-admin.js' ),
			true
		);

		wp_localize_script(
			'wbse-admin',
			'wbseAdmin',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'nonce'         => wp_create_nonce( 'wbse_admin_ajax' ),
				'copied'        => __( 'Copied.', 'web-barracks-speed-engine' ),
				'copyFailed'    => __( 'Copy failed. Select the report and copy it manually.', 'web-barracks-speed-engine' ),
				'purging'       => __( 'Purging...', 'web-barracks-speed-engine' ),
				'purged'        => __( 'Cache purged successfully!', 'web-barracks-speed-engine' ),
				'presetApplied' => __( 'Preset applied! Reloading settings...', 'web-barracks-speed-engine' ),
				'cleaning'      => __( 'Cleaning database...', 'web-barracks-speed-engine' ),
				'cleaned'       => __( 'Database cleaned!', 'web-barracks-speed-engine' ),
				'cfPurged'      => __( 'Cloudflare cache purged!', 'web-barracks-speed-engine' ),
				'importing'     => __( 'Importing settings...', 'web-barracks-speed-engine' ),
				'imported'      => __( 'Settings imported successfully! Reloading...', 'web-barracks-speed-engine' ),
				'importError'   => __( 'Failed to import settings. Please verify the JSON file.', 'web-barracks-speed-engine' ),
				'hasApiKey'     => ! empty( $this->settings->get( 'pagespeed_api_key', '' ) ),
			)
		);

		if ( $is_settings ) {
			wp_enqueue_script(
				'wbse-settings',
				WBSE_URL . 'assets/js/wbse-settings.js',
				array(),
				WBSE_VERSION,
				true
			);
		}
	}

	/**
	 * Handle settings forms posted to the settings screen.
	 *
	 * @return void
	 */
	public function handle_post() {
		if ( wp_doing_ajax() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || ( isset( $_REQUEST['action'] ) && 'wbse_save_settings' === $_REQUEST['action'] ) ) {
			if ( isset( $_REQUEST['action'] ) && 'wbse_save_settings' === $_REQUEST['action'] ) {
				$this->ajax_save_settings();
				exit;
			}
			return;
		}

		if ( empty( $_POST['wbse_action'] ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['wbse_action'] ) );

		if ( ! in_array( $action, array( 'save', 'reset', 'import', 'apply_preset', 'clean_database', 'purge_cloudflare' ), true ) ) {
			return;
		}

		check_admin_referer( 'wbse_settings_action' );
		$this->assert_manage();

		if ( 'apply_preset' === $action ) {
			$preset_id = sanitize_key( wp_unslash( $_POST['wbse_preset'] ?? 'balanced' ) );
			$current   = $this->settings->all();
			$updated   = \WebBarracks\SpeedEngine\Presets::apply( $preset_id, $current );
			$this->settings->update( $updated );
			Storage::delete_pages( Paths::cache_root() );
			Lifecycle::after_save( $this->settings, false );
			$this->logger->info( 'Applied speed optimization preset: ' . $preset_id );
			$this->redirect( 'preset_applied' );
		}

		if ( 'clean_database' === $action ) {
			$target   = sanitize_key( wp_unslash( $_POST['wbse_db_target'] ?? 'all' ) );
			if ( 'all' === $target ) {
				\WebBarracks\SpeedEngine\Database\DatabaseCleaner::clean_all();
			} else {
				\WebBarracks\SpeedEngine\Database\DatabaseCleaner::clean( $target );
			}
			$this->logger->info( 'Cleaned database: ' . $target );
			$this->redirect( 'db_cleaned' );
		}

		if ( 'purge_cloudflare' === $action ) {
			$result = \WebBarracks\SpeedEngine\CDN\Cloudflare::purge_cache( $this->settings->all() );
			$this->redirect( $result['success'] ? 'cloudflare_purged' : 'cloudflare_failed' );
		}

		if ( 'save' === $action ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by Settings::update() schema.
			$input   = isset( $_POST['wbse_settings'] ) && is_array( $_POST['wbse_settings'] ) ? wp_unslash( $_POST['wbse_settings'] ) : array();
			$before  = $this->settings->all();
			$after   = $this->settings->update( $input );
			$notice  = 'saved';
			$toggled = ! empty( $before['safe_mode'] ) !== ! empty( $after['safe_mode'] );

			if ( ! $toggled && Settings::output_differs( $before, $after ) ) {
				Storage::delete_pages( Paths::cache_root() );
				$this->logger->info( 'Page cache cleared because file optimization changed.' );
				$notice = 'cache_cleared_optimizers';
			}

			$sync = Lifecycle::after_save( $this->settings, ! empty( $_POST['wbse_confirm_wp_cache'] ) );
			\WebBarracks\SpeedEngine\Cache\BrowserCache::update_htaccess( $after );
			$this->logger->info( 'Settings updated.' );
			$this->redirect( $this->prefer_notice( $notice, $sync ) );
		}

		if ( 'reset' === $action ) {
			if ( empty( $_POST['wbse_confirm_reset'] ) ) {
				$this->redirect( 'reset_unconfirmed' );
			}

			$this->logger->info( 'Settings reset to defaults.' );
			$this->settings->reset();
			Lifecycle::after_save( $this->settings, false );
			\WebBarracks\SpeedEngine\Cache\BrowserCache::update_htaccess( $this->settings->all() );
			$this->redirect( 'reset' );
		}

		$this->import_settings();
	}

	/**
	 * Download the current settings as JSON.
	 *
	 * @return void
	 */
	public function export_settings() {
		check_admin_referer( 'wbse_export_settings' );
		$this->assert_manage();

		$payload = wp_json_encode( $this->settings->export_payload(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="wbse-settings.json"' );
		header( 'X-Content-Type-Options: nosniff' );

		echo $payload; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download, not HTML.
		exit;
	}

	/**
	 * Render the settings screen.
	 *
	 * @param SystemReport $report System report.
	 * @return void
	 */
	public function render_settings( SystemReport $report ) {
		$this->assert_manage();

		$current_page      = 'settings';
		$notice            = $this->notice_from_request();
		$settings          = $this->settings->all();
		$modules           = Dashboard::upcoming_modules();
		$presets           = \WebBarracks\SpeedEngine\Presets::all();
		$db_counts         = \WebBarracks\SpeedEngine\Database\DatabaseCleaner::get_counts();
		$report_text       = $report->to_text();
		$export_url        = wp_nonce_url( admin_url( 'admin-post.php?action=wbse_export_settings' ), 'wbse_export_settings' );
		$queue             = get_option( Preloader::QUEUE_KEY, array() );
		$object_cache_diag = \WebBarracks\SpeedEngine\Cache\ObjectCache::diagnostics();
		$cache_state       = array(
			'wp_cache' => defined( 'WP_CACHE' ) && WP_CACHE,
			'dropin'   => \WebBarracks\SpeedEngine\Cache\Dropin::state(),
			'blocked'  => Lifecycle::block_code(),
			'stats'    => Storage::summarize( Paths::cache_root() ),
			'queue'    => is_array( $queue ) ? count( $queue ) : 0,
		);

		include WBSE_PATH . 'templates/admin/settings.php';
	}

	/**
	 * Replace settings from an uploaded JSON file.
	 *
	 * @return void
	 */
	private function import_settings() {
		check_admin_referer( 'wbse_settings_action' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		if ( empty( $_POST['wbse_confirm_import'] ) ) {
			$this->redirect( 'import_unconfirmed' );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated via $_FILES error, size and json parsing.
		if ( empty( $_FILES['wbse_import_file'] ) || ! is_array( $_FILES['wbse_import_file'] ) ) {
			$this->redirect( 'import_invalid' );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated via $_FILES error, size and json parsing.
		$file = $_FILES['wbse_import_file'];

		if ( ! isset( $file['error'], $file['tmp_name'], $file['size'] ) || UPLOAD_ERR_OK !== (int) $file['error'] ) {
			$this->redirect( 'import_invalid' );
		}

		if ( (int) $file['size'] < 1 || (int) $file['size'] > self::MAX_IMPORT_BYTES ) {
			$this->redirect( 'import_invalid' );
		}

		$tmp_name = (string) $file['tmp_name'];

		if ( ! is_uploaded_file( $tmp_name ) ) {
			$this->redirect( 'import_invalid' );
		}

		$raw = file_get_contents( $tmp_name );

		if ( ! is_string( $raw ) || '' === $raw ) {
			$this->redirect( 'import_invalid' );
		}

		$decoded = json_decode( $raw, true, 8 );

		if ( JSON_ERROR_NONE !== json_last_error() ) {
			$this->logger->warning( 'Settings import rejected because the JSON could not be parsed.' );
			$this->redirect( 'import_invalid' );
		}

		$result = $this->settings->validate_import( $decoded );

		if ( ! $result['ok'] ) {
			$this->logger->warning( 'Settings import rejected: ' . $result['error'] );
			$this->redirect( '' !== $result['error'] ? $result['error'] : 'import_invalid' );
		}

		$this->settings->update( $result['settings'] );
		$sync = Lifecycle::after_save( $this->settings, false );
		$this->logger->info( 'Settings imported.' );
		$this->redirect( $this->prefer_notice( 'imported', $sync ) );
	}

	/**
	 * Map a known notice code from the query string.
	 *
	 * @return array{type: string, text: string}|array{}
	 */
	private function notice_from_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameter for admin UI display.
		$code = isset( $_GET['wbse_notice'] ) ? sanitize_key( wp_unslash( $_GET['wbse_notice'] ) ) : '';

		$messages = array(
			'saved'                    => array( 'success', __( 'Settings saved.', 'web-barracks-speed-engine' ) ),
			'reset'                    => array( 'success', __( 'Settings restored to the defaults.', 'web-barracks-speed-engine' ) ),
			'imported'                 => array( 'success', __( 'Settings imported.', 'web-barracks-speed-engine' ) ),
			'purged'                   => array( 'success', __( 'The page cache was cleared.', 'web-barracks-speed-engine' ) ),
			'preload_started'          => array( 'success', __( 'Preload started. Public URLs are requested in small batches.', 'web-barracks-speed-engine' ) ),
			'preload_skipped'          => array( 'warning', __( 'Preload did not start. Turn on page cache and turn off safe mode first.', 'web-barracks-speed-engine' ) ),
			'cache_cleared_optimizers' => array( 'success', __( 'Settings saved. The page cache was cleared so the next visit uses the current file optimization choices.', 'web-barracks-speed-engine' ) ),
			'wp_cache_written'         => array( 'success', __( 'Settings saved. WP_CACHE was added to wp-config.php. A backup was stored in the plugin cache directory.', 'web-barracks-speed-engine' ) ),
			'wp_cache_manual'          => array( 'warning', __( 'Page cache is on. Add define( \'WP_CACHE\', true ); to wp-config.php, before the stop-editing line, to load the early cache. Pages are still stored after WordPress loads.', 'web-barracks-speed-engine' ) ),
			'wp_cache_defined_false'   => array( 'warning', __( 'wp-config.php already sets WP_CACHE to false. That line was left unchanged. Change it to true to load the early cache.', 'web-barracks-speed-engine' ) ),
			'wp_cache_failed'          => array( 'error', __( 'wp-config.php could not be updated. It was left unchanged or restored from the backup made for this attempt.', 'web-barracks-speed-engine' ) ),
			'cache_blocked_conflict'   => array( 'error', __( 'Page cache was not enabled because another cache plugin is active.', 'web-barracks-speed-engine' ) ),
			'cache_blocked_dropin'     => array( 'error', __( 'Page cache was not enabled because advanced-cache.php belongs to another plugin. That file was not changed.', 'web-barracks-speed-engine' ) ),
			'cache_not_writable'       => array( 'warning', __( 'The cache directory or drop-in could not be written. Page cache may only run after WordPress loads.', 'web-barracks-speed-engine' ) ),
			'reset_unconfirmed'  => array( 'error', __( 'Reset was not run. Confirm that you want to restore the defaults.', 'web-barracks-speed-engine' ) ),
			'import_unconfirmed' => array( 'error', __( 'Import was not run. Confirm that this file should replace the current settings.', 'web-barracks-speed-engine' ) ),
			'import_invalid'     => array( 'error', __( 'Import was rejected. Upload a JSON settings file from this plugin.', 'web-barracks-speed-engine' ) ),
			'import_schema'      => array( 'error', __( 'Import was rejected because the file uses a different settings version.', 'web-barracks-speed-engine' ) ),
			'preset_applied'     => array( 'success', __( 'Speed optimization preset applied successfully and cache cleared.', 'web-barracks-speed-engine' ) ),
			'db_cleaned'         => array( 'success', __( 'Database cleaning completed successfully.', 'web-barracks-speed-engine' ) ),
			'cloudflare_purged'  => array( 'success', __( 'Cloudflare edge cache purge request submitted successfully.', 'web-barracks-speed-engine' ) ),
			'cloudflare_failed'  => array( 'error', __( 'Cloudflare purge request failed. Please check your Zone ID and API Token.', 'web-barracks-speed-engine' ) ),
		);

		if ( ! isset( $messages[ $code ] ) ) {
			return array();
		}

		return array(
			'type' => $messages[ $code ][0],
			'text' => $messages[ $code ][1],
		);
	}

	/**
	 * AJAX endpoint to purge the page cache.
	 *
	 * @return void
	 */
	public function ajax_purge_cache() {
		if ( ! $this->capabilities->current_user_can_manage() ) {
			wp_send_json_error( array( 'message' => __( 'Sorry, you are not allowed to manage WB Speed Engine.', 'web-barracks-speed-engine' ) ), 403 );
		}

		$nonce_valid = false;
		if ( ! empty( $_REQUEST['nonce'] ) && wp_verify_nonce( sanitize_key( $_REQUEST['nonce'] ), 'wbse_admin_ajax' ) ) {
			$nonce_valid = true;
		} elseif ( ! empty( $_REQUEST['_wpnonce'] ) && wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ), 'wbse_purge_cache' ) ) {
			$nonce_valid = true;
		} elseif ( ! empty( $_REQUEST['nonce'] ) && wp_verify_nonce( sanitize_key( $_REQUEST['nonce'] ), 'wbse_purge_cache' ) ) {
			$nonce_valid = true;
		} elseif ( ! empty( $_REQUEST['_wpnonce'] ) && wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ), 'wbse_settings_action' ) ) {
			$nonce_valid = true;
		}

		if ( ! $nonce_valid ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page and try again.', 'web-barracks-speed-engine' ) ), 403 );
		}

		try {
			$this->purger->purge_all();

			wp_send_json_success(
				array(
					'message' => __( 'Page cache cleared successfully.', 'web-barracks-speed-engine' ),
					'stats'   => Storage::summarize( Paths::cache_root() ),
				)
			);
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Cache purge failed: ' . $e->getMessage() );
			wp_send_json_error( array( 'message' => __( 'Error clearing cache: ', 'web-barracks-speed-engine' ) . $e->getMessage() ) );
		}
	}

	/**
	 * AJAX endpoint to clean database items.
	 *
	 * @return void
	 */
	public function ajax_clean_database() {
		if ( ! $this->capabilities->current_user_can_manage() ) {
			wp_send_json_error( array( 'message' => __( 'Sorry, you are not allowed to manage WB Speed Engine.', 'web-barracks-speed-engine' ) ), 403 );
		}

		$nonce_valid = false;
		if ( ! empty( $_REQUEST['nonce'] ) && wp_verify_nonce( sanitize_key( $_REQUEST['nonce'] ), 'wbse_admin_ajax' ) ) {
			$nonce_valid = true;
		} elseif ( ! empty( $_REQUEST['_wpnonce'] ) && wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ), 'wbse_settings_action' ) ) {
			$nonce_valid = true;
		}

		if ( ! $nonce_valid ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page and try again.', 'web-barracks-speed-engine' ) ), 403 );
		}

		try {
			$target = sanitize_key( wp_unslash( $_POST['target'] ?? 'all' ) );

			if ( 'all' === $target ) {
				\WebBarracks\SpeedEngine\Database\DatabaseCleaner::clean_all();
			} else {
				\WebBarracks\SpeedEngine\Database\DatabaseCleaner::clean( $target );
			}

			wp_send_json_success(
				array(
					'message' => __( 'Database cleanup finished.', 'web-barracks-speed-engine' ),
					'counts'  => \WebBarracks\SpeedEngine\Database\DatabaseCleaner::get_counts(),
				)
			);
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => __( 'Error cleaning database: ', 'web-barracks-speed-engine' ) . $e->getMessage() ) );
		}
	}

	/**
	 * AJAX endpoint to apply a preset.
	 *
	 * @return void
	 */
	public function ajax_apply_preset() {
		if ( ! $this->capabilities->current_user_can_manage() ) {
			wp_send_json_error( array( 'message' => __( 'Sorry, you are not allowed to manage WB Speed Engine.', 'web-barracks-speed-engine' ) ), 403 );
		}

		$nonce_valid = false;
		if ( ! empty( $_REQUEST['nonce'] ) && wp_verify_nonce( sanitize_key( $_REQUEST['nonce'] ), 'wbse_admin_ajax' ) ) {
			$nonce_valid = true;
		} elseif ( ! empty( $_REQUEST['_wpnonce'] ) && wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ), 'wbse_settings_action' ) ) {
			$nonce_valid = true;
		}

		if ( ! $nonce_valid ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page and try again.', 'web-barracks-speed-engine' ) ), 403 );
		}

		try {
			$preset_id = sanitize_key( wp_unslash( $_POST['preset'] ?? 'balanced' ) );
			$current   = $this->settings->all();
			$updated   = \WebBarracks\SpeedEngine\Presets::apply( $preset_id, $current );

			$this->settings->update( $updated );
			Storage::delete_pages( Paths::cache_root() );
			Lifecycle::after_save( $this->settings, false );

			wp_send_json_success(
				array(
					'message'  => __( 'Preset applied successfully.', 'web-barracks-speed-engine' ),
					'preset'   => $preset_id,
					'settings' => $this->settings->all(),
				)
			);
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => __( 'Error applying preset: ', 'web-barracks-speed-engine' ) . $e->getMessage() ) );
		}
	}

	/**
	 * AJAX endpoint to purge Cloudflare cache.
	 *
	 * @return void
	 */
	public function ajax_purge_cloudflare() {
		check_ajax_referer( 'wbse_admin_ajax', 'nonce' );
		$this->assert_manage();

		$result = \WebBarracks\SpeedEngine\CDN\Cloudflare::purge_cache( $this->settings->all() );

		if ( $result['success'] ) {
			wp_send_json_success( array( 'message' => $result['message'] ) );
		} else {
			wp_send_json_error( array( 'message' => $result['message'] ) );
		}
	}

	/**
	 * Clear stored pages and minified copies.
	 *
	 * @return void
	 */
	public function purge_cache() {
		check_admin_referer( 'wbse_purge_cache' );
		$this->assert_manage();
		$this->purger->purge_all();
		$this->redirect_tool( 'purged' );
	}

	/**
	 * Queue public URLs and request the first batch.
	 *
	 * @return void
	 */
	public function preload_now() {
		check_admin_referer( 'wbse_preload_now' );
		$this->assert_manage();
		$count = $this->preloader->warm_now();
		$this->logger->info( 'Preload requested ' . (int) $count . ' URLs.' );
		$this->redirect_tool( $count > 0 ? 'preload_started' : 'preload_skipped' );
	}

	/**
	 * Prefer a cache warning over a generic saved notice.
	 *
	 * @param string $saved Notice used when sync has nothing to add.
	 * @param string $sync Notice returned by the cache lifecycle.
	 * @return string
	 */
	private function prefer_notice( $saved, $sync ) {
		$quiet = array( '', 'wp_cache_present', 'wp_cache_absent', 'wp_cache_removed' );

		if ( in_array( $sync, $quiet, true ) ) {
			return $saved;
		}

		return $sync;
	}

	/**
	 * Redirect back to the settings screen.
	 *
	 * @param string $code Notice code.
	 * @return void
	 */
	private function redirect( $code ) {
		wp_safe_redirect( add_query_arg( 'wbse_notice', sanitize_key( $code ), admin_url( 'admin.php?page=wbse-settings' ) ) );
		exit;
	}

	/**
	 * Redirect a tool action back to the dashboard or settings screen.
	 *
	 * @param string $code Notice code.
	 * @return void
	 */
	private function redirect_tool( $code ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Action-specific nonce already verified before redirecting tool.
		$page = isset( $_POST['wbse_redirect'] ) ? sanitize_key( wp_unslash( $_POST['wbse_redirect'] ) ) : 'settings';

		if ( ! in_array( $page, array( 'settings', 'dashboard' ), true ) ) {
			$page = 'settings';
		}

		$slug = 'dashboard' === $page ? 'wbse-dashboard' : 'wbse-settings';
		wp_safe_redirect( add_query_arg( 'wbse_notice', sanitize_key( $code ), admin_url( 'admin.php?page=' . $slug ) ) );
		exit;
	}

	/**
	 * AJAX endpoint to test Redis or Memcached connection.
	 *
	 * @return void
	 */
	public function ajax_test_object_cache() {
		if ( ! check_ajax_referer( 'wbse_admin_ajax', 'nonce', false ) && ! check_ajax_referer( 'wbse_ajax_nonce', 'nonce', false ) ) {
			if ( ob_get_length() ) { ob_clean(); } wp_send_json_error( array( 'message' => __( 'Security check failed.', 'web-barracks-speed-engine' ) ) );
		}
		$this->assert_manage();

		$method   = sanitize_key( wp_unslash( $_POST['method'] ?? 'redis' ) );
		$host     = sanitize_text_field( wp_unslash( $_POST['host'] ?? '127.0.0.1' ) );
		$port     = isset( $_POST['port'] ) ? absint( wp_unslash( $_POST['port'] ) ) : 6379;
		$password = sanitize_text_field( wp_unslash( $_POST['password'] ?? '' ) );
		$db       = isset( $_POST['db'] ) ? absint( wp_unslash( $_POST['db'] ) ) : 0;

		$result = \WebBarracks\SpeedEngine\Cache\ObjectCache::test_connection( $method, $host, $port, $password, $db );

		if ( $result['ok'] ) {
			wp_send_json_success( $result );
		} else {
			wp_send_json_error( $result );
		}
	}

	/**
	 * AJAX endpoint to import settings from FilePond JSON upload.
	 *
	 * @return void
	 */
	public function ajax_import_settings() {
		check_ajax_referer( 'wbse_admin_ajax', 'nonce' );
		$this->assert_manage();

		$raw = '';
		if ( ! empty( $_POST['settings_json'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON string validated by json_decode and schema.
			$raw = wp_unslash( $_POST['settings_json'] );
		} elseif ( ! empty( $_FILES['settings_file'] ) && is_array( $_FILES['settings_file'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Uploaded settings file validated by json_decode and schema.
			$file = $_FILES['settings_file'];
			if ( isset( $file['error'], $file['tmp_name'], $file['size'] ) && UPLOAD_ERR_OK === (int) $file['error'] ) {
				if ( (int) $file['size'] > 0 && (int) $file['size'] <= self::MAX_IMPORT_BYTES && is_uploaded_file( $file['tmp_name'] ) ) {
					$raw = file_get_contents( $file['tmp_name'] );
				}
			}
		}

		if ( empty( $raw ) || ! is_string( $raw ) ) {
			wp_send_json_error( array( 'message' => __( 'No valid settings data was found in the uploaded file.', 'web-barracks-speed-engine' ) ) );
		}

		$decoded = json_decode( $raw, true, 8 );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid JSON format. Please verify the exported file.', 'web-barracks-speed-engine' ) ) );
		}

		$result = $this->settings->validate_import( $decoded );
		if ( ! $result['ok'] ) {
			/* translators: %s: error message */
			wp_send_json_error( array( 'message' => sprintf( __( 'Settings import rejected: %s', 'web-barracks-speed-engine' ), $result['error'] ) ) );
		}

		$this->settings->update( $result['settings'] );
		Lifecycle::after_save( $this->settings, false );
		\WebBarracks\SpeedEngine\Cache\BrowserCache::update_htaccess( $this->settings->all() );
		$this->purger->purge_all();
		$this->logger->info( 'Settings imported via FilePond.' );

		wp_send_json_success( array(
			'message'  => __( 'Settings imported successfully! Reloading...', 'web-barracks-speed-engine' ),
			'settings' => $this->settings->all(),
		) );
	}

	/**
	 * AJAX endpoint to save settings asynchronously without full page reload.
	 *
	 * @return void
	 */
	public function ajax_save_settings() {
		if ( ! $this->capabilities->current_user_can_manage() ) {
			wp_send_json_error( array( 'message' => __( 'Sorry, you are not allowed to manage WB Speed Engine.', 'web-barracks-speed-engine' ) ), 403 );
		}

		$nonce_valid = false;
		if ( ! empty( $_REQUEST['nonce'] ) && wp_verify_nonce( sanitize_key( $_REQUEST['nonce'] ), 'wbse_admin_ajax' ) ) {
			$nonce_valid = true;
		} elseif ( ! empty( $_REQUEST['_wpnonce'] ) && wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ), 'wbse_settings_action' ) ) {
			$nonce_valid = true;
		} elseif ( ! empty( $_REQUEST['wbse_nonce'] ) && wp_verify_nonce( sanitize_key( $_REQUEST['wbse_nonce'] ), 'wbse_settings_action' ) ) {
			$nonce_valid = true;
		}

		if ( ! $nonce_valid ) {
			if ( ob_get_length() ) { ob_clean(); } wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page and try again.', 'web-barracks-speed-engine' ) ), 403 );
		}

		try {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by Settings::update() schema.
			$input   = isset( $_POST['wbse_settings'] ) && is_array( $_POST['wbse_settings'] ) ? wp_unslash( $_POST['wbse_settings'] ) : array();
			$before  = $this->settings->all();
			$after   = $this->settings->update( $input );
			$notice  = __( 'Settings saved successfully!', 'web-barracks-speed-engine' );
			$toggled = ! empty( $before['safe_mode'] ) !== ! empty( $after['safe_mode'] );

			if ( ! $toggled && Settings::output_differs( $before, $after ) ) {
				Storage::delete_pages( Paths::cache_root() );
				$this->logger->info( 'Page cache cleared because file optimization changed.' );
				$notice = __( 'Settings saved and page cache purged for file optimizations!', 'web-barracks-speed-engine' );
			}

			$sync = Lifecycle::after_save( $this->settings, ! empty( $_POST['wbse_confirm_wp_cache'] ) );
			\WebBarracks\SpeedEngine\Cache\BrowserCache::update_htaccess( $after );
			$this->logger->info( 'Settings updated via AJAX.' );

		if ( ob_get_length() ) {
			ob_clean();
		}

		wp_send_json_success( array(
				'message'   => $notice,
				'sync'      => $sync,
				'hasApiKey' => ! empty( $after['pagespeed_api_key'] ),
			) );
		} catch ( \Throwable $e ) {
			$this->logger->error( 'Settings update failed: ' . $e->getMessage() );
			wp_send_json_error( array(
				'message' => __( 'Error saving settings: ', 'web-barracks-speed-engine' ) . $e->getMessage(),
			) );
		}
	}

	/**
	 * Stop when the current user cannot manage the plugin.
	 *
	 * @return void
	 */
	private function assert_manage() {
		if ( ! $this->capabilities->current_user_can_manage() ) {
			wp_die(
				esc_html__( 'Sorry, you are not allowed to manage WB Speed Engine.', 'web-barracks-speed-engine' ),
				esc_html__( 'Forbidden', 'web-barracks-speed-engine' ),
				array( 'response' => 403 )
			);
		}
	}
}
