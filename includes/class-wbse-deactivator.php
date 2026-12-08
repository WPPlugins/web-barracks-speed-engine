<?php
/**
 * Deactivation cleanup that leaves settings in place.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine;

use WebBarracks\SpeedEngine\Cache\Dropin;

defined( 'ABSPATH' ) || exit;

/**
 * Clears scheduled work and leaves content, settings, and server files alone.
 */
class Deactivator {

	/**
	 * Cron hook names reserved for later phases.
	 *
	 * @return string[]
	 */
	public static function reserved_cron_hooks() {
		return array(
			'wbse_preload_batch',
			'wbse_database_cleanup',
			'wbse_image_batch',
			'wbse_cache_cleanup',
		);
	}

	/**
	 * Deactivate for one site or the whole network.
	 *
	 * @param bool $network_wide Whether this is a network deactivation.
	 * @return void
	 */
	public static function deactivate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			$site_ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			);

			foreach ( $site_ids as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::deactivate_site();
				restore_current_blog();
			}

			return;
		}

		self::deactivate_site();
	}

	/**
	 * Clear cron events for the current site.
	 *
	 * @return void
	 */
	public static function deactivate_site() {
		foreach ( self::reserved_cron_hooks() as $hook ) {
			wp_clear_scheduled_hook( $hook );
		}

		Dropin::remove_if_ours();
	}
}
