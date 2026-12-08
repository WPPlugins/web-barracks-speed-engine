<?php
/**
 * Installs the early page-cache loader.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Cache;

use WebBarracks\SpeedEngine\CompatibilityManager;

defined( 'ABSPATH' ) || exit;

/**
 * Writes advanced-cache.php only when this plugin may own it.
 */
class Dropin {

	/**
	 * Absolute path of the WordPress drop-in.
	 *
	 * @return string
	 */
	public static function path() {
		return WP_CONTENT_DIR . '/advanced-cache.php';
	}

	/**
	 * missing, ours, or foreign.
	 *
	 * @return string
	 */
	public static function state() {
		$path = self::path();

		if ( ! is_file( $path ) ) {
			return 'missing';
		}

		$contents = file_get_contents( $path, false, null, 0, 8192 );

		if ( CompatibilityManager::contents_are_ours( (string) $contents ) ) {
			return 'ours';
		}

		return 'foreign';
	}

	/**
	 * Install the loader when the current file is missing or already ours.
	 *
	 * @return bool
	 */
	public static function install_current() {
		if ( 'ours' === self::state() ) {
			$contents = file_get_contents( self::path(), false, null, 0, 800 );

			if ( is_string( $contents ) && false !== strpos( $contents, 'Version: ' . ( defined( 'WBSE_VERSION' ) ? WBSE_VERSION : '0' ) ) ) {
				return true;
			}
		}

		return self::install();
	}

	/**
	 * Install the loader when the current file is missing or already ours.
	 *
	 * @return bool
	 */
	public static function install() {
		if ( 'foreign' === self::state() ) {
			return false;
		}

		if ( ! wp_is_writable( WP_CONTENT_DIR ) && 'ours' !== self::state() ) {
			return false;
		}

		$runtime = __DIR__ . '/wbse-cache-runtime.php';
		$content = self::source( $runtime );

		if ( false === strpos( $content, CompatibilityManager::DROPIN_MARKER ) ) {
			return false;
		}

		$written = file_put_contents( self::path(), $content, LOCK_EX );

		return false !== $written && 'ours' === self::state();
	}

	/**
	 * Delete the drop-in only when it carries this plugin's marker.
	 *
	 * @return bool
	 */
	public static function remove_if_ours() {
		if ( 'ours' !== self::state() ) {
			return true;
		}

		return wp_delete_file( self::path() );
	}

	/**
	 * Drop-in source. The runtime path is fixed when the file is written.
	 *
	 * @param string $runtime Absolute runtime file.
	 * @return string
	 */
	public static function source( $runtime ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- Runtime path serialization in drop-in generator.
		$runtime     = var_export( (string) $runtime, true );
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- Dynamic config path serialization in drop-in generator.
		$config_path = var_export( (string) \WebBarracks\SpeedEngine\Paths::config_file(), true );
		$version     = defined( 'WBSE_VERSION' ) ? WBSE_VERSION : '0';

		$lines = array(
			'<?php',
			'/**',
			' * Public page cache loader for WB Speed Engine.',
			' * Version: ' . $version,
			' * WBSE_ADVANCED_CACHE',
			' */',
			'defined( \'ABSPATH\' ) || exit;',
			'',
			'if ( ! defined( \'WP_CACHE\' ) || ! WP_CACHE ) {',
			'	return;',
			'}',
			'',
			'if ( \'cli\' === PHP_SAPI ) {',
			'	return;',
			'}',
			'',
			'$config_file = ' . $config_path . ';',
			'$runtime_file = ' . $runtime . ';',
			'',
			'if ( ! is_readable( $config_file ) || ! is_readable( $runtime_file ) ) {',
			'	return;',
			'}',
			'',
			'$config_raw = file_get_contents( $config_file );',
			'$config     = is_string( $config_raw ) ? json_decode( $config_raw, true ) : null;',
			'',
			'if ( ! is_array( $config ) || empty( $config[\'enabled\'] ) || ! empty( $config[\'safe_mode\'] ) ) {',
			'	return;',
			'}',
			'',
			'require_once $runtime_file;',
			'',
			'$decision = \\WebBarracks\\SpeedEngine\\Cache\\wbse_cache_decision( $_SERVER, $_COOKIE, $config );',
			'',
			'if ( empty( $decision[\'cacheable\'] ) || empty( $decision[\'relative\'] ) ) {',
			'	return;',
			'}',
			'',
			'$relative = (string) $decision[\'relative\'];',
			'',
			'if ( false !== strpos( $relative, \'..\' ) || 0 !== strpos( $relative, \'pages/\' ) ) {',
			'	return;',
			'}',
			'',
			'$file = WP_CONTENT_DIR . \'/cache/wbse/\' . $relative;',
			'',
			'if ( ! is_file( $file ) || ! is_readable( $file ) ) {',
			'	return;',
			'}',
			'',
			'$payload = file_get_contents( $file );',
			'',
			'if ( ! is_string( $payload ) ) {',
			'	return;',
			'}',
			'',
			'if ( ! preg_match( \'/^<!-- wbse-cache (\\d+) -->/\', $payload, $match ) ) {',
			'	return;',
			'}',
			'',
			'$lifetime = isset( $config[\'lifetime\'] ) ? (int) $config[\'lifetime\'] : 0;',
			'',
			'if ( $lifetime < 60 || ( (int) $match[1] + $lifetime ) < time() ) {',
			'	return;',
			'}',
			'',
			'if ( ! headers_sent() ) {',
			'	header( \'Cache-Control: public, max-age=0, must-revalidate\' );',
			'	header( \'X-WBSE-Cache: HIT\' );',
			'	header( \'Content-Type: text/html; charset=UTF-8\' );',
			'	header( \'X-Content-Type-Options: nosniff\' );',
			'}',
			'',
			'echo $payload;',
			'exit;',
			'',
		);

		return implode( "\n", $lines );
	}
}
