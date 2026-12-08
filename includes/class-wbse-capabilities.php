<?php
/**
 * Capability checks for privileged plugin actions.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine;

defined( 'ABSPATH' ) || exit;

/**
 * Decides who can manage WB Speed Engine.
 */
class Capabilities {

	/**
	 * Capability required to change settings and view diagnostics.
	 */
	const MANAGE = 'manage_options';

	/**
	 * Whether the current user can manage this plugin.
	 *
	 * @return bool
	 */
	public function current_user_can_manage() {
		return current_user_can( self::MANAGE );
	}
}
