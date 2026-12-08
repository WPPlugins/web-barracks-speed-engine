<?php
/**
 * Response headers for public cached HTML.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Cache;

defined( 'ABSPATH' ) || exit;

/**
 * Marks a public HTML response without asking browsers to keep it.
 */
class Headers {

	/**
	 * Send cache headers when the response is public HTML.
	 *
	 * Browsers are told to revalidate. The disk cache is what serves repeats.
	 *
	 * @param string $state HIT or MISS.
	 * @return void
	 */
	public static function send( $state ) {
		if ( headers_sent() ) {
			return;
		}

		$state = 'HIT' === $state ? 'HIT' : 'MISS';

		header( 'Cache-Control: public, max-age=0, must-revalidate' );
		header( 'X-WBSE-Cache: ' . $state );
		header( 'X-Content-Type-Options: nosniff' );
	}
}
