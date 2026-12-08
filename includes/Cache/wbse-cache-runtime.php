<?php
/**
 * Shared page-cache decisions for the drop-in and the plugin.
 *
 * This file has no WordPress calls so it can run from advanced-cache.php.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Cache;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( __NAMESPACE__ . '\\wbse_cache_builtin_paths' ) ) {
	/**
	 * Paths that are never stored.
	 *
	 * @return string[]
	 */
	function wbse_cache_builtin_paths() {
		return array(
			'wp-admin',
			'wp-login.php',
			'wp-cron.php',
			'xmlrpc.php',
			'wp-json',
			'wp-comments-post.php',
			'admin-ajax.php',
			'cart',
			'checkout',
			'my-account',
			'wc-api',
		);
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\wbse_cache_builtin_cookies' ) ) {
	/**
	 * Cookie prefixes that mark a private response.
	 *
	 * @return string[]
	 */
	function wbse_cache_builtin_cookies() {
		return array(
			'wordpress_logged_in_',
			'wordpress_sec_',
			'wp-postpass_',
			'comment_author_',
			'woocommerce_items_in_cart',
			'woocommerce_cart_hash',
			'wp_woocommerce_session_',
		);
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\wbse_cache_sensitive_query_keys' ) ) {
	/**
	 * Query keys that select a private or one-off response.
	 *
	 * @return string[]
	 */
	function wbse_cache_sensitive_query_keys() {
		return array(
			's',
			'p',
			'page_id',
			'preview',
			'preview_id',
			'preview_nonce',
			'customizer',
			'customize_changeset_uuid',
			'customize_messenger_channel',
			'rest_route',
			'doing_wp_cron',
			'add-to-cart',
			'removed_item',
			'wc-ajax',
			'nonce',
			'_wpnonce',
		);
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\wbse_cache_normalize_path' ) ) {
	/**
	 * Reduce a URL path to a safe slash-separated form.
	 *
	 * @param string $path Raw path.
	 * @return string Empty when the path is unsafe.
	 */
	function wbse_cache_normalize_path( $path ) {
		$path = str_replace( '\\', '/', (string) $path );
		$path = rawurldecode( $path );

		if ( strlen( $path ) > 2048 || false !== strpos( $path, "\0" ) ) {
			return '';
		}

		$path     = preg_replace( '#/+#', '/', $path );
		$segments = explode( '/', (string) $path );
		$safe     = array();

		foreach ( $segments as $segment ) {
			if ( '' === $segment || '.' === $segment ) {
				continue;
			}

			if ( '..' === $segment ) {
				return '';
			}

			$safe[] = $segment;
		}

		return '/' . implode( '/', $safe );
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\wbse_cache_path_matches' ) ) {
	/**
	 * Whether a normalized path hits a rejection rule.
	 *
	 * @param string $path Normalized path.
	 * @param string $rule User or built-in rule.
	 * @return bool
	 */
	function wbse_cache_path_matches( $path, $rule ) {
		$rule = trim( str_replace( '\\', '/', (string) $rule ) );
		$rule = trim( $rule, '/' );

		if ( '' === $rule || strlen( $rule ) > 200 || false !== strpos( $rule, '..' ) ) {
			return false;
		}

		$haystack = trim( (string) $path, '/' );

		if ( $haystack === $rule ) {
			return true;
		}

		return false !== strpos( '/' . $haystack . '/', '/' . $rule . '/' );
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\wbse_cache_same_origin' ) ) {
	/**
	 * Whether a URL has the same scheme, host, and port as the site.
	 *
	 * @param string $url Candidate URL.
	 * @param string $home Site home URL.
	 * @return bool
	 */
	function wbse_cache_same_origin( $url, $home ) {
		$url_parts  = wp_parse_url_fallback( $url );
		$home_parts = wp_parse_url_fallback( $home );

		if ( ! is_array( $url_parts ) || ! is_array( $home_parts ) ) {
			return false;
		}

		$home_host = strtolower( (string) ( $home_parts['host'] ?? '' ) );
		$host      = strtolower( (string) ( $url_parts['host'] ?? '' ) );

		if ( '' === $home_host || $host !== $home_host ) {
			return false;
		}

		$scheme      = strtolower( (string) ( $url_parts['scheme'] ?? '' ) );
		$home_scheme = strtolower( (string) ( $home_parts['scheme'] ?? '' ) );

		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || $scheme !== $home_scheme ) {
			return false;
		}

		if ( ! empty( $url_parts['user'] ) || ! empty( $url_parts['pass'] ) ) {
			return false;
		}

		$default    = 'https' === $scheme ? 443 : 80;
		$url_port   = isset( $url_parts['port'] ) ? (int) $url_parts['port'] : $default;
		$home_port  = isset( $home_parts['port'] ) ? (int) $home_parts['port'] : $default;

		return $url_port === $home_port;
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\wp_parse_url_fallback' ) ) {
	/**
	 * Parse a URL without requiring WordPress.
	 *
	 * @param string $url URL.
	 * @return array<string, mixed>|false
	 */
	function wp_parse_url_fallback( $url ) {
		if ( function_exists( 'wp_parse_url' ) ) {
			$parsed = wp_parse_url( $url );
			return is_array( $parsed ) ? $parsed : false;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Fallback parser when WordPress is not yet loaded in dropin.
		$parsed = parse_url( (string) $url );

		return is_array( $parsed ) ? $parsed : false;
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\wbse_cache_server_from_url' ) ) {
	/**
	 * Build the request fields used to address one public URL.
	 *
	 * @param string $url Absolute URL.
	 * @return array<string, string>
	 */
	function wbse_cache_server_from_url( $url ) {
		$parts  = wp_parse_url_fallback( $url );
		$scheme = strtolower( (string) ( $parts['scheme'] ?? 'http' ) );
		$host   = strtolower( (string) ( $parts['host'] ?? '' ) );

		if ( ! empty( $parts['port'] ) ) {
			$host .= ':' . (int) $parts['port'];
		}

		$path  = (string) ( $parts['path'] ?? '/' );
		$query = isset( $parts['query'] ) ? '?' . $parts['query'] : '';

		return array(
			'REQUEST_METHOD' => 'GET',
			'HTTP_HOST'      => $host,
			'REQUEST_URI'    => $path . $query,
			'HTTPS'          => 'https' === $scheme ? 'on' : 'off',
		);
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\wbse_cache_decision' ) ) {
	/**
	 * Decide whether this request may be stored and where the file would live.
	 *
	 * @param array<string, mixed> $server Request server values.
	 * @param array<string, mixed> $cookies Request cookies.
	 * @param array<string, mixed> $config Cache config.
	 * @return array{cacheable: bool, reason: string, relative: string}
	 */
	function wbse_cache_decision( array $server, array $cookies, array $config ) {
		$empty = array(
			'cacheable' => false,
			'reason'    => 'rejected',
			'relative'  => '',
		);

		$method = strtoupper( (string) ( $server['REQUEST_METHOD'] ?? '' ) );

		if ( 'GET' !== $method ) {
			$empty['reason'] = 'method';
			return $empty;
		}

		if ( ! empty( $server['HTTP_AUTHORIZATION'] ) ) {
			$empty['reason'] = 'authorization';
			return $empty;
		}

		if ( ! empty( $config['extra_ua'] ) && is_array( $config['extra_ua'] ) ) {
			$ua = (string) ( $server['HTTP_USER_AGENT'] ?? '' );
			foreach ( $config['extra_ua'] as $rejected_ua ) {
				if ( '' !== $rejected_ua && false !== stripos( $ua, (string) $rejected_ua ) ) {
					$empty['reason'] = 'user_agent';
					return $empty;
				}
			}
		}

		$host = strtolower( (string) ( $server['HTTP_HOST'] ?? '' ) );
		$host = preg_replace( '/[^a-z0-9.:-]/', '', $host );

		if ( ! is_string( $host ) || '' === $host || false !== strpos( $host, '..' ) ) {
			$empty['reason'] = 'host';
			return $empty;
		}

		$uri   = (string) ( $server['REQUEST_URI'] ?? '/' );
		$parts = wp_parse_url_fallback( $uri );
		$path  = wbse_cache_normalize_path( is_array( $parts ) ? (string) ( $parts['path'] ?? '/' ) : '/' );

		if ( '' === $path ) {
			$empty['reason'] = 'path';
			return $empty;
		}

		$rules = wbse_cache_builtin_paths();

		if ( ! empty( $config['extra_paths'] ) && is_array( $config['extra_paths'] ) ) {
			$rules = array_merge( $rules, $config['extra_paths'] );
		}

		foreach ( $rules as $rule ) {
			if ( wbse_cache_path_matches( $path, (string) $rule ) ) {
				$empty['reason'] = 'sensitive_path';
				return $empty;
			}
		}

		$query = array();

		if ( is_array( $parts ) && ! empty( $parts['query'] ) ) {
			parse_str( (string) $parts['query'], $query );
		}

		if ( ! is_array( $query ) ) {
			$query = array();
		}

		foreach ( $query as $value ) {
			if ( is_array( $value ) ) {
				$empty['reason'] = 'query';
				return $empty;
			}
		}

		$sensitive = array_fill_keys( wbse_cache_sensitive_query_keys(), true );

		foreach ( array_keys( $query ) as $name ) {
			if ( isset( $sensitive[ strtolower( (string) $name ) ] ) ) {
				$empty['reason'] = 'sensitive_query';
				return $empty;
			}
		}

		$ignored = array();

		if ( ! empty( $config['ignored_query'] ) && is_array( $config['ignored_query'] ) ) {
			foreach ( $config['ignored_query'] as $name ) {
				$ignored[ strtolower( (string) $name ) ] = true;
			}
		}

		$ignored['wbse_bypass'] = true;
		$remaining              = array();

		foreach ( $query as $name => $value ) {
			$key = strtolower( (string) $name );

			if ( isset( $ignored[ $key ] ) || 0 === strpos( $key, 'utm_' ) ) {
				continue;
			}

			$remaining[ $key ] = (string) $value;
		}

		if ( $remaining && empty( $config['cache_with_query'] ) ) {
			$empty['reason'] = 'query';
			return $empty;
		}

		ksort( $remaining );
		$query_string = $remaining ? http_build_query( $remaining, '', '&', PHP_QUERY_RFC3986 ) : '';

		$prefixes = wbse_cache_builtin_cookies();

		if ( ! empty( $config['extra_cookies'] ) && is_array( $config['extra_cookies'] ) ) {
			$prefixes = array_merge( $prefixes, $config['extra_cookies'] );
		}

		foreach ( array_keys( $cookies ) as $cookie_name ) {
			foreach ( $prefixes as $prefix ) {
				$prefix = (string) $prefix;

				if ( '' !== $prefix && 0 === stripos( (string) $cookie_name, $prefix ) ) {
					$empty['reason'] = 'cookie';
					return $empty;
				}
			}
		}

		$variant = 'all';

		if ( ! empty( $config['mobile'] ) ) {
			$agent = (string) ( $server['HTTP_USER_AGENT'] ?? '' );

			if ( preg_match( '/Mobile|Android|iPhone|iPad/i', $agent ) ) {
				$variant = 'mobile';
			}
		}

		$https     = ! empty( $server['HTTPS'] ) && 'off' !== strtolower( (string) $server['HTTPS'] );
		$scheme    = $https || ( isset( $server['SERVER_PORT'] ) && 443 === (int) $server['SERVER_PORT'] ) ? 'https' : 'http';
		$dir_host  = strstr( $host, ':', true );
		$dir_host  = is_string( $dir_host ) && '' !== $dir_host ? $dir_host : $host;
		$dir_host  = preg_replace( '/[^a-z0-9.-]/', '', $dir_host );
		$identity  = $scheme . '|' . $host . '|' . $variant . '|' . $path . '|' . $query_string;
		$file_name = substr( hash( 'sha256', $identity ), 0, 32 ) . '.html';

		if ( ! is_string( $dir_host ) || '' === $dir_host ) {
			$empty['reason'] = 'host';
			return $empty;
		}

		return array(
			'cacheable' => true,
			'reason'    => 'public',
			'relative'  => 'pages/' . $dir_host . '/' . $scheme . '/' . $variant . '/' . $file_name,
		);
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\wbse_cache_stamp' ) ) {
	/**
	 * Prefix HTML with the time it was stored.
	 *
	 * @param string $html Page HTML.
	 * @param int    $generated Unix time.
	 * @return string
	 */
	function wbse_cache_stamp( $html, $generated ) {
		$generated = (int) $generated;

		if ( $generated < 1 ) {
			return '';
		}

		return '<!-- wbse-cache ' . $generated . " -->\n" . (string) $html;
	}
}

if ( ! function_exists( __NAMESPACE__ . '\\wbse_cache_open' ) ) {
	/**
	 * Return a stored payload when its stamp is still inside the lifetime.
	 *
	 * @param string $payload File contents.
	 * @param int    $lifetime Lifetime in seconds.
	 * @param int    $now Current unix time.
	 * @return string|null
	 */
	function wbse_cache_open( $payload, $lifetime, $now ) {
		if ( ! is_string( $payload ) || ! preg_match( '/^<!-- wbse-cache (\d+) -->\n/', $payload, $matches ) ) {
			return null;
		}

		$generated = (int) $matches[1];
		$lifetime  = (int) $lifetime;
		$now       = (int) $now;

		if ( $lifetime < 60 || $generated < 1 || $generated > ( $now + 60 ) ) {
			return null;
		}

		if ( ( $generated + $lifetime ) < $now ) {
			return null;
		}

		return $payload;
	}
}
