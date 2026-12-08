<?php
/**
 * Action Registry for all plugin action hooks.
 *
 * @package WebBarracks\SpeedEngine\Hooks
 */

namespace WebBarracks\SpeedEngine\Hooks;

defined( 'ABSPATH' ) || exit;

/**
 * Catalog of all actions triggered throughout the plugin lifecycle.
 */
class ActionRegistry {

	/**
	 * List of all supported actions and their metadata.
	 *
	 * @return array<string, array{description: string, params: string[], timing: string}>
	 */
	public static function all(): array {
		return array(
			'wbse_before_init' => array(
				'description' => 'Fires right before plugin container and core services initialize.',
				'params'      => array( 'Plugin $plugin' ),
				'timing'      => 'plugins_loaded (priority 10)',
			),
			'wbse_after_init' => array(
				'description' => 'Fires immediately after all core modules and services have booted.',
				'params'      => array( 'Plugin $plugin' ),
				'timing'      => 'plugins_loaded (priority 10)',
			),
			'wbse_before_module_registration' => array(
				'description' => 'Fires before core modules are registered into the ModuleManager.',
				'params'      => array( 'ModuleManager $manager' ),
				'timing'      => 'During Plugin::init()',
			),
			'wbse_after_module_registration' => array(
				'description' => 'Fires after all core and 3rd-party modules have been registered and hooked.',
				'params'      => array( 'ModuleManager $manager' ),
				'timing'      => 'During Plugin::init()',
			),
			'wbse_before_optimization' => array(
				'description' => 'Fires right before the HTML output buffer optimization pipeline begins.',
				'params'      => array( 'string $html', 'array $settings', 'array $context' ),
				'timing'      => 'Shutdown / buffer flush',
			),
			'wbse_after_optimization' => array(
				'description' => 'Fires after the HTML buffer pipeline completes and before final flush.',
				'params'      => array( 'string $html', 'array $settings', 'array $context' ),
				'timing'      => 'Shutdown / buffer flush',
			),
			'wbse_cache_purged' => array(
				'description' => 'Fires after all or targeted page cache files are purged.',
				'params'      => array( 'string $target (all|post|url)', 'int|string $object_id' ),
				'timing'      => 'During post save, comment transition, or manual purge',
			),
			'wbse_preload_started' => array(
				'description' => 'Fires when a cache preload/warm batch begins execution.',
				'params'      => array( 'int $batch_size', 'string $source' ),
				'timing'      => 'Cron or manual trigger',
			),
			'wbse_preload_completed' => array(
				'description' => 'Fires when a cache preload/warm batch finishes processing.',
				'params'      => array( 'int $processed_count', 'int $success_count' ),
				'timing'      => 'Cron or manual trigger',
			),
			'wbse_database_cleanup_completed' => array(
				'description' => 'Fires after database tables and overhead cleanup operations complete.',
				'params'      => array( 'array $results', 'string $type' ),
				'timing'      => 'Admin action or scheduled cleanup',
			),
		);
	}
}
