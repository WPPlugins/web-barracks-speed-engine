<?php
/**
 * Batched warm-up of public URLs.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Cache;

use WebBarracks\SpeedEngine\Contracts\ModuleInterface;
use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/wbse-cache-runtime.php';

/**
 * Requests same-site public URLs so the first visitor is not the warmer.
 */
class Preloader implements ModuleInterface {

	/**
	 * Queue option. It is not autoloaded.
	 */
	const QUEUE_KEY = 'wbse_preload_queue';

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
		return 'preloader';
	}

	/**
	 * Human-readable module name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return __( 'Cache Preloader', 'web-barracks-speed-engine' );
	}

	/**
	 * Whether the preloader is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled(): bool {
		$enabled = ! empty( $this->settings->get( 'preload_enabled', false ) );

		return (bool) apply_filters( 'wbse_module_enabled_preloader', $enabled );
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
			'enabled'          => $this->is_enabled(),
			'interval_minutes' => (int) $this->settings->get( 'preload_interval_minutes', 60 ),
			'batch_size'       => (int) $this->settings->get( 'preload_batch', 5 ),
		);
	}

	/**
	 * Attach the cron callback and its interval.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'cron_schedules', array( $this, 'add_schedule' ) );
		add_action( 'wbse_preload_batch', array( $this, 'run_batch' ) );
	}

	/**
	 * Keep or remove the repeating event.
	 *
	 * @param array<string, mixed> $settings Sanitized settings.
	 * @return void
	 */
	public static function sync_schedule( array $settings ) {
		$wanted = ! empty( $settings['preload_enabled'] ) && ! empty( $settings['page_cache'] ) && empty( $settings['safe_mode'] );

		$scheduled = wp_next_scheduled( 'wbse_preload_batch' );

		if ( ! $wanted ) {
			if ( $scheduled ) {
				wp_clear_scheduled_hook( 'wbse_preload_batch' );
			}
			return;
		}

		if ( ! $scheduled ) {
			wp_schedule_event( time() + 60, 'wbse_preload_interval', 'wbse_preload_batch' );
		}
	}

	/**
	 * Register the interval selected in settings.
	 *
	 * @param array<string, array{interval: int, display: string}> $schedules Schedules.
	 * @return array<string, array{interval: int, display: string}>
	 */
	public function add_schedule( $schedules ) {
		if ( ! is_array( $schedules ) ) {
			$schedules = array();
		}

		$minutes = (int) $this->settings->get( 'preload_interval_minutes' );

		if ( $minutes < 15 ) {
			$minutes = 60;
		}

		$schedules['wbse_preload_interval'] = array(
			'interval' => $minutes * 60,
			'display'  => __( 'WB Speed Engine preload interval', 'web-barracks-speed-engine' ),
		);

		return $schedules;
	}

	/**
	 * Fill the queue and request the first batch.
	 *
	 * @return int Number of URLs queued.
	 */
	public function warm_now() {
		if ( empty( $this->settings->get( 'page_cache' ) ) || ! empty( $this->settings->get( 'safe_mode' ) ) ) {
			return 0;
		}

		$urls = $this->collect_urls();
		update_option( self::QUEUE_KEY, $urls, false );
		$this->process_queue();

		return count( $urls );
	}

	/**
	 * Request the next batch. Cron uses this only while preload is enabled.
	 *
	 * @return void
	 */
	public function run_batch() {
		$settings = $this->settings->all();

		if ( empty( $settings['preload_enabled'] ) || empty( $settings['page_cache'] ) || ! empty( $settings['safe_mode'] ) ) {
			return;
		}

		$queue = get_option( self::QUEUE_KEY, array() );

		if ( ! is_array( $queue ) || ! $queue ) {
			update_option( self::QUEUE_KEY, $this->collect_urls(), false );
		}

		$this->process_queue();
	}

	/**
	 * Request up to one batch of queued URLs.
	 *
	 * @return void
	 */
	private function process_queue() {
		if ( get_transient( 'wbse_preload_lock' ) ) {
			return;
		}

		set_transient( 'wbse_preload_lock', '1', 30 );

		$settings = $this->settings->all();
		$queue    = get_option( self::QUEUE_KEY, array() );
		$batch    = max( 1, (int) ( $settings['preload_batch'] ?? 5 ) );

		if ( ! is_array( $queue ) ) {
			$queue = array();
		}

		$slice = array_splice( $queue, 0, $batch );
		update_option( self::QUEUE_KEY, $queue, false );

		foreach ( $slice as $url ) {
			$this->warm( (string) $url );
		}

		delete_transient( 'wbse_preload_lock' );
	}

	/**
	 * Collect at most 100 public same-site URLs.
	 *
	 * @return string[]
	 */
	private function collect_urls() {
		$home        = home_url( '/' );
		$urls        = array( $home );
		$sitemap_url = '';

		if ( function_exists( 'wp_sitemaps_get_server' ) ) {
			$server = wp_sitemaps_get_server();
			if ( $server && isset( $server->index ) && method_exists( $server->index, 'get_index_url' ) ) {
				$sitemap_url = (string) $server->index->get_index_url();
			}
		}

		if ( empty( $sitemap_url ) && function_exists( 'get_sitemap_url' ) ) {
			$sitemap_url = (string) get_sitemap_url( 'index' );
		}

		if ( ! empty( $sitemap_url ) ) {
			$urls = array_merge( $urls, $this->sitemap_urls( $sitemap_url, 0 ) );
		}
		$config = ConfigFile::build( $this->settings->all() );

		if ( count( $urls ) < 2 ) {
			$posts = get_posts(
				array(
					'post_type'   => array( 'post', 'page' ),
					'post_status' => 'publish',
					'numberposts' => 20,
					'fields'      => 'ids',
				)
			);

			foreach ( $posts as $post_id ) {
				$permalink = get_permalink( (int) $post_id );

				if ( is_string( $permalink ) ) {
					$urls[] = $permalink;
				}
			}
		}

		$clean = array();

		foreach ( $urls as $url ) {
			if ( ! is_string( $url ) || ! wbse_cache_same_origin( $url, $home ) ) {
				continue;
			}

			$decision = wbse_cache_decision( wbse_cache_server_from_url( $url ), array(), $config );

			if ( empty( $decision['cacheable'] ) ) {
				continue;
			}

			$clean[ $url ] = $url;

			if ( count( $clean ) >= 100 ) {
				break;
			}
		}

		$final_urls = array_values( $clean );

		return (array) apply_filters( 'wbse_preload_urls', $final_urls );
	}

	/**
	 * Read one sitemap and, one level down, its child sitemaps.
	 *
	 * @param string $url Sitemap URL.
	 * @param int    $depth Current depth.
	 * @return string[]
	 */
	private function sitemap_urls( $url, $depth ) {
		$home = home_url( '/' );

		if ( $depth > 1 || ! wbse_cache_same_origin( $url, $home ) ) {
			return array();
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout'             => 5,
				'redirection'         => 2,
				'reject_unsafe_urls'  => true,
				'limit_response_size' => 500000,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array();
		}

		$body = wp_remote_retrieve_body( $response );

		if ( ! is_string( $body ) || '' === $body || ! preg_match_all( '#<loc>\s*([^<\s]+)\s*</loc>#i', $body, $matches ) ) {
			return array();
		}

		$found = array();

		foreach ( $matches[1] as $location ) {
			$location = html_entity_decode( (string) $location, ENT_QUOTES );

			if ( ! wbse_cache_same_origin( $location, $home ) ) {
				continue;
			}

			if ( '.xml' === substr( strtolower( $location ), -4 ) ) {
				$found = array_merge( $found, $this->sitemap_urls( $location, $depth + 1 ) );
			} else {
				$found[] = $location;
			}

			if ( count( $found ) >= 100 ) {
				break;
			}
		}

		return $found;
	}

	/**
	 * Request one public URL without sending the current user's cookies.
	 *
	 * @param string $url Absolute URL.
	 * @return void
	 */
	private function warm( $url ) {
		if ( ! wbse_cache_same_origin( $url, home_url( '/' ) ) ) {
			return;
		}

		do_action( 'wbse_before_preload_url', $url );

		$response = wp_remote_get(
			$url,
			array(
				'timeout'             => 8,
				'redirection'         => 2,
				'reject_unsafe_urls'  => true,
				'limit_response_size' => 1500000,
				'cookies'             => array(),
				'headers'             => array(
					'X-WBSE-Preload' => '1',
				),
			)
		);

		$status = is_wp_error( $response ) ? 0 : wp_remote_retrieve_response_code( $response );

		do_action( 'wbse_after_preload_url', $url, $status );
	}
}
