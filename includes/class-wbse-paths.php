<?php
/**
 * Plugin-owned cache paths.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves and deletes directories owned by this plugin.
 */
class Paths {

	/**
	 * Root directory for cache files and logs.
	 *
	 * @return string
	 */
	public static function cache_root() {
		return self::normalize( WP_CONTENT_DIR . '/cache/wbse' );
	}

	/**
	 * Directory that stores the debug log in the uploads folder.
	 *
	 * @return string
	 */
	public static function logs_directory() {
		$upload = wp_upload_dir();
		$dir    = rtrim( (string) $upload['basedir'], '/\\' ) . '/wbse-logs';
		return self::normalize( $dir );
	}

	/**
	 * Unguessable log file path.
	 *
	 * @return string
	 */
	public static function log_file() {
		$salt = get_option( 'wbse_log_salt' );
		if ( ! is_string( $salt ) || '' === $salt ) {
			$salt = wp_generate_password( 32, false, false );
			update_option( 'wbse_log_salt', $salt, false );
		}
		$token = substr( hash( 'sha256', (string) $salt . 'wbse_debug_log' ), 0, 20 );
		return self::logs_directory() . '/wbse-debug-' . $token . '.log';
	}

	/**
	 * Directory for config and backups. It is not meant to be requested.
	 *
	 * @return string
	 */
	public static function private_directory() {
		return self::cache_root() . '/private';
	}

	/**
	 * Directory for public HTML cache files.
	 *
	 * @return string
	 */
	public static function pages_directory() {
		return self::cache_root() . '/pages';
	}

	/**
	 * Directory for minified copies served to visitors.
	 *
	 * @return string
	 */
	public static function assets_directory() {
		return self::cache_root() . '/assets';
	}

	/**
	 * Directory for wp-config backups.
	 *
	 * @return string
	 */
	public static function backups_directory() {
		return self::private_directory() . '/backups';
	}

	/**
	 * Private cache config used by the drop-in, stored with an unguessable filename.
	 *
	 * @return string
	 */
	public static function config_file() {
		$salt = get_option( 'wbse_config_salt' );
		if ( ! is_string( $salt ) || '' === $salt ) {
			$salt = wp_generate_password( 32, false, false );
			update_option( 'wbse_config_salt', $salt, false );
		}
		$token = substr( hash( 'sha256', (string) $salt . 'wbse_cache_config' ), 0, 24 );
		return self::private_directory() . '/config-' . $token . '.json';
	}

	/**
	 * Normalize a path for prefix checks.
	 *
	 * @param string $path Filesystem path.
	 * @return string
	 */
	public static function normalize( $path ) {
		if ( function_exists( 'wp_normalize_path' ) ) {
			return wp_normalize_path( (string) $path );
		}

		$path = str_replace( '\\', '/', (string) $path );
		$path = preg_replace( '|(?<=.)/+|', '/', $path );

		return (string) $path;
	}

	/**
	 * Whether a real path is the root or a descendant of it.
	 *
	 * @param string $path Candidate path.
	 * @param string $root Allowed root.
	 * @return bool
	 */
	public static function path_is_inside( $path, $root ) {
		$real_path = realpath( (string) $path );
		$real_root = realpath( (string) $root );

		if ( false === $real_path || false === $real_root ) {
			return false;
		}

		$real_path = self::normalize( $real_path );
		$real_root = self::normalize( $real_root );

		return $real_path === $real_root || 0 === strpos( $real_path, $real_root . '/' );
	}

	/**
	 * Create the log directory and block directory browsing where Apache allows it.
	 *
	 * @return bool
	 */
	public static function ensure_logs_directory() {
		return self::ensure_guarded_directory( self::logs_directory() );
	}

	/**
	 * Create the private config directory and deny HTTP access to it.
	 *
	 * @return bool
	 */
	public static function ensure_private_directory() {
		return self::ensure_guarded_directory( self::private_directory() )
			&& self::ensure_guarded_directory( self::backups_directory() );
	}

	/**
	 * Create a cache directory, an index file, and an Apache deny rule.
	 *
	 * @param string $dir Directory.
	 * @return bool
	 */
	private static function ensure_guarded_directory( $dir ) {
		$upload     = wp_upload_dir();
		$is_allowed = self::path_is_inside( $dir, self::cache_root() ) || self::path_is_inside( $dir, $upload['basedir'] );

		if ( ! wp_mkdir_p( $dir ) || ! $is_allowed ) {
			return false;
		}

		$index = $dir . '/index.php';
		if ( ! is_file( $index ) ) {
			file_put_contents( $index, "<?php\nhttp_response_code( 403 );\nexit;\n" );
		}

		$htaccess = $dir . '/.htaccess';
		if ( ! is_file( $htaccess ) ) {
			$rules  = "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n";
			$rules .= "<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n";
			file_put_contents( $htaccess, $rules );
		}

		$web_config = $dir . '/web.config';
		if ( ! is_file( $web_config ) ) {
			$xml  = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
			$xml .= "<configuration>\n\t<system.webServer>\n\t\t<authorization>\n\t\t\t<deny users=\"*\" />\n\t\t</authorization>\n\t</system.webServer>\n</configuration>\n";
			file_put_contents( $web_config, $xml );
		}

		return true;
	}

	/**
	 * Delete a directory only when it is inside the allowed root.
	 *
	 * @param string $directory Directory to remove.
	 * @param string $allowed_root Highest directory that may be removed.
	 * @return bool
	 */
	public static function delete_tree( $directory, $allowed_root ) {
		if ( ! file_exists( $directory ) ) {
			return true;
		}

		if ( ! self::path_is_inside( $directory, $allowed_root ) ) {
			return false;
		}

		return self::delete_existing_tree( $directory, $allowed_root );
	}

	/**
	 * Remove files that have already passed the root check.
	 *
	 * @param string $directory Existing directory.
	 * @param string $allowed_root Allowed root.
	 * @return bool
	 */
	private static function delete_existing_tree( $directory, $allowed_root ) {
		$items = scandir( $directory );

		if ( ! is_array( $items ) ) {
			return false;
		}

		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}

			$path = $directory . DIRECTORY_SEPARATOR . $item;

			if ( is_link( $path ) ) {
				if ( ! wp_delete_file( $path ) ) {
					return false;
				}
				continue;
			}

			if ( is_dir( $path ) ) {
				if ( ! self::path_is_inside( $path, $allowed_root ) || ! self::delete_existing_tree( $path, $allowed_root ) ) {
					return false;
				}
				continue;
			}

			if ( ! self::path_is_inside( $path, $allowed_root ) || ! wp_delete_file( $path ) ) {
				return false;
			}
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Empty cache directory removal.
		return rmdir( $directory );
	}
}
