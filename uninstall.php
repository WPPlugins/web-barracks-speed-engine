<?php
/**
 * Fired when the plugin is deleted.
 *
 * @package WebBarracks\SpeedEngine
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! class_exists( 'WebBarracks\\SpeedEngine\\Autoloader' ) ) {
	require_once __DIR__ . '/includes/class-wbse-autoloader.php';
}

if ( class_exists( 'WebBarracks\\SpeedEngine\\Autoloader' ) ) {
	WebBarracks\SpeedEngine\Autoloader::register( __DIR__ . '/includes' );
}

if ( ! class_exists( 'WebBarracks\\SpeedEngine\\Uninstaller' ) ) {
	$wbse_uninstaller_file = __DIR__ . '/includes/class-wbse-uninstaller.php';
	if ( is_readable( $wbse_uninstaller_file ) ) {
		require_once $wbse_uninstaller_file;
	}
}

if ( class_exists( 'WebBarracks\\SpeedEngine\\Uninstaller' ) ) {
	WebBarracks\SpeedEngine\Uninstaller::run();
}
