<?php
/**
 * Asset Manager for rule matching, script/style exclusions, defer/async/delay logic.
 *
 * @package WebBarracks\SpeedEngine\Assets
 */

namespace WebBarracks\SpeedEngine\Assets;

use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Handles asset matching (handles, exact URLs, substrings, regex, and page-level rules).
 */
class AssetManager {

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Compiled rules cache per asset type.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private $compiled_cache = array();

	/**
	 * Constructor.
	 *
	 * @param Settings|null $settings Settings instance.
	 */
	public function __construct( ?Settings $settings = null ) {
		$this->settings = $settings;
	}

	/**
	 * Check whether an asset (handle, URL, or script inline content) matches an exclusion list.
	 *
	 * @param string       $subject     Handle, full URL, or script identifier.
	 * @param array<int|string, string> $exclusions Raw or compiled exclusion rules.
	 * @param string       $type        Asset type ('css', 'js', 'media', 'font', 'all').
	 * @return bool True if excluded from optimization.
	 */
	public function is_excluded( string $subject, array $exclusions = array(), string $type = 'all' ): bool {
		if ( empty( $subject ) ) {
			return false;
		}

		// Allow developers to override via filter before checking rules.
		$pre_check = apply_filters( 'wbse_pre_is_asset_excluded', null, $subject, $type );
		if ( null !== $pre_check ) {
			return (bool) $pre_check;
		}

		$compiled = $this->get_compiled_rules( $exclusions, $type );

		// 1. Handle match
		if ( ! empty( $compiled['handles'] ) && in_array( $subject, $compiled['handles'], true ) ) {
			return $this->filter_result( true, $subject, $type, 'handle' );
		}

		// 2. Exact URL match
		if ( ! empty( $compiled['exact_urls'] ) && in_array( $subject, $compiled['exact_urls'], true ) ) {
			return $this->filter_result( true, $subject, $type, 'exact_url' );
		}

		// 3. Substring match
		if ( ! empty( $compiled['substrings'] ) ) {
			foreach ( $compiled['substrings'] as $substring ) {
				if ( false !== strpos( $subject, $substring ) ) {
					return $this->filter_result( true, $subject, $type, 'substring' );
				}
			}
		}

		// 4. Regex match
		if ( ! empty( $compiled['patterns'] ) ) {
			foreach ( $compiled['patterns'] as $pattern ) {
				if ( @preg_match( $pattern, $subject ) ) {
					return $this->filter_result( true, $subject, $type, 'regex' );
				}
			}
		}

		return $this->filter_result( false, $subject, $type, 'none' );
	}

	/**
	 * Check if a script should be deferred.
	 *
	 * @param string $handle Script handle.
	 * @param string $src    Script source URL.
	 * @return bool
	 */
	public function should_defer( string $handle, string $src = '' ): bool {
		$defer = true;

		// Default exclusions: jQuery core, admin bar, etc.
		$default_exclusions = array( 'jquery', 'jquery-core', 'admin-bar' );
		$excluded_handles   = apply_filters( 'wbse_js_defer_excluded_handles', $default_exclusions );
		$excluded_urls      = apply_filters( 'wbse_js_defer_excluded_urls', array() );

		if ( in_array( $handle, (array) $excluded_handles, true ) ) {
			$defer = false;
		} elseif ( ! empty( $src ) && $this->is_excluded( $src, (array) $excluded_urls, 'js' ) ) {
			$defer = false;
		}

		return (bool) apply_filters( 'wbse_js_should_defer', $defer, $handle, $src );
	}

	/**
	 * Check if a script should be loaded asynchronously.
	 *
	 * @param string $handle Script handle.
	 * @param string $src    Script source URL.
	 * @return bool
	 */
	public function should_async( string $handle, string $src = '' ): bool {
		$async = false;

		$async_handles = apply_filters( 'wbse_js_async_handles', array() );
		$async_urls    = apply_filters( 'wbse_js_async_urls', array() );

		if ( in_array( $handle, (array) $async_handles, true ) ) {
			$async = true;
		} elseif ( ! empty( $src ) && $this->is_excluded( $src, (array) $async_urls, 'js' ) ) {
			$async = true;
		}

		return (bool) apply_filters( 'wbse_js_should_async', $async, $handle, $src );
	}

	/**
	 * Check if a script should be delayed until user interaction.
	 *
	 * @param string $handle Script handle or inline keyword.
	 * @param string $src    Script source URL or inline content.
	 * @return bool
	 */
	public function should_delay( string $handle, string $src = '' ): bool {
		$delay = false;

		// Fetch delayed keywords from settings if available
		$delay_list = array();
		if ( $this->settings && method_exists( $this->settings, 'get' ) ) {
			$delay_setting = (string) $this->settings->get( 'js_delay_list', '' );
			if ( '' !== trim( $delay_setting ) ) {
				$delay_list = array_filter( array_map( 'trim', explode( "\n", $delay_setting ) ) );
			}
		}

		$delay_list = apply_filters( 'wbse_js_delay_scripts', $delay_list );
		$exclusions = apply_filters( 'wbse_js_delay_exclusions', array( 'jquery.js', 'jquery.min.js' ) );

		// Check exclusions first
		if ( $this->is_excluded( $handle, (array) $exclusions, 'js' ) || ( ! empty( $src ) && $this->is_excluded( $src, (array) $exclusions, 'js' ) ) ) {
			return false;
		}

		// If delay list has items, check matching
		if ( ! empty( $delay_list ) ) {
			foreach ( $delay_list as $entry ) {
				if ( ( '' !== $handle && false !== strpos( $handle, $entry ) ) ||
					 ( '' !== $src && false !== strpos( $src, $entry ) ) ) {
					$delay = true;
					break;
				}
			}
		}

		return (bool) apply_filters( 'wbse_js_should_delay', $delay, $handle, $src );
	}

	/**
	 * Check whether the current requested page matches an exclusion pattern (URI, query, post type).
	 *
	 * @param array<int, string> $excluded_paths List of excluded URI substrings or regex patterns.
	 * @return bool True if current page is excluded.
	 */
	public function is_current_page_excluded( array $excluded_paths = array() ): bool {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

		if ( '' === $request_uri ) {
			return false;
		}

		$rules = apply_filters( 'wbse_page_exclusion_rules', $excluded_paths, $request_uri );

		foreach ( (array) $rules as $rule ) {
			$rule = trim( (string) $rule );
			if ( '' === $rule ) {
				continue;
			}

			// Exact or substring match
			if ( false !== strpos( $request_uri, $rule ) ) {
				return true;
			}

			// Regular expression match if enclosed in delimiters
			if ( strlen( $rule ) > 2 && '/' === $rule[0] && '/' === substr( $rule, -1 ) ) {
				if ( @preg_match( $rule, $request_uri ) ) {
					return true;
				}
			}
		}

		return (bool) apply_filters( 'wbse_is_page_excluded', false, $request_uri );
	}

	/**
	 * Compile raw string or array exclusion rules into parsed handles, exact URLs, substrings, and regexes.
	 *
	 * @param array<int|string, string> $rules Raw exclusion entries.
	 * @param string                    $type  Asset type category.
	 * @return array{handles: array<string>, exact_urls: array<string>, substrings: array<string>, patterns: array<string>}
	 */
	public function compile_rules( array $rules, string $type = 'all' ): array {
		$compiled = array(
			'handles'    => array(),
			'exact_urls' => array(),
			'substrings' => array(),
			'patterns'   => array(),
		);

		$rules = (array) apply_filters( 'wbse_asset_exclusion_rules', $rules, $type );

		foreach ( $rules as $rule ) {
			$rule = trim( (string) $rule );
			if ( '' === $rule ) {
				continue;
			}

			// Pattern starting and ending with delimiter '/'
			if ( strlen( $rule ) > 2 && '/' === $rule[0] && '/' === substr( $rule, -1 ) ) {
				$compiled['patterns'][] = $rule;
			} elseif ( 0 === strpos( $rule, 'http://' ) || 0 === strpos( $rule, 'https://' ) || 0 === strpos( $rule, '//' ) ) {
				$compiled['exact_urls'][] = $rule;
			} elseif ( ! preg_match( '/[\/\.\?]/', $rule ) ) {
				// Pure handle with no slashes or dots (e.g. 'contact-form-7')
				$compiled['handles'][] = $rule;
			} else {
				$compiled['substrings'][] = $rule;
			}
		}

		return $compiled;
	}

	/**
	 * Retrieve cached compiled rules or compile them.
	 *
	 * @param array<int|string, string> $rules Raw rules.
	 * @param string                    $type  Category key.
	 * @return array{handles: array<string>, exact_urls: array<string>, substrings: array<string>, patterns: array<string>}
	 */
	private function get_compiled_rules( array $rules, string $type ): array {
		$cache_key = md5( $type . '|' . serialize( $rules ) );

		if ( ! isset( $this->compiled_cache[ $cache_key ] ) ) {
			$this->compiled_cache[ $cache_key ] = $this->compile_rules( $rules, $type );
		}

		return $this->compiled_cache[ $cache_key ];
	}

	/**
	 * Run final filtered result through developer hook.
	 *
	 * @param bool   $result  Original decision.
	 * @param string $subject Subject evaluated.
	 * @param string $type    Asset type.
	 * @param string $matched Matching reason.
	 * @return bool
	 */
	private function filter_result( bool $result, string $subject, string $type, string $matched ): bool {
		return (bool) apply_filters( 'wbse_is_asset_excluded', $result, $subject, $type, $matched );
	}
}

