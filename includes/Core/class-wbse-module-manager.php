<?php
/**
 * Module Manager for registering and booting feature modules.
 *
 * @package WebBarracks\SpeedEngine\Core
 */

namespace WebBarracks\SpeedEngine\Core;

use WebBarracks\SpeedEngine\Container;
use WebBarracks\SpeedEngine\Contracts\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Manages the lifecycle of core, 3rd-party, and future Pro optimization modules.
 */
class ModuleManager {

	/**
	 * Dependency injection container.
	 *
	 * @var Container
	 */
	private $container;

	/**
	 * Registered module instances.
	 *
	 * @var array<string, ModuleInterface>
	 */
	private $modules = array();

	/**
	 * Whether modules have already been booted.
	 *
	 * @var bool
	 */
	private $booted = false;

	/**
	 * Constructor.
	 *
	 * @param Container $container DI container.
	 */
	public function __construct( Container $container ) {
		$this->container = $container;
	}

	/**
	 * Register an optimization module.
	 *
	 * @param string                      $id Module ID.
	 * @param ModuleInterface|string|callable $module Module instance, class name, or factory.
	 * @return self
	 */
	public function register( string $id, $module ): self {
		$instance = null;

		if ( $module instanceof ModuleInterface ) {
			$instance = $module;
		} elseif ( is_string( $module ) && class_exists( $module ) ) {
			$instance = new $module( $this->container->get( 'settings' ), $this->container->get( 'logger' ) );
		} elseif ( is_callable( $module ) ) {
			$instance = call_user_func( $module, $this->container );
		}

		if ( $instance instanceof ModuleInterface ) {
			$this->modules[ $id ] = $instance;

			// If already booted, boot this module immediately.
			if ( $this->booted && $this->is_enabled( $id ) ) {
				$instance->register_hooks();
			}
		}

		return $this;
	}

	/**
	 * Unregister an optional or conflicting module.
	 *
	 * @param string $id Module ID.
	 * @return bool True if unregistered, false if not found.
	 */
	public function unregister( string $id ): bool {
		if ( isset( $this->modules[ $id ] ) ) {
			unset( $this->modules[ $id ] );
			return true;
		}

		return false;
	}

	/**
	 * Check if a module is registered.
	 *
	 * @param string $id Module ID.
	 * @return bool
	 */
	public function has( string $id ): bool {
		return isset( $this->modules[ $id ] );
	}

	/**
	 * Retrieve a registered module instance.
	 *
	 * @param string $id Module ID.
	 * @return ModuleInterface|null
	 */
	public function get( string $id ): ?ModuleInterface {
		return $this->modules[ $id ] ?? null;
	}

	/**
	 * Return all registered modules.
	 *
	 * @return array<string, ModuleInterface>
	 */
	public function all(): array {
		return $this->modules;
	}

	/**
	 * Check if a specific module is enabled, considering filters.
	 *
	 * @param string $id Module ID.
	 * @return bool
	 */
	public function is_enabled( string $id ): bool {
		$module = $this->get( $id );

		if ( null === $module ) {
			return false;
		}

		$enabled = $module->is_enabled();

		/**
		 * Filter whether a module is enabled.
		 *
		 * @param bool   $enabled Current module state.
		 * @param string $id      Module ID.
		 */
		$enabled = (bool) apply_filters( 'wbse_module_enabled', $enabled, $id );
		return (bool) apply_filters( "wbse_module_enabled_{$id}", $enabled );
	}

	/**
	 * Boot all registered modules by registering their hooks if enabled.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		/**
		 * Fires before modules are booted.
		 *
		 * @param ModuleManager $this Module manager instance.
		 */
		do_action( 'wbse_before_module_registration', $this );

		/**
		 * Filter list of modules to boot.
		 *
		 * @param array<string, ModuleInterface> $modules Array of registered modules.
		 */
		$this->modules = (array) apply_filters( 'wbse_registered_modules', $this->modules );

		foreach ( $this->modules as $id => $module ) {
			if ( $this->is_enabled( $id ) ) {
				$module->register_hooks();
			}
		}

		$this->booted = true;

		/**
		 * Fires after all modules are registered and booted.
		 *
		 * @param ModuleManager $this Module manager instance.
		 */
		do_action( 'wbse_after_module_registration', $this );
	}
}
