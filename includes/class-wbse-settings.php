<?php
/**
 * Validated plugin settings.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes the single wbse_settings option.
 */
class Settings {

	/**
	 * Option name.
	 */
	const OPTION_KEY = 'wbse_settings';

	/**
	 * Installed plugin version option.
	 */
	const VERSION_KEY = 'wbse_version';

	/**
	 * Settings document version accepted by import.
	 */
	const SCHEMA_VERSION = 1;

	/**
	 * In-memory cache for sanitized settings.
	 *
	 * @var array<string, mixed>|null
	 */
	private $cache = null;

	/**
	 * Flags that change front-end markup.
	 *
	 * @return string[]
	 */
	/**
	 * Flags that change front-end markup.
	 *
	 * @return string[]
	 */
	public static function optimizer_keys() {
		return array(
			'html_minify',
			'css_minify',
			'css_combine',
			'critical_css',
			'font_swap',
			'js_minify',
			'js_combine',
			'js_defer',
			'js_delay',
			'remove_query_strings',
			'lazyload_images',
			'lazyload_iframes',
			'image_dimensions',
			'webp_replacement',
			'instant_page',
			'disable_emojis',
			'disable_embeds',
			'clean_header_bloat',
			'browser_cache',
			'gzip_compression',
			'object_cache',
			'dns_prefetch',
			'preconnect',
			'font_preload',
			'cdn_enabled',
		);
	}

	/**
	 * Default values. These do not change the front end.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'schema_version'           => self::SCHEMA_VERSION,
			'debug_logging'            => false,
			'remove_data_on_uninstall' => false,
			'safe_mode'                => false,
			'safe_mode_snapshot'       => array(),
			'active_preset'            => 'custom',
			'page_cache'               => false,
			'cache_mobile'             => false,
			'cache_logged_in'          => false,
			'cache_with_query'         => false,
			'cache_rest'               => false,
			'cache_feed'               => false,
			'cache_login'              => false,
			'cache_lifetime_hours'     => 10,
			'cache_ttl_front'          => 604800,
			'cache_ttl_feed'           => 3600,
			'cache_ttl_404'            => 3600,
			'purge_front_page'         => true,
			'purge_home_page'          => true,
			'purge_post_type'          => true,
			'purge_archive'            => true,
			'purge_term'               => true,
			'purge_on_upgrade'         => true,
			'preload_enabled'          => false,
			'preload_interval_minutes' => 60,
			'preload_batch'            => 5,
			'instant_page'             => false,
			'cache_reject_paths'       => '',
			'cache_reject_cookies'     => '',
			'cache_reject_ua'          => '',
			'ignored_query_args'       => "utm_source\nutm_medium\nutm_campaign\nutm_term\nutm_content\nfbclid\ngclid\ngclsrc\nmsclkid\nmc_cid\nmc_eid\n_ga\n_gl",
			'browser_cache'            => false,
			'browser_cache_ttl'        => 365,
			'gzip_compression'         => false,
			'object_cache'             => false,
			'object_cache_method'      => 'redis',
			'object_cache_host'        => '127.0.0.1',
			'object_cache_port'        => 6379,
			'object_cache_password'    => '',
			'object_cache_db'          => 0,
			'html_minify'              => false,
			'css_minify'               => false,
			'css_combine'              => false,
			'critical_css'             => false,
			'font_swap'                => false,
			'js_minify'                => false,
			'js_combine'               => false,
			'js_defer'                 => false,
			'js_delay'                 => false,
			'delay_js_timeout'         => 5,
			'remove_query_strings'     => false,
			'lazyload_images'          => false,
			'lazyload_iframes'         => false,
			'image_dimensions'         => false,
			'webp_replacement'         => false,
			'exclude_lazyload'         => '',
			'disable_emojis'           => false,
			'disable_embeds'           => false,
			'clean_header_bloat'       => false,
			'heartbeat_admin'          => 'default',
			'heartbeat_editor'         => 'default',
			'heartbeat_frontend'       => 'disable',
			'dns_prefetch'             => false,
			'preconnect'               => false,
			'font_preload'             => false,
			'exclude_css'              => '',
			'exclude_js'               => '',
			'exclude_inline_js'        => '',
			'exclude_urls'             => '',
			'delay_js_list'            => '',
			'hint_hosts'               => '',
			'preload_fonts'            => '',
			'cdn_enabled'              => false,
			'cdn_url'                  => '',
			'cdn_includes'             => "wp-content\nwp-includes",
			'cdn_excludes'             => '.php',
			'cloudflare_enabled'       => false,
			'cloudflare_zone_id'       => '',
			'cloudflare_api_token'     => '',
			'cloudflare_email'         => '',
			'db_auto_clean'            => false,
			'pagespeed_api_key'        => '',
			'insights_cache_ttl'       => 7,
			'insights_auto_discover'   => true,
		);
	}

	/**
	 * Keys this version understands.
	 *
	 * @return string[]
	 */
	public static function known_keys() {
		return array_keys( self::defaults() );
	}

	/**
	 * Sanitized settings, with defaults for anything missing or invalid.
	 *
	 * @return array<string, mixed>
	 */
	public function all() {
		if ( null !== $this->cache ) {
			return $this->cache;
		}

		$stored = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$this->cache = $this->sanitize( $stored );

		return $this->cache;
	}

	/**
	 * Invalidate in-memory settings cache.
	 *
	 * @return void
	 */
	public function clear_cache() {
		$this->cache = null;
	}

	/**
	 * One setting value.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public function get( $key ) {
		$settings = $this->all();

		if ( ! array_key_exists( $key, $settings ) ) {
			return null;
		}

		return $settings[ $key ];
	}

	/**
	 * Whether safe mode is off.
	 *
	 * Callers still check each feature flag. Safe mode is an additional pause.
	 *
	 * @return bool
	 */
	public function front_features_enabled() {
		return ! $this->get( 'safe_mode' );
	}

	/**
	 * Replace settings with a sanitized payload.
	 *
	 * @param array<string, mixed> $input Raw input.
	 * @return array<string, mixed>
	 */
	public function update( array $input ) {
		$previous    = $this->all();
		$clean       = self::apply_safe_mode_transition( $this->sanitize( $input ), $previous );
		update_option( self::OPTION_KEY, $clean, true );
		$this->cache = $clean;

		return $clean;
	}

	/**
	 * Restore defaults.
	 *
	 * @return array<string, mixed>
	 */
	public function reset() {
		$defaults    = self::defaults();
		update_option( self::OPTION_KEY, $defaults, true );
		$this->cache = $defaults;

		return $defaults;
	}

	/**
	 * Document exported to JSON.
	 *
	 * @return array<string, mixed>
	 */
	public function export_payload() {
		return $this->all();
	}

	/**
	 * Validate an imported document without writing it.
	 *
	 * @param mixed $payload Decoded JSON.
	 * @return array{ok: bool, error: string, settings: array<string, mixed>}
	 */
	public function validate_import( $payload ) {
		$empty = array(
			'ok'       => false,
			'error'    => 'import_invalid',
			'settings' => array(),
		);

		if ( ! is_array( $payload ) ) {
			return $empty;
		}

		if ( ! isset( $payload['schema_version'] ) || (int) $payload['schema_version'] !== self::SCHEMA_VERSION ) {
			$empty['error'] = 'import_schema';
			return $empty;
		}

		return array(
			'ok'       => true,
			'error'    => '',
			'settings' => $this->sanitize( $payload ),
		);
	}

	/**
	 * Keep known keys and coerce their types. Unknown keys are discarded.
	 *
	 * @param array<string, mixed> $input Raw values.
	 * @return array<string, mixed>
	 */
	public function sanitize( array $input ) {
		$clean = self::defaults();

		$bool_keys = array(
			'debug_logging',
			'remove_data_on_uninstall',
			'safe_mode',
			'page_cache',
			'cache_mobile',
			'cache_logged_in',
			'cache_with_query',
			'cache_rest',
			'cache_feed',
			'cache_login',
			'purge_front_page',
			'purge_home_page',
			'purge_post_type',
			'purge_archive',
			'purge_term',
			'purge_on_upgrade',
			'preload_enabled',
			'instant_page',
			'browser_cache',
			'gzip_compression',
			'object_cache',
			'critical_css',
			'remove_query_strings',
			'cloudflare_enabled',
			'db_auto_clean',
			'insights_auto_discover',
		);

		foreach ( $bool_keys as $key ) {
			$clean[ $key ] = self::to_bool( $input[ $key ] ?? false );
		}

		foreach ( self::optimizer_keys() as $key ) {
			$clean[ $key ] = self::to_bool( $input[ $key ] ?? false );
		}

		$preset = sanitize_key( $input['active_preset'] ?? 'custom' );
		$clean['active_preset'] = in_array( $preset, array( 'custom', 'basic', 'balanced', 'aggressive' ), true ) ? $preset : 'custom';

		$hb_admin    = sanitize_key( $input['heartbeat_admin'] ?? 'default' );
		$hb_editor   = sanitize_key( $input['heartbeat_editor'] ?? 'default' );
		$hb_frontend = sanitize_key( $input['heartbeat_frontend'] ?? 'disable' );
		$clean['heartbeat_admin']    = in_array( $hb_admin, array( 'default', 'reduce', 'disable' ), true ) ? $hb_admin : 'default';
		$clean['heartbeat_editor']   = in_array( $hb_editor, array( 'default', 'reduce', 'disable' ), true ) ? $hb_editor : 'default';
		$clean['heartbeat_frontend'] = in_array( $hb_frontend, array( 'default', 'reduce', 'disable' ), true ) ? $hb_frontend : 'disable';

		$clean['cdn_url']              = esc_url_raw( trim( (string) ( $input['cdn_url'] ?? '' ) ) );
		$clean['cloudflare_zone_id']   = sanitize_text_field( trim( (string) ( $input['cloudflare_zone_id'] ?? '' ) ) );
		$clean['cloudflare_api_token'] = sanitize_text_field( trim( (string) ( $input['cloudflare_api_token'] ?? '' ) ) );
		$clean['cloudflare_email']     = sanitize_email( trim( (string) ( $input['cloudflare_email'] ?? '' ) ) );

		$clean['pagespeed_api_key']    = sanitize_text_field( trim( (string) ( $input['pagespeed_api_key'] ?? '' ) ) );
		$clean['insights_cache_ttl']   = self::to_int( $input['insights_cache_ttl'] ?? 7, 7, 1, 90 );

		$clean['cache_lifetime_hours']     = self::to_int( $input['cache_lifetime_hours'] ?? 10, 10, 1, 168 );
		$clean['cache_ttl_front']          = self::to_int( $input['cache_ttl_front'] ?? 604800, 604800, 300, 2592000 );
		$clean['cache_ttl_feed']           = self::to_int( $input['cache_ttl_feed'] ?? 3600, 3600, 0, 86400 );
		$clean['cache_ttl_404']            = self::to_int( $input['cache_ttl_404'] ?? 3600, 3600, 0, 86400 );
		$clean['browser_cache_ttl']        = self::to_int( $input['browser_cache_ttl'] ?? 365, 365, 1, 730 );
		$clean['delay_js_timeout']         = self::to_int( $input['delay_js_timeout'] ?? 5, 5, 1, 30 );

		$method = sanitize_key( $input['object_cache_method'] ?? 'redis' );
		$clean['object_cache_method']      = in_array( $method, array( 'redis', 'memcached' ), true ) ? $method : 'redis';
		$clean['object_cache_host']        = sanitize_text_field( trim( (string) ( $input['object_cache_host'] ?? '127.0.0.1' ) ) );
		$clean['object_cache_port']        = self::to_int( $input['object_cache_port'] ?? 6379, 6379, 1, 65535 );
		$clean['object_cache_password']    = sanitize_text_field( trim( (string) ( $input['object_cache_password'] ?? '' ) ) );
		$clean['object_cache_db']          = self::to_int( $input['object_cache_db'] ?? 0, 0, 0, 15 );

		$clean['preload_interval_minutes'] = self::to_int( $input['preload_interval_minutes'] ?? 60, 60, 15, 1440 );
		$clean['preload_batch']            = self::to_int( $input['preload_batch'] ?? 5, 5, 1, 25 );
		$clean['cache_reject_paths']       = self::match_lines( $input['cache_reject_paths'] ?? '', '#^/?[A-Za-z0-9._~%/-]{1,180}$#' );
		$clean['cache_reject_cookies']     = self::match_lines( $input['cache_reject_cookies'] ?? '', '#^[A-Za-z0-9_-]{2,80}$#' );
		$clean['cache_reject_ua']          = self::match_lines( $input['cache_reject_ua'] ?? '', '#^[A-Za-z0-9._~%/-]{2,80}$#' );
		$clean['ignored_query_args']       = self::match_lines( $input['ignored_query_args'] ?? $clean['ignored_query_args'], '#^[A-Za-z0-9_-]{1,80}$#' );
		$clean['exclude_css']              = self::match_lines( $input['exclude_css'] ?? '', '#^[^\s<>]{2,180}$#' );
		$clean['exclude_js']               = self::match_lines( $input['exclude_js'] ?? '', '#^[^\s<>]{2,180}$#' );
		$clean['exclude_inline_js']        = self::match_lines( $input['exclude_inline_js'] ?? '', '#^[^\r\n<>]{2,120}$#' );
		$clean['exclude_urls']             = self::match_lines( $input['exclude_urls'] ?? '', '#^/?[A-Za-z0-9._~%/?=&-]{1,180}$#' );
		$clean['delay_js_list']            = self::match_lines( $input['delay_js_list'] ?? '', '#^[^\s<>]{3,80}$#' );
		$clean['exclude_lazyload']         = self::match_lines( $input['exclude_lazyload'] ?? '', '#^[^\s<>]{2,180}$#' );
		$clean['hint_hosts']               = self::match_lines( $input['hint_hosts'] ?? '', '#^(?!.*\.\.)[A-Za-z0-9.-]{3,253}$#' );
		$clean['preload_fonts']            = self::match_lines( $input['preload_fonts'] ?? '', '#^(?:https://[A-Za-z0-9.-]+(?:\:[0-9]+)?/|/)[A-Za-z0-9._~%/-]+\.(?:woff2?|ttf|otf)$#i' );
		$clean['cdn_includes']             = self::match_lines( $input['cdn_includes'] ?? "wp-content\nwp-includes", '#^[A-Za-z0-9._~%/-]{2,80}$#' );
		$clean['cdn_excludes']             = self::match_lines( $input['cdn_excludes'] ?? '.php', '#^[^\s<>]{2,80}$#' );
		$clean['safe_mode_snapshot']       = self::sanitize_snapshot( $input['safe_mode_snapshot'] ?? array() );
		$clean['schema_version']           = self::SCHEMA_VERSION;

		return $clean;
	}

	/**
	 * Remember optimizer flags when safe mode turns on, and restore them when it turns off.
	 *
	 * @param array<string, mixed> $clean Sanitized input.
	 * @param array<string, mixed> $previous Previously stored settings.
	 * @return array<string, mixed>
	 */
	public static function apply_safe_mode_transition( array $clean, array $previous ) {
		$was  = ! empty( $previous['safe_mode'] );
		$now  = ! empty( $clean['safe_mode'] );
		$keys = self::optimizer_keys();

		if ( $now && ! $was ) {
			$snapshot = self::sanitize_snapshot( $clean['safe_mode_snapshot'] ?? array() );
			$remember = false;

			foreach ( $snapshot as $enabled ) {
				if ( $enabled ) {
					$remember = true;
					break;
				}
			}

			if ( ! $remember ) {
				$snapshot = array();
				foreach ( $keys as $key ) {
					$snapshot[ $key ] = ! empty( $clean[ $key ] );
				}
			}

			$clean['safe_mode_snapshot'] = $snapshot;

			foreach ( $keys as $key ) {
				$clean[ $key ] = false;
			}

			return $clean;
		}

		if ( ! $now && $was ) {
			$snapshot = self::sanitize_snapshot( $previous['safe_mode_snapshot'] ?? array() );

			foreach ( $keys as $key ) {
				$clean[ $key ] = ! empty( $snapshot[ $key ] );
			}

			$clean['safe_mode_snapshot'] = array();
			return $clean;
		}

		if ( $now && $was ) {
			$clean['safe_mode_snapshot'] = self::sanitize_snapshot( $previous['safe_mode_snapshot'] ?? array() );

			foreach ( $keys as $key ) {
				$clean[ $key ] = false;
			}

			return $clean;
		}

		$clean['safe_mode_snapshot'] = array();

		return $clean;
	}

	/**
	 * Whether file-optimization output changed.
	 *
	 * @param array<string, mixed> $before Previous settings.
	 * @param array<string, mixed> $after New settings.
	 * @return bool
	 */
	public static function output_differs( array $before, array $after ) {
		foreach ( self::optimizer_keys() as $key ) {
			if ( ! empty( $before[ $key ] ) !== ! empty( $after[ $key ] ) ) {
				return true;
			}
		}

		$list_keys = array( 'exclude_css', 'exclude_js', 'exclude_inline_js', 'exclude_urls', 'delay_js_list', 'exclude_lazyload', 'hint_hosts', 'preload_fonts', 'cdn_url', 'cdn_includes', 'cdn_excludes' );

		foreach ( $list_keys as $key ) {
			if ( (string) ( $before[ $key ] ?? '' ) !== (string) ( $after[ $key ] ?? '' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Split a textarea into unique lines.
	 *
	 * @param mixed $value Raw value.
	 * @return string[]
	 */
	public static function lines( $value ) {
		if ( is_array( $value ) ) {
			$value = implode( "\n", $value );
		}

		$value = str_replace( array( "\r\n", "\r" ), "\n", (string) $value );
		$lines = array();

		foreach ( explode( "\n", $value ) as $line ) {
			$line = trim( wp_strip_all_tags( $line ) );

			if ( '' === $line ) {
				continue;
			}

			$lines[] = $line;
		}

		return array_values( array_unique( $lines ) );
	}

	/**
	 * Accept only real booleans and the form value "1".
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	public static function to_bool( $value ) {
		return true === $value || 1 === $value || '1' === $value;
	}

	/**
	 * Accept an integer inside a range.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $default Value used when the input is not an integer.
	 * @param int   $min Minimum.
	 * @param int   $max Maximum.
	 * @return int
	 */
	public static function to_int( $value, $default, $min, $max ) {
		$valid = is_int( $value ) || ( is_string( $value ) && 1 === preg_match( '/^-?\d+$/', $value ) );

		if ( ! $valid ) {
			return (int) $default;
		}

		$number = (int) $value;

		if ( $number < $min ) {
			return (int) $min;
		}

		if ( $number > $max ) {
			return (int) $max;
		}

		return $number;
	}

	/**
	 * Keep lines that match a pattern.
	 *
	 * @param mixed  $value Raw value.
	 * @param string $pattern Expression.
	 * @return string
	 */
	private static function match_lines( $value, $pattern ) {
		$kept = array();

		foreach ( array_slice( self::lines( $value ), 0, 50 ) as $line ) {
			if ( strlen( $line ) > 200 ) {
				continue;
			}

			if ( 1 === preg_match( $pattern, $line ) ) {
				$kept[] = $line;
			}
		}

		return implode( "\n", $kept );
	}

	/**
	 * Keep a snapshot of optimizer booleans.
	 *
	 * @param mixed $value Raw snapshot.
	 * @return array<string, bool>
	 */
	private static function sanitize_snapshot( $value ) {
		$snapshot = array();

		if ( ! is_array( $value ) ) {
			return $snapshot;
		}

		foreach ( self::optimizer_keys() as $key ) {
			$snapshot[ $key ] = self::to_bool( $value[ $key ] ?? false );
		}

		return $snapshot;
	}
}
