<?php
/**
 * Pro Compatibility and Integration Layer.
 *
 * @package WebBarracks\SpeedEngine\Pro
 */

namespace WebBarracks\SpeedEngine\Pro;

defined( 'ABSPATH' ) || exit;

/**
 * Handles communication, feature gating, version validation, and lifecycle with the future Pro plugin.
 */
class ProCompatibility {

	/**
	 * Minimum Pro version required for compatibility.
	 *
	 * @var string
	 */
	const MIN_PRO_VERSION = '1.0.0';

	/**
	 * Catalog of known Pro features.
	 *
	 * @var array<string, array{name: string, description: string, docs_url: string}>
	 */
	private $pro_features = array(
		'critical_css_generator' => array(
			'name'        => 'Automated Critical CSS Generator',
			'description' => 'Generates above-the-fold Critical CSS on cloud infrastructure.',
			'docs_url'    => 'https://webbarracks.com/docs/critical-css',
		),
		'unused_css_removal'     => array(
			'name'        => 'Dynamic Unused CSS Removal',
			'description' => 'Purges 100% of unused CSS rules per page for blazing fast FCP.',
			'docs_url'    => 'https://webbarracks.com/docs/unused-css',
		),
		'webp_avif_cloud'        => array(
			'name'        => 'Cloud Next-Gen Image Conversion (WebP / AVIF)',
			'description' => 'Automated lossless and lossy image optimization and format delivery.',
			'docs_url'    => 'https://webbarracks.com/docs/image-optimization',
		),
		'cloudflare_apo'         => array(
			'name'        => 'Cloudflare Automatic Platform Optimization (APO)',
			'description' => 'Edge HTML caching integration with automatic cache purges.',
			'docs_url'    => 'https://webbarracks.com/docs/cloudflare-apo',
		),
		'separate_mobile_cache'  => array(
			'name'        => 'Separate Mobile Cache & Responsive Drop-In',
			'description' => 'Dedicated cache files for mobile devices and AMP pages.',
			'docs_url'    => 'https://webbarracks.com/docs/mobile-cache',
		),
		'database_scheduled'     => array(
			'name'        => 'Automated Database Maintenance & Cron',
			'description' => 'Scheduled background cleanup for post revisions, transients, and spam.',
			'docs_url'    => 'https://webbarracks.com/docs/database-maintenance',
		),
	);

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'plugins_loaded', array( $this, 'bootstrap_pro' ), 20 );
	}

	/**
	 * Bootstrap connection with the Pro plugin if loaded.
	 *
	 * @return void
	 */
	public function bootstrap_pro(): void {
		if ( $this->is_pro_active() ) {
			if ( ! $this->is_pro_compatible() ) {
				add_action( 'admin_notices', array( $this, 'render_incompatibility_notice' ) );
				return;
			}

			// Fire hook allowing Pro extension to register its modules, filters, and services.
			do_action( 'wbse_pro_init', $this );
		}
	}

	/**
	 * Check if the Pro version of the plugin is installed and activated.
	 *
	 * @return bool
	 */
	public function is_pro_active(): bool {
		$active = defined( 'WBSE_PRO_VERSION' ) || defined( 'WBSE_PRO_FILE' );

		return (bool) apply_filters( 'wbse_is_pro_active', $active );
	}

	/**
	 * Get the currently running Pro plugin version.
	 *
	 * @return string Pro version or empty string if not active.
	 */
	public function get_pro_version(): string {
		if ( defined( 'WBSE_PRO_VERSION' ) ) {
			return (string) WBSE_PRO_VERSION;
		}

		return (string) apply_filters( 'wbse_pro_version', '' );
	}

	/**
	 * Check whether the active Pro version satisfies the minimum version requirement.
	 *
	 * @return bool
	 */
	public function is_pro_compatible(): bool {
		if ( ! $this->is_pro_active() ) {
			return true;
		}

		$pro_version = $this->get_pro_version();

		if ( '' === $pro_version ) {
			return false;
		}

		return version_compare( $pro_version, self::MIN_PRO_VERSION, '>=' );
	}

	/**
	 * Check whether a specific feature can be used.
	 * Returns true if Pro is active and license is valid, or if the feature is free.
	 *
	 * @param string $feature_id Feature identifier.
	 * @return bool
	 */
	public function can_use_feature( string $feature_id ): bool {
		// If not a recognized pro feature, allow free core execution.
		if ( ! $this->is_feature_pro( $feature_id ) ) {
			return true;
		}

		// Pro is active and compatible
		$can_use = $this->is_pro_active() && $this->is_pro_compatible();

		return (bool) apply_filters( 'wbse_can_use_feature', $can_use, $feature_id );
	}

	/**
	 * Check whether a feature belongs to the Pro feature tier.
	 *
	 * @param string $feature_id Feature identifier.
	 * @return bool
	 */
	public function is_feature_pro( string $feature_id ): bool {
		$features = $this->get_registered_features();

		return isset( $features[ $feature_id ] );
	}

	/**
	 * Get the complete catalog of Pro features.
	 *
	 * @return array<string, array{name: string, description: string, docs_url: string}>
	 */
	public function get_registered_features(): array {
		return (array) apply_filters( 'wbse_pro_features', $this->pro_features );
	}

	/**
	 * Get the upgrade or pricing URL for Pro version.
	 *
	 * @param string $campaign UTM campaign identifier.
	 * @return string
	 */
	public function get_upgrade_url( string $campaign = 'admin_ui' ): string {
		$url = 'https://webbarracks.com/speed-engine-pro/?utm_source=plugin&utm_medium=banner&utm_campaign=' . rawurlencode( $campaign );

		return (string) apply_filters( 'wbse_pro_upgrade_url', $url, $campaign );
	}

	/**
	 * Render HTML badge indicating a Pro feature in the settings UI.
	 *
	 * @param string $feature_id Feature ID.
	 * @return string HTML badge markup.
	 */
	public function render_badge( string $feature_id ): string {
		if ( $this->can_use_feature( $feature_id ) ) {
			return '<span class="wbse-pro-badge wbse-pro-badge--active">' . esc_html__( 'PRO ACTIVE', 'web-barracks-speed-engine' ) . '</span>';
		}

		return '<a href="' . esc_url( $this->get_upgrade_url( $feature_id ) ) . '" target="_blank" rel="noopener noreferrer" class="wbse-pro-badge wbse-pro-badge--locked">' . esc_html__( 'PRO FEATURE', 'web-barracks-speed-engine' ) . '</a>';
	}

	/**
	 * Display an admin notice if the installed Pro plugin is outdated.
	 *
	 * @return void
	 */
	public function render_incompatibility_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-error"><p>';
		echo esc_html(
			sprintf(
				/* translators: 1: current Pro version, 2: required Pro version */
				__( 'Web Barracks Speed Engine Pro version %1$s is incompatible with the current Free core. Please update Pro to version %2$s or higher.', 'web-barracks-speed-engine' ),
				$this->get_pro_version(),
				self::MIN_PRO_VERSION
			)
		);
		echo '</p></div>';
	}
}

