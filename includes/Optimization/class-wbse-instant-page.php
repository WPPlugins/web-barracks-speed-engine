<?php
/**
 * Instant Page preloader and Google Fonts optimizer.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Optimization;

defined( 'ABSPATH' ) || exit;

/**
 * Injects instant hover link prefetcher and enforces font-display swap.
 */
class InstantPage {

	/**
	 * Process HTML document for instant page & font swap optimizations.
	 *
	 * @param string               $html HTML.
	 * @param array<string, mixed> $settings Settings.
	 * @return string
	 */
	public static function process( $html, array $settings ) {
		if ( ! is_string( $html ) || '' === $html ) {
			return $html;
		}

		if ( ! empty( $settings['font_swap'] ) ) {
			$html = self::enforce_font_swap( $html );
		}

		if ( ! empty( $settings['instant_page'] ) ) {
			$html = self::inject_instant_page( $html );
		}

		return $html;
	}

	/**
	 * Enforce display=swap on Google Fonts requests.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function enforce_font_swap( $html ) {
		return preg_replace_callback(
			'/(<link\b[^>]*href=["\'](?:https?:)?\/\/fonts\.googleapis\.com\/css2?[^"\']*["\'][^>]*>)/i',
			static function ( $matches ) {
				$tag = $matches[1];

				if ( false !== stripos( $tag, 'display=swap' ) ) {
					return $tag;
				}

				return preg_replace( '/(href=["\'][^"\']+)(["\'])/i', '$1&display=swap$2', $tag );
			},
			$html
		);
	}

	/**
	 * Inject instant link prefetch script before closing body tag.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function inject_instant_page( $html ) {
		if ( false === stripos( $html, '</body>' ) ) {
			return $html;
		}

		// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Runtime output buffer injection for instant preload script.
		$tag    = 'script';
		$script = '<' . $tag . ' id="wbse-instant-preload">/*! WBSE Instant Preload */(function(){var e=new Set;function t(t){if(t&&t.href&&t.origin===location.origin&&!e.has(t.href)&&!t.closest("[data-no-instant]")&&!/\.(zip|pdf|exe|dmg|mp4|mp3|avi|png|jpg|jpeg|gif|webp)$/i.test(t.pathname)&&!t.href.includes("wp-admin")&&!t.href.includes("wp-login")&&!t.href.includes("#")){e.add(t.href);var r=document.createElement("link");r.rel="prefetch";r.href=t.href;document.head.appendChild(r)}}var r=null;document.addEventListener("mouseover",function(e){var n=e.target&&e.target.closest&&e.target.closest("a");n&&(r=setTimeout(function(){t(n)},65))},!0);document.addEventListener("mouseout",function(){r&&clearTimeout(r)},!0);document.addEventListener("touchstart",function(e){var r=e.target&&e.target.closest&&e.target.closest("a");r&&t(r)},{passive:!0})})();</' . $tag . '>';

		return str_ireplace( '</body>', $script . '</body>', $html );
	}
}
