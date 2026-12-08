<?php
/**
 * Front-end hooks that are not part of the HTML buffer.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Optimization;

use WebBarracks\SpeedEngine\Contracts\ModuleInterface;
use WebBarracks\SpeedEngine\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Emoji removal and resource hints.
 */
class FrontEnd implements ModuleInterface {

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
		return 'front-end';
	}

	/**
	 * Human-readable module name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return __( 'Front-End Optimizer & Hints', 'web-barracks-speed-engine' );
	}

	/**
	 * Whether front-end optimization is enabled.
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
			'disable_emojis' => (bool) $this->settings->get( 'disable_emojis', false ),
		);
	}

	/**
	 * Attach front-end hooks. Each callback checks its own flag.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'maybe_disable_emojis' ) );
		add_action( 'wp_head', array( $this, 'hints' ), 2 );
	}

	/**
	 * Remove the front-end emoji assets when that option is on.
	 *
	 * @return void
	 */
	public function maybe_disable_emojis() {
		$settings = $this->settings->all();

		if ( ! empty( $settings['safe_mode'] ) || empty( $settings['disable_emojis'] ) ) {
			return;
		}

		$disable = (bool) apply_filters( 'wbse_enable_disable_emojis', true );

		if ( ! $disable ) {
			return;
		}

		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		add_filter( 'emoji_svg_url', '__return_false' );
	}

	/**
	 * Print user-listed connection and font hints.
	 *
	 * @return void
	 */
	public function hints() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		$markup = ResourceHints::markup( $this->settings->all(), home_url( '/' ) );
		$markup = (string) apply_filters( 'wbse_resource_hints_markup', $markup );

		if ( '' === $markup ) {
			return;
		}

		echo $markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hosts and URLs are validated before markup is built.
	}
}
