<?php
/**
 * Filter Registry for all plugin filter hooks.
 *
 * @package WebBarracks\SpeedEngine\Hooks
 */

namespace WebBarracks\SpeedEngine\Hooks;

defined( 'ABSPATH' ) || exit;

/**
 * Catalog of all filters provided for developer customization.
 */
class FilterRegistry {

	/**
	 * List of all supported filters and their metadata.
	 *
	 * @return array<string, array{description: string, default: mixed, params: string[], return_type: string}>
	 */
	public static function all(): array {
		return array(
			// Core & Modules
			'wbse_plugin_config' => array(
				'description' => 'Filter base plugin runtime configuration before booting.',
				'default'     => 'array()',
				'params'      => array( 'array $config' ),
				'return_type' => 'array',
			),
			'wbse_registered_modules' => array(
				'description' => 'Filter array of registered module definitions before hook registration.',
				'default'     => 'array<string, ModuleInterface>',
				'params'      => array( 'array $modules' ),
				'return_type' => 'array',
			),
			'wbse_module_enabled' => array(
				'description' => 'Filter whether a specific module is enabled.',
				'default'     => 'bool',
				'params'      => array( 'bool $enabled', 'string $module_id' ),
				'return_type' => 'bool',
			),

			// Optimization Pipeline
			'wbse_enable_optimization' => array(
				'description' => 'Master switch to allow/disallow buffer optimization on the current request.',
				'default'     => 'true',
				'params'      => array( 'bool $enabled', 'array $context' ),
				'return_type' => 'bool',
			),
			'wbse_url_excluded' => array(
				'description' => 'Filter whether the current request path is excluded from optimization.',
				'default'     => 'bool',
				'params'      => array( 'bool $excluded', 'string $path', 'array $settings' ),
				'return_type' => 'bool',
			),
			'wbse_page_optimization_enabled' => array(
				'description' => 'Filter optimization enabled state per specific post, page or URL.',
				'default'     => 'true',
				'params'      => array( 'bool $enabled', 'int $post_id', 'string $url' ),
				'return_type' => 'bool',
			),
			'wbse_final_html_output' => array(
				'description' => 'Filter the final optimized HTML output buffer before being flushed to visitor.',
				'default'     => 'string $html',
				'params'      => array( 'string $html', 'array $settings', 'array $context' ),
				'return_type' => 'string',
			),

			// CSS Optimization
			'wbse_enable_css_optimization' => array(
				'description' => 'Enable or disable all CSS processing on the current page.',
				'default'     => 'bool',
				'params'      => array( 'bool $enabled', 'array $settings' ),
				'return_type' => 'bool',
			),
			'wbse_css_excluded_files' => array(
				'description' => 'Filter list of CSS file substrings or handles to exclude from minification/combining.',
				'default'     => 'array $lines',
				'params'      => array( 'array $exclusions', 'array $settings' ),
				'return_type' => 'array',
			),
			'wbse_css_excluded_urls' => array(
				'description' => 'Filter list of external CSS URLs excluded from local downloading & minification.',
				'default'     => 'array $urls',
				'params'      => array( 'array $urls', 'array $settings' ),
				'return_type' => 'array',
			),
			'wbse_css_minify_enabled' => array(
				'description' => 'Filter whether CSS minification is active for this request.',
				'default'     => 'bool',
				'params'      => array( 'bool $enabled', 'array $settings' ),
				'return_type' => 'bool',
			),
			'wbse_css_combine_enabled' => array(
				'description' => 'Filter whether CSS combination is active for this request.',
				'default'     => 'bool',
				'params'      => array( 'bool $enabled', 'array $settings' ),
				'return_type' => 'bool',
			),
			'wbse_critical_css' => array(
				'description' => 'Filter the critical CSS content injected into the <head> tag.',
				'default'     => 'string $css',
				'params'      => array( 'string $css', 'int $post_id' ),
				'return_type' => 'string',
			),
			'wbse_css_minification_result' => array(
				'description' => 'Filter the resulting minified CSS string after compression.',
				'default'     => 'string $minified',
				'params'      => array( 'string $minified', 'string $original' ),
				'return_type' => 'string',
			),

			// JavaScript Optimization
			'wbse_enable_js_optimization' => array(
				'description' => 'Enable or disable all JavaScript processing on the current page.',
				'default'     => 'bool',
				'params'      => array( 'bool $enabled', 'array $settings' ),
				'return_type' => 'bool',
			),
			'wbse_js_excluded_files' => array(
				'description' => 'Filter list of JS keywords, handles, or filenames excluded from rewriting.',
				'default'     => 'array $exclusions',
				'params'      => array( 'array $exclusions', 'array $settings' ),
				'return_type' => 'array',
			),
			'wbse_js_delay_exclusions' => array(
				'description' => 'Filter list of scripts that will NEVER be delayed until user interaction.',
				'default'     => 'array $exclusions',
				'params'      => array( 'array $exclusions', 'array $settings' ),
				'return_type' => 'array',
			),
			'wbse_js_defer_exclusions' => array(
				'description' => 'Filter list of scripts that will NOT receive the defer attribute.',
				'default'     => 'array $exclusions',
				'params'      => array( 'array $exclusions', 'array $settings' ),
				'return_type' => 'array',
			),
			'wbse_js_delay_timeout' => array(
				'description' => 'Filter the fallback timer (in seconds) to automatically execute delayed scripts.',
				'default'     => 'int (default 5)',
				'params'      => array( 'int $timeout_seconds', 'array $settings' ),
				'return_type' => 'int',
			),
			'wbse_js_minification_result' => array(
				'description' => 'Filter the resulting minified JS code after compression.',
				'default'     => 'string $minified',
				'params'      => array( 'string $minified', 'string $original' ),
				'return_type' => 'string',
			),

			// Media & Images
			'wbse_enable_lazy_loading' => array(
				'description' => 'Filter whether image & iframe lazy loading is active on this request.',
				'default'     => 'bool',
				'params'      => array( 'bool $enabled', 'array $settings' ),
				'return_type' => 'bool',
			),
			'wbse_lazy_load_exclusions' => array(
				'description' => 'Filter image classes, attributes, or filenames excluded from lazy loading.',
				'default'     => 'array $exclusions',
				'params'      => array( 'array $exclusions', 'array $settings' ),
				'return_type' => 'array',
			),
			'wbse_image_attributes' => array(
				'description' => 'Filter HTML attributes added to or modified on <img> tags during optimization.',
				'default'     => 'array $attributes',
				'params'      => array( 'array $attributes', 'string $img_src', 'string $img_tag' ),
				'return_type' => 'array',
			),

			// HTML Minification
			'wbse_enable_html_optimization' => array(
				'description' => 'Filter whether HTML whitespace & comment minification is enabled.',
				'default'     => 'bool',
				'params'      => array( 'bool $enabled', 'array $settings' ),
				'return_type' => 'bool',
			),
			'wbse_html_minification_result' => array(
				'description' => 'Filter minified HTML string after processing.',
				'default'     => 'string $minified',
				'params'      => array( 'string $minified', 'string $original' ),
				'return_type' => 'string',
			),

			// Fonts & Preload
			'wbse_enable_font_optimization' => array(
				'description' => 'Filter whether font-display swap or webfont preloading is active.',
				'default'     => 'bool',
				'params'      => array( 'bool $enabled', 'array $settings' ),
				'return_type' => 'bool',
			),
			'wbse_font_preload_urls' => array(
				'description' => 'Filter list of webfont URLs to preload via <link rel="preload"> in head.',
				'default'     => 'array $urls',
				'params'      => array( 'array $urls', 'array $settings' ),
				'return_type' => 'array',
			),
			'wbse_dns_prefetch_hosts' => array(
				'description' => 'Filter domain names for DNS prefetch resource hints.',
				'default'     => 'array $hosts',
				'params'      => array( 'array $hosts', 'array $settings' ),
				'return_type' => 'array',
			),
			'wbse_preconnect_hosts' => array(
				'description' => 'Filter domain names for preconnect resource hints.',
				'default'     => 'array $hosts',
				'params'      => array( 'array $hosts', 'array $settings' ),
				'return_type' => 'array',
			),

			// Cache & DB
			'wbse_cache_enabled' => array(
				'description' => 'Filter whether page caching is enabled on this request.',
				'default'     => 'bool',
				'params'      => array( 'bool $enabled', 'string $request_uri' ),
				'return_type' => 'bool',
			),
			'wbse_cache_expiration' => array(
				'description' => 'Filter cache TTL lifetime in seconds.',
				'default'     => 'int $ttl',
				'params'      => array( 'int $ttl', 'string $request_uri' ),
				'return_type' => 'int',
			),
			'wbse_cache_exclusions' => array(
				'description' => 'Filter array of path patterns excluded from being stored in page cache.',
				'default'     => 'array $paths',
				'params'      => array( 'array $paths', 'array $settings' ),
				'return_type' => 'array',
			),
			'wbse_database_cleanup_rules' => array(
				'description' => 'Filter cleanup items (revisions, spam, transients, tables) for DB cleanup.',
				'default'     => 'array $rules',
				'params'      => array( 'array $rules' ),
				'return_type' => 'array',
			),

			// Asset Management API
			'wbse_asset_exclusion_rules' => array(
				'description' => 'Filter structured developer exclusion rules for scripts, styles, and media.',
				'default'     => 'array $rules',
				'params'      => array( 'array $rules' ),
				'return_type' => 'array',
			),

			// Third-party Integrations
			'wbse_compatibility_modules' => array(
				'description' => 'Filter registered third-party compatibility adapters (WooCommerce, Elementor, etc.).',
				'default'     => 'array $adapters',
				'params'      => array( 'array $adapters' ),
				'return_type' => 'array',
			),

			// Admin UI
			'wbse_admin_menu_icon' => array(
				'description' => 'Filter the admin left-hand menu icon data URI or URL.',
				'default'     => 'string $icon_data_uri',
				'params'      => array( 'string $icon' ),
				'return_type' => 'string',
			),
		);
	}
}
