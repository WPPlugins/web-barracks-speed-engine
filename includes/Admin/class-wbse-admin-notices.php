<?php
/**
 * Admin notices for cache conflicts.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Admin;

use WebBarracks\SpeedEngine\Capabilities;
use WebBarracks\SpeedEngine\CompatibilityManager;

defined( 'ABSPATH' ) || exit;

/**
 * Shows conflict warnings on this plugin's screens.
 */
class AdminNotices {

	/**
	 * Conflict detector.
	 *
	 * @var CompatibilityManager
	 */
	private $compatibility;

	/**
	 * Capability checks.
	 *
	 * @var Capabilities
	 */
	private $capabilities;

	/**
	 * @param CompatibilityManager $compatibility Conflict detector.
	 * @param Capabilities         $capabilities Capability checks.
	 */
	public function __construct( CompatibilityManager $compatibility, Capabilities $capabilities ) {
		$this->compatibility = $compatibility;
		$this->capabilities  = $capabilities;
	}

	/**
	 * Attach the notice hook.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_notices', array( $this, 'render' ) );
	}

	/**
	 * Warn when another cache plugin or a foreign drop-in is present.
	 *
	 * @return void
	 */
	public function render() {
		if ( is_network_admin() || ! $this->capabilities->current_user_can_manage() ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen instanceof \WP_Screen ) {
			return;
		}

		$allowed = array(
			'toplevel_page_wbse-dashboard',
			'wb-speed-engine_page_wbse-settings',
		);

		if ( ! in_array( $screen->id, $allowed, true ) ) {
			return;
		}

		$plugins = $this->compatibility->active_cache_plugins();
		$foreign = array();

		foreach ( $this->compatibility->dropins() as $dropin ) {
			if ( $dropin['present'] && ! $dropin['owned'] ) {
				$foreign[] = $dropin['file'];
			}
		}

		if ( ! $plugins && ! $foreign ) {
			return;
		}

		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'WB Speed Engine found another cache integration. Page cache stays off, and an existing drop-in is left untouched.', 'web-barracks-speed-engine' );

		if ( $plugins ) {
			$names = array();
			foreach ( $plugins as $plugin ) {
				$names[] = $plugin['name'];
			}
			echo ' ';
			echo esc_html(
				sprintf(
					/* translators: %s: comma-separated plugin names */
					__( 'Active cache plugins: %s.', 'web-barracks-speed-engine' ),
					implode( ', ', $names )
				)
			);
		}

		if ( $foreign ) {
			echo ' ';
			echo esc_html(
				sprintf(
					/* translators: %s: comma-separated drop-in file names */
					__( 'Foreign drop-ins: %s.', 'web-barracks-speed-engine' ),
					implode( ', ', $foreign )
				)
			);
		}

		echo '</p></div>';
	}
}
