<?php
/**
 * CDN asset URL rewriter.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\CDN;

use WebBarracks\SpeedEngine\Contracts\ModuleInterface;
use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Rewrites static resource URLs to the configured CDN hostname.
 */
class CdnManager implements ModuleInterface {

	/**
	 * Settings instance.
	 *
	 * @var Settings|null
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings|null $settings Settings service.
	 */
	public function __construct( ?Settings $settings = null ) {
		$this->settings = $settings;
	}

	/**
	 * Unique module identifier.
	 *
	 * @return string
	 */
	public function get_id(): string {
		return 'cdn';
	}

	/**
	 * Human-readable module name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return __( 'CDN Integration', 'web-barracks-speed-engine' );
	}

	/**
	 * Whether CDN is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled(): bool {
		if ( ! $this->settings ) {
			return false;
		}

		$enabled = ! empty( $this->settings->get( 'cdn_enabled', false ) );

		return (bool) apply_filters( 'wbse_module_enabled_cdn', $enabled );
	}

	/**
	 * Register module hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		// Pipeline calls process() directly during buffer handling.
	}

	/**
	 * Get module settings.
	 *
	 * @return array<string, mixed>
	 */
	public function get_settings(): array {
		if ( ! $this->settings ) {
			return array();
		}

		return array(
			'enabled'  => $this->is_enabled(),
			'cdn_url'  => (string) $this->settings->get( 'cdn_url', '' ),
			'includes' => (string) $this->settings->get( 'cdn_includes', '' ),
			'excludes' => (string) $this->settings->get( 'cdn_excludes', '' ),
		);
	}

	/**
	 * Process HTML document for CDN URL rewrites.
	 *
	 * @param string               $html HTML document.
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $context Pipeline context.
	 * @return string
	 */
	public static function process( $html, array $settings, array $context ) {
		if ( empty( $settings['cdn_enabled'] ) || empty( $settings['cdn_url'] ) || ! is_string( $html ) ) {
			return $html;
		}

		$cdn_url = rtrim( (string) $settings['cdn_url'], '/' );
		$cdn_url = (string) apply_filters( 'wbse_cdn_url', $cdn_url );

		if ( '' === $cdn_url ) {
			return $html;
		}

		$site_url = rtrim( home_url( '/' ), '/' );

		// Extract included directories.
		$includes = Settings::lines( $settings['cdn_includes'] ?? "wp-content\nwp-includes" );
		if ( empty( $includes ) ) {
			$includes = array( 'wp-content', 'wp-includes' );
		}
		$includes = (array) apply_filters( 'wbse_cdn_includes', $includes );

		$excludes = Settings::lines( $settings['cdn_excludes'] ?? '.php' );
		$excludes = (array) apply_filters( 'wbse_cdn_excludes', $excludes );

		$ext_pattern = 'jpg|jpeg|png|gif|webp|avif|svg|ico|css|js|woff2?|ttf|otf|eot|mp4|webm|pdf';
		$ext_pattern = (string) apply_filters( 'wbse_cdn_file_extensions', $ext_pattern );

		foreach ( $includes as $dir ) {
			$dir = trim( $dir, '/' );
			if ( '' === $dir ) {
				continue;
			}

			// Match URLs starting with site_url / dir or root-relative / dir.
			$pattern = '/((?:href|src|srcset)=["\'])((?:' . preg_quote( $site_url, '/' ) . ')?\/' . preg_quote( $dir, '/' ) . '\/[^"\'\s>]+\.(?:' . $ext_pattern . ')(?:\?[^"\'\s>]*)?)(["\'])/i';

			$html = (string) preg_replace_callback(
				$pattern,
				static function ( $matches ) use ( $site_url, $cdn_url, $excludes ) {
					$attr_start = $matches[1];
					$url        = $matches[2];
					$attr_end   = $matches[3];

					foreach ( $excludes as $exclude ) {
						if ( '' !== $exclude && false !== stripos( $url, $exclude ) ) {
							return $matches[0];
						}
					}

					// Strip existing site_url if absolute, prepend cdn_url.
					if ( 0 === strpos( $url, $site_url ) ) {
						$rel = substr( $url, strlen( $site_url ) );
					} else {
						$rel = $url;
					}

					$new_url = $cdn_url . '/' . ltrim( $rel, '/' );
					$new_url = apply_filters( 'wbse_cdn_rewritten_url', $new_url, $url, $site_url );

					return $attr_start . esc_url( $new_url ) . $attr_end;
				},
				$html
			);
		}

		return $html;
	}
}
