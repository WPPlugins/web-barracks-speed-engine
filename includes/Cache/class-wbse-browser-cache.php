<?php
/**
 * Browser caching and server compression rules manager.
 *
 * @package WebBarracks\SpeedEngine\Cache
 */

namespace WebBarracks\SpeedEngine\Cache;

use WebBarracks\SpeedEngine\Contracts\ModuleInterface;
use WebBarracks\SpeedEngine\Logger;
use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Manages browser caching headers and .htaccess rules for Apache / LiteSpeed servers.
 */
class BrowserCache implements ModuleInterface {

	const HTACCESS_MARKER = 'WBSE_BROWSER_CACHE';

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
	 * @param Settings $settings Settings.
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
		return 'browser-cache';
	}

	/**
	 * Module human-readable name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return __( 'Browser Cache & Compression', 'web-barracks-speed-engine' );
	}

	/**
	 * Whether browser caching is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled(): bool {
		$enabled = (bool) $this->settings->get( 'browser_cache', false );

		return (bool) apply_filters( 'wbse_module_enabled_browser_cache', $enabled );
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
			'gzip_compression' => (bool) $this->settings->get( 'gzip_compression', true ),
			'ttl_days'         => (int) $this->settings->get( 'browser_cache_ttl', 365 ),
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'send_headers', array( $this, 'send_cache_headers' ) );
	}

	/**
	 * Send HTTP Cache-Control headers for requests processed by WordPress.
	 *
	 * @return void
	 */
	public function send_cache_headers() {
		if ( is_admin() || is_user_logged_in() ) {
			return;
		}

		$all = $this->settings->all();

		if ( empty( $all['browser_cache'] ) ) {
			return;
		}

		$ttl_days = isset( $all['browser_cache_ttl'] ) ? (int) $all['browser_cache_ttl'] : 365;
		$seconds  = max( 86400, $ttl_days * 86400 );
		$seconds  = (int) apply_filters( 'wbse_browser_cache_ttl', $seconds, $ttl_days );

		if ( ! headers_sent() ) {
			header( 'X-Powered-By: Web Barracks Speed Engine', false );
		}
	}

	/**
	 * Update .htaccess directives based on settings.
	 *
	 * @param array<string, mixed> $settings Current settings.
	 * @return bool True if updated or not applicable, false on write error.
	 */
	public static function update_htaccess( array $settings ) {
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$home_path     = function_exists( 'get_home_path' ) ? get_home_path() : ABSPATH;
		$htaccess_file = rtrim( (string) $home_path, '/\\' ) . '/.htaccess';

		if ( ! file_exists( $htaccess_file ) && ! wp_is_writable( dirname( $htaccess_file ) ) ) {
			return true;
		}

		if ( file_exists( $htaccess_file ) && ! wp_is_writable( $htaccess_file ) ) {
			return false;
		}

		$content = file_exists( $htaccess_file ) ? (string) @file_get_contents( $htaccess_file ) : '';
		$pattern = '/# BEGIN ' . self::HTACCESS_MARKER . '.*?# END ' . self::HTACCESS_MARKER . '\s*/s';
		$content = (string) preg_replace( $pattern, '', $content );

		$rules = self::generate_rules( $settings );

		if ( '' !== $rules ) {
			$rules_block = "# BEGIN " . self::HTACCESS_MARKER . "\n" . $rules . "\n# END " . self::HTACCESS_MARKER . "\n\n";
			$content     = $rules_block . ltrim( $content );
		}

		// phpcs:ignore PluginCheck.CodeAnalysis.WriteFile.ABSPATHDetected -- Updating root .htaccess rules for browser caching.
		$result = false !== @file_put_contents( $htaccess_file, $content );

		do_action( 'wbse_after_browser_cache_update', $settings, $result );

		return $result;
	}

	/**
	 * Generate Apache / LiteSpeed .htaccess directives.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @return string Rules string.
	 */
	public static function generate_rules( array $settings ) {
		$lines = array();

		if ( ! empty( $settings['gzip_compression'] ) ) {
			$lines[] = '<IfModule mod_deflate.c>';
			$lines[] = '    AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript application/javascript application/x-javascript application/json application/xml image/svg+xml font/ttf font/otf font/woff font/woff2';
			$lines[] = '</IfModule>';
		}

		if ( ! empty( $settings['browser_cache'] ) ) {
			$ttl_days = isset( $settings['browser_cache_ttl'] ) ? (int) $settings['browser_cache_ttl'] : 365;
			$seconds  = max( 86400, $ttl_days * 86400 );
			$seconds  = (int) apply_filters( 'wbse_browser_cache_ttl', $seconds, $ttl_days );

			$lines[] = '<IfModule mod_expires.c>';
			$lines[] = '    ExpiresActive On';
			$lines[] = '    ExpiresDefault "access plus 1 month"';
			$lines[] = '    ExpiresByType text/css "access plus 1 year"';
			$lines[] = '    ExpiresByType text/javascript "access plus 1 year"';
			$lines[] = '    ExpiresByType application/javascript "access plus 1 year"';
			$lines[] = '    ExpiresByType application/x-javascript "access plus 1 year"';
			$lines[] = '    ExpiresByType image/jpeg "access plus 1 year"';
			$lines[] = '    ExpiresByType image/png "access plus 1 year"';
			$lines[] = '    ExpiresByType image/webp "access plus 1 year"';
			$lines[] = '    ExpiresByType image/avif "access plus 1 year"';
			$lines[] = '    ExpiresByType image/svg+xml "access plus 1 year"';
			$lines[] = '    ExpiresByType image/gif "access plus 1 year"';
			$lines[] = '    ExpiresByType image/x-icon "access plus 1 year"';
			$lines[] = '    ExpiresByType font/ttf "access plus 1 year"';
			$lines[] = '    ExpiresByType font/otf "access plus 1 year"';
			$lines[] = '    ExpiresByType font/woff "access plus 1 year"';
			$lines[] = '    ExpiresByType font/woff2 "access plus 1 year"';
			$lines[] = '    ExpiresByType application/font-woff "access plus 1 year"';
			$lines[] = '    ExpiresByType application/font-woff2 "access plus 1 year"';
			$lines[] = '</IfModule>';

			$lines[] = '<IfModule mod_headers.c>';
			$lines[] = '    <FilesMatch "\\.(css|js|jpe?g|png|webp|avif|gif|svg|ico|woff2?|ttf|otf)$">';
			$lines[] = '        Header set Cache-Control "max-age=' . $seconds . ', public, immutable"';
			$lines[] = '    </FilesMatch>';
			$lines[] = '</IfModule>';
		}

		$lines = (array) apply_filters( 'wbse_browser_cache_rules', $lines, $settings );

		return implode( "\n", $lines );
	}
}
