<?php
/**
 * Hook Manager for managing and firing namespaced plugin actions and filters.
 *
 * @package WebBarracks\SpeedEngine\Hooks
 */

namespace WebBarracks\SpeedEngine\Hooks;

defined( 'ABSPATH' ) || exit;

/**
 * Provides a clean API for triggering and inspecting plugin hooks.
 */
class HookManager {

	/**
	 * Log of executed hooks during the request (useful for debugging and testing).
	 *
	 * @var array<int, array{type: string, hook: string, time: float}>
	 */
	private $history = array();

	/**
	 * Trigger a plugin action hook.
	 *
	 * @param string $hook Action hook name without or with wbse_ prefix.
	 * @param mixed  ...$args Arguments passed to the action.
	 * @return void
	 */
	public function do_action( string $hook, ...$args ): void {
		$hook_name = $this->normalize_hook( $hook );

		if ( defined( 'WBSE_DEBUG' ) && WBSE_DEBUG ) {
			$this->history[] = array(
				'type' => 'action',
				'hook' => $hook_name,
				'time' => microtime( true ),
			);
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Dynamic internal action dispatch.
		do_action( $hook_name, ...$args );
	}

	/**
	 * Apply a plugin filter hook.
	 *
	 * @param string $hook Filter hook name without or with wbse_ prefix.
	 * @param mixed  $value The value being filtered.
	 * @param mixed  ...$args Additional arguments passed to the filter.
	 * @return mixed
	 */
	public function apply_filters( string $hook, $value, ...$args ) {
		$hook_name = $this->normalize_hook( $hook );

		if ( defined( 'WBSE_DEBUG' ) && WBSE_DEBUG ) {
			$this->history[] = array(
				'type' => 'filter',
				'hook' => $hook_name,
				'time' => microtime( true ),
			);
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Dynamic internal filter dispatch.
		return apply_filters( $hook_name, $value, ...$args );
	}

	/**
	 * Ensure the hook name has the correct wbse_ prefix.
	 *
	 * @param string $hook Hook name.
	 * @return string
	 */
	private function normalize_hook( string $hook ): string {
		if ( 0 === strpos( $hook, 'wbse_' ) ) {
			return $hook;
		}

		return 'wbse_' . $hook;
	}

	/**
	 * Return catalog of all registered actions.
	 *
	 * @return array<string, array{description: string, params: string[], timing: string}>
	 */
	public function get_actions(): array {
		return ActionRegistry::all();
	}

	/**
	 * Return catalog of all registered filters.
	 *
	 * @return array<string, array{description: string, default: mixed, params: string[], return_type: string}>
	 */
	public function get_filters(): array {
		return FilterRegistry::all();
	}

	/**
	 * Return debug execution history.
	 *
	 * @return array<int, array{type: string, hook: string, time: float}>
	 */
	public function get_history(): array {
		return $this->history;
	}
}
