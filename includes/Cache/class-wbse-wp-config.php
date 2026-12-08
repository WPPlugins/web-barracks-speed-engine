<?php
/**
 * Optional WP_CACHE edit with a backup.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Cache;

defined( 'ABSPATH' ) || exit;

/**
 * Inserts or removes only the marked WP_CACHE block.
 */
class WpConfig {

	/**
	 * Opening marker.
	 */
	const MARKER_START = '/* WBSE_WP_CACHE */';

	/**
	 * Closing marker.
	 */
	const MARKER_END = '/* /WBSE_WP_CACHE */';

	/**
	 * PHP inserted above the rest of wp-config.php.
	 *
	 * @return string
	 */
	public static function block() {
		return self::MARKER_START . "\nif ( ! defined( 'WP_CACHE' ) ) {\n\tdefine( 'WP_CACHE', true );\n}\n" . self::MARKER_END;
	}

	/**
	 * Add the marked constant when wp-config does not already define it.
	 *
	 * @param string $file Config file.
	 * @param string $backup_dir Directory for the text backup.
	 * @return array{ok: bool, code: string}
	 */
	public static function insert( $file, $backup_dir ) {
		$original = self::read( $file );

		if ( null === $original ) {
			return self::result( false, 'wp_cache_failed' );
		}

		if ( false !== strpos( $original, self::MARKER_START ) ) {
			return self::result( true, 'wp_cache_present' );
		}

		if ( preg_match( '/define\s*\(\s*[\'"]WP_CACHE[\'"]\s*,\s*(true|false)/i', $original, $matches ) ) {
			$code = 'true' === strtolower( $matches[1] ) ? 'wp_cache_present' : 'wp_cache_defined_false';
			return self::result( 'wp_cache_present' === $code, $code );
		}

		if ( 0 !== strpos( $original, '<?php' ) ) {
			return self::result( false, 'wp_cache_failed' );
		}

		$updated = "<?php\n" . self::block() . "\n" . substr( $original, 5 );

		return self::commit( $file, $backup_dir, $original, $updated, 'wp_cache_written' );
	}

	/**
	 * Remove the marked block and leave every other line in place.
	 *
	 * @param string $file Config file.
	 * @param string $backup_dir Directory for the text backup.
	 * @return array{ok: bool, code: string}
	 */
	public static function remove( $file, $backup_dir ) {
		$original = self::read( $file );

		if ( null === $original ) {
			return self::result( false, 'wp_cache_failed' );
		}

		if ( false === strpos( $original, self::MARKER_START ) ) {
			return self::result( true, 'wp_cache_absent' );
		}

		$pattern = '/\r?\n?' . preg_quote( self::MARKER_START, '/' ) . '.*?' . preg_quote( self::MARKER_END, '/' ) . '\r?\n?/s';
		$updated = preg_replace( $pattern, "\n", $original, 1, $count );

		if ( ! is_string( $updated ) || 1 !== (int) $count ) {
			return self::result( false, 'wp_cache_failed' );
		}

		return self::commit( $file, $backup_dir, $original, $updated, 'wp_cache_removed' );
	}

	/**
	 * Read a config file that is small enough to rewrite safely.
	 *
	 * @param string $file Config file.
	 * @return string|null
	 */
	private static function read( $file ) {
		if ( ! is_string( $file ) || ! is_file( $file ) || ! is_readable( $file ) || ! wp_is_writable( $file ) ) {
			return null;
		}

		$size = filesize( $file );

		if ( false === $size || $size < 5 || $size > 1048576 ) {
			return null;
		}

		$original = file_get_contents( $file );

		if ( ! is_string( $original ) || 0 !== strpos( $original, '<?php' ) ) {
			return null;
		}

		return $original;
	}

	/**
	 * Back up, write, and restore the previous file if the result is not intact.
	 *
	 * @param string $file Config file.
	 * @param string $backup_dir Backup directory.
	 * @param string $original Original contents.
	 * @param string $updated New contents.
	 * @param string $success_code Code to return on success.
	 * @return array{ok: bool, code: string}
	 */
	private static function commit( $file, $backup_dir, $original, $updated, $success_code ) {
		if ( ! self::valid( $original, $updated ) ) {
			return self::result( false, 'wp_cache_failed' );
		}

		if ( ! is_dir( $backup_dir ) && ! wp_mkdir_p( $backup_dir ) && ! is_dir( $backup_dir ) ) {
			return self::result( false, 'wp_cache_failed' );
		}

		// Store secure database backup.
		update_option( 'wbse_wp_config_backup', $original, false );

		$backup_token = bin2hex( random_bytes( 8 ) );
		$backup       = rtrim( (string) $backup_dir, '/\\' ) . '/wp-config-' . gmdate( 'Ymd-His' ) . '-' . $backup_token . '.php';
		$protected    = "<?php\n// Security guard: direct execution denied.\nif ( ! defined( 'ABSPATH' ) ) { exit; }\n?>\n" . $original;

		if ( false === file_put_contents( $backup, $protected, LOCK_EX ) ) {
			return self::result( false, 'wp_cache_failed' );
		}

		// Perform atomic update via verified temporary file to avoid truncation or race conditions.
		$temp_file = $file . '.' . bin2hex( random_bytes( 4 ) ) . '.tmp';

		if ( false === file_put_contents( $temp_file, $updated, LOCK_EX ) ) {
			return self::result( false, 'wp_cache_failed' );
		}

		$check_temp = file_get_contents( $temp_file );
		if ( ! is_string( $check_temp ) || ! self::valid( $original, $check_temp ) ) {
			wp_delete_file( $temp_file );
			return self::result( false, 'wp_cache_failed' );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Atomic wp-config write.
		$replaced = rename( $temp_file, $file );
		if ( ! $replaced ) {
			// Fallback copy if rename across filesystem fails.
			$replaced = copy( $temp_file, $file );
			wp_delete_file( $temp_file );
		}

		// Verify the live file on disk after atomic replacement.
		$check = file_get_contents( $file );

		if ( ! $replaced || ! is_string( $check ) || ! self::valid( $original, $check ) ) {
			// Verified atomic recovery of original file.
			$restore_temp = $file . '.restore.' . bin2hex( random_bytes( 4 ) ) . '.tmp';
			if ( false !== file_put_contents( $restore_temp, $original, LOCK_EX ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Atomic wp-config recovery.
				rename( $restore_temp, $file );
				wp_delete_file( $restore_temp );
			}
			$recovered = file_get_contents( $file );
			if ( ! is_string( $recovered ) || $recovered !== $original ) {
				file_put_contents( $file, $original, LOCK_EX );
			}
			return self::result( false, 'wp_cache_failed' );
		}

		return self::result( true, $success_code );
	}

	/**
	 * Confirm the rewrite kept the original program and the opening tag.
	 *
	 * @param string $original Original contents.
	 * @param string $updated Updated contents.
	 * @return bool
	 */
	private static function valid( $original, $updated ) {
		if ( 0 !== strpos( $updated, '<?php' ) ) {
			return false;
		}

		if ( false !== strpos( $original, 'DB_NAME' ) && false === strpos( $updated, 'DB_NAME' ) ) {
			return false;
		}

		return self::without_block( $original ) === self::without_block( $updated );
	}

	/**
	 * Config text with this plugin's block removed.
	 *
	 * @param string $source PHP source.
	 * @return string
	 */
	private static function without_block( $source ) {
		$pattern = '/' . preg_quote( self::MARKER_START, '/' ) . '.*?' . preg_quote( self::MARKER_END, '/' ) . '/s';
		$source  = preg_replace( $pattern, '', (string) $source );
		$source  = preg_replace( '/^<\?php/', '', (string) $source, 1 );

		return trim( (string) $source );
	}

	/**
	 * Shape a result row.
	 *
	 * @param bool   $ok Whether the caller can continue.
	 * @param string $code Stable notice code.
	 * @return array{ok: bool, code: string}
	 */
	private static function result( $ok, $code ) {
		return array(
			'ok'   => (bool) $ok,
			'code' => $code,
		);
	}
}
