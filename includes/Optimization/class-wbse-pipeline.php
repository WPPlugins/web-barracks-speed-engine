<?php
/**
 * Runs the enabled optimizers in a fixed order.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Optimization;

use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Returns the original document when every buffer optimizer is off.
 */
class Pipeline {

	/**
	 * Optimizer flags that rewrite the HTML buffer.
	 *
	 * @return string[]
	 */
	public static function buffer_keys() {
		$keys = array(
			'html_minify',
			'css_minify',
			'css_combine',
			'critical_css',
			'font_swap',
			'js_minify',
			'js_combine',
			'js_defer',
			'js_delay',
			'remove_query_strings',
			'lazyload_images',
			'lazyload_iframes',
			'image_dimensions',
			'webp_replacement',
			'instant_page',
			'cdn_enabled',
		);

		return (array) apply_filters( 'wbse_pipeline_buffer_keys', $keys );
	}

	/**
	 * Whether any buffer optimizer is enabled.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return bool
	 */
	public static function active( array $settings ) {
		if ( ! empty( $settings['safe_mode'] ) ) {
			return false;
		}

		foreach ( self::buffer_keys() as $key ) {
			if ( ! empty( $settings[ $key ] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Apply the enabled optimizers.
	 *
	 * @param string               $html Document.
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $context Site paths and the request path.
	 * @return string
	 */
	public static function process( $html, array $settings, array $context ) {
		if ( ! is_string( $html ) || ! self::active( $settings ) ) {
			return (string) $html;
		}

		$enabled = (bool) apply_filters( 'wbse_enable_optimization', true, $context, $settings );
		if ( ! $enabled ) {
			return (string) $html;
		}

		$settings = (array) apply_filters( 'wbse_pipeline_settings', $settings, $context );

		if ( self::url_excluded( (string) ( $context['path'] ?? '' ), $settings ) ) {
			return $html;
		}

		$original = $html;

		do_action( 'wbse_before_optimization', $html, $context );

		try {
			// 1. Media & Image optimizations.
			$media_enabled = ! empty( $settings['lazyload_images'] ) || ! empty( $settings['lazyload_iframes'] ) || ! empty( $settings['image_dimensions'] ) || ! empty( $settings['webp_replacement'] );
			$media_enabled = (bool) apply_filters( 'wbse_enable_media_optimization', $media_enabled, $context );

			if ( $media_enabled ) {
				do_action( 'wbse_before_media_optimization', $html, $context );
				$html = MediaOptimizer::process( $html, $settings, $context );
				do_action( 'wbse_after_media_optimization', $html, $context );
			}

			// 2. CSS optimizations.
			$css_enabled = ! empty( $settings['css_minify'] ) || ! empty( $settings['css_combine'] ) || ! empty( $settings['critical_css'] );
			$css_enabled = (bool) apply_filters( 'wbse_enable_css_optimization', $css_enabled, $context );

			if ( $css_enabled ) {
				do_action( 'wbse_before_css_optimization', $html, $context );
				$html = CssOptimizer::process( $html, $settings, $context );
				do_action( 'wbse_after_css_optimization', $html, $context );
			}

			// 3. JavaScript optimizations.
			$js_enabled = ! empty( $settings['js_minify'] ) || ! empty( $settings['js_combine'] ) || ! empty( $settings['js_defer'] ) || ! empty( $settings['js_delay'] );
			$js_enabled = (bool) apply_filters( 'wbse_enable_js_optimization', $js_enabled, $context );

			if ( $js_enabled ) {
				do_action( 'wbse_before_js_optimization', $html, $context );
				$html = JavaScriptOptimizer::process( $html, $settings, $context );
				do_action( 'wbse_after_js_optimization', $html, $context );
			}

			// 3.5 Remove Query Strings from static assets.
			if ( ! empty( $settings['remove_query_strings'] ) && apply_filters( 'wbse_enable_remove_query_strings', true, $context ) ) {
				$html = (string) preg_replace( '/(\.(?:css|js))\?[^"\'\s>]+/i', '$1', $html );
			}

			// 4. Instant page hover prefetch and font-display swap.
			$font_enabled = ! empty( $settings['font_swap'] ) || ! empty( $settings['instant_page'] );
			$font_enabled = (bool) apply_filters( 'wbse_enable_font_optimization', $font_enabled, $context );

			if ( $font_enabled ) {
				$html = InstantPage::process( $html, $settings );
			}

			// 5. CDN URL rewriting.
			$cdn_enabled = ! empty( $settings['cdn_enabled'] ) && ! empty( $settings['cdn_url'] );
			$cdn_enabled = (bool) apply_filters( 'wbse_enable_cdn', $cdn_enabled, $context );

			if ( $cdn_enabled ) {
				$html = \WebBarracks\SpeedEngine\CDN\CdnManager::process( $html, $settings, $context );
			}

			// 6. HTML Minification.
			$html_minify_enabled = ! empty( $settings['html_minify'] );
			$html_minify_enabled = (bool) apply_filters( 'wbse_enable_html_optimization', $html_minify_enabled, $context );

			if ( $html_minify_enabled ) {
				$html = HtmlOptimizer::minify( $html );
			}

			do_action( 'wbse_after_optimization', $html, $context );

		} catch ( \Throwable $throwable ) {
			unset( $throwable );
			return $original;
		}

		$final_html = is_string( $html ) ? $html : $original;

		return (string) apply_filters( 'wbse_final_html_output', $final_html, $context );
	}

	/**
	 * Whether this request path is excluded from optimization.
	 *
	 * @param string               $path Request path.
	 * @param array<string, mixed> $settings Settings.
	 * @return bool
	 */
	public static function url_excluded( $path, array $settings ) {
		$path = '/' . trim( str_replace( '\\', '/', $path ), '/' );

		$excluded = false;

		foreach ( Settings::lines( $settings['exclude_urls'] ?? '' ) as $rule ) {
			$rule = '/' . trim( str_replace( '\\', '/', $rule ), '/' );

			if ( '/' === $rule ) {
				continue;
			}

			if ( $path === $rule || 0 === strpos( $path, $rule . '/' ) || false !== strpos( $path, $rule . '/' ) ) {
				$excluded = true;
				break;
			}
		}

		return (bool) apply_filters( 'wbse_is_url_excluded', $excluded, $path, $settings );
	}
}
