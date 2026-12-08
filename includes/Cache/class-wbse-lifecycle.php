<?php
/**
 * Keeps the drop-in, config file, and preload schedule aligned with settings.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Cache;

use WebBarracks\SpeedEngine\CompatibilityManager;
use WebBarracks\SpeedEngine\Paths;
use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Applies cache settings without editing wp-config.php unless a save confirms it.
 */
class Lifecycle {

	/**
	 * Refresh files and cron. Does not change wp-config.php.
	 *
	 * @param Settings $settings Settings service.
	 * @return string Notice code, or an empty string.
	 */
	public static function sync_files( Settings $settings ) {
		$block = self::block_code();
		$all   = $settings->all();

		if ( '' !== $block && ! empty( $all['page_cache'] ) ) {
			$all['page_cache'] = false;
			$all               = $settings->update( $all );
		}

		$built = ConfigFile::build( $all );

		if ( $built != ConfigFile::read() ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual -- config shape is a plain array.
			ConfigFile::write( $all );
		}

		if ( ! empty( $all['page_cache'] ) && empty( $all['safe_mode'] ) && '' === $block ) {
			Dropin::install_current();
		} else {
			Dropin::remove_if_ours();
		}

		Preloader::sync_schedule( $all );

		return $block;
	}

	/**
	 * Apply a settings save, including an optional confirmed wp-config edit.
	 *
	 * @param Settings $settings Settings service.
	 * @param bool     $confirm_wp_cache Whether the admin confirmed the config edit.
	 * @return string Notice code, or an empty string.
	 */
	public static function after_save( Settings $settings, $confirm_wp_cache ) {
		$block = self::sync_files( $settings );

		if ( '' !== $block ) {
			return $block;
		}

		$all  = $settings->all();
		$file = self::wp_config_path();

		if ( empty( $all['page_cache'] ) ) {
			if ( is_readable( $file ) ) {
				$contents = file_get_contents( $file );

				if ( is_string( $contents ) && false !== strpos( $contents, WpConfig::MARKER_START ) ) {
					WpConfig::remove( $file, Paths::backups_directory() );
				}
			}

			return '';
		}

		if ( defined( 'WP_CACHE' ) && WP_CACHE ) {
			return '';
		}

		if ( $confirm_wp_cache ) {
			Paths::ensure_private_directory();
			$result = WpConfig::insert( $file, Paths::backups_directory() );

			return (string) $result['code'];
		}

		return 'wp_cache_manual';
	}

	/**
	 * Why page cache must stay off, or an empty string when it may be installed.
	 *
	 * @return string
	 */
	public static function block_code() {
		$compatibility = new CompatibilityManager();

		if ( $compatibility->active_cache_plugins() ) {
			return 'cache_blocked_conflict';
		}

		foreach ( $compatibility->dropins() as $dropin ) {
			if ( 'advanced-cache.php' === $dropin['file'] && $dropin['present'] && ! $dropin['owned'] ) {
				return 'cache_blocked_dropin';
			}
		}

		return '';
	}

	/**
	 * Locate wp-config.php the way WordPress does.
	 *
	 * @return string
	 */
	public static function wp_config_path() {
		if ( is_readable( ABSPATH . 'wp-config.php' ) ) {
			return ABSPATH . 'wp-config.php';
		}

		$above = dirname( ABSPATH ) . '/wp-config.php';

		if ( is_readable( $above ) && ! is_readable( dirname( ABSPATH ) . '/wp-settings.php' ) ) {
			return $above;
		}

		return ABSPATH . 'wp-config.php';
	}
}
