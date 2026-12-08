<?php
/**
 * Plugin bootstrap.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine;

use WebBarracks\SpeedEngine\Admin\Admin;
use WebBarracks\SpeedEngine\Admin\AdminMenu;
use WebBarracks\SpeedEngine\Admin\AdminNotices;
use WebBarracks\SpeedEngine\Admin\Dashboard;
use WebBarracks\SpeedEngine\Admin\SystemReport;
use WebBarracks\SpeedEngine\Assets\AssetManager;
use WebBarracks\SpeedEngine\Cache\BrowserCache;
use WebBarracks\SpeedEngine\Cache\Lifecycle;
use WebBarracks\SpeedEngine\Cache\PageCache;
use WebBarracks\SpeedEngine\Cache\Preloader;
use WebBarracks\SpeedEngine\Cache\Purger;
use WebBarracks\SpeedEngine\CDN\CdnManager;
use WebBarracks\SpeedEngine\Core\ModuleManager;
use WebBarracks\SpeedEngine\Database\DatabaseCleaner;
use WebBarracks\SpeedEngine\Hooks\HookManager;
use WebBarracks\SpeedEngine\Insights\InsightsManager;
use WebBarracks\SpeedEngine\Optimization\BloatCleaner;
use WebBarracks\SpeedEngine\Optimization\FrontEnd;
use WebBarracks\SpeedEngine\Pro\ProCompatibility;

defined( 'ABSPATH' ) || exit;

/**
 * Wires services after WordPress has loaded.
 */
class Plugin {

	/**
	 * Shared plugin instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Service locator.
	 *
	 * @var Container
	 */
	private $container;

	/**
	 * Whether init() has already run.
	 *
	 * @var bool
	 */
	private $booted = false;

	/**
	 * Fetch the shared instance.
	 *
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Register hooks. Front-end changes stay off until a setting enables them.
	 *
	 * @return void
	 */
	public function init() {
		if ( $this->booted ) {
			return;
		}

		do_action( 'wbse_before_init', $this );

		$this->booted    = true;
		$this->container = new Container();

		$settings      = new Settings();
		$logger        = new Logger( $settings );
		$compatibility = new CompatibilityManager();
		$capabilities  = new Capabilities();
		$report        = new SystemReport( $compatibility );
		$page_cache    = new PageCache( $settings, $logger );
		$purger        = new Purger( $settings, $logger );
		$preloader     = new Preloader( $settings );
		$dashboard     = new Dashboard( $settings, $compatibility, $report );
		$admin         = new Admin( $settings, $capabilities, $logger, $purger, $preloader );
		$menu          = new AdminMenu( $dashboard, $admin, $report );
		$notices       = new AdminNotices( $compatibility, $capabilities );

		$hooks         = new HookManager();
		$module_mgr    = new ModuleManager( $this->container );
		$asset_mgr     = new AssetManager( $settings );
		$pro           = new ProCompatibility();
		$front         = new FrontEnd( $settings );
		$bloat         = new BloatCleaner( $settings );
		$browser_cache = new BrowserCache( $settings, $logger );
		$cdn           = new CdnManager( $settings );
		$database      = new DatabaseCleaner( $settings );
		$insights      = new InsightsManager( $settings, $logger, $capabilities );

		$this->container->set( 'settings', $settings );
		$this->container->set( 'logger', $logger );
		$this->container->set( 'compatibility', $compatibility );
		$this->container->set( 'capabilities', $capabilities );
		$this->container->set( 'hooks', $hooks );
		$this->container->set( 'modules', $module_mgr );
		$this->container->set( 'assets', $asset_mgr );
		$this->container->set( 'pro', $pro );

		// Register core modules with the central ModuleManager
		$module_mgr->register( 'page-cache', $page_cache );
		$module_mgr->register( 'browser-cache', $browser_cache );
		$module_mgr->register( 'preloader', $preloader );
		$module_mgr->register( 'purger', $purger );
		$module_mgr->register( 'front-end', $front );
		$module_mgr->register( 'bloat-cleaner', $bloat );
		$module_mgr->register( 'cdn', $cdn );
		$module_mgr->register( 'database', $database );
		$module_mgr->register( 'insights', $insights );

		Lifecycle::sync_files( $settings );
		$page_cache->maybe_serve();

		add_action( 'wp_initialize_site', array( $this, 'activate_new_site' ) );

		if ( is_admin() ) {
			$menu->register();
			$admin->register();
			$notices->register();
		}

		// Boot all registered modules
		$module_mgr->boot();

		do_action( 'wbse_after_init', $this );
	}

	/**
	 * Get the DI container.
	 *
	 * @return Container
	 */
	public function container(): Container {
		return $this->container;
	}

	/**
	 * Access HookManager.
	 *
	 * @return HookManager
	 */
	public function hooks(): HookManager {
		return $this->container->get( 'hooks' );
	}

	/**
	 * Access ModuleManager.
	 *
	 * @return ModuleManager
	 */
	public function modules(): ModuleManager {
		return $this->container->get( 'modules' );
	}

	/**
	 * Access AssetManager.
	 *
	 * @return AssetManager
	 */
	public function assets(): AssetManager {
		return $this->container->get( 'assets' );
	}

	/**
	 * Access ProCompatibility layer.
	 *
	 * @return ProCompatibility
	 */
	public function pro(): ProCompatibility {
		return $this->container->get( 'pro' );
	}

	/**
	 * Access Settings service.
	 *
	 * @return Settings
	 */
	public function settings(): Settings {
		return $this->container->get( 'settings' );
	}

	/**
	 * Access Logger service.
	 *
	 * @return Logger
	 */
	public function logger(): Logger {
		return $this->container->get( 'logger' );
	}

	/**
	 * Give a new multisite blog the default options.
	 *
	 * @param \WP_Site $site New site.
	 * @return void
	 */
	public function activate_new_site( $site ) {
		if ( ! $site instanceof \WP_Site ) {
			return;
		}

		switch_to_blog( (int) $site->blog_id );
		Activator::activate_site();
		restore_current_blog();
	}
}
