<?php
/**
 * Serves and stores public HTML.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Cache;

use WebBarracks\SpeedEngine\Contracts\ModuleInterface;
use WebBarracks\SpeedEngine\Logger;
use WebBarracks\SpeedEngine\Optimization\Pipeline;
use WebBarracks\SpeedEngine\Paths;
use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/wbse-cache-runtime.php';

/**
 * Disk page cache and the optimization buffer.
 */
class PageCache implements ModuleInterface {

	/**
	 * Whether an output buffer is currently active.
	 *
	 * @var bool
	 */
	private $buffering = false;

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
	 * Unique module ID.
	 *
	 * @return string
	 */
	public function get_id(): string {
		return 'page-cache';
	}

	/**
	 * Human-readable module name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return __( 'Page Cache', 'web-barracks-speed-engine' );
	}

	/**
	 * Whether page caching is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled(): bool {
		$enabled = (bool) $this->settings->get( 'page_cache', false );

		return (bool) apply_filters( 'wbse_module_enabled_page_cache', $enabled );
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
			'enabled'       => $this->is_enabled(),
			'logged_in'     => (bool) $this->settings->get( 'cache_logged_in', false ),
			'mobile'        => (bool) $this->settings->get( 'cache_mobile', false ),
			'ttl'           => (int) $this->settings->get( 'cache_ttl', 86400 ),
			'excluded_urls' => (string) $this->settings->get( 'cache_excluded_urls', '' ),
		);
	}

	/**
	 * Capture front-end HTML after the query is known.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'template_redirect', array( $this, 'start_buffer' ), 0 );
		add_action( 'shutdown', array( $this, 'end_buffer' ), 0 );
	}

	/**
	 * Send a stored page before the template runs.
	 *
	 * @return void
	 */
	public function maybe_serve() {
		if ( ! $this->request_can_use_cache() ) {
			return;
		}

		$config = ConfigFile::read();

		if ( empty( $config['enabled'] ) || ! empty( $config['safe_mode'] ) ) {
			return;
		}

		$decision = wbse_cache_decision( $_SERVER, $_COOKIE, $config );

		if ( empty( $decision['cacheable'] ) || empty( $decision['relative'] ) ) {
			return;
		}

		$lifetime = isset( $config['lifetime'] ) ? (int) $config['lifetime'] : 0;
		$lifetime = (int) apply_filters( 'wbse_cache_ttl', $lifetime, $decision );

		$payload = Storage::read(
			Paths::cache_root(),
			(string) $decision['relative'],
			$lifetime,
			time()
		);

		if ( null === $payload ) {
			return;
		}

		Headers::send( 'HIT' );
		echo $payload; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- stored public HTML.
		exit;
	}

	/**
	 * Start one buffer when cache or an optimizer needs the HTML.
	 *
	 * @return void
	 */
	public function start_buffer() {
		if ( ! $this->should_buffer() || $this->buffering ) {
			return;
		}

		$this->buffering = true;
		ob_start( array( $this, 'finish' ) );
	}

	/**
	 * Explicitly close the output buffer on shutdown only after verifying ownership.
	 *
	 * @return void
	 */
	public function end_buffer() {
		if ( ! $this->buffering || ob_get_level() <= 0 ) {
			return;
		}

		$status = ob_get_status( true );
		if ( ! is_array( $status ) || empty( $status ) ) {
			$this->buffering = false;
			return;
		}

		// Verify that the topmost buffer specifically belongs to this cache handler before closing.
		$top = end( $status );
		if ( is_array( $top ) && isset( $top['name'] ) && ( __CLASS__ . '::finish' === $top['name'] || false !== strpos( (string) $top['name'], 'PageCache::finish' ) ) ) {
			$this->buffering = false;
			ob_end_flush();
		}
	}

	/**
	 * Optimize, store, and return the document.
	 *
	 * @param string $html Rendered document.
	 * @return string
	 */
	public function finish( $html ) {
		$this->buffering = false;
		if ( ! is_string( $html ) ) {
			return '';
		}

		$settings = $this->settings->all();
		$output   = $html;

		if ( Pipeline::active( $settings ) && ! $this->admin_bypass() ) {
			$output = Pipeline::process( $html, $settings, $this->context() );
		}

		$output = apply_filters( 'wbse_cache_output', $output, $html );

		if ( $this->should_store( $output, $settings ) ) {
			$config   = ConfigFile::build( $settings );
			$decision = wbse_cache_decision( $_SERVER, $_COOKIE, $config );

			if ( ! empty( $decision['cacheable'] ) && ! empty( $decision['relative'] ) ) {
				do_action( 'wbse_before_cache_write', $decision, $output );

				$stored = Storage::write( Paths::cache_root(), (string) $decision['relative'], $output, time() );

				do_action( 'wbse_after_cache_write', $stored, $decision );

				if ( $stored ) {
					Headers::send( 'MISS' );
					$this->logger->info( 'Stored a public page.' );
				}
			}
		}

		return $output;
	}

	/**
	 * Whether this request is allowed to read the disk cache.
	 *
	 * @return bool
	 */
	private function request_can_use_cache() {
		if ( 'cli' === PHP_SAPI || is_admin() ) {
			return false;
		}

		if ( ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) ) {
			return false;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}

		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( (bool) apply_filters( 'wbse_cache_reject_uri', false, $uri ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Whether the response should pass through the buffer.
	 *
	 * @return bool
	 */
	private function should_buffer() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		if ( ! $this->request_can_use_cache() || 'GET' !== strtoupper( $method ) ) {
			return false;
		}

		$settings = $this->settings->all();

		if ( ! empty( $settings['safe_mode'] ) ) {
			return false;
		}

		$active = ! empty( $settings['page_cache'] ) || Pipeline::active( $settings );

		return (bool) apply_filters( 'wbse_enable_output_buffering', $active, $settings );
	}

	/**
	 * Whether the finished document is safe to store.
	 *
	 * @param string               $html Document.
	 * @param array<string, mixed> $settings Settings.
	 * @return bool
	 */
	private function should_store( $html, array $settings ) {
		if ( empty( $settings['page_cache'] ) || ! empty( $settings['safe_mode'] ) || $this->admin_bypass() ) {
			return false;
		}

		if ( strlen( $html ) < 32 || strlen( $html ) > Storage::MAX_BYTES ) {
			return false;
		}

		if ( false === stripos( $html, '<html' ) && false === stripos( $html, '<!doctype html' ) ) {
			return false;
		}

		if ( false !== strpos( $html, '<!-- wbse:nocache -->' ) ) {
			return false;
		}

		if ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE ) {
			return false;
		}

		if ( is_user_logged_in() || is_feed() || is_search() || is_404() || is_preview() || is_customize_preview() || is_robots() || is_trackback() ) {
			return false;
		}

		if ( is_singular() && post_password_required() ) {
			return false;
		}

		$code = http_response_code();

		if ( false !== $code && 200 !== (int) $code ) {
			return false;
		}

		foreach ( headers_list() as $header ) {
			if ( 0 !== stripos( $header, 'Set-Cookie:' ) ) {
				continue;
			}

			foreach ( wbse_cache_builtin_cookies() as $prefix ) {
				if ( false !== stripos( $header, $prefix ) ) {
					return false;
				}
			}
		}

		$config   = ConfigFile::build( $settings );
		$decision = wbse_cache_decision( $_SERVER, $_COOKIE, $config );

		$can_store = ! empty( $decision['cacheable'] );

		return (bool) apply_filters( 'wbse_should_store_page_cache', $can_store, $html, $decision );
	}

	/**
	 * Logged-in administrators can view the page without optimization.
	 *
	 * @return bool
	 */
	private function admin_bypass() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL query parameter for admin bypass check.
		if ( empty( $_GET['wbse_bypass'] ) ) {
			return false;
		}

		return current_user_can( 'manage_options' );
	}

	/**
	 * Paths used by the asset optimizers.
	 *
	 * @return array<string, string>
	 */
	private function context() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$path = wp_parse_url( $uri, PHP_URL_PATH );

		if ( ! is_dir( Paths::assets_directory() ) ) {
			wp_mkdir_p( Paths::assets_directory() );
		}

		$upload_dir = wp_upload_dir();

		return array(
			'home'         => home_url( '/' ),
			'site_url'     => site_url( '/' ),
			'abspath'      => ABSPATH,
			'content_dir'  => WP_CONTENT_DIR,
			'content_url'  => content_url(),
			'includes_url' => includes_url(),
			'includes_dir' => ABSPATH . WPINC,
			'upload_dir'   => $upload_dir['basedir'],
			'upload_url'   => $upload_dir['baseurl'],
			'assets_dir'   => Paths::assets_directory(),
			'assets_url'   => content_url( 'cache/wbse/assets' ),
			'cache_root'   => Paths::cache_root(),
			'path'         => is_string( $path ) ? $path : '/',
		);
	}
}
