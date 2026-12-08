<?php
/**
 * 1-Click Speed Optimization Presets.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine;

defined( 'ABSPATH' ) || exit;

/**
 * Defines optimization preset profiles and application logic.
 */
class Presets {

	/**
	 * Detailed list of all optimizable features grouped by category.
	 *
	 * @return array<string, array{category: string, icon: string, items: array<string, array{label: string, desc: string}>}>
	 */
	public static function feature_matrix() {
		return array(
			'cache' => array(
				'category' => __( 'Core Caching Engine', 'web-barracks-speed-engine' ),
				'icon'     => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 7h14v11H5zM8 7V5h8v2"></path></svg>',
				'items'    => array(
					'page_cache'       => array(
						'label' => __( 'Static Disk Page Cache', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Pre-renders HTML to disk for lightning-fast sub-50ms TTFB responses.', 'web-barracks-speed-engine' ),
					),
					'cache_mobile'     => array(
						'label' => __( 'Dedicated Mobile Cache', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Separate HTML cache generation for mobile smartphones and tablets.', 'web-barracks-speed-engine' ),
					),
					'browser_cache'    => array(
						'label' => __( 'Browser Cache Headers', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Expires & Cache-Control headers instructing visitors browsers to store assets locally.', 'web-barracks-speed-engine' ),
					),
					'gzip_compression' => array(
						'label' => __( 'Gzip Server Compression', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Compresses outgoing text, HTML, CSS, and JS files by up to 70%.', 'web-barracks-speed-engine' ),
					),
				),
			),
			'css'   => array(
				'category' => __( 'CSS & Stylesheet Optimizations', 'web-barracks-speed-engine' ),
				'icon'     => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><line x1="8" y1="2" x2="8" y2="6"></line></svg>',
				'items'    => array(
					'html_minify'  => array(
						'label' => __( 'HTML & Inline Minification', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Strips unnecessary whitespace, comments, and empty lines from HTML markup.', 'web-barracks-speed-engine' ),
					),
					'css_minify'   => array(
						'label' => __( 'CSS Minification', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Removes dead whitespace and comments from stylesheets.', 'web-barracks-speed-engine' ),
					),
					'css_combine'  => array(
						'label' => __( 'CSS File Combination', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Merges individual CSS stylesheets into combined bundles to reduce HTTP requests.', 'web-barracks-speed-engine' ),
					),
					'critical_css' => array(
						'label' => __( 'Critical CSS & Async Styles', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Eliminates render-blocking stylesheets using preload links and noscript fallbacks.', 'web-barracks-speed-engine' ),
					),
					'font_swap'    => array(
						'label' => __( 'Font Display Swap (FOUT Guard)', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Ensures web fonts render immediately with fallback text to prevent invisible text.', 'web-barracks-speed-engine' ),
					),
				),
			),
			'js'    => array(
				'category' => __( 'JavaScript Optimizations', 'web-barracks-speed-engine' ),
				'icon'     => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>',
				'items'    => array(
					'js_minify'  => array(
						'label' => __( 'JavaScript Minification', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Minifies JavaScript scripts by trimming spaces and developer comments.', 'web-barracks-speed-engine' ),
					),
					'js_combine' => array(
						'label' => __( 'JavaScript Combination', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Combines same-origin scripts into single cached files.', 'web-barracks-speed-engine' ),
					),
					'js_defer'   => array(
						'label' => __( 'Defer Non-Critical Scripts', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Appends defer attributes so script execution does not block HTML parsing.', 'web-barracks-speed-engine' ),
					),
					'js_delay'   => array(
						'label' => __( 'Delay JS Until User Interaction', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Suspends heavy marketing and tracking scripts until scroll, click, or tap.', 'web-barracks-speed-engine' ),
					),
				),
			),
			'media' => array(
				'category' => __( 'Media & Images (Core Web Vitals)', 'web-barracks-speed-engine' ),
				'icon'     => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>',
				'items'    => array(
					'lazyload_images'  => array(
						'label' => __( 'Responsive Image Lazy Load', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Defers loading images until they enter the viewport to speed up LCP.', 'web-barracks-speed-engine' ),
					),
					'lazyload_iframes' => array(
						'label' => __( 'iFrames & Video Lazy Load', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Delays YouTube, Vimeo, and iframe embeds until scrolled into view.', 'web-barracks-speed-engine' ),
					),
					'image_dimensions' => array(
						'label' => __( 'Auto Missing Image Dimensions', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Adds width and height attributes to prevent Cumulative Layout Shifts (CLS).', 'web-barracks-speed-engine' ),
					),
					'webp_replacement' => array(
						'label' => __( 'Next-Gen WebP Delivery', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Serves lightweight WebP image alternatives to supported browsers.', 'web-barracks-speed-engine' ),
					),
				),
			),
			'speed' => array(
				'category' => __( 'Prefetch & Bloat Cleaners', 'web-barracks-speed-engine' ),
				'icon'     => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>',
				'items'    => array(
					'instant_page'       => array(
						'label' => __( 'Instant Page Hover Prefetch', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Preloads URLs into memory on hover for near-instant page transitions.', 'web-barracks-speed-engine' ),
					),
					'dns_prefetch'       => array(
						'label' => __( 'DNS Prefetch & Preconnect', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Resolves external domains ahead of time to minimize DNS lookup latency.', 'web-barracks-speed-engine' ),
					),
					'clean_header_bloat' => array(
						'label' => __( 'WordPress Header Cleanup', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Strips unused meta tags like generator, RSD, WLW manifest, and shortlinks.', 'web-barracks-speed-engine' ),
					),
					'disable_emojis'     => array(
						'label' => __( 'Disable WordPress Emojis', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Strips extra emoji JS/CSS assets and relies on native browser emojis.', 'web-barracks-speed-engine' ),
					),
					'disable_embeds'     => array(
						'label' => __( 'Disable oEmbeds Scripts', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Prevents loading wp-embed.min.js script on standard content pages.', 'web-barracks-speed-engine' ),
					),
					'heartbeat_frontend' => array(
						'label' => __( 'Heartbeat Frequency Control', 'web-barracks-speed-engine' ),
						'desc'  => __( 'Reduces background AJAX polling to slash high server CPU usage.', 'web-barracks-speed-engine' ),
					),
				),
			),
		);
	}

	/**
	 * Available presets definitions.
	 *
	 * @return array<string, array{name: string, badge: string, description: string, icon: string, target_score: string, active_count: int, highlights: string[], settings: array<string, mixed>}>
	 */
	public static function all() {
		return array(
			'basic'      => array(
				'name'         => __( 'Basic Safe', 'web-barracks-speed-engine' ),
				'badge'        => __( 'Beginner Profile', 'web-barracks-speed-engine' ),
				'badge_type'   => 'neutral',
				'target_score' => '75 â€“ 85',
				'target_label' => __( 'Essential Speed', 'web-barracks-speed-engine' ),
				'active_count' => 6,
				'total_count'  => 23,
				'description'  => __( 'Essential high-stability caching and server-level compression. Safe for complex page builders, WooCommerce, and all legacy scripts.', 'web-barracks-speed-engine' ),
				'icon'         => '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>',
				'highlights'   => array(
					__( 'High stability static HTML page caching', 'web-barracks-speed-engine' ),
					__( 'Full browser caching & Gzip compression', 'web-barracks-speed-engine' ),
					__( 'Header bloat & unnecessary emoji removal', 'web-barracks-speed-engine' ),
					__( 'Zero risk of JavaScript or CSS conflicts', 'web-barracks-speed-engine' ),
				),
				'settings'     => array(
					'page_cache'         => true,
					'html_minify'        => true,
					'browser_cache'      => true,
					'gzip_compression'   => true,
					'disable_emojis'     => true,
					'clean_header_bloat' => true,
				),
			),
			'balanced'   => array(
				'name'         => __( 'Balanced (Recommended)', 'web-barracks-speed-engine' ),
				'badge'        => __( 'Most Popular', 'web-barracks-speed-engine' ),
				'badge_type'   => 'popular',
				'target_score' => '85 â€“ 95',
				'target_label' => __( 'Optimal Core Web Vitals', 'web-barracks-speed-engine' ),
				'active_count' => 18,
				'total_count'  => 23,
				'description'  => __( 'Recommended profile for standard WordPress sites. Fast loading, Core Web Vitals optimization, zero layout shift, and automated asset deferral.', 'web-barracks-speed-engine' ),
				'icon'         => '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>',
				'highlights'   => array(
					__( 'Desktop & dedicated mobile HTML caching', 'web-barracks-speed-engine' ),
					__( 'CSS & JavaScript minification + script deferral', 'web-barracks-speed-engine' ),
					__( 'Image lazy loading & missing dimensions guard', 'web-barracks-speed-engine' ),
					__( 'Instant page hover prefetch & font display swap', 'web-barracks-speed-engine' ),
				),
				'settings'     => array(
					'page_cache'         => true,
					'cache_mobile'       => true,
					'browser_cache'      => true,
					'gzip_compression'   => true,
					'html_minify'        => true,
					'css_minify'         => true,
					'font_swap'          => true,
					'js_minify'          => true,
					'js_defer'           => true,
					'lazyload_images'    => true,
					'lazyload_iframes'   => true,
					'image_dimensions'   => true,
					'disable_emojis'     => true,
					'disable_embeds'     => true,
					'clean_header_bloat' => true,
					'instant_page'       => true,
					'dns_prefetch'       => true,
					'heartbeat_frontend' => 'disable',
				),
			),
			'aggressive' => array(
				'name'         => __( 'Maximum Turbo', 'web-barracks-speed-engine' ),
				'badge'        => __( 'PageSpeed 95+ Max', 'web-barracks-speed-engine' ),
				'badge_type'   => 'turbo',
				'target_score' => '95 â€“ 100',
				'target_label' => __( 'Maximum Throughput', 'web-barracks-speed-engine' ),
				'active_count' => 23,
				'total_count'  => 23,
				'description'  => __( 'Aggressive PageSpeed 95+ profile. Delays heavy scripts until interaction, enables full asset combining, critical CSS, and WebP delivery.', 'web-barracks-speed-engine' ),
				'icon'         => '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>',
				'highlights'   => array(
					__( 'Delays non-critical JS until user scrolls or taps', 'web-barracks-speed-engine' ),
					__( 'Critical CSS extraction & CSS bundle combining', 'web-barracks-speed-engine' ),
					__( 'Next-Gen WebP delivery & script combining', 'web-barracks-speed-engine' ),
					__( 'Heartbeat CPU reduction across admin and editor', 'web-barracks-speed-engine' ),
				),
				'settings'     => array(
					'page_cache'         => true,
					'cache_mobile'       => true,
					'browser_cache'      => true,
					'gzip_compression'   => true,
					'html_minify'        => true,
					'css_minify'         => true,
					'css_combine'        => true,
					'critical_css'       => true,
					'font_swap'          => true,
					'js_minify'          => true,
					'js_combine'         => true,
					'js_defer'           => true,
					'js_delay'           => true,
					'delay_js_timeout'   => 5,
					'lazyload_images'    => true,
					'lazyload_iframes'   => true,
					'image_dimensions'   => true,
					'webp_replacement'   => true,
					'disable_emojis'     => true,
					'disable_embeds'     => true,
					'clean_header_bloat' => true,
					'instant_page'       => true,
					'dns_prefetch'       => true,
					'heartbeat_admin'    => 'reduce',
					'heartbeat_editor'   => 'reduce',
					'heartbeat_frontend' => 'disable',
				),
			),
			'custom'     => array(
				'name'         => __( 'Custom Tuning', 'web-barracks-speed-engine' ),
				'badge'        => __( 'Manual Mode', 'web-barracks-speed-engine' ),
				'badge_type'   => 'custom',
				'target_score' => __( 'Flexible', 'web-barracks-speed-engine' ),
				'target_label' => __( 'Hand-Crafted Profile', 'web-barracks-speed-engine' ),
				'active_count' => 0, // Computed dynamically in template
				'total_count'  => 23,
				'description'  => __( 'Individual tailored configuration. Manually fine-tune options across Page Cache, File Optimization, Media, and CDN.', 'web-barracks-speed-engine' ),
				'icon'         => '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>',
				'highlights'   => array(
					__( 'Full control over all 23 performance settings', 'web-barracks-speed-engine' ),
					__( 'Granular exclusions for sensitive plugins & URLs', 'web-barracks-speed-engine' ),
					__( 'Live status indicators on all configuration tabs', 'web-barracks-speed-engine' ),
					__( 'Easily switch back to automated presets anytime', 'web-barracks-speed-engine' ),
				),
				'settings'     => array(),
			),
		);
	}

	/**
	 * Count active features from an array of settings.
	 *
	 * @param array<string, mixed> $settings Settings array.
	 * @return int
	 */
	public static function count_active( array $settings ) {
		$matrix = self::feature_matrix();
		$count  = 0;

		foreach ( $matrix as $category ) {
			foreach ( array_keys( $category['items'] ) as $key ) {
				if ( ! empty( $settings[ $key ] ) && 'disable' !== $settings[ $key ] ) {
					$count++;
				}
			}
		}

		return $count;
	}

	/**
	 * Apply a preset to the current settings.
	 *
	 * @param string               $preset_id Target preset key.
	 * @param array<string, mixed> $current Current settings.
	 * @return array<string, mixed>
	 */
	public static function apply( $preset_id, array $current ) {
		$all = self::all();

		if ( ! isset( $all[ $preset_id ] ) || 'custom' === $preset_id ) {
			$current['active_preset'] = 'custom';
			return $current;
		}

		$preset = $all[ $preset_id ];
		$output = $current;

		// Reset target flags to false first, then apply preset values.
		$flag_keys = array(
			'page_cache',
			'cache_mobile',
			'html_minify',
			'css_minify',
			'css_combine',
			'font_swap',
			'js_minify',
			'js_combine',
			'js_defer',
			'js_delay',
			'lazyload_images',
			'lazyload_iframes',
			'image_dimensions',
			'webp_replacement',
			'disable_emojis',
			'disable_embeds',
			'clean_header_bloat',
			'instant_page',
			'dns_prefetch',
		);

		foreach ( $flag_keys as $key ) {
			$output[ $key ] = false;
		}

		foreach ( $preset['settings'] as $key => $val ) {
			$output[ $key ] = $val;
		}

		$output['active_preset'] = $preset_id;

		return $output;
	}
}
