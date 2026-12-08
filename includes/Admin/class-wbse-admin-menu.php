<?php
/**
 * WordPress admin menu.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Admin;

use WebBarracks\SpeedEngine\Capabilities;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the plugin's admin pages.
 */
class AdminMenu {

	/**
	 * Dashboard renderer.
	 *
	 * @var Dashboard
	 */
	private $dashboard;

	/**
	 * Settings renderer.
	 *
	 * @var Admin
	 */
	private $admin;

	/**
	 * System report.
	 *
	 * @var SystemReport
	 */
	private $report;

	/**
	 * @param Dashboard    $dashboard Dashboard renderer.
	 * @param Admin        $admin Settings renderer.
	 * @param SystemReport $report System report.
	 */
	public function __construct( Dashboard $dashboard, Admin $admin, SystemReport $report ) {
		$this->dashboard = $dashboard;
		$this->admin     = $admin;
		$this->report    = $report;
	}

	/**
	 * Add the menu on site admin screens.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'menu_icon_styles' ) );
	}

	/**
	 * Output admin menu icon styles using standard WordPress stylesheet enqueuing.
	 *
	 * Ensures the custom brand SVG is crisp, correctly scaled (20x20),
	 * and smoothly transitions on hover/focus across all admin pages.
	 *
	 * @return void
	 */
	public function menu_icon_styles() {
		$css = '
			#adminmenu .toplevel_page_wbse-dashboard div.wp-menu-image {
				background-repeat: no-repeat !important;
				background-position: center center !important;
				background-size: 20px 20px !important;
			}
			#adminmenu .toplevel_page_wbse-dashboard div.wp-menu-image:before {
				display: none !important;
				content: "" !important;
			}
			#adminmenu .toplevel_page_wbse-dashboard div.wp-menu-image img {
				width: 20px !important;
				height: 20px !important;
				padding: 7px 0 0 !important;
				opacity: 1 !important;
				filter: none !important;
				display: inline-block !important;
				transition: transform 0.15s ease, filter 0.15s ease;
			}
			#adminmenu .toplevel_page_wbse-dashboard:hover div.wp-menu-image img,
			#adminmenu .toplevel_page_wbse-dashboard.wp-has-current-submenu div.wp-menu-image img,
			#adminmenu .toplevel_page_wbse-dashboard.current div.wp-menu-image img {
				opacity: 1 !important;
				filter: brightness(1.08) drop-shadow(0 0 2px rgba(124, 58, 237, 0.45)) !important;
				transform: scale(1.05);
			}
		';

		wp_register_style( 'wbse-admin-menu-icon', false, array(), WBSE_VERSION );
		wp_enqueue_style( 'wbse-admin-menu-icon' );
		wp_add_inline_style( 'wbse-admin-menu-icon', $css );
	}

	/**
	 * Create the top-level menu and settings page.
	 *
	 * @return void
	 */
	public function add_menu() {
		if ( is_network_admin() ) {
			return;
		}

		$capability = Capabilities::MANAGE;

		add_menu_page(
			__( 'Web Barracks Speed Engine', 'web-barracks-speed-engine' ),
			__( 'WB Speed Engine', 'web-barracks-speed-engine' ),
			$capability,
			'wbse-dashboard',
			array( $this->dashboard, 'render' ),
			self::get_menu_icon(),
			81
		);

		add_submenu_page(
			'wbse-dashboard',
			__( 'Dashboard', 'web-barracks-speed-engine' ),
			__( 'Dashboard', 'web-barracks-speed-engine' ),
			$capability,
			'wbse-dashboard',
			array( $this->dashboard, 'render' )
		);

		add_submenu_page(
			'wbse-dashboard',
			__( 'Settings', 'web-barracks-speed-engine' ),
			__( 'Settings', 'web-barracks-speed-engine' ),
			$capability,
			'wbse-settings',
			array( $this, 'render_settings' )
		);
	}

	/**
	 * Custom rocket SVG URL for the WordPress admin menu.
	 *
	 * Uses the unique Web Barracks 3D rocket brand icon with purple-blue gradient,
	 * pearl rocket fuselage, and golden star sparkle.
	 *
	 * @return string
	 */
	public static function get_menu_icon() {
		$icon = plugins_url( 'assets/images/wbse-rocket-icon.svg', WBSE_FILE );

		return apply_filters( 'wbse_admin_menu_icon', $icon );
	}

	/**
	 * Render settings with the shared report.
	 *
	 * @return void
	 */
	public function render_settings() {
		$this->admin->render_settings( $this->report );
	}
}
