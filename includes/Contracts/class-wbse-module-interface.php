<?php
/**
 * Module Interface contract.
 *
 * @package WebBarracks\SpeedEngine\Contracts
 */

namespace WebBarracks\SpeedEngine\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Standard contract that every core, 3rd-party, and future Pro module must implement.
 */
interface ModuleInterface {

	/**
	 * Unique machine-readable module identifier (e.g. 'page-cache', 'css-optimizer').
	 *
	 * @return string
	 */
	public function get_id(): string;

	/**
	 * Human-readable module name for administration and developer introspection.
	 *
	 * @return string
	 */
	public function get_name(): string;

	/**
	 * Whether this module is currently enabled based on settings, filters, or environment.
	 *
	 * @return bool
	 */
	public function is_enabled(): bool;

	/**
	 * Register all actions, filters, and WordPress hooks for this module.
	 *
	 * @return void
	 */
	public function register_hooks(): void;

	/**
	 * Get module-specific settings or current configuration state.
	 *
	 * @return array<string, mixed>
	 */
	public function get_settings(): array;
}
