<?php
/**
 * Removes WordPress head bloat, embeds, and controls the Heartbeat API.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Optimization;

use WebBarracks\SpeedEngine\Contracts\ModuleInterface;
use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Strips unnecessary scripts and controls resource consumption.
 */
class BloatCleaner implements ModuleInterface {

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * @param Settings $settings Settings service.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Unique module identifier.
	 *
	 * @return string
	 */
	public function get_id(): string {
		return 'bloat-cleaner';
	}

	/**
	 * Human-readable module name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return __( 'WordPress Bloat Cleaner', 'web-barracks-speed-engine' );
	}

	/**
	 * Whether bloat cleaner is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled(): bool {
		return true;
	}

	/**
	 * Register module hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		$this->register();
	}

	/**
	 * Get module settings.
	 *
	 * @return array<string, mixed>
	 */
	public function get_settings(): array {
		return array(
			'clean_header_bloat' => (bool) $this->settings->get( 'clean_header_bloat', false ),
			'disable_embeds'     => (bool) $this->settings->get( 'disable_embeds', false ),
			'heartbeat_frontend' => (string) $this->settings->get( 'heartbeat_frontend', 'disable' ),
			'heartbeat_admin'    => (string) $this->settings->get( 'heartbeat_admin', 'default' ),
			'heartbeat_editor'   => (string) $this->settings->get( 'heartbeat_editor', 'default' ),
		);
	}

	/**
	 * Register actions and filters.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'cleanup_bloat' ) );
		add_filter( 'heartbeat_settings', array( $this, 'control_heartbeat' ) );
	}

	/**
	 * Cleanup headers, embeds, and front-end bloat.
	 *
	 * @return void
	 */
	public function cleanup_bloat() {
		$settings = $this->settings->all();

		if ( ! empty( $settings['safe_mode'] ) ) {
			return;
		}

		$clean_header = ! empty( $settings['clean_header_bloat'] );
		$clean_header = (bool) apply_filters( 'wbse_clean_header_bloat', $clean_header );

		if ( $clean_header ) {
			remove_action( 'wp_head', 'rsd_link' );
			remove_action( 'wp_head', 'wlwmanifest_link' );
			remove_action( 'wp_head', 'wp_generator' );
			remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
			remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head', 10 );
			add_filter( 'the_generator', '__return_empty_string' );
		}

		$disable_embeds = ! empty( $settings['disable_embeds'] );
		$disable_embeds = (bool) apply_filters( 'wbse_disable_embeds', $disable_embeds );

		if ( $disable_embeds ) {
			remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
			remove_action( 'wp_head', 'wp_oembed_add_host_js' );
			add_filter( 'embed_oembed_discover', '__return_false' );
			add_action(
				'wp_enqueue_scripts',
				static function () {
					wp_deregister_script( 'wp-embed' );
				},
				100
			);
		}

		// Handle front-end heartbeat.
		if ( ! is_admin() && ( 'disable' === ( $settings['heartbeat_frontend'] ?? 'disable' ) ) ) {
			add_action(
				'init',
				static function () {
					wp_deregister_script( 'heartbeat' );
				},
				1
			);
		}
	}

	/**
	 * Throttle WordPress heartbeat frequency.
	 *
	 * @param array<string, mixed> $settings Heartbeat settings.
	 * @return array<string, mixed>
	 */
	public function control_heartbeat( array $settings ) {
		$config = $this->settings->all();

		if ( ! empty( $config['safe_mode'] ) ) {
			return $settings;
		}

		global $pagenow;

		$in_editor = in_array( $pagenow, array( 'post.php', 'post-new.php' ), true );

		if ( $in_editor ) {
			if ( 'reduce' === ( $config['heartbeat_editor'] ?? 'default' ) ) {
				$settings['interval'] = 60;
			} elseif ( 'disable' === ( $config['heartbeat_editor'] ?? 'default' ) ) {
				$settings['interval'] = 120;
			}
		} elseif ( is_admin() ) {
			if ( 'reduce' === ( $config['heartbeat_admin'] ?? 'default' ) ) {
				$settings['interval'] = 60;
			} elseif ( 'disable' === ( $config['heartbeat_admin'] ?? 'default' ) ) {
				$settings['interval'] = 120;
			}
		} elseif ( 'reduce' === ( $config['heartbeat_frontend'] ?? 'disable' ) ) {
			$settings['interval'] = 60;
		}

		return (array) apply_filters( 'wbse_heartbeat_settings', $settings );
	}
}
