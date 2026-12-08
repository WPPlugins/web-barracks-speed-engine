<?php
/**
 * Redis & Memcached Object Cache manager and connection diagnostic tool.
 *
 * @package WebBarracks\SpeedEngine\Cache
 */

namespace WebBarracks\SpeedEngine\Cache;

use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Handles Redis and Memcached checks and connection testing.
 */
class ObjectCache {

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * @param Settings $settings Settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Get server environment diagnostics for Object Cache.
	 *
	 * @return array{redis_ext: bool, memcached_ext: bool, active_dropin: bool, current_engine: string}
	 */
	public static function diagnostics() {
		$dropin_file = WP_CONTENT_DIR . '/object-cache.php';

		return array(
			'redis_ext'      => extension_loaded( 'redis' ) && class_exists( 'Redis' ),
			'memcached_ext'  => extension_loaded( 'memcached' ) && class_exists( 'Memcached' ),
			'active_dropin'  => file_exists( $dropin_file ),
			'current_engine' => wp_using_ext_object_cache() ? 'external' : 'internal',
		);
	}

	/**
	 * Test connection to Redis or Memcached server.
	 *
	 * @param string $method 'redis' or 'memcached'.
	 * @param string $host Hostname / IP.
	 * @param int    $port Port.
	 * @param string $password Password (optional).
	 * @param int    $db Database index (Redis only).
	 * @return array{ok: bool, message: string, latency_ms: float}
	 */
	public static function test_connection( $method, $host, $port, $password = '', $db = 0 ) {
		$start = microtime( true );

		if ( 'redis' === $method ) {
			if ( ! extension_loaded( 'redis' ) || ! class_exists( 'Redis' ) ) {
				return array(
					'ok'         => false,
					'message'    => __( 'PHP Redis extension is not installed on this server.', 'web-barracks-speed-engine' ),
					'latency_ms' => 0,
				);
			}

			try {
				$redis = new \Redis();
				$connected = @$redis->connect( $host, (int) $port, 2.5 );

				if ( ! $connected ) {
					/* translators: 1: host name, 2: port number */
					$msg = sprintf( __( 'Could not connect to Redis server at %1$s:%2$d', 'web-barracks-speed-engine' ), $host, $port );
					return array(
						'ok'         => false,
						'message'    => $msg,
						'latency_ms' => 0,
					);
				}

				if ( '' !== $password ) {
					$auth = @$redis->auth( $password );
					if ( ! $auth ) {
						return array(
							'ok'         => false,
							'message'    => __( 'Redis authentication failed with the provided password.', 'web-barracks-speed-engine' ),
							'latency_ms' => round( ( microtime( true ) - $start ) * 1000, 2 ),
						);
					}
				}

				if ( $db > 0 ) {
					@$redis->select( (int) $db );
				}

				$redis->ping();
				$latency = round( ( microtime( true ) - $start ) * 1000, 2 );
				$redis->close();

				/* translators: 1: host name, 2: port number, 3: latency in milliseconds */
				$msg = sprintf( __( 'Connection to Redis at %1$s:%2$d succeeded! (Latency: %3$sms)', 'web-barracks-speed-engine' ), $host, $port, $latency );
				return array(
					'ok'         => true,
					'message'    => $msg,
					'latency_ms' => $latency,
				);
			} catch ( \Exception $e ) {
				return array(
					'ok'         => false,
					'message'    => $e->getMessage(),
					'latency_ms' => 0,
				);
			}
		}

		if ( 'memcached' === $method ) {
			if ( ! extension_loaded( 'memcached' ) || ! class_exists( 'Memcached' ) ) {
				return array(
					'ok'         => false,
					'message'    => __( 'PHP Memcached extension is not installed on this server.', 'web-barracks-speed-engine' ),
					'latency_ms' => 0,
				);
			}

			try {
				$m = new \Memcached();
				$m->addServer( $host, (int) $port );
				$stats = $m->getStats();
				$key   = $host . ':' . $port;

				if ( empty( $stats[ $key ] ) || -1 === $stats[ $key ]['pid'] ) {
					/* translators: 1: host name, 2: port number */
					$msg = sprintf( __( 'Could not connect to Memcached server at %1$s:%2$d', 'web-barracks-speed-engine' ), $host, $port );
					return array(
						'ok'         => false,
						'message'    => $msg,
						'latency_ms' => 0,
					);
				}

				$latency = round( ( microtime( true ) - $start ) * 1000, 2 );

				/* translators: 1: host name, 2: port number, 3: latency in milliseconds */
				$msg = sprintf( __( 'Connection to Memcached at %1$s:%2$d succeeded! (Latency: %3$sms)', 'web-barracks-speed-engine' ), $host, $port, $latency );
				return array(
					'ok'         => true,
					'message'    => $msg,
					'latency_ms' => $latency,
				);
			} catch ( \Exception $e ) {
				return array(
					'ok'         => false,
					'message'    => $e->getMessage(),
					'latency_ms' => 0,
				);
			}
		}

		return array(
			'ok'         => false,
			'message'    => __( 'Unknown object cache method.', 'web-barracks-speed-engine' ),
			'latency_ms' => 0,
		);
	}
}
