<?php
/**
 * Optional CSS minify and combine.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Optimization;

defined( 'ABSPATH' ) || exit;

/**
 * Rewrites same-site stylesheets when those options are on.
 */
class CssOptimizer {

	/**
	 * Remove comments and extra CSS whitespace.
	 *
	 * @param string $css Stylesheet.
	 * @return string
	 */
	public static function minify_contents( $css ) {
		if ( ! is_string( $css ) ) {
			return '';
		}

		$original = $css;
		$css      = preg_replace( '!/\*.*?\*/!s', '', $css );
		$css      = preg_replace( '/\s+/', ' ', (string) $css );
		$css      = preg_replace( '/\s*([{}:;,])\s*/', '$1', (string) $css );
		$css      = str_replace( ';}', '}', (string) $css );

		$result = trim( (string) $css );

		return (string) apply_filters( 'wbse_css_minification_result', $result, $original );
	}

	/**
	 * Minify or combine eligible local stylesheets.
	 *
	 * @param string               $html Document.
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $context Site paths.
	 * @return string
	 */
	public static function process( $html, array $settings, array $context ) {
		$minify   = ! empty( $settings['css_minify'] );
		$combine  = ! empty( $settings['css_combine'] );
		$critical = ! empty( $settings['critical_css'] );

		$minify  = (bool) apply_filters( 'wbse_css_minification_enabled', $minify );
		$combine = (bool) apply_filters( 'wbse_css_combine_enabled', $combine );

		if ( ( ! $minify && ! $combine && ! $critical ) || ! is_string( $html ) ) {
			return (string) $html;
		}

		if ( $critical ) {
			$html = self::make_css_async( $html, $settings );
		}

		if ( ! preg_match_all( '#<link\b[^>]*>#i', $html, $matches, PREG_OFFSET_CAPTURE ) ) {
			return $html;
		}

		$current      = array();
		$replacements = array();
		$flush        = static function () use ( &$current, &$replacements, $minify, $combine, $context ) {
			if ( ! $current ) {
				return;
			}

			if ( count( $current ) >= 2 && $combine ) {
				$bodies = array();
				$ready  = true;

				foreach ( $current as $item ) {
					$css = file_get_contents( $item['source']['path'] );

					if ( ! is_string( $css ) ) {
						$ready = false;
						break;
					}

					if ( $minify && empty( $item['source']['minified'] ) ) {
						$css = self::minify_contents( $css );
					}

					$bodies[] = $css;
				}

				$url = $ready ? AssetFiles::store( implode( "\n", $bodies ), 'css', $context, 'combine' ) : '';

				if ( '' !== $url ) {
					$first                         = $current[0];
					$replacements[ $first['offset'] ] = array(
						strlen( $first['tag'] ),
						AssetFiles::replace_url( $first['tag'], 'href', $url ),
					);

					for ( $index = 1, $count = count( $current ); $index < $count; $index++ ) {
						$replacements[ $current[ $index ]['offset'] ] = array( strlen( $current[ $index ]['tag'] ), '' );
					}

					$current = array();
					return;
				}
			}

			if ( $minify ) {
				foreach ( $current as $item ) {
					if ( ! empty( $item['source']['minified'] ) ) {
						continue;
					}

					$css = file_get_contents( $item['source']['path'] );

					if ( ! is_string( $css ) ) {
						continue;
					}

					$url = AssetFiles::store( self::minify_contents( $css ), 'css', $context, (string) $item['source']['query'] );

					if ( '' === $url ) {
						continue;
					}

					$replacements[ $item['offset'] ] = array(
						strlen( $item['tag'] ),
						AssetFiles::replace_url( $item['tag'], 'href', $url ),
					);
				}
			}

			$current = array();
		};

		$excluded_css = (array) apply_filters( 'wbse_css_excluded_files', Settings::lines( $settings['exclude_css'] ?? '' ) );

		foreach ( $matches[0] as $match ) {
			$tag    = $match[0];
			$offset = (int) $match[1];
			$rel    = strtolower( AssetFiles::attribute( $tag, 'rel' ) );
			$href   = AssetFiles::attribute( $tag, 'href' );
			$media  = strtolower( AssetFiles::attribute( $tag, 'media' ) );
			$usable = false !== strpos( $rel, 'stylesheet' ) && '' !== $href && ( '' === $media || 'all' === $media || 'screen' === $media );

			$is_excluded = AssetFiles::excluded( $href, implode( "\n", $excluded_css ) );
			$is_excluded = (bool) apply_filters( 'wbse_css_is_file_excluded', $is_excluded, $href, $tag );

			if ( ! $usable || $is_excluded ) {
				$flush();
				continue;
			}

			$source = AssetFiles::local_source( $href, $context, 'css' );

			if ( null === $source ) {
				$flush();
				continue;
			}

			$current[] = array(
				'tag'    => $tag,
				'offset' => $offset,
				'source' => $source,
			);
		}

		$flush();

		krsort( $replacements );

		foreach ( $replacements as $offset => $change ) {
			$html = substr( $html, 0, (int) $offset ) . $change[1] . substr( $html, (int) $offset + (int) $change[0] );
		}

		return $html;
	}

	/**
	 * Convert stylesheets into asynchronous preloaded resources with fallback.
	 *
	 * @param string               $html Document.
	 * @param array<string, mixed> $settings Settings.
	 * @return string
	 */
	public static function make_css_async( $html, array $settings ) {
		$exclude = $settings['exclude_css'] ?? '';

		$critical_css = apply_filters( 'wbse_critical_css', (string) ( $settings['critical_css_code'] ?? '' ) );
		if ( '' !== trim( $critical_css ) && false !== stripos( $html, '</head>' ) ) {
			$style_tag = '<style id="wbse-critical-css">' . $critical_css . '</style>';
			$html      = str_ireplace( '</head>', $style_tag . '</head>', $html );
		}

		return (string) preg_replace_callback(
			'#<link\b([^>]*\brel=["\']stylesheet["\'][^>]*)>#i',
			static function ( $matches ) use ( $exclude ) {
				$tag  = $matches[0];
				$href = AssetFiles::attribute( $tag, 'href' );

				if ( '' === $href || AssetFiles::excluded( $href, $exclude ) ) {
					return $tag;
				}

				if ( false !== stripos( $tag, 'media="print"' ) || false !== stripos( $tag, 'onload=' ) ) {
					return $tag;
				}

				$safe_href = esc_url( $href );
				$async_tag = '<link rel="preload" href="' . $safe_href . '" as="style" onload="this.onload=null;this.rel=\'stylesheet\'"><noscript>' . $tag . '</noscript>';

				return (string) apply_filters( 'wbse_css_async_tag', $async_tag, $tag, $href );
			},
			$html
		);
	}
}
