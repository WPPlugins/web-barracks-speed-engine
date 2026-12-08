<?php
/**
 * Small service locator for plugin objects.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine;

defined( 'ABSPATH' ) || exit;

/**
 * Holds shared plugin services.
 */
class Container {

	/**
	 * Shared instances.
	 *
	 * @var array<string, object>
	 */
	private $services = array();

	/**
	 * Store a service.
	 *
	 * @param string $id    Service id.
	 * @param object $service Service instance.
	 * @return void
	 */
	public function set( $id, $service ) {
		$this->services[ (string) $id ] = $service;
	}

	/**
	 * Fetch a service.
	 *
	 * @param string $id Service id.
	 * @return object|null
	 */
	public function get( $id ) {
		$id = (string) $id;

		if ( ! isset( $this->services[ $id ] ) ) {
			return null;
		}

		return $this->services[ $id ];
	}
}
