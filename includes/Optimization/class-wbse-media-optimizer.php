<?php
/**
 * Media optimization: Lazy loading, missing dimensions, and WebP delivery.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Optimization;

use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Optimizes images and media embeds in HTML output.
 */
class MediaOptimizer {

	/**
	 * Process HTML document for media optimizations.
	 *
	 * @param string               $html HTML content.
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $context Pipeline context.
	 * @return string
	 */
	public static function process( $html, array $settings, array $context ) {
		if ( ! is_string( $html ) || '' === $html ) {
			return $html;
		}

		if ( ! empty( $settings['lazyload_iframes'] ) ) {
			$html = self::lazyload_iframes( $html );
		}

		if ( ! empty( $settings['image_dimensions'] ) ) {
			$html = self::add_missing_dimensions( $html, $context );
		}

		if ( ! empty( $settings['lazyload_images'] ) ) {
			$html = self::lazyload_images( $html, $settings );
		}

		if ( ! empty( $settings['webp_replacement'] ) ) {
			$html = self::replace_webp_images( $html, $context );
		}

		return $html;
	}

	/**
	 * Add loading="lazy" to iframes.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function lazyload_iframes( $html ) {
		return preg_replace_callback(
			'/<iframe\b(?![^>]*\bloading=)([^>]*)>/i',
			static function ( $matches ) {
				$attrs = $matches[1];
				$exclusions = (array) apply_filters( 'wbse_lazyload_iframe_exclusions', array() );

				foreach ( $exclusions as $exclude ) {
					if ( '' !== $exclude && false !== stripos( $attrs, $exclude ) ) {
						return $matches[0];
					}
				}

				return '<iframe loading="lazy"' . $attrs . '>';
			},
			$html
		);
	}

	/**
	 * Add loading="lazy" and decoding="async" to images.
	 *
	 * @param string               $html HTML.
	 * @param array<string, mixed> $settings Settings.
	 * @return string
	 */
	public static function lazyload_images( $html, array $settings ) {
		$excludes = Settings::lines( $settings['exclude_lazyload'] ?? '' );
		$excludes[] = 'skip-lazy';
		$excludes[] = 'no-lazy';
		$excludes = (array) apply_filters( 'wbse_lazy_load_exclusions', $excludes );

		return preg_replace_callback(
			'/<img\b([^>]*)>/i',
			static function ( $matches ) use ( $excludes ) {
				$attrs = $matches[1];

				// Skip if loading attribute is already present.
				if ( preg_match( '/\bloading\s*=/i', $attrs ) ) {
					return $matches[0];
				}

				// Check exclusions against classes or src.
				foreach ( $excludes as $exclude ) {
					if ( '' !== $exclude && false !== stripos( $attrs, $exclude ) ) {
						return $matches[0];
					}
				}

				// Allow custom exclusion filter per tag
				if ( apply_filters( 'wbse_lazy_load_is_image_excluded', false, $attrs ) ) {
					return $matches[0];
				}

				// Add decoding="async" if not present.
				$decoding = preg_match( '/\bdecoding\s*=/i', $attrs ) ? '' : ' decoding="async"';

				return '<img loading="lazy"' . $decoding . $attrs . '>';
			},
			$html
		);
	}

	/**
	 * Inject missing width and height attributes on local images.
	 *
	 * @param string               $html HTML.
	 * @param array<string, mixed> $context Context.
	 * @return string
	 */
	public static function add_missing_dimensions( $html, array $context ) {
		$site_url = home_url();

		return preg_replace_callback(
			'/<img\b(?![^>]*\b(?:width|height)\s*=)([^>]*?)src=["\']([^"\']+)["\']([^>]*)>/i',
			static function ( $matches ) use ( $site_url ) {
				$before = $matches[1];
				$src    = $matches[2];
				$after  = $matches[3];

				// Skip data URIs or external images.
				if ( 0 === strpos( $src, 'data:' ) || ( 0 === strpos( $src, 'http' ) && 0 !== strpos( $src, $site_url ) ) ) {
					return $matches[0];
				}

				$width  = 0;
				$height = 0;
				$img_id = 0;

				// Try to extract attachment ID from class="... wp-image-123 ...".
				if ( preg_match( '/\bwp-image-(\d+)\b/', $before . ' ' . $after, $id_match ) ) {
					$img_id = (int) $id_match[1];
					$meta   = wp_get_attachment_metadata( $img_id );
					if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
						$width  = (int) $meta['width'];
						$height = (int) $meta['height'];
					}
				}

				// Fallback: check physical image file dimensions on local disk.
				if ( ! $width || ! $height ) {
					$upload_dir  = wp_upload_dir();
					$content_url = content_url();
					$plugins_url = plugins_url();
					$abs_path    = '';

					if ( ! empty( $upload_dir['baseurl'] ) && false !== strpos( $src, $upload_dir['baseurl'] ) ) {
						$rel_upload = substr( $src, strpos( $src, $upload_dir['baseurl'] ) + strlen( $upload_dir['baseurl'] ) );
						$abs_path   = rtrim( (string) $upload_dir['basedir'], '/\\' ) . '/' . ltrim( $rel_upload, '/\\' );
					} elseif ( ! empty( $content_url ) && 0 === strpos( $src, $content_url ) ) {
						$rel_content = substr( $src, strlen( $content_url ) );
						$abs_path    = rtrim( WP_CONTENT_DIR, '/\\' ) . '/' . ltrim( $rel_content, '/\\' );
					} elseif ( ! empty( $plugins_url ) && 0 === strpos( $src, $plugins_url ) ) {
						$rel_plugin = substr( $src, strlen( $plugins_url ) );
						$abs_path   = rtrim( WP_PLUGIN_DIR, '/\\' ) . '/' . ltrim( $rel_plugin, '/\\' );
					}

					if ( '' !== $abs_path && file_exists( $abs_path ) && is_readable( $abs_path ) ) {
						$size = @getimagesize( $abs_path );
						if ( is_array( $size ) && ! empty( $size[0] ) && ! empty( $size[1] ) ) {
							$width  = (int) $size[0];
							$height = (int) $size[1];
						}
					}
				}

				$dimensions = apply_filters( 'wbse_image_dimension_attributes', array( 'width' => $width, 'height' => $height ), $src, $img_id );
				$width      = (int) ( $dimensions['width'] ?? 0 );
				$height     = (int) ( $dimensions['height'] ?? 0 );

				if ( $width > 0 && $height > 0 ) {
					return '<img' . $before . 'src="' . esc_url( $src ) . '" width="' . $width . '" height="' . $height . '"' . $after . '>';
				}

				return $matches[0];
			},
			$html
		);
	}

	/**
	 * Replace compatible image formats with WebP equivalents if existing on disk.
	 *
	 * @param string               $html HTML.
	 * @param array<string, mixed> $context Context.
	 * @return string
	 */
	public static function replace_webp_images( $html, array $context ) {
		$upload_dir  = wp_get_upload_dir();
		$upload_url  = $upload_dir['baseurl'];
		$upload_path = $upload_dir['basedir'];

		return preg_replace_callback(
			'/src=["\'](' . preg_quote( $upload_url, '/' ) . '[^"\']+\.(jpe?g|png))["\']/i',
			static function ( $matches ) use ( $upload_url, $upload_path ) {
				$img_url  = $matches[1];
				$rel_path = substr( $img_url, strlen( $upload_url ) );
				$disk_img = $upload_path . $rel_path;
				$webp_img = preg_replace( '/\.(jpe?g|png)$/i', '.webp', $disk_img );

				if ( file_exists( $webp_img ) && is_readable( $webp_img ) ) {
					$webp_url = preg_replace( '/\.(jpe?g|png)$/i', '.webp', $img_url );
					$webp_url = apply_filters( 'wbse_webp_image_url', $webp_url, $img_url );

					return 'src="' . esc_url( $webp_url ) . '"';
				}

				return $matches[0];
			},
			$html
		);
	}
}
