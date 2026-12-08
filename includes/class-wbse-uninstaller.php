<?php
/**
 * Uninstall routine.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine;

use WebBarracks\SpeedEngine\Cache\Preloader;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( __NAMESPACE__ . '\\Uninstaller' ) ) {

/**
 * Removes operational files and, when requested, stored settings.
 */
class Uninstaller {

	/**
	 * Run uninstall for every site in the current install.
	 *
	 * @return void
	 */
	public static function run() {
		if ( is_multisite() ) {
			$site_ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			);

			foreach ( $site_ids as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::uninstall_site();
				restore_current_blog();
			}
		} else {
			self::uninstall_site();
		}

		self::delete_owned_dropins();
		Paths::delete_tree( Paths::cache_root(), Paths::cache_root() );
	}

	/**
	 * Whether the saved policy asks for settings to be deleted.
	 *
	 * @param mixed $settings Stored option value.
	 * @return bool
	 */
	public static function should_remove_data( $settings ) {
		return is_array( $settings ) && ! empty( $settings['remove_data_on_uninstall'] );
	}

	/**
	 * Clean options and transients for the current site.
	 *
	 * @return void
	 */
	private static function uninstall_site() {
		global $wpdb;

		$settings = get_option( Settings::OPTION_KEY, array() );

		foreach ( Deactivator::reserved_cron_hooks() as $hook ) {
			wp_clear_scheduled_hook( $hook );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Transient cleanup on uninstall.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_wbse_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_wbse_' ) . '%'
			)
		);

		delete_option( Preloader::QUEUE_KEY );

		if ( ! self::should_remove_data( $settings ) ) {
			return;
		}

		delete_option( Settings::OPTION_KEY );
		delete_option( Settings::VERSION_KEY );
		\WebBarracks\SpeedEngine\Insights\PageSpeedDatabase::drop_tables();
	}

	/**
	 * Remove drop-ins only when their contents carry this plugin's marker.
	 *
	 * @return void
	 */
	private static function delete_owned_dropins() {
		$files = array( 'advanced-cache.php', 'object-cache.php' );

		foreach ( $files as $file ) {
			$path = WP_CONTENT_DIR . '/' . $file;

			if ( ! is_file( $path ) || ! is_readable( $path ) ) {
				continue;
			}

			$contents = (string) file_get_contents( $path, false, null, 0, 8192 );

			if ( CompatibilityManager::contents_are_ours( $contents ) ) {
				wp_delete_file( $path );
			}
		}
	}
}

}
