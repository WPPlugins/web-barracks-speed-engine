<?php
/**
 * Atomic page-cache files.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Cache;

use WebBarracks\SpeedEngine\Paths;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/wbse-cache-runtime.php';

/**
 * Reads and writes HTML inside an approved cache root.
 */
class Storage {

	/**
	 * Largest page body that will be stored.
	 */
	const MAX_BYTES = 2097152;

	/**
	 * Whether a relative path stays inside pages or assets.
	 *
	 * @param string $relative Relative path.
	 * @return bool
	 */
	public static function relative_is_safe( $relative ) {
		$relative = str_replace( '\\', '/', (string) $relative );

		if ( '' === $relative || '/' === $relative[0] || false !== strpos( $relative, '..' ) || false !== strpos( $relative, "\0" ) ) {
			return false;
		}

		return 1 === preg_match( '#^(pages|assets)/[A-Za-z0-9._/-]+$#', $relative );
	}

	/**
	 * Store HTML and return the relative path on success.
	 *
	 * @param string $root Cache root.
	 * @param string $relative Relative file path.
	 * @param string $html HTML without the cache stamp.
	 * @param int    $generated Unix time.
	 * @return bool
	 */
	public static function write( $root, $relative, $html, $generated ) {
		if ( ! is_string( $html ) || strlen( $html ) < 32 || strlen( $html ) > self::MAX_BYTES ) {
			return false;
		}

		if ( false === stripos( $html, '<html' ) && false === stripos( $html, '<!doctype html' ) ) {
			return false;
		}

		$absolute = self::absolute( $root, $relative );

		if ( '' === $absolute ) {
			return false;
		}

		$parent = dirname( $absolute );

		if ( ! self::ensure_directory( $parent, $root ) ) {
			return false;
		}

		$payload = wbse_cache_stamp( $html, (int) $generated );

		if ( '' === $payload ) {
			return false;
		}

		$temporary = $parent . DIRECTORY_SEPARATOR . '.' . basename( $absolute ) . '.' . bin2hex( random_bytes( 4 ) ) . '.tmp';
		$written   = file_put_contents( $temporary, $payload, LOCK_EX );

		if ( false === $written ) {
			return false;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Atomic cache write.
		if ( ! rename( $temporary, $absolute ) ) {
			wp_delete_file( $temporary );
			return false;
		}

		return true;
	}

	/**
	 * Read a fresh cache file.
	 *
	 * @param string $root Cache root.
	 * @param string $relative Relative file path.
	 * @param int    $lifetime Lifetime in seconds.
	 * @param int    $now Current unix time.
	 * @return string|null
	 */
	public static function read( $root, $relative, $lifetime, $now ) {
		$absolute = self::absolute( $root, $relative );

		if ( '' === $absolute || ! is_file( $absolute ) || ! is_readable( $absolute ) ) {
			return null;
		}

		if ( ! Paths::path_is_inside( $absolute, $root ) ) {
			return null;
		}

		$payload = file_get_contents( $absolute );

		if ( ! is_string( $payload ) ) {
			return null;
		}

		return wbse_cache_open( $payload, $lifetime, $now );
	}

	/**
	 * Delete one cache file when it stays inside the root.
	 *
	 * @param string $root Cache root.
	 * @param string $relative Relative file path.
	 * @return bool
	 */
	public static function delete_file( $root, $relative ) {
		$absolute = self::absolute( $root, $relative );

		if ( '' === $absolute || ! file_exists( $absolute ) ) {
			return true;
		}

		if ( is_link( $absolute ) || ! Paths::path_is_inside( $absolute, $root ) ) {
			return false;
		}

		return wp_delete_file( $absolute );
	}

	/**
	 * Remove every stored page.
	 *
	 * @param string $root Cache root.
	 * @return bool
	 */
	public static function delete_pages( $root ) {
		$pages = rtrim( (string) $root, '/\\' ) . '/pages';

		return Paths::delete_tree( $pages, $root );
	}

	/**
	 * Remove minified copies.
	 *
	 * @param string $root Cache root.
	 * @return bool
	 */
	public static function delete_assets( $root ) {
		$assets = rtrim( (string) $root, '/\\' ) . '/assets';

		return Paths::delete_tree( $assets, $root );
	}

	/**
	 * Purge all pages and minified assets from cache directory.
	 *
	 * @param string $root Cache root.
	 * @return bool
	 */
	public static function clear_directory( $root ) {
		$pages  = self::delete_pages( $root );
		$assets = self::delete_assets( $root );

		return $pages || $assets;
	}

	/**
	 * Count stored pages without walking the whole disk forever.
	 *
	 * @param string $root Cache root.
	 * @param int    $limit Maximum files to count.
	 * @return array{files: int, bytes: int, limited: bool}
	 */
	public static function summarize( $root, $limit = 5000 ) {
		$summary = array(
			'files'   => 0,
			'bytes'   => 0,
			'limited' => false,
		);
		$pages   = rtrim( (string) $root, '/\\' ) . '/pages';

		if ( ! is_dir( $pages ) || ! Paths::path_is_inside( $pages, $root ) ) {
			return $summary;
		}

		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $pages, \FilesystemIterator::SKIP_DOTS )
		);

		foreach ( $iterator as $file ) {
			if ( ! $file->isFile() || 'html' !== strtolower( $file->getExtension() ) ) {
				continue;
			}

			if ( $summary['files'] >= $limit ) {
				$summary['limited'] = true;
				break;
			}

			$summary['files']++;
			$summary['bytes'] += (int) $file->getSize();
		}

		return $summary;
	}

	/**
	 * Resolve a relative cache path.
	 *
	 * @param string $root Cache root.
	 * @param string $relative Relative file path.
	 * @return string Empty when the path is rejected.
	 */
	public static function absolute( $root, $relative ) {
		if ( ! self::relative_is_safe( $relative ) ) {
			return '';
		}

		$root = rtrim( str_replace( '\\', '/', (string) $root ), '/' );

		if ( '' === $root ) {
			return '';
		}

		return $root . '/' . str_replace( '\\', '/', (string) $relative );
	}

	/**
	 * Create a directory that stays inside the cache root.
	 *
	 * @param string $directory Directory to create.
	 * @param string $root Cache root.
	 * @return bool
	 */
	private static function ensure_directory( $directory, $root ) {
		if ( ! is_dir( $root ) && ! wp_mkdir_p( $root ) && ! is_dir( $root ) ) {
			return false;
		}

		if ( ! is_dir( $directory ) && ! wp_mkdir_p( $directory ) && ! is_dir( $directory ) ) {
			return false;
		}

		if ( ! Paths::path_is_inside( $directory, $root ) ) {
			return false;
		}

		$index = rtrim( (string) $directory, '/\\' ) . '/index.php';

		if ( ! is_file( $index ) ) {
			file_put_contents( $index, "<?php\n// Silence is golden.\n" );
		}

		return true;
	}
}
