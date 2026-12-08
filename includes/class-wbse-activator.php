<?php
/**
 * Activation defaults.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine;

defined( 'ABSPATH' ) || exit;

/**
 * Stores default settings without changing the front end.
 */
class Activator {

	/**
	 * Activate for one site or the whole network.
	 *
	 * @param bool $network_wide Whether this is a network activation.
	 * @return void
	 */
	public static function activate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			$site_ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			);

			foreach ( $site_ids as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::activate_site();
				restore_current_blog();
			}

			return;
		}

		self::activate_site();
	}

	/**
	 * Add options for the current site when they are missing.
	 *
	 * @return void
	 */
	public static function activate_site() {
		if ( false === get_option( Settings::OPTION_KEY, false ) ) {
			add_option( Settings::OPTION_KEY, Settings::defaults(), '', true );
		}

		update_option( Settings::VERSION_KEY, WBSE_VERSION, true );
		\WebBarracks\SpeedEngine\Insights\PageSpeedDatabase::maybe_create_tables();
	}
}
