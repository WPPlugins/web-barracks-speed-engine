<?php
/**
 * Local stylesheet and script copies.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Optimization;

use function WebBarracks\SpeedEngine\Cache\wbse_cache_normalize_path;
use WebBarracks\SpeedEngine\Paths;
use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

require_once dirname( __DIR__ ) . '/Cache/wbse-cache-runtime.php';

/**
 * Resolves same-site assets and writes hashed copies.
 */
class AssetFiles {

	/**
	 * Read one HTML attribute.
	 *
	 * @param string $tag Full tag.
	 * @param string $name Attribute name.
	 * @return string
	 */
	public static function attribute( $tag, $name ) {
		$pattern = '/\s' . preg_quote( $name, '/' ) . '\s*=\s*(["\'])(.*?)\1/i';

		if ( preg_match( $pattern, $tag, $matches ) ) {
			return html_entity_decode( $matches[2], ENT_QUOTES );
		}

		$bare = '/\s' . preg_quote( $name, '/' ) . '\s*=\s*([^\s"\'=<>`]+)/i';

		if ( preg_match( $bare, $tag, $matches ) ) {
			return html_entity_decode( $matches[1], ENT_QUOTES );
		}

		return '';
	}

	/**
	 * Whether a URL matches an exclusion fragment.
	 *
	 * @param string $url Asset URL.
	 * @param mixed  $list Textarea or list.
	 * @return bool
	 */
	public static function excluded( $url, $list ) {
		foreach ( Settings::lines( $list ) as $needle ) {
			if ( strlen( $needle ) >= 2 && false !== stripos( (string) $url, $needle ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Map a same-site asset URL to a readable file.
	 *
	 * @param string               $url Asset URL.
	 * @param array<string, mixed> $context Paths for this site.
	 * @param string               $extension css or js.
	 * @return array{path: string, query: string, minified: bool}|null
	 */
	public static function local_source( $url, array $context, $extension ) {
		if ( empty( $context['home'] ) || empty( $context['abspath'] ) || empty( $context['content_dir'] ) ) {
			return null;
		}

		$url = trim( html_entity_decode( (string) $url, ENT_QUOTES ) );

		if ( '' === $url || 0 === stripos( $url, 'data:' ) ) {
			return null;
		}

		if ( 0 === strpos( $url, '//' ) ) {
			$scheme = wp_parse_url( (string) $context['home'], PHP_URL_SCHEME );
			$url    = ( is_string( $scheme ) && '' !== $scheme ? $scheme : 'http' ) . ':' . $url;
		}

		$parts = wp_parse_url( $url );

		if ( ! is_array( $parts ) ) {
			return null;
		}

		if ( ! empty( $parts['host'] ) ) {
			$home_host = strtolower( (string) wp_parse_url( (string) $context['home'], PHP_URL_HOST ) );

			if ( '' === $home_host || strtolower( (string) $parts['host'] ) !== $home_host ) {
				return null;
			}
		}

		$path = wbse_cache_normalize_path( (string) ( $parts['path'] ?? '' ) );

		if ( '' === $path || '/' === $path ) {
			return null;
		}

		if ( strtolower( (string) pathinfo( $path, PATHINFO_EXTENSION ) ) !== $extension ) {
			return null;
		}

		$home_path = wp_parse_url( (string) $context['home'], PHP_URL_PATH );
		$home_path = rtrim( wbse_cache_normalize_path( is_string( $home_path ) ? $home_path : '/' ), '/' );

		if ( '/' === $home_path ) {
			$home_path = '';
		}

		if ( '' !== $home_path && 0 !== strpos( $path, $home_path . '/' ) ) {
			return null;
		}

		$relative = '' !== $home_path ? substr( $path, strlen( $home_path ) ) : $path;

		if ( '' === $relative || '/' !== $relative[0] ) {
			return null;
		}

		// Map URL to corresponding WordPress directory path instead of assuming ABSPATH.
		$candidate = null;
		$clean_url = (string) ( $parts['scheme'] ?? 'http' ) . '://' . (string) ( $parts['host'] ?? '' ) . $path;

		if ( ! empty( $context['content_url'] ) && 0 === strpos( $clean_url, (string) $context['content_url'] ) ) {
			$rel       = substr( $clean_url, strlen( (string) $context['content_url'] ) );
			$candidate = rtrim( (string) $context['content_dir'], '/\\' ) . str_replace( '/', DIRECTORY_SEPARATOR, $rel );
		} elseif ( ! empty( $context['upload_url'] ) && 0 === strpos( $clean_url, (string) $context['upload_url'] ) ) {
			$rel       = substr( $clean_url, strlen( (string) $context['upload_url'] ) );
			$candidate = rtrim( (string) $context['upload_dir'], '/\\' ) . str_replace( '/', DIRECTORY_SEPARATOR, $rel );
		} elseif ( ! empty( $context['includes_url'] ) && 0 === strpos( $clean_url, (string) $context['includes_url'] ) ) {
			$rel       = substr( $clean_url, strlen( (string) $context['includes_url'] ) );
			$candidate = rtrim( (string) $context['includes_dir'], '/\\' ) . str_replace( '/', DIRECTORY_SEPARATOR, $rel );
		} else {
			$candidate = rtrim( (string) $context['abspath'], '/\\' ) . str_replace( '/', DIRECTORY_SEPARATOR, $relative );
		}
		$real      = realpath( $candidate );

		if ( false === $real || ! is_file( $real ) ) {
			return null;
		}

		$real_norm = Paths::normalize( $real );
		$inside    = false;

		foreach ( array( $context['abspath'], $context['content_dir'] ) as $root ) {
			$resolved = realpath( (string) $root );

			if ( false === $resolved ) {
				continue;
			}

			$resolved = Paths::normalize( $resolved );

			if ( $real_norm === $resolved || 0 === strpos( $real_norm, $resolved . '/' ) ) {
				$inside = true;
			}
		}

		if ( ! $inside ) {
			return null;
		}

		if ( ! empty( $context['cache_root'] ) ) {
			$cache_root = realpath( (string) $context['cache_root'] );

			if ( false !== $cache_root && 0 === strpos( $real_norm, Paths::normalize( $cache_root ) . '/' ) ) {
				return null;
			}
		}

		$size = filesize( $real );

		if ( false === $size || $size > 1048576 ) {
			return null;
		}

		return array(
			'path'     => $real,
			'query'    => isset( $parts['query'] ) ? (string) $parts['query'] : '',
			'minified' => false !== stripos( basename( $real ), '.min.' ),
		);
	}

	/**
	 * Write a hashed asset and return its public URL.
	 *
	 * @param string               $body File contents.
	 * @param string               $extension css or js.
	 * @param array<string, mixed> $context Paths for this site.
	 * @param string               $token Extra cache identity.
	 * @return string
	 */
	public static function store( $body, $extension, array $context, $token ) {
		if ( 'css' !== $extension ) {
			return '';
		}

		if ( empty( $context['assets_dir'] ) || empty( $context['assets_url'] ) || empty( $context['cache_root'] ) ) {
			return '';
		}

		$dir = (string) $context['assets_dir'];

		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) && ! is_dir( $dir ) ) {
			return '';
		}

		if ( ! Paths::path_is_inside( $dir, (string) $context['cache_root'] ) ) {
			return '';
		}

		$name   = substr( hash( 'sha256', (string) $token . '|' . (string) $body ), 0, 20 ) . '.' . $extension;
		$target = rtrim( $dir, '/\\' ) . '/' . $name;

		if ( ! is_file( $target ) ) {
			$temporary = $target . '.' . bin2hex( random_bytes( 3 ) ) . '.tmp';

			if ( false === file_put_contents( $temporary, (string) $body, LOCK_EX ) ) {
				return '';
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Atomic asset file write.
			if ( ! rename( $temporary, $target ) ) {
				wp_delete_file( $temporary );
				return '';
			}
		}

		$index = rtrim( $dir, '/\\' ) . '/index.php';

		if ( ! is_file( $index ) ) {
			file_put_contents( $index, "<?php\n// Silence is golden.\n" );
		}

		return rtrim( (string) $context['assets_url'], '/' ) . '/' . $name;
	}

	/**
	 * Replace an href or src value.
	 *
	 * @param string $tag Full tag.
	 * @param string $attribute href or src.
	 * @param string $url New URL.
	 * @return string
	 */
	public static function replace_url( $tag, $attribute, $url ) {
		$safe    = htmlspecialchars( $url, ENT_QUOTES, 'UTF-8' );
		$pattern = '/\s' . preg_quote( $attribute, '/' ) . '\s*=\s*(["\']).*?\1/i';

		if ( ! preg_match( $pattern, $tag ) ) {
			return $tag;
		}

		return (string) preg_replace( $pattern, ' ' . $attribute . '="' . $safe . '"', $tag, 1 );
	}
}
