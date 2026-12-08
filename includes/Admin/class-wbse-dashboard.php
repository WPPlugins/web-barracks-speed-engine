<?php
/**
 * Dashboard data and rendering.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Admin;

use WebBarracks\SpeedEngine\CompatibilityManager;
use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Prepares the dashboard from live site data.
 */
class Dashboard {

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Conflict detector.
	 *
	 * @var CompatibilityManager
	 */
	private $compatibility;

	/**
	 * System report.
	 *
	 * @var SystemReport
	 */
	private $report;

	/**
	 * @param Settings             $settings Settings service.
	 * @param CompatibilityManager $compatibility Conflict detector.
	 * @param SystemReport         $report System report.
	 */
	public function __construct( Settings $settings, CompatibilityManager $compatibility, SystemReport $report ) {
		$this->settings      = $settings;
		$this->compatibility = $compatibility;
		$this->report        = $report;
	}

	/**
	 * Modules that are not part of this version.
	 *
	 * @return array<int, array{name: string, detail: string}>
	 */
	/**
	 * Modules that are not part of this version.
	 *
	 * @return array<int, array{name: string, detail: string}>
	 */
	public static function upcoming_modules() {
		return array(
			array(
				'name'   => __( 'Redis & Memcached Object Cache Dropin', 'web-barracks-speed-engine' ),
				'detail' => __( 'Planned for v1.1', 'web-barracks-speed-engine' ),
			),
		);
	}

	/**
	 * Dashboard rows for installed and pending modules.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return array<int, array{name: string, detail: string, tone: string}>
	 */
	public static function module_rows( array $settings ) {
		$paused     = ! empty( $settings['safe_mode'] );
		$optimizing = ! empty( $settings['css_minify'] ) || ! empty( $settings['js_minify'] ) || ! empty( $settings['js_defer'] ) || ! empty( $settings['js_delay'] );
		$media      = ! empty( $settings['lazyload_images'] ) || ! empty( $settings['lazyload_iframes'] ) || ! empty( $settings['image_dimensions'] ) || ! empty( $settings['webp_replacement'] );
		$preload    = ! empty( $settings['preload_enabled'] ) || ! empty( $settings['instant_page'] );
		$cdn        = ! empty( $settings['cdn_enabled'] ) || ! empty( $settings['cloudflare_enabled'] );
		$bloat      = ! empty( $settings['disable_emojis'] ) || ! empty( $settings['disable_embeds'] ) || ! empty( $settings['clean_header_bloat'] );

		return array(
			array(
				'name'   => __( 'Page Cache', 'web-barracks-speed-engine' ),
				'detail' => self::feature_detail( ! empty( $settings['page_cache'] ), $paused ),
				'tone'   => ( ! empty( $settings['page_cache'] ) && ! $paused ) ? 'ok' : 'muted',
			),
			array(
				'name'   => __( 'CSS & JavaScript Optimization', 'web-barracks-speed-engine' ),
				'detail' => self::feature_detail( $optimizing, $paused ),
				'tone'   => ( $optimizing && ! $paused ) ? 'ok' : 'muted',
			),
			array(
				'name'   => __( 'Media & Lazy Loading', 'web-barracks-speed-engine' ),
				'detail' => self::feature_detail( $media, $paused ),
				'tone'   => ( $media && ! $paused ) ? 'ok' : 'muted',
			),
			array(
				'name'   => __( 'Instant Preload & DNS Hints', 'web-barracks-speed-engine' ),
				'detail' => self::feature_detail( $preload, $paused ),
				'tone'   => ( $preload && ! $paused ) ? 'ok' : 'muted',
			),
			array(
				'name'   => __( 'CDN & Cloudflare Integration', 'web-barracks-speed-engine' ),
				'detail' => self::feature_detail( $cdn, $paused ),
				'tone'   => ( $cdn && ! $paused ) ? 'ok' : 'muted',
			),
			array(
				'name'   => __( 'Database Cleanup & Maintenance', 'web-barracks-speed-engine' ),
				'detail' => __( 'Ready on demand', 'web-barracks-speed-engine' ),
				'tone'   => 'ok',
			),
			array(
				'name'   => __( 'Bloat Removal & Heartbeat Control', 'web-barracks-speed-engine' ),
				'detail' => self::feature_detail( $bloat, $paused ),
				'tone'   => ( $bloat && ! $paused ) ? 'ok' : 'muted',
			),
		);
	}

	/**
	 * Short description of the public site.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return string
	 */
	public static function front_label( array $settings ) {
		if ( ! empty( $settings['safe_mode'] ) ) {
			return __( 'Safe mode is pausing cache and file optimization', 'web-barracks-speed-engine' );
		}

		$enabled = ! empty( $settings['page_cache'] );

		foreach ( Settings::optimizer_keys() as $key ) {
			if ( ! empty( $settings[ $key ] ) ) {
				$enabled = true;
			}
		}

		if ( $enabled ) {
			return __( 'Enabled features can change public pages', 'web-barracks-speed-engine' );
		}

		return __( 'Unchanged', 'web-barracks-speed-engine' );
	}

	/**
	 * Status text for one installed feature.
	 *
	 * @param bool $enabled Whether the setting is on.
	 * @param bool $paused Whether safe mode is on.
	 * @return string
	 */
	private static function feature_detail( $enabled, $paused ) {
		if ( $paused && $enabled ) {
			return __( 'Paused by safe mode', 'web-barracks-speed-engine' );
		}

		if ( $enabled ) {
			return __( 'On', 'web-barracks-speed-engine' );
		}

		return __( 'Off', 'web-barracks-speed-engine' );
	}

	/**
	 * Render the dashboard.
	 *
	 * @return void
	 */
	public function render() {
		$current_page = 'dashboard';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameter for admin UI display.
		$notice_code  = isset( $_GET['wbse_notice'] ) ? sanitize_key( wp_unslash( $_GET['wbse_notice'] ) ) : '';
		$notice       = array();

		if ( 'purged' === $notice_code ) {
			$notice = array(
				'type' => 'success',
				'text' => __( 'The page cache was cleared.', 'web-barracks-speed-engine' ),
			);
		}
		$settings     = $this->settings->all();
		$conflicts    = $this->compatibility->active_cache_plugins();
		$dropins      = $this->compatibility->dropins();
		$extensions   = $this->report->extensions();
		$modules      = self::module_rows( $settings );
		$front_label  = self::front_label( $settings );
		$wp_cache         = $this->compatibility->wp_cache_enabled();
		$cache_stats      = \WebBarracks\SpeedEngine\Cache\Storage::summarize( \WebBarracks\SpeedEngine\Paths::cache_root() );
		$insights_summary = \WebBarracks\SpeedEngine\Insights\PageSpeedDatabase::get_summary();
		$is_local_site    = \WebBarracks\SpeedEngine\Insights\PageSpeedClient::is_local_or_private_host( home_url( '/' ) );

		include WBSE_PATH . 'templates/admin/dashboard.php';
	}
}
