<?php
/**
 * Optional JavaScript minify, combine, defer, and delay.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Optimization;

use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Changes script tags only for the options that are enabled.
 */
class JavaScriptOptimizer {

	/**
	 * Light minifier that keeps line breaks so line comments stay valid.
	 *
	 * @param string $javascript Script source.
	 * @return string
	 */
	public static function minify_contents( $javascript ) {
		if ( ! is_string( $javascript ) ) {
			return '';
		}

		if ( false !== stripos( $javascript, '</script' ) ) {
			return $javascript;
		}

		$original   = $javascript;
		$javascript = preg_replace( '!/\*.*?\*/!s', '', $javascript );
		$javascript = preg_replace( '/[ \t]+\n/', "\n", (string) $javascript );
		$javascript = preg_replace( "/\n{2,}/", "\n", (string) $javascript );

		$result = trim( (string) $javascript );

		return (string) apply_filters( 'wbse_js_minification_result', $result, $original );
	}

	/**
	 * Apply the enabled script options.
	 *
	 * @param string               $html Document.
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $context Site paths.
	 * @return string
	 */
	public static function process( $html, array $settings, array $context ) {
		if ( ! is_string( $html ) ) {
			return '';
		}

		if ( ! empty( $settings['js_defer'] ) || ! empty( $settings['js_delay'] ) ) {
			$html = self::apply_loading( $html, $settings );
		}

		return $html;
	}

	/**
	 * Add defer, or delay scripts that match the explicit list.
	 *
	 * @param string               $html Document.
	 * @param array<string, mixed> $settings Settings.
	 * @return string
	 */
	public static function apply_loading( $html, array $settings ) {
		$defer      = ! empty( $settings['js_defer'] );
		$delay      = ! empty( $settings['js_delay'] );
		$delay_list = Settings::lines( $settings['delay_js_list'] ?? '' );
		$delay_list = (array) apply_filters( 'wbse_js_delay_scripts', $delay_list );
		$exclude    = Settings::lines( $settings['exclude_js'] ?? '' );
		$exclude    = (array) apply_filters( 'wbse_js_excluded_files', $exclude );
		$delayed    = false;

		if ( ! $defer && ! $delay ) {
			return $html;
		}

		$result = preg_replace_callback(
			'#<script\b([^>]*)>(.*?)</script>#is',
			static function ( $matches ) use ( $defer, $delay, $delay_list, $exclude, &$delayed ) {
				$tag  = $matches[0];
				$src  = AssetFiles::attribute( $tag, 'src' );
				$id   = AssetFiles::attribute( $tag, 'id' );
				$type = strtolower( AssetFiles::attribute( $tag, 'type' ) );

				if ( '' === $src ) {
					return $tag;
				}

				$identity = $src . ' ' . $id;

				if ( self::listed( $identity, $exclude ) || apply_filters( 'wbse_js_is_file_excluded', false, $src, $id ) ) {
					return $tag;
				}

				if ( $delay && $delay_list && self::listed( $identity, $delay_list ) ) {
					$delayed = true;
					$safe    = htmlspecialchars( $src, ENT_QUOTES, 'UTF-8' );
					$tag     = (string) preg_replace( '/\ssrc\s*=\s*(["\']).*?\1/i', '', $tag, 1 );
					$tag     = (string) preg_replace( '/\stype\s*=\s*(["\']).*?\1/i', '', $tag, 1 );

					// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Modifying script tag for deferred execution.
					return (string) preg_replace( '/<script\b/i', '<script type="text/wbse-delayed" data-wbse-src="' . $safe . '"', $tag, 1 );
				}

				$module = 'module' === $type;
				$jquery = self::is_jquery( $src, $id );
				$marked = preg_match( '/\s(?:defer|async)\b/i', $matches[1] );

				$is_defer_excluded = in_array( $id, (array) apply_filters( 'wbse_js_defer_exclusions', array() ), true );

				if ( $defer && ! $module && ! $jquery && ! $marked && ! $is_defer_excluded ) {
					return (string) preg_replace( '/<script\b/i', '<script defer', $tag, 1 );
				}

				return $tag;
			},
			$html
		);

		if ( ! is_string( $result ) ) {
			return $html;
		}

		if ( $delayed ) {
			$loader = self::loader();

			if ( false !== stripos( $result, '</body>' ) ) {
				$replaced = preg_replace( '#</body>#i', $loader . '</body>', $result, 1 );
				return is_string( $replaced ) ? $replaced : $result;
			}

			return $result . $loader;
		}

		return $result;
	}

	/**
	 * Minify or combine consecutive classic local scripts.
	 *
	 * @param string               $html Document.
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $context Site paths.
	 * @return string
	 */
	private static function rewrite_files( $html, array $settings, array $context ) {
		$minify  = ! empty( $settings['js_minify'] );
		$combine = ! empty( $settings['js_combine'] );

		$minify  = (bool) apply_filters( 'wbse_js_minification_enabled', $minify );
		$combine = (bool) apply_filters( 'wbse_js_combine_enabled', $combine );

		if ( ! preg_match_all( '#<script\b[^>]*\ssrc\s*=\s*[^>]*></script>#i', $html, $matches, PREG_OFFSET_CAPTURE ) ) {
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
					$javascript = file_get_contents( $item['source']['path'] );

					if ( ! is_string( $javascript ) ) {
						$ready = false;
						break;
					}

					if ( $minify && empty( $item['source']['minified'] ) ) {
						$javascript = self::minify_contents( $javascript );
					}

					$bodies[] = $javascript;
				}

				$url = $ready ? AssetFiles::store( implode( "\n", $bodies ), 'js', $context, 'combine' ) : '';

				if ( '' !== $url ) {
					$first                            = $current[0];
					$replacements[ $first['offset'] ] = array(
						strlen( $first['tag'] ),
						AssetFiles::replace_url( $first['tag'], 'src', $url ),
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

					$javascript = file_get_contents( $item['source']['path'] );

					if ( ! is_string( $javascript ) ) {
						continue;
					}

					$url = AssetFiles::store( self::minify_contents( $javascript ), 'js', $context, (string) $item['source']['query'] );

					if ( '' === $url ) {
						continue;
					}

					$replacements[ $item['offset'] ] = array(
						strlen( $item['tag'] ),
						AssetFiles::replace_url( $item['tag'], 'src', $url ),
					);
				}
			}

			$current = array();
		};

		$excluded_js = (array) apply_filters( 'wbse_js_excluded_files', Settings::lines( $settings['exclude_js'] ?? '' ) );

		foreach ( $matches[0] as $match ) {
			$tag  = $match[0];
			$src  = AssetFiles::attribute( $tag, 'src' );
			$id   = AssetFiles::attribute( $tag, 'id' );
			$type = strtolower( AssetFiles::attribute( $tag, 'type' ) );

			$is_excluded = AssetFiles::excluded( $src, implode( "\n", $excluded_js ) );
			$is_excluded = (bool) apply_filters( 'wbse_js_is_file_excluded', $is_excluded, $src, $id );

			if ( '' === $src || 'module' === $type || self::is_jquery( $src, $id ) || $is_excluded || preg_match( '/\s(?:defer|async)\b/i', $tag ) ) {
				$flush();
				continue;
			}

			$source = AssetFiles::local_source( $src, $context, 'js' );

			if ( null === $source ) {
				$flush();
				continue;
			}

			$current[] = array(
				'tag'    => $tag,
				'offset' => (int) $match[1],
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
	 * Whether a script is jQuery and should keep its original loading behavior.
	 *
	 * @param string $src Script URL.
	 * @param string $id Script id.
	 * @return bool
	 */
	private static function is_jquery( $src, $id ) {
		return 1 === preg_match( '#(^|/)jquery(-core|-migrate)?(\.min)?\.js(\?|$)#i', $src )
			|| 1 === preg_match( '/\bjquery(-core|-migrate)?\b/i', $id );
	}

	/**
	 * Whether any fragment is present.
	 *
	 * @param string   $haystack URL and id.
	 * @param string[] $needles Fragments.
	 * @return bool
	 */
	private static function listed( $haystack, array $needles ) {
		foreach ( $needles as $needle ) {
			if ( strlen( $needle ) >= 2 && false !== stripos( $haystack, $needle ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Small loader that restores delayed scripts after the first interaction.
	 *
	 * @return string
	 */
	private static function loader() {
		// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Runtime output buffer injection for delayed scripts loader.
		$tag    = 'script';
		$loader = '<' . $tag . ' id="wbse-delay-loader">(function(){var ran=false;var run=function(){if(ran){return;}ran=true;var nodes=document.querySelectorAll(\'script[type="text/wbse-delayed"]\');for(var i=0;i<nodes.length;i++){var old=nodes[i];var created=document.createElement(\'script\');var source=old.getAttribute(\'data-wbse-src\');if(source){created.src=source;}created.async=false;if(old.parentNode){old.parentNode.replaceChild(created,old);}}};var events=[\'pointerdown\',\'keydown\',\'touchstart\'];var once=function(){run();for(var n=0;n<events.length;n++){window.removeEventListener(events[n],once,true);}};for(var e=0;e<events.length;e++){window.addEventListener(events[e],once,true);}})();</' . $tag . '>';

		return (string) apply_filters( 'wbse_js_loader_script', $loader );
	}
}
