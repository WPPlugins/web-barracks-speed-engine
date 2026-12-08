<?php
/**
 * Detects other cache plugins and drop-ins.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine;

defined( 'ABSPATH' ) || exit;

/**
 * Reports cache conflicts without changing those plugins.
 */
class CompatibilityManager {

	/**
	 * Marker written by a future drop-in that belongs to this plugin.
	 */
	const DROPIN_MARKER = 'WBSE_ADVANCED_CACHE';

	/**
	 * Known page-cache and full-site cache plugins.
	 *
	 * @return array<string, string> Plugin file => human name.
	 */
	public function known_cache_plugins() {
		return array(
			'wp-rocket/wp-rocket.php'                         => 'WP Rocket',
			'w3-total-cache/w3-total-cache.php'               => 'W3 Total Cache',
			'litespeed-cache/litespeed-cache.php'             => 'LiteSpeed Cache',
			'wp-super-cache/wp-cache.php'                     => 'WP Super Cache',
			'wp-fastest-cache/wpFastestCache.php'             => 'WP Fastest Cache',
			'sg-cachepress/sg-cachepress.php'                 => 'Speed Optimizer',
			'wp-optimize/wp-optimize.php'                     => 'WP-Optimize',
			'hummingbird-performance/wp-hummingbird.php'      => 'Hummingbird',
			'cache-enabler/cache-enabler.php'                 => 'Cache Enabler',
			'breeze/breeze.php'                               => 'Breeze',
			'swift-performance-lite/performance.php'          => 'Swift Performance Lite',
			'swift-performance/performance.php'               => 'Swift Performance',
			'comet-cache/comet-cache.php'                     => 'Comet Cache',
			'simple-cache/simple-cache.php'                   => 'Simple Cache',
			'powered-cache/powered-cache.php'                 => 'Powered Cache',
			'nitropack/main.php'                              => 'NitroPack',
			'flying-press/flying-press.php'                   => 'FlyingPress',
			'wp-cloudflare-page-cache/wp-cloudflare-super-page-cache.php' => 'Super Page Cache',
		);
	}

	/**
	 * Active plugins from the known cache list.
	 *
	 * @return array<int, array{file: string, name: string}>
	 */
	public function active_cache_plugins() {
		$this->load_plugin_api();

		$active = array();

		foreach ( $this->known_cache_plugins() as $file => $name ) {
			if ( is_plugin_active( $file ) || ( function_exists( 'is_plugin_active_for_network' ) && is_plugin_active_for_network( $file ) ) ) {
				$active[] = array(
					'file' => $file,
					'name' => $name,
				);
			}
		}

		return $active;
	}

	/**
	 * Describe advanced-cache.php and object-cache.php.
	 *
	 * @return array<int, array{file: string, present: bool, owned: bool}>
	 */
	public function dropins() {
		$files = array( 'advanced-cache.php', 'object-cache.php' );
		$found = array();

		foreach ( $files as $file ) {
			$path          = wp_normalize_path( WP_CONTENT_DIR . '/' . $file );
			$present       = is_file( $path );
			$owned         = false;
			$contents      = '';

			if ( $present && is_readable( $path ) ) {
				$contents = (string) file_get_contents( $path, false, null, 0, 8192 );
				$owned    = self::contents_are_ours( $contents );
			}

			$found[] = array(
				'file'    => $file,
				'present' => $present,
				'owned'   => $owned,
			);
		}

		return $found;
	}

	/**
	 * Whether drop-in text belongs to this plugin.
	 *
	 * @param string $contents File text.
	 * @return bool
	 */
	public static function contents_are_ours( $contents ) {
		return is_string( $contents ) && false !== strpos( $contents, self::DROPIN_MARKER );
	}

	/**
	 * Whether WordPress has been told to load advanced-cache.php.
	 *
	 * @return bool
	 */
	public function wp_cache_enabled() {
		return defined( 'WP_CACHE' ) && WP_CACHE;
	}

	/**
	 * True when another cache plugin or a foreign drop-in is present.
	 *
	 * @return bool
	 */
	public function has_conflict() {
		if ( $this->active_cache_plugins() ) {
			return true;
		}

		foreach ( $this->dropins() as $dropin ) {
			if ( $dropin['present'] && ! $dropin['owned'] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Load WordPress plugin helpers in admin and CLI contexts.
	 *
	 * @return void
	 */
	private function load_plugin_api() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
	}
}
