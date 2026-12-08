<?php
/**
 * Readable system information.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Admin;

use WebBarracks\SpeedEngine\CompatibilityManager;
use WebBarracks\SpeedEngine\Paths;

defined( 'ABSPATH' ) || exit;

/**
 * Collects facts about the current site. It does not measure page speed.
 */
class SystemReport {

	/**
	 * Conflict detector.
	 *
	 * @var CompatibilityManager
	 */
	private $compatibility;

	/**
	 * @param CompatibilityManager $compatibility Conflict detector.
	 */
	public function __construct( CompatibilityManager $compatibility ) {
		$this->compatibility = $compatibility;
	}

	/**
	 * Label and value rows for the admin screen.
	 *
	 * @return array<int, array{label: string, value: string}>
	 */
	public function lines() {
		global $wp_version, $wpdb;

		$this->load_plugin_api();

		$theme      = wp_get_theme();
		$dropins    = array();
		$extensions = $this->extensions();
		$plugins    = $this->active_plugin_names();

		foreach ( $this->compatibility->dropins() as $dropin ) {
			if ( ! $dropin['present'] ) {
				$dropins[] = $dropin['file'] . ': ' . __( 'not present', 'web-barracks-speed-engine' );
				continue;
			}

			$dropins[] = $dropin['file'] . ': ' . ( $dropin['owned']
				? __( 'present, owned by WB Speed Engine', 'web-barracks-speed-engine' )
				: __( 'present, owned by another plugin', 'web-barracks-speed-engine' ) );
		}

		$extension_text = array();
		foreach ( $extensions as $name => $loaded ) {
			$extension_text[] = $name . ': ' . ( $loaded ? __( 'loaded', 'web-barracks-speed-engine' ) : __( 'not loaded', 'web-barracks-speed-engine' ) );
		}

		$server = isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : __( 'Not reported', 'web-barracks-speed-engine' );

		return array(
			$this->line( __( 'Plugin version', 'web-barracks-speed-engine' ), WBSE_VERSION ),
			$this->line( __( 'WordPress', 'web-barracks-speed-engine' ), (string) $wp_version ),
			$this->line( __( 'PHP', 'web-barracks-speed-engine' ), PHP_VERSION . ' (' . PHP_SAPI . ')' ),
			$this->line( __( 'Database server', 'web-barracks-speed-engine' ), (string) $wpdb->db_version() ),
			$this->line( __( 'Web server', 'web-barracks-speed-engine' ), $server ),
			$this->line( __( 'HTTPS', 'web-barracks-speed-engine' ), is_ssl() ? __( 'yes', 'web-barracks-speed-engine' ) : __( 'no', 'web-barracks-speed-engine' ) ),
			$this->line( __( 'Multisite', 'web-barracks-speed-engine' ), is_multisite() ? __( 'yes', 'web-barracks-speed-engine' ) : __( 'no', 'web-barracks-speed-engine' ) ),
			$this->line( __( 'WP_CACHE', 'web-barracks-speed-engine' ), $this->compatibility->wp_cache_enabled() ? __( 'defined true', 'web-barracks-speed-engine' ) : __( 'not enabled', 'web-barracks-speed-engine' ) ),
			$this->line( __( 'Memory limit', 'web-barracks-speed-engine' ), (string) ini_get( 'memory_limit' ) ),
			$this->line( __( 'Max execution time', 'web-barracks-speed-engine' ), (string) ini_get( 'max_execution_time' ) ),
			$this->line( __( 'wp-content writable', 'web-barracks-speed-engine' ), wp_is_writable( WP_CONTENT_DIR ) ? __( 'yes', 'web-barracks-speed-engine' ) : __( 'no', 'web-barracks-speed-engine' ) ),
			$this->line( __( 'Theme', 'web-barracks-speed-engine' ), $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) ),
			$this->line( __( 'Drop-ins', 'web-barracks-speed-engine' ), implode( '; ', $dropins ) ),
			$this->line( __( 'PHP extensions', 'web-barracks-speed-engine' ), implode( '; ', $extension_text ) ),
			$this->line( __( 'Active plugins', 'web-barracks-speed-engine' ), $plugins ? implode( ', ', $plugins ) : __( 'none', 'web-barracks-speed-engine' ) ),
		);
	}

	/**
	 * Plain-text report for copying and export display.
	 *
	 * @return string
	 */
	public function to_text() {
		$rows = array();

		foreach ( $this->lines() as $line ) {
			$rows[] = $line['label'] . ': ' . $line['value'];
		}

		return implode( "\n", $rows );
	}

	/**
	 * Extension load state. Loaded does not mean a feature is installed.
	 *
	 * @return array<string, bool>
	 */
	public function extensions() {
		return array(
			'curl'         => extension_loaded( 'curl' ),
			'gd'           => extension_loaded( 'gd' ),
			'imagick'      => extension_loaded( 'imagick' ),
			'mbstring'     => extension_loaded( 'mbstring' ),
			'intl'         => extension_loaded( 'intl' ),
			'fileinfo'     => extension_loaded( 'fileinfo' ),
			'zip'          => extension_loaded( 'zip' ),
			'zlib'         => extension_loaded( 'zlib' ),
			'Zend OPcache' => extension_loaded( 'Zend OPcache' ),
		);
	}

	/**
	 * Whether the log directory exists inside the plugin cache root.
	 *
	 * @return bool
	 */
	public function log_directory_ready() {
		$dir    = Paths::logs_directory();
		$upload = wp_upload_dir();

		return is_dir( $dir ) && Paths::path_is_inside( $dir, $upload['basedir'] );
	}

	/**
	 * Build one report row.
	 *
	 * @param string $label Human label.
	 * @param string $value Human value.
	 * @return array{label: string, value: string}
	 */
	private function line( $label, $value ) {
		return array(
			'label' => $label,
			'value' => $value,
		);
	}

	/**
	 * Names of active plugins.
	 *
	 * @return string[]
	 */
	private function active_plugin_names() {
		$all    = get_plugins();
		$active = (array) get_option( 'active_plugins', array() );

		if ( is_multisite() ) {
			$network = array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) );
			$active  = array_merge( $active, $network );
		}

		$names = array();

		foreach ( array_unique( $active ) as $file ) {
			if ( isset( $all[ $file ]['Name'] ) && '' !== $all[ $file ]['Name'] ) {
				$names[] = $all[ $file ]['Name'];
			} else {
				$names[] = (string) $file;
			}
		}

		sort( $names );

		return $names;
	}

	/**
	 * Load plugin.php before get_plugins() is called.
	 *
	 * @return void
	 */
	private function load_plugin_api() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
	}
}
