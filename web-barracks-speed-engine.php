<?php
/**
 * Plugin Name:       Web Barracks Speed Engine
 * Plugin URI:        https://www.webbarracks.com/docs/webbarracks-speed-engine/
 * Description:       High-performance full page caching, CSS/JS optimization, media lazy loading, database cleanup, CDN delivery & instant preload.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Web Barracks
 * Author URI:        https://webbarracks.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       web-barracks-speed-engine
 * Domain Path:       /languages
 * Network:           true
 *
 * @package WebBarracks\SpeedEngine
 */

defined( 'ABSPATH' ) || exit;

define( 'WBSE_VERSION', '1.0.0' );
define( 'WBSE_FILE', __FILE__ );
define( 'WBSE_PATH', plugin_dir_path( __FILE__ ) );
define( 'WBSE_URL', plugin_dir_url( __FILE__ ) );
define( 'WBSE_MIN_PHP', '7.4' );
define( 'WBSE_MIN_WP', '6.5' );

if ( ! class_exists( 'WebBarracks\\SpeedEngine\\Autoloader' ) ) {
	require_once WBSE_PATH . 'includes/class-wbse-autoloader.php';
}

WebBarracks\SpeedEngine\Autoloader::register( WBSE_PATH . 'includes' );

register_activation_hook( WBSE_FILE, array( 'WebBarracks\\SpeedEngine\\Activator', 'activate' ) );
register_deactivation_hook( WBSE_FILE, array( 'WebBarracks\\SpeedEngine\\Deactivator', 'deactivate' ) );

/**
 * Global accessor function for the Web Barracks Speed Engine plugin instance.
 *
 * @return \WebBarracks\SpeedEngine\Plugin
 */
function wbse() {
	return \WebBarracks\SpeedEngine\Plugin::instance();
}

/**
 * Stop loading when the server is older than this plugin supports.
 *
 * @return bool
 */
function wbse_requirements_met() {
	global $wp_version;

	if ( version_compare( PHP_VERSION, WBSE_MIN_PHP, '<' ) ) {
		return false;
	}

	if ( isset( $wp_version ) && version_compare( $wp_version, WBSE_MIN_WP, '<' ) ) {
		return false;
	}

	return true;
}

/**
 * Explain a failed requirement without loading the rest of the plugin.
 *
 * @return void
 */
function wbse_requirements_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	echo '<div class="notice notice-error"><p>';
	echo esc_html(
		sprintf(
			/* translators: 1: required PHP version, 2: required WordPress version */
			__( 'WB Speed Engine needs PHP %1$s or newer and WordPress %2$s or newer. The plugin did not load.', 'web-barracks-speed-engine' ),
			WBSE_MIN_PHP,
			WBSE_MIN_WP
		)
	);
	echo '</p></div>';
}

if ( version_compare( PHP_VERSION, WBSE_MIN_PHP, '<' ) ) {
	add_action( 'admin_notices', 'wbse_requirements_notice' );
	return;
}

add_action(
	'plugins_loaded',
	static function () {
		if ( ! wbse_requirements_met() ) {
			add_action( 'admin_notices', 'wbse_requirements_notice' );
			return;
		}

		wbse()->init();
	}
);
