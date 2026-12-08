<?php
/**
 * Cloudflare cache purge integration.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\CDN;

defined( 'ABSPATH' ) || exit;

/**
 * Handles communication with Cloudflare API to purge cache.
 */
class Cloudflare {

	/**
	 * Purge Cloudflare edge cache.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return array{success: bool, message: string}
	 */
	public static function purge_cache( array $settings ) {
		$zone_id = trim( (string) ( $settings['cloudflare_zone_id'] ?? '' ) );
		$token   = trim( (string) ( $settings['cloudflare_api_token'] ?? '' ) );
		$email   = trim( (string) ( $settings['cloudflare_email'] ?? '' ) );

		if ( '' === $zone_id || '' === $token ) {
			return array(
				'success' => false,
				'message' => __( 'Cloudflare Zone ID and API Token are required.', 'web-barracks-speed-engine' ),
			);
		}

		$url = 'https://api.cloudflare.com/client/v4/zones/' . rawurlencode( $zone_id ) . '/purge_cache';

		$headers = array(
			'Content-Type' => 'application/json',
		);

		if ( '' !== $email ) {
			$headers['X-Auth-Email'] = $email;
			$headers['X-Auth-Key']   = $token;
		} else {
			$headers['Authorization'] = 'Bearer ' . $token;
		}

		$response = wp_remote_post(
			$url,
			array(
				'method'  => 'POST',
				'headers' => $headers,
				'body'    => wp_json_encode( array( 'purge_everything' => true ) ),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => $response->get_error_message(),
			);
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 === $code && ! empty( $body['success'] ) ) {
			return array(
				'success' => true,
				'message' => __( 'Cloudflare cache purged successfully.', 'web-barracks-speed-engine' ),
			);
		}

		$err_msg = __( 'Cloudflare API error.', 'web-barracks-speed-engine' );
		if ( ! empty( $body['errors'][0]['message'] ) ) {
			$err_msg = (string) $body['errors'][0]['message'];
		}

		return array(
			'success' => false,
			'message' => $err_msg,
		);
	}
}
