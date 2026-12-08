<?php
/**
 * Optional DNS prefetch, preconnect, and font preload tags.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Optimization;

use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Prints only hosts and font files the settings explicitly list.
 */
class ResourceHints {

	/**
	 * Build the hint markup for the current settings.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $home Site home URL.
	 * @return string
	 */
	public static function markup( array $settings, $home ) {
		if ( ! empty( $settings['safe_mode'] ) ) {
			return '';
		}

		$output = '';

		if ( ! empty( $settings['dns_prefetch'] ) || ! empty( $settings['preconnect'] ) ) {
			$hosts = array_slice( Settings::lines( $settings['hint_hosts'] ?? '' ), 0, 8 );

			foreach ( $hosts as $host ) {
				$host = self::host( $host );

				if ( '' === $host ) {
					continue;
				}

				if ( ! empty( $settings['dns_prefetch'] ) ) {
					$output .= '<link rel="dns-prefetch" href="//' . $host . '">' . "\n";
				}

				if ( ! empty( $settings['preconnect'] ) ) {
					$output .= '<link rel="preconnect" href="https://' . $host . '" crossorigin>' . "\n";
				}
			}
		}

		if ( ! empty( $settings['font_preload'] ) ) {
			$fonts = array_slice( Settings::lines( $settings['preload_fonts'] ?? '' ), 0, 8 );

			foreach ( $fonts as $font ) {
				$href = self::font_href( $font, $home );

				if ( '' === $href ) {
					continue;
				}

				$output .= '<link rel="preload" href="' . htmlspecialchars( $href, ENT_QUOTES, 'UTF-8' ) . '" as="font" crossorigin>' . "\n";
			}
		}

		return $output;
	}

	/**
	 * Keep a plain hostname.
	 *
	 * @param string $host Candidate host.
	 * @return string
	 */
	private static function host( $host ) {
		$host = strtolower( trim( (string) $host ) );

		if ( 1 !== preg_match( '/^(?!.*\.\.)[a-z0-9.-]{3,253}$/', $host ) ) {
			return '';
		}

		return $host;
	}

	/**
	 * Accept a same-site font URL.
	 *
	 * @param string $value Saved font URL.
	 * @param string $home Site home URL.
	 * @return string
	 */
	private static function font_href( $value, $home ) {
		$value = trim( (string) $value );

		if ( 1 !== preg_match( '#^(?:https://[A-Za-z0-9.-]+(?::[0-9]+)?/|/)[A-Za-z0-9._~%/-]+\.(?:woff2?|ttf|otf)$#i', $value ) ) {
			return '';
		}

		if ( 0 === strpos( $value, '/' ) ) {
			return $value;
		}

		$font_host = strtolower( (string) wp_parse_url( $value, PHP_URL_HOST ) );
		$home_host = strtolower( (string) wp_parse_url( (string) $home, PHP_URL_HOST ) );

		if ( '' === $font_host || $font_host !== $home_host ) {
			return '';
		}

		return $value;
	}
}
