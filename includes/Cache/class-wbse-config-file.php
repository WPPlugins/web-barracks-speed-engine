<?php
/**
 * Cache config read by the early drop-in.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Cache;

use WebBarracks\SpeedEngine\Paths;
use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Writes a private PHP config file. It contains rules, not secrets.
 */
class ConfigFile {

	/**
	 * Build the config array stored for the drop-in.
	 *
	 * @param array<string, mixed> $settings Sanitized settings.
	 * @return array<string, mixed>
	 */
	public static function build( array $settings ) {
		$hours = isset( $settings['cache_lifetime_hours'] ) ? (int) $settings['cache_lifetime_hours'] : 10;

		if ( $hours < 1 ) {
			$hours = 1;
		}

		$enabled = ! empty( $settings['page_cache'] ) && empty( $settings['safe_mode'] );

		return array(
			'enabled'          => $enabled,
			'safe_mode'        => ! empty( $settings['safe_mode'] ),
			'lifetime'         => $hours * 3600,
			'mobile'           => ! empty( $settings['cache_mobile'] ),
			'cache_with_query' => ! empty( $settings['cache_with_query'] ),
			'extra_paths'      => Settings::lines( $settings['cache_reject_paths'] ?? '' ),
			'extra_cookies'    => Settings::lines( $settings['cache_reject_cookies'] ?? '' ),
			'extra_ua'         => Settings::lines( $settings['cache_reject_ua'] ?? '' ),
			'ignored_query'    => Settings::lines( $settings['ignored_query_args'] ?? '' ),
		);
	}

	/**
	 * Write the config when the directory can be protected.
	 *
	 * @param array<string, mixed> $settings Sanitized settings.
	 * @return bool
	 */
	public static function write( array $settings ) {
		$config_data = self::build( $settings );

		// Always persist configuration in database.
		update_option( 'wbse_cache_runtime_config', $config_data, false );

		if ( ! Paths::ensure_private_directory() ) {
			return false;
		}

		$file    = Paths::config_file();
		$content = wp_json_encode( $config_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );

		if ( ! is_string( $content ) ) {
			return false;
		}

		$temp = $file . '.' . bin2hex( random_bytes( 4 ) ) . '.tmp';

		if ( false === file_put_contents( $temp, $content, LOCK_EX ) ) {
			return false;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Atomic configuration write.
		if ( ! rename( $temp, $file ) ) {
			wp_delete_file( $temp );
			return false;
		}

		return Paths::path_is_inside( $file, Paths::cache_root() );
	}

	/**
	 * Load the config from database or disk fallback.
	 *
	 * @return array<string, mixed>
	 */
	public static function read() {
		$db_config = get_option( 'wbse_cache_runtime_config' );
		if ( is_array( $db_config ) && ! empty( $db_config ) ) {
			return $db_config;
		}

		$file = Paths::config_file();

		if ( ! is_file( $file ) || ! Paths::path_is_inside( $file, Paths::cache_root() ) ) {
			return array();
		}

		$raw = file_get_contents( $file );

		if ( ! is_string( $raw ) ) {
			return array();
		}

		$config = json_decode( $raw, true );

		return is_array( $config ) ? $config : array();
	}
}
