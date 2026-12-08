<?php
/**
 * Modern Dashboard screen.
 *
 * @package WebBarracks\SpeedEngine
 *
 * @var string $current_page
 * @var array<string, string> $notice
 * @var array<string, bool|int> $settings
 * @var array<int, array{file: string, name: string}> $conflicts
 * @var array<int, array{file: string, present: bool, owned: bool}> $dropins
 * @var array<string, bool> $extensions
 * @var array<int, array{name: string, detail: string, tone?: string}> $modules
 * @var string $front_label
 * @var array{files: int, bytes: int, limited: bool} $cache_stats
 * @var bool $wp_cache
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template view variables.

include WBSE_PATH . 'templates/admin/header.php';

$settings_url = admin_url( 'admin.php?page=wbse-settings' );
?>

<div class="wbse-dashboard-content">
	<!-- Top Metric Cards (Advanced UI Redesign) -->
	<div class="wbse-stats-row">
		<!-- Card 1: Page Cache -->
		<div class="wbse-stat-card is-cache-card">
			<div class="wbse-stat-header">
				<span class="wbse-stat-label"><?php esc_html_e( 'Page Cache', 'web-barracks-speed-engine' ); ?></span>
				<div class="wbse-stat-icon-box is-blue">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14v11H5zM8 7V5h8v2"></path></svg>
				</div>
			</div>
			<div class="wbse-stat-value"><?php echo esc_html( (string) $cache_stats['files'] ); ?><?php echo ! empty( $cache_stats['limited'] ) ? '+' : ''; ?></div>
			<div class="wbse-stat-sub">
				<span class="wbse-stat-sub-text"><?php echo esc_html( size_format( (float) $cache_stats['bytes'] ) ); ?> <?php esc_html_e( 'total disk size', 'web-barracks-speed-engine' ); ?></span>
			</div>
		</div>

		<!-- Card 2: Cache Drop-in -->
		<div class="wbse-stat-card is-dropin-card">
			<div class="wbse-stat-header">
				<span class="wbse-stat-label"><?php esc_html_e( 'Cache Drop-in (WP_CACHE)', 'web-barracks-speed-engine' ); ?></span>
				<div class="wbse-stat-icon-box is-purple">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
				</div>
			</div>
			<div class="wbse-stat-value">
				<?php if ( $wp_cache ) : ?>
					<span class="wbse-stat-status-pill is-active"><span class="wbse-status-dot is-good"></span> <?php esc_html_e( 'Active', 'web-barracks-speed-engine' ); ?></span>
				<?php else : ?>
					<span class="wbse-stat-status-pill is-inactive"><span class="wbse-status-dot is-muted"></span> <?php esc_html_e( 'Inactive', 'web-barracks-speed-engine' ); ?></span>
				<?php endif; ?>
			</div>
			<div class="wbse-stat-sub">
				<span class="wbse-stat-sub-text"><?php echo $wp_cache ? esc_html__( 'advanced-cache.php connected', 'web-barracks-speed-engine' ) : esc_html__( 'Run from WordPress init', 'web-barracks-speed-engine' ); ?></span>
			</div>
		</div>

		<!-- Card 3: Operational Mode -->
		<div class="wbse-stat-card is-mode-card">
			<div class="wbse-stat-header">
				<span class="wbse-stat-label"><?php esc_html_e( 'Operational Mode', 'web-barracks-speed-engine' ); ?></span>
				<div class="wbse-stat-icon-box is-emerald">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
				</div>
			</div>
			<div class="wbse-stat-value">
				<?php if ( ! empty( $settings['safe_mode'] ) ) : ?>
					<span class="wbse-stat-status-pill is-warn"><span class="wbse-status-dot is-mod"></span> <?php esc_html_e( 'Safe Mode', 'web-barracks-speed-engine' ); ?></span>
				<?php else : ?>
					<span class="wbse-stat-status-pill is-active"><span class="wbse-status-dot is-good"></span> <?php esc_html_e( 'Turbo Mode', 'web-barracks-speed-engine' ); ?></span>
				<?php endif; ?>
			</div>
			<div class="wbse-stat-sub">
				<span class="wbse-stat-sub-text"><?php echo esc_html( $front_label ); ?></span>
			</div>
		</div>

		<!-- Card 4: Active Preset -->
		<div class="wbse-stat-card is-preset-card">
			<div class="wbse-stat-header">
				<span class="wbse-stat-label"><?php esc_html_e( 'Active Preset', 'web-barracks-speed-engine' ); ?></span>
				<div class="wbse-stat-icon-box is-amber">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
				</div>
			</div>
			<div class="wbse-stat-value" style="text-transform: capitalize;"><?php echo esc_html( (string) ( $settings['active_preset'] ?? 'custom' ) ); ?></div>
			<div class="wbse-stat-sub">
				<a class="wbse-stat-link" href="<?php echo esc_url( $settings_url . '#presets' ); ?>">
					<span><?php esc_html_e( 'Change preset', 'web-barracks-speed-engine' ); ?></span>
					<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
				</a>
			</div>
		</div>
	</div>

	<!-- ==========================================
	     WEBSITE SPEED INSIGHTS (Google PSI Live Analyzer)
	     ========================================== -->
	<section class="wbse-card wbse-insights-section" id="wbse-insights-section">
		<div class="wbse-insights-header">
			<div class="wbse-insights-header-main">
				<div class="wbse-insights-title-row">
					<div class="wbse-insights-logo-mark">
						<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
							<circle cx="12" cy="12" r="10"></circle>
							<polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"></polygon>
						</svg>
					</div>
					<div>
						<div class="wbse-insights-heading-line">
							<h2 class="wbse-insights-title"><?php esc_html_e( 'Website Speed Insights', 'web-barracks-speed-engine' ); ?></h2>
							<?php if ( ! empty( $is_local_site ) ) : ?>
								<span class="wbse-insights-badge-local" title="<?php esc_attr_e( 'Local benchmark mode is active because Google PSI servers require a publicly accessible domain.', 'web-barracks-speed-engine' ); ?>">
									<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
									<span><?php esc_html_e( 'Local Benchmark Active', 'web-barracks-speed-engine' ); ?></span>
								</span>
							<?php elseif ( ! empty( $settings['pagespeed_api_key'] ) ) : ?>
								<span class="wbse-insights-badge-live">
									<span class="wbse-live-dot"></span>
									<span><?php esc_html_e( 'Google Cloud PSI Engine', 'web-barracks-speed-engine' ); ?></span>
								</span>
							<?php else : ?>
								<span class="wbse-insights-badge-live" style="background:#eff6ff; color:#1d4ed8; border-color:#bfdbfe;">
									<span class="wbse-live-dot" style="background:#3b82f6;"></span>
									<span><?php esc_html_e( 'Chrome Browser Speed Test', 'web-barracks-speed-engine' ); ?></span>
								</span>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=wbse-settings#wbse-pagespeed-api-key' ) ); ?>" style="font-size:12px; color:#4f46e5; font-weight:600; margin-left:8px; text-decoration:none;"><?php esc_html_e( 'Add Google API Key â†’', 'web-barracks-speed-engine' ); ?></a>
							<?php endif; ?>
						</div>
						<p class="wbse-insights-subtitle"><?php esc_html_e( 'Comprehensive live performance monitoring and Core Web Vitals analysis powered by Google PageSpeed Insights.', 'web-barracks-speed-engine' ); ?></p>
					</div>
				</div>
			</div>

			<div class="wbse-insights-header-actions">
				<button type="button" class="wbse-btn wbse-btn-outline" id="wbse-insights-discover-btn">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
					<span><?php esc_html_e( 'Discover Pages', 'web-barracks-speed-engine' ); ?></span>
				</button>
				<button type="button" class="wbse-btn wbse-btn-outline" id="wbse-insights-reset-btn" title="<?php esc_attr_e( 'Reset all scan results and history', 'web-barracks-speed-engine' ); ?>">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"></polyline><polyline points="23 20 23 14 17 14"></polyline><path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"></path></svg>
					<span><?php esc_html_e( 'Reset Data', 'web-barracks-speed-engine' ); ?></span>
				</button>
				<button type="button" class="wbse-btn wbse-btn-primary" id="wbse-insights-scan-all-btn">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
					<span><?php esc_html_e( 'Analyze All Pages', 'web-barracks-speed-engine' ); ?></span>
				</button>
			</div>
		</div>

		<!-- Overview Score & Metrics Summary Grid -->
		<div class="wbse-insights-summary-grid">
			<!-- Overall Score Card with Circular SVG Gauge -->
			<div class="wbse-score-card is-overall">
				<div class="wbse-score-card-header">
					<div class="wbse-card-title-group">
						<svg class="wbse-card-header-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
						<span class="wbse-score-card-label"><?php esc_html_e( 'Overall Performance', 'web-barracks-speed-engine' ); ?></span>
					</div>
					<span class="wbse-score-badge" id="wbse-overall-badge">--</span>
				</div>
				<div class="wbse-score-gauge-wrap">
					<div class="wbse-gauge" id="wbse-overall-gauge">
						<svg class="wbse-gauge-svg" viewBox="0 0 100 100">
							<circle class="wbse-gauge-bg" cx="50" cy="50" r="42"></circle>
							<circle class="wbse-gauge-fill" id="wbse-overall-gauge-fill" cx="50" cy="50" r="42" stroke-dasharray="264" stroke-dashoffset="264"></circle>
						</svg>
						<div class="wbse-gauge-value" id="wbse-overall-score-num">--</div>
					</div>
					<div class="wbse-gauge-info">
						<p class="wbse-gauge-status-text" id="wbse-overall-status-text"><?php esc_html_e( 'No scans run yet', 'web-barracks-speed-engine' ); ?></p>
						<p class="wbse-gauge-subtext"><?php esc_html_e( 'Combined mobile and desktop scores across all public URLs.', 'web-barracks-speed-engine' ); ?></p>
					</div>
				</div>
			</div>

			<!-- Desktop Performance Card -->
			<div class="wbse-score-card is-device is-desktop-card">
				<div class="wbse-score-card-header">
					<div class="wbse-device-title">
						<svg class="wbse-card-header-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
						<span class="wbse-score-card-label"><?php esc_html_e( 'Desktop Performance', 'web-barracks-speed-engine' ); ?></span>
					</div>
					<span class="wbse-score-badge" id="wbse-desktop-badge">--</span>
				</div>
				<div class="wbse-device-score-row">
					<div class="wbse-mini-gauge" id="wbse-desktop-score-num">--</div>
					<div class="wbse-device-meta">
						<div class="wbse-device-scale">
							<span class="wbse-stat-chip is-good"><span class="wbse-scale-dot is-good"></span> <strong id="wbse-count-desktop-good">0</strong> <span class="wbse-chip-label"><?php esc_html_e( 'Good', 'web-barracks-speed-engine' ); ?></span></span>
							<span class="wbse-stat-chip is-mod"><span class="wbse-scale-dot is-mod"></span> <strong id="wbse-count-desktop-mod">0</strong> <span class="wbse-chip-label"><?php esc_html_e( 'Average', 'web-barracks-speed-engine' ); ?></span></span>
							<span class="wbse-stat-chip is-poor"><span class="wbse-scale-dot is-poor"></span> <strong id="wbse-count-desktop-poor">0</strong> <span class="wbse-chip-label"><?php esc_html_e( 'Poor', 'web-barracks-speed-engine' ); ?></span></span>
						</div>
						<p class="wbse-device-help"><?php esc_html_e( 'Fast wired connection baseline.', 'web-barracks-speed-engine' ); ?></p>
					</div>
				</div>
			</div>

			<!-- Mobile Performance Card -->
			<div class="wbse-score-card is-device is-mobile-card">
				<div class="wbse-score-card-header">
					<div class="wbse-device-title">
						<svg class="wbse-card-header-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg>
						<span class="wbse-score-card-label"><?php esc_html_e( 'Mobile Performance', 'web-barracks-speed-engine' ); ?></span>
					</div>
					<span class="wbse-score-badge" id="wbse-mobile-badge">--</span>
				</div>
				<div class="wbse-device-score-row">
					<div class="wbse-mini-gauge" id="wbse-mobile-score-num">--</div>
					<div class="wbse-device-meta">
						<div class="wbse-device-scale">
							<span class="wbse-stat-chip is-good"><span class="wbse-scale-dot is-good"></span> <strong id="wbse-count-mobile-good">0</strong> <span class="wbse-chip-label"><?php esc_html_e( 'Good', 'web-barracks-speed-engine' ); ?></span></span>
							<span class="wbse-stat-chip is-mod"><span class="wbse-scale-dot is-mod"></span> <strong id="wbse-count-mobile-mod">0</strong> <span class="wbse-chip-label"><?php esc_html_e( 'Average', 'web-barracks-speed-engine' ); ?></span></span>
							<span class="wbse-stat-chip is-poor"><span class="wbse-scale-dot is-poor"></span> <strong id="wbse-count-mobile-poor">0</strong> <span class="wbse-chip-label"><?php esc_html_e( 'Poor', 'web-barracks-speed-engine' ); ?></span></span>
						</div>
						<p class="wbse-device-help"><?php esc_html_e( 'Simulated 4G mobile device baseline.', 'web-barracks-speed-engine' ); ?></p>
					</div>
				</div>
			</div>

			<!-- Core Web Vitals Status Card -->
			<div class="wbse-score-card is-cwv">
				<div class="wbse-score-card-header">
					<span class="wbse-score-card-label"><?php esc_html_e( 'Core Web Vitals Pass Rate', 'web-barracks-speed-engine' ); ?></span>
					<span class="wbse-cwv-target"><?php esc_html_e( 'Target: 75%+', 'web-barracks-speed-engine' ); ?></span>
				</div>
				<div class="wbse-cwv-pills-grid">
					<div class="wbse-cwv-item">
						<div class="wbse-cwv-head">
							<span class="wbse-cwv-name">LCP</span>
							<span class="wbse-cwv-rate" id="wbse-cwv-lcp-rate">--%</span>
						</div>
						<div class="wbse-cwv-progress"><div class="wbse-cwv-progress-bar" id="wbse-cwv-lcp-bar" style="width: 0%;"></div></div>
						<span class="wbse-cwv-sub"><?php esc_html_e( 'Largest Paint â‰¤ 2.5s', 'web-barracks-speed-engine' ); ?></span>
					</div>
					<div class="wbse-cwv-item">
						<div class="wbse-cwv-head">
							<span class="wbse-cwv-name">INP / TBT</span>
							<span class="wbse-cwv-rate" id="wbse-cwv-inp-rate">--%</span>
						</div>
						<div class="wbse-cwv-progress"><div class="wbse-cwv-progress-bar" id="wbse-cwv-inp-bar" style="width: 0%;"></div></div>
						<span class="wbse-cwv-sub"><?php esc_html_e( 'Responsiveness â‰¤ 200ms', 'web-barracks-speed-engine' ); ?></span>
					</div>
					<div class="wbse-cwv-item">
						<div class="wbse-cwv-head">
							<span class="wbse-cwv-name">CLS</span>
							<span class="wbse-cwv-rate" id="wbse-cwv-cls-rate">--%</span>
						</div>
						<div class="wbse-cwv-progress"><div class="wbse-cwv-progress-bar" id="wbse-cwv-cls-bar" style="width: 0%;"></div></div>
						<span class="wbse-cwv-sub"><?php esc_html_e( 'Visual Stability â‰¤ 0.1', 'web-barracks-speed-engine' ); ?></span>
					</div>
				</div>
			</div>
		</div>

		<!-- Live Scan Progress Bar (dynamically toggled) -->
		<div class="wbse-insights-progress-wrap" id="wbse-insights-progress-wrap" style="display: none;">
			<div class="wbse-progress-header">
				<div class="wbse-progress-info">
					<span class="wbse-spinner" style="display:inline-block; width:15px; height:15px; border:2px solid #4f46e5; border-top-color:transparent; border-radius:50%; animation:wbseSpin 0.7s linear infinite;"></span>
					<strong id="wbse-progress-title"><?php esc_html_e( 'Analyzing performance...', 'web-barracks-speed-engine' ); ?></strong>
					<span id="wbse-progress-detail" class="wbse-progress-detail"></span>
				</div>
				<button type="button" class="wbse-btn wbse-btn-outline wbse-btn-sm" id="wbse-insights-cancel-btn">
					<?php esc_html_e( 'Cancel', 'web-barracks-speed-engine' ); ?>
				</button>
			</div>
			<div class="wbse-progress-track">
				<div class="wbse-progress-bar" id="wbse-insights-progress-bar" style="width: 0%;"></div>
			</div>
		</div>

		<!-- Controls Toolbar: Filters, Search, Sort (No scrollbar, natural wrap) -->
		<div class="wbse-insights-toolbar">
			<div class="wbse-filter-pills" id="wbse-filter-pills">
				<button type="button" class="wbse-filter-pill is-active" data-filter="all">
					<span><?php esc_html_e( 'All Pages', 'web-barracks-speed-engine' ); ?></span>
					<span class="wbse-pill-count" id="wbse-pill-count-all"><?php echo isset( $insights_summary['total'] ) ? (int) $insights_summary['total'] : 0; ?></span>
				</button>
				<button type="button" class="wbse-filter-pill" data-filter="good">
					<span class="wbse-scale-dot is-good"></span>
					<span><?php esc_html_e( 'Good (90-100)', 'web-barracks-speed-engine' ); ?></span>
					<span class="wbse-pill-count" id="wbse-pill-count-good"><?php echo isset( $insights_summary['good'] ) ? (int) $insights_summary['good'] : 0; ?></span>
				</button>
				<button type="button" class="wbse-filter-pill" data-filter="moderate">
					<span class="wbse-scale-dot is-mod"></span>
					<span><?php esc_html_e( 'Needs Improvement (50-89)', 'web-barracks-speed-engine' ); ?></span>
					<span class="wbse-pill-count" id="wbse-pill-count-mod"><?php echo isset( $insights_summary['moderate'] ) ? (int) $insights_summary['moderate'] : 0; ?></span>
				</button>
				<button type="button" class="wbse-filter-pill" data-filter="poor">
					<span class="wbse-scale-dot is-poor"></span>
					<span><?php esc_html_e( 'Poor (<50)', 'web-barracks-speed-engine' ); ?></span>
					<span class="wbse-pill-count" id="wbse-pill-count-poor"><?php echo isset( $insights_summary['poor'] ) ? (int) $insights_summary['poor'] : 0; ?></span>
				</button>
				<button type="button" class="wbse-filter-pill" data-filter="desktop_issues">
					<span><?php esc_html_e( 'Desktop Issues', 'web-barracks-speed-engine' ); ?></span>
				</button>
				<button type="button" class="wbse-filter-pill" data-filter="mobile_issues">
					<span><?php esc_html_e( 'Mobile Issues', 'web-barracks-speed-engine' ); ?></span>
				</button>
				<button type="button" class="wbse-filter-pill" data-filter="unscanned">
					<span><?php esc_html_e( 'Not Scanned', 'web-barracks-speed-engine' ); ?></span>
					<span class="wbse-pill-count" id="wbse-pill-count-unscanned"><?php echo isset( $insights_summary['pending'] ) ? (int) $insights_summary['pending'] : 0; ?></span>
				</button>
				<button type="button" class="wbse-filter-pill" data-filter="failed">
					<span><?php esc_html_e( 'Failed', 'web-barracks-speed-engine' ); ?></span>
					<span class="wbse-pill-count" id="wbse-pill-count-failed"><?php echo isset( $insights_summary['failed'] ) ? (int) $insights_summary['failed'] : 0; ?></span>
				</button>
			</div>

			<!-- Search and Sort Tools -->
			<div class="wbse-insights-search-tools">
				<div class="wbse-search-input-wrap">
					<svg class="wbse-search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
						<circle cx="11" cy="11" r="8"></circle>
						<line x1="21" y1="21" x2="16.65" y2="16.65"></line>
					</svg>
					<input type="text" id="wbse-insights-search-input" class="wbse-search-input" placeholder="<?php esc_attr_e( 'Search by title or URL...', 'web-barracks-speed-engine' ); ?>">
				</div>

				<select id="wbse-insights-sort-select" class="wbse-select">
					<option value="date_desc"><?php esc_html_e( 'Sort: Last Scanned', 'web-barracks-speed-engine' ); ?></option>
					<option value="score_desc"><?php esc_html_e( 'Sort: Highest Score', 'web-barracks-speed-engine' ); ?></option>
					<option value="score_asc"><?php esc_html_e( 'Sort: Lowest Score', 'web-barracks-speed-engine' ); ?></option>
					<option value="title_asc"><?php esc_html_e( 'Sort: Page Title (A-Z)', 'web-barracks-speed-engine' ); ?></option>
				</select>
			</div>
		</div>

		<!-- Pages Inventory Table -->
		<div class="wbse-insights-table-container">
			<table class="wbse-insights-table" id="wbse-insights-table">
				<thead>
					<tr>
						<th scope="col" style="min-width: 280px;"><?php esc_html_e( 'Page Title & URL', 'web-barracks-speed-engine' ); ?></th>
						<th scope="col" style="width: 140px; text-align: center;"><?php esc_html_e( 'Desktop Score', 'web-barracks-speed-engine' ); ?></th>
						<th scope="col" style="width: 140px; text-align: center;"><?php esc_html_e( 'Mobile Score', 'web-barracks-speed-engine' ); ?></th>
						<th scope="col" style="min-width: 200px;"><?php esc_html_e( 'Core Web Vitals', 'web-barracks-speed-engine' ); ?></th>
						<th scope="col" style="width: 160px;"><?php esc_html_e( 'Last Scanned', 'web-barracks-speed-engine' ); ?></th>
						<th scope="col" style="width: 150px; text-align: right;"><?php esc_html_e( 'Actions', 'web-barracks-speed-engine' ); ?></th>
					</tr>
				</thead>
				<tbody id="wbse-insights-tbody">
					<tr>
						<td colspan="6" class="wbse-table-empty">
							<div class="wbse-empty-state">
								<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
								<h3><?php esc_html_e( 'No public pages discovered yet', 'web-barracks-speed-engine' ); ?></h3>
								<p><?php esc_html_e( 'Click "Discover Pages" above to scan your site inventory and test page speeds.', 'web-barracks-speed-engine' ); ?></p>
								<button type="button" class="wbse-btn wbse-btn-primary" id="wbse-empty-discover-btn">
									<?php esc_html_e( 'Discover Pages Now', 'web-barracks-speed-engine' ); ?>
								</button>
							</div>
						</td>
					</tr>
				</tbody>
			</table>
		</div>

		<!-- Pagination Footer -->
		<div class="wbse-insights-pagination" id="wbse-insights-pagination" style="display: none;">
			<span class="wbse-pagination-info" id="wbse-pagination-info">Showing 1 to 10 of 10 pages</span>
			<div class="wbse-pagination-buttons">
				<button type="button" class="wbse-btn wbse-btn-outline wbse-btn-sm" id="wbse-page-prev" disabled>&larr; <?php esc_html_e( 'Previous', 'web-barracks-speed-engine' ); ?></button>
				<span class="wbse-page-indicator" id="wbse-page-indicator">1 / 1</span>
				<button type="button" class="wbse-btn wbse-btn-outline wbse-btn-sm" id="wbse-page-next" disabled><?php esc_html_e( 'Next', 'web-barracks-speed-engine' ); ?> &rarr;</button>
			</div>
		</div>
	</section>

	<!-- ==========================================
	     DETAILED PAGE SPEED REPORT MODAL
	     ========================================== -->
	<div class="wbse-modal-backdrop" id="wbse-report-modal" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="wbse-modal-page-title">
		<div class="wbse-modal-dialog">
			<!-- Modal Header -->
			<div class="wbse-modal-header">
				<div class="wbse-modal-title-wrap">
					<h3 class="wbse-modal-title" id="wbse-modal-page-title">Page Speed Report</h3>
					<a href="#" target="_blank" rel="noopener noreferrer" class="wbse-modal-url" id="wbse-modal-page-url">
						<span>https://example.com/</span>
						<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
					</a>
				</div>
				<button type="button" class="wbse-modal-close" id="wbse-modal-close-btn" aria-label="<?php esc_attr_e( 'Close', 'web-barracks-speed-engine' ); ?>">&times;</button>
			</div>

			<!-- Device Toggle & Overall Score Hero -->
			<div class="wbse-modal-hero">
				<div class="wbse-modal-score-box">
					<div class="wbse-gauge is-lg" id="wbse-modal-gauge">
						<svg class="wbse-gauge-svg" viewBox="0 0 100 100">
							<circle class="wbse-gauge-bg" cx="50" cy="50" r="42"></circle>
							<circle class="wbse-gauge-fill" id="wbse-modal-gauge-fill" cx="50" cy="50" r="42" stroke-dasharray="264" stroke-dashoffset="264"></circle>
						</svg>
						<div class="wbse-gauge-value" id="wbse-modal-score-num">--</div>
					</div>
					<div>
						<div class="wbse-modal-score-status" id="wbse-modal-score-status">--</div>
						<p class="wbse-modal-score-desc"><?php esc_html_e( 'Lighthouse Performance Score', 'web-barracks-speed-engine' ); ?></p>
						<span class="wbse-modal-time" id="wbse-modal-timestamp">--</span>
						<div style="margin-top: 4px;">
							<span class="wbse-modal-engine-badge" id="wbse-modal-engine-badge" style="font-size:11px; padding:2px 8px; border-radius:12px; background:#eff6ff; color:#1d4ed8; font-weight:600; display:inline-block;">Chrome Browser Speed Test</span>
						</div>
					</div>
				</div>

				<div class="wbse-modal-device-switcher">
					<div class="wbse-segmented-control">
						<button type="button" class="wbse-segment is-active" data-modal-device="mobile">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg>
							<span><?php esc_html_e( 'Mobile', 'web-barracks-speed-engine' ); ?></span>
						</button>
						<button type="button" class="wbse-segment" data-modal-device="desktop">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
							<span><?php esc_html_e( 'Desktop', 'web-barracks-speed-engine' ); ?></span>
						</button>
					</div>
				</div>
			</div>

			<!-- Modal Tabs Navigation -->
			<div class="wbse-modal-tabs">
				<button type="button" class="wbse-modal-tab is-active" data-modal-tab="metrics">
					<?php esc_html_e( 'Core Web Vitals & Metrics', 'web-barracks-speed-engine' ); ?>
				</button>
				<button type="button" class="wbse-modal-tab" data-modal-tab="opportunities">
					<?php esc_html_e( 'Opportunities & Diagnostics', 'web-barracks-speed-engine' ); ?>
					<span class="wbse-tab-count" id="wbse-opps-count">0</span>
				</button>
				<button type="button" class="wbse-modal-tab" data-modal-tab="history">
					<?php esc_html_e( 'Historical Trends', 'web-barracks-speed-engine' ); ?>
				</button>
			</div>

			<!-- Modal Tab 1: Core Web Vitals & Metrics -->
			<div class="wbse-modal-body is-active" id="wbse-modal-tab-metrics">
				<div class="wbse-data-source-note" id="wbse-field-data-notice" style="display:none;">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
					<div>
						<strong><?php esc_html_e( 'Chrome User Experience Report (CrUX) Field Data Available', 'web-barracks-speed-engine' ); ?></strong>
						<p><?php esc_html_e( 'Metrics below reflect actual measurements from real Chrome users visiting this URL over the past 28-day window.', 'web-barracks-speed-engine' ); ?></p>
					</div>
				</div>

				<div class="wbse-metrics-grid" id="wbse-modal-metrics-grid">
					<!-- Dynamically injected metric cards (LCP, INP, CLS, FCP, Speed Index, TTFB) -->
				</div>
			</div>

			<!-- Modal Tab 2: Opportunities & Diagnostics -->
			<div class="wbse-modal-body" id="wbse-modal-tab-opportunities">
				<div class="wbse-opps-list" id="wbse-modal-opps-list">
					<!-- Dynamically injected opportunities -->
				</div>
			</div>

			<!-- Modal Tab 3: Historical Trends -->
			<div class="wbse-modal-body" id="wbse-modal-tab-history">
				<div class="wbse-history-list" id="wbse-modal-history-list">
					<!-- Dynamically injected historical scans -->
				</div>
			</div>

			<!-- Modal Footer -->
			<div class="wbse-modal-footer">
				<a href="#" target="_blank" rel="noopener noreferrer" class="wbse-btn wbse-btn-outline" id="wbse-modal-psi-link">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
					<span><?php esc_html_e( 'Open Google PageSpeed Report', 'web-barracks-speed-engine' ); ?></span>
				</a>
				<button type="button" class="wbse-btn wbse-btn-primary" id="wbse-modal-close-footer-btn">
					<?php esc_html_e( 'Close Report', 'web-barracks-speed-engine' ); ?>
				</button>
			</div>
		</div>
	</div>

	<!-- Main Dashboard Grid -->
	<div class="wbse-grid">
		<!-- Quick Controls & Actions -->
		<section class="wbse-card">
			<div class="wbse-section-head">
				<h2><?php esc_html_e( 'Quick Actions', 'web-barracks-speed-engine' ); ?></h2>
				<p><?php esc_html_e( 'Perform instant administrative tasks.', 'web-barracks-speed-engine' ); ?></p>
			</div>

			<div class="wbse-quick-actions-list">
				<div class="wbse-action-item">
					<div>
						<strong><?php esc_html_e( 'Purge Page Cache', 'web-barracks-speed-engine' ); ?></strong>
						<p class="wbse-help"><?php esc_html_e( 'Clear all cached public pages and minified asset bundles.', 'web-barracks-speed-engine' ); ?></p>
					</div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'wbse_purge_cache' ); ?>
						<input type="hidden" name="action" value="wbse_purge_cache">
						<input type="hidden" name="wbse_redirect" value="dashboard">
						<button type="submit" class="wbse-btn wbse-btn-outline"><?php esc_html_e( 'Clear Cache', 'web-barracks-speed-engine' ); ?></button>
					</form>
				</div>

				<div class="wbse-action-item">
					<div>
						<strong><?php esc_html_e( 'Preload Public Pages', 'web-barracks-speed-engine' ); ?></strong>
						<p class="wbse-help"><?php esc_html_e( 'Crawl WordPress sitemap and warm up static cache.', 'web-barracks-speed-engine' ); ?></p>
					</div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'wbse_preload_now' ); ?>
						<input type="hidden" name="action" value="wbse_preload_now">
						<input type="hidden" name="wbse_redirect" value="dashboard">
						<button type="submit" class="wbse-btn wbse-btn-outline"><?php esc_html_e( 'Preload Now', 'web-barracks-speed-engine' ); ?></button>
					</form>
				</div>

				<div class="wbse-action-item">
					<div>
						<strong><?php esc_html_e( 'Database Maintenance', 'web-barracks-speed-engine' ); ?></strong>
						<p class="wbse-help"><?php esc_html_e( 'Clean post revisions, auto-drafts, and transients.', 'web-barracks-speed-engine' ); ?></p>
					</div>
					<a class="wbse-btn wbse-btn-outline" href="<?php echo esc_url( $settings_url . '#database' ); ?>"><?php esc_html_e( 'Manage Database', 'web-barracks-speed-engine' ); ?></a>
				</div>
			</div>
		</section>

		<!-- Environment Health -->
		<section class="wbse-card">
			<div class="wbse-section-head">
				<h2><?php esc_html_e( 'Hosting Environment', 'web-barracks-speed-engine' ); ?></h2>
				<p><?php esc_html_e( 'Server and WordPress runtime specifications.', 'web-barracks-speed-engine' ); ?></p>
			</div>

			<dl class="wbse-facts">
				<div>
					<dt><?php esc_html_e( 'PHP Version', 'web-barracks-speed-engine' ); ?></dt>
					<dd><strong><?php echo esc_html( PHP_VERSION ); ?></strong></dd>
				</div>
				<div>
					<dt><?php esc_html_e( 'WordPress Core', 'web-barracks-speed-engine' ); ?></dt>
					<dd><strong><?php echo esc_html( get_bloginfo( 'version' ) ); ?></strong></dd>
				</div>
				<div>
					<dt><?php esc_html_e( 'WP_CACHE Drop-in', 'web-barracks-speed-engine' ); ?></dt>
					<dd><span class="wbse-status <?php echo $wp_cache ? 'wbse-status-ok' : 'wbse-status-warn'; ?>"><?php echo $wp_cache ? esc_html__( 'Connected', 'web-barracks-speed-engine' ) : esc_html__( 'Not Set', 'web-barracks-speed-engine' ); ?></span></dd>
				</div>
				<div>
					<dt><?php esc_html_e( 'wp-content Directory', 'web-barracks-speed-engine' ); ?></dt>
					<dd><span class="wbse-status <?php echo wp_is_writable( WP_CONTENT_DIR ) ? 'wbse-status-ok' : 'wbse-status-warn'; ?>"><?php echo wp_is_writable( WP_CONTENT_DIR ) ? esc_html__( 'Writable', 'web-barracks-speed-engine' ) : esc_html__( 'Read Only', 'web-barracks-speed-engine' ); ?></span></dd>
				</div>
			</dl>

			<div style="margin-top: 16px;">
				<h3 style="font-size: 13px; font-weight: 700; margin-bottom: 8px;"><?php esc_html_e( 'PHP Acceleration Extensions', 'web-barracks-speed-engine' ); ?></h3>
				<ul class="wbse-pills">
					<?php foreach ( $extensions as $name => $loaded ) : ?>
						<li>
							<span class="wbse-status <?php echo $loaded ? 'wbse-status-ok' : 'wbse-status-muted'; ?>">
								<?php echo esc_html( $name ); ?>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	</div>

	<!-- Optimization Modules Table -->
	<section class="wbse-card wbse-card-table">
		<div class="wbse-section-head">
			<h2><?php esc_html_e( 'Optimization Modules Status', 'web-barracks-speed-engine' ); ?></h2>
			<p><?php esc_html_e( 'Live operational state of Web Barracks Speed Engine performance features.', 'web-barracks-speed-engine' ); ?></p>
		</div>

		<table class="widefat striped wbse-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Engine Module', 'web-barracks-speed-engine' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Operational Status', 'web-barracks-speed-engine' ); ?></th>
					<th scope="col" style="text-align: right;"><?php esc_html_e( 'Action', 'web-barracks-speed-engine' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $modules as $module ) : ?>
					<tr>
						<th scope="row" style="font-weight: 600;">
							<?php echo esc_html( $module['name'] ); ?>
						</th>
						<td>
							<span class="wbse-status <?php echo ( isset( $module['tone'] ) && 'ok' === $module['tone'] ) ? 'wbse-status-ok' : 'wbse-status-muted'; ?>">
								<?php echo esc_html( $module['detail'] ); ?>
							</span>
						</td>
						<td style="text-align: right;">
							<a href="<?php echo esc_url( $settings_url ); ?>" class="wbse-btn wbse-btn-outline" style="padding: 4px 10px; font-size: 12px; min-height: 28px;">
								<?php esc_html_e( 'Configure', 'web-barracks-speed-engine' ); ?>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</section>
</div><!-- /.wbse-dashboard-content -->
</main><!-- /.wbse-main -->
</div><!-- /.wbse-layout -->
</div><!-- /.wbse-wrap -->
<?php
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

