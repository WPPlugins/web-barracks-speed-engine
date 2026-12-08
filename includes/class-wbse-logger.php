<?php
/**
 * Debug log that redacts secrets.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine;

defined( 'ABSPATH' ) || exit;

/**
 * Writes optional diagnostic lines under wp-content/cache/wbse/logs.
 */
class Logger {

	/**
	 * Maximum size of the active log before it is rotated.
	 */
	const MAX_BYTES = 1048576;

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * @param Settings $settings Settings service.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Write an informational line when debug logging is enabled.
	 *
	 * @param string $message Log message.
	 * @return bool
	 */
	public function info( $message ) {
		return $this->write( 'INFO', $message );
	}

	/**
	 * Write a warning when debug logging is enabled.
	 *
	 * @param string $message Log message.
	 * @return bool
	 */
	public function warning( $message ) {
		return $this->write( 'WARNING', $message );
	}

	/**
	 * Write an error when debug logging is enabled.
	 *
	 * @param string $message Log message.
	 * @return bool
	 */
	public function error( $message ) {
		return $this->write( 'ERROR', $message );
	}

	/**
	 * Remove credential-like fragments from a log line.
	 *
	 * @param string $message Raw message.
	 * @return string
	 */
	public static function redact( $message ) {
		$message = str_replace( array( "\r", "\n" ), ' ', (string) $message );
		$message = preg_replace( '/Bearer\s+[A-Za-z0-9\-\._~\+\/]+=*/i', 'Bearer [redacted]', $message );
		$message = preg_replace(
			'/((?:api[_-]?key|access[_-]?token|token|secret|password|authorization|cookie)\s*[=:]\s*)([^\s,;]+)/i',
			'$1[redacted]',
			(string) $message
		);

		if ( strlen( (string) $message ) > 2000 ) {
			$message = substr( (string) $message, 0, 2000 );
		}

		return (string) $message;
	}

	/**
	 * Append one line when logging is enabled.
	 *
	 * @param string $level Log level.
	 * @param string $message Log message.
	 * @return bool
	 */
	private function write( $level, $message ) {
		if ( ! $this->settings->get( 'debug_logging' ) ) {
			return false;
		}

		if ( ! Paths::ensure_logs_directory() ) {
			return false;
		}

		$file   = Paths::log_file();
		$upload = wp_upload_dir();

		if ( ! Paths::path_is_inside( dirname( $file ), $upload['basedir'] ) ) {
			return false;
		}

		if ( is_file( $file ) && filesize( $file ) > self::MAX_BYTES ) {
			$rotated = str_replace( '.log', '-rotated.log', $file );
			if ( is_file( $rotated ) ) {
				wp_delete_file( $rotated );
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Rotate log file.
			rename( $file, $rotated );
		}

		$line = sprintf(
			"[%s] %s %s\n",
			gmdate( 'Y-m-d H:i:s' ),
			preg_replace( '/[^A-Z]/', '', (string) $level ),
			self::redact( $message )
		);

		$result = file_put_contents( $file, $line, FILE_APPEND | LOCK_EX );

		if ( false === $result ) {
			return false;
		}

		if ( is_file( $file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Restrict log file permissions.
			chmod( $file, 0644 );
		}

		return true;
	}
}
