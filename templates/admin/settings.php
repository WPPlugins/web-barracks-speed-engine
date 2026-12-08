<?php
/**
 * Main Settings screen with modern tab panels and option rows.
 *
 * @package WebBarracks\SpeedEngine
 *
 * @var string                $current_page
 * @var array<string, string> $notice
 * @var array<string, mixed>  $settings
 * @var array<string, mixed>  $presets
 * @var array<string, int>    $db_counts
 * @var array<int, array{name: string, detail: string}> $modules
 * @var string                $report_text
 * @var string                $export_url
 * @var array{redis_ext: bool, memcached_ext: bool, active_dropin: bool, current_engine: string} $object_cache_diag
 * @var array{wp_cache: bool, dropin: string, blocked: string, stats: array{files: int, bytes: int, limited: bool}, queue: int} $cache_state
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template view variables.

include WBSE_PATH . 'templates/admin/header.php';

$paused        = ! empty( $settings['safe_mode'] );
$active_preset = $settings['active_preset'] ?? 'custom';
?>

<form id="wbse-settings-form" method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=wbse-settings' ) ); ?>">
	<?php wp_nonce_field( 'wbse_settings_action' ); ?>
	<input type="hidden" name="wbse_action" value="save">
	<input type="hidden" name="wbse_settings[active_preset]" id="wbse-active-preset-input" value="<?php echo esc_attr( $active_preset ); ?>">

	<!-- ==========================================
	     1. PRESETS PANEL (Pricing-Style Comparison & Profiles)
	     ========================================== -->
	<section class="wbse-panel is-active" id="wbse-panel-presets" data-wbse-panel="presets">
		<?php
		$feature_matrix      = \WebBarracks\SpeedEngine\Presets::feature_matrix();
		$custom_active_count = \WebBarracks\SpeedEngine\Presets::count_active( $settings );
		$total_features      = 23;
		?>

		<div class="wbse-card">
			<div class="wbse-section-head">
				<div class="wbse-section-head-title">
					<h2><?php esc_html_e( '1-Click Optimization Presets', 'web-barracks-speed-engine' ); ?></h2>
					<p><?php esc_html_e( 'Select an automated performance profile tested for speed, Core Web Vitals, and stability. See active options and features for each preset below.', 'web-barracks-speed-engine' ); ?></p>
				</div>
				<div class="wbse-section-head-meta">
					<?php /* translators: %d: total number of performance options */ ?>
					<span class="wbse-tag wbse-tag-primary"><?php echo esc_html( sprintf( __( '%d Total Performance Options', 'web-barracks-speed-engine' ), $total_features ) ); ?></span>
				</div>
			</div>

			<!-- Preset Pricing-Style Cards Grid -->
			<div class="wbse-presets-grid">
				<?php foreach ( $presets as $wbse_preset_id => $wbse_preset ) : ?>
					<?php
					$wbse_is_selected   = ( $active_preset === $wbse_preset_id );
					$wbse_active_count  = ( 'custom' === $wbse_preset_id ) ? $custom_active_count : ( $wbse_preset['active_count'] ?? 0 );
					$wbse_active_pct    = round( ( $wbse_active_count / $total_features ) * 100 );
					$wbse_badge_type    = $wbse_preset['badge_type'] ?? 'neutral';
					$wbse_is_popular    = ( 'popular' === $wbse_badge_type );
					$wbse_is_turbo      = ( 'turbo' === $wbse_badge_type );
					?>
					<div class="wbse-preset-card<?php echo $wbse_is_selected ? ' is-selected' : ''; ?><?php echo $wbse_is_popular ? ' is-popular' : ''; ?><?php echo $wbse_is_turbo ? ' is-turbo' : ''; ?>" data-preset-card="<?php echo esc_attr( $wbse_preset_id ); ?>">
						<div class="wbse-preset-header">
							<div class="wbse-preset-icon is-<?php echo esc_attr( $wbse_badge_type ); ?>">
								<?php echo $wbse_preset['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
							<span class="wbse-preset-badge is-<?php echo esc_attr( $wbse_badge_type ); ?>"><?php echo esc_html( $wbse_preset['badge'] ); ?></span>
						</div>

						<h3 class="wbse-preset-title"><?php echo esc_html( $wbse_preset['name'] ); ?></h3>
						
						<!-- Target Score & Speed Potential -->
						<div class="wbse-preset-target-row">
							<span class="wbse-preset-target-label"><?php echo esc_html( $wbse_preset['target_label'] ?? '' ); ?></span>
							<span class="wbse-preset-score-pill is-<?php echo esc_attr( $wbse_badge_type ); ?>">
								<strong><?php echo esc_html( $wbse_preset['target_score'] ?? '' ); ?></strong> <?php esc_html_e( 'PageSpeed', 'web-barracks-speed-engine' ); ?>
							</span>
						</div>

						<!-- Active Options Count Meter -->
						<div class="wbse-preset-meter-box">
							<div class="wbse-preset-meter-head">
								<span class="wbse-preset-meter-title"><?php esc_html_e( 'Active Optimizations', 'web-barracks-speed-engine' ); ?></span>
								<?php /* translators: 1: active features count, 2: total features count */ ?>
								<strong class="wbse-preset-meter-val"><?php echo esc_html( sprintf( __( '%1$d / %2$d Options', 'web-barracks-speed-engine' ), $wbse_active_count, $total_features ) ); ?></strong>
							</div>
							<div class="wbse-preset-meter-bar">
								<div class="wbse-preset-meter-fill is-<?php echo esc_attr( $wbse_badge_type ); ?>" style="width: <?php echo esc_attr( $wbse_active_pct ); ?>%;"></div>
							</div>
						</div>

						<p class="wbse-preset-desc"><?php echo esc_html( $wbse_preset['description'] ); ?></p>

						<!-- Key Features Checklist -->
						<div class="wbse-preset-checklist">
							<div class="wbse-preset-checklist-title"><?php esc_html_e( 'Included Features:', 'web-barracks-speed-engine' ); ?></div>
							<ul class="wbse-preset-features-list">
								<?php foreach ( ( $wbse_preset['highlights'] ?? array() ) as $wbse_highlight ) : ?>
									<li>
										<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
										<span><?php echo esc_html( $wbse_highlight ); ?></span>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>

						<div class="wbse-preset-actions">
							<?php if ( 'custom' === $wbse_preset_id ) : ?>
								<span class="wbse-preset-status-tag<?php echo $wbse_is_selected ? ' is-active' : ''; ?>">
									<?php echo $wbse_is_selected ? esc_html__( '✓ Current Active Mode', 'web-barracks-speed-engine' ) : esc_html__( 'Manual Configuration', 'web-barracks-speed-engine' ); ?>
								</span>
							<?php else : ?>
								<button type="button" class="wbse-btn wbse-btn-preset<?php echo $wbse_is_selected ? ' is-active' : ''; ?>" data-apply-preset="<?php echo esc_attr( $wbse_preset_id ); ?>">
									<?php echo $wbse_is_selected ? esc_html__( '✓ Active Profile', 'web-barracks-speed-engine' ) : esc_html__( 'Apply Profile', 'web-barracks-speed-engine' ); ?>
								</button>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<!-- Detailed Options Comparison Table -->
			<div class="wbse-preset-matrix-section">
				<div class="wbse-matrix-header">
					<div class="wbse-matrix-title-group">
						<div class="wbse-matrix-badge-icon">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
						</div>
						<div>
							<h3 class="wbse-matrix-title"><?php esc_html_e( 'Detailed Options Comparison Matrix', 'web-barracks-speed-engine' ); ?></h3>
							<p class="wbse-matrix-subtitle"><?php esc_html_e( 'Compare every individual performance toggle and rule configured by each preset.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
				</div>

				<div class="wbse-matrix-table-wrap">
					<table class="wbse-matrix-table">
						<thead>
							<tr>
								<th class="wbse-th-feature"><?php esc_html_e( 'Optimization Feature', 'web-barracks-speed-engine' ); ?></th>
								<th class="wbse-th-col<?php echo ( $active_preset === 'basic' ) ? ' is-active-col' : ''; ?>">
									<span><?php esc_html_e( 'Basic Safe', 'web-barracks-speed-engine' ); ?></span>
									<span class="wbse-th-sub"><?php esc_html_e( '6 Options', 'web-barracks-speed-engine' ); ?></span>
								</th>
								<th class="wbse-th-col<?php echo ( $active_preset === 'balanced' ) ? ' is-active-col' : ''; ?>">
									<span><?php esc_html_e( 'Balanced', 'web-barracks-speed-engine' ); ?></span>
									<span class="wbse-th-sub"><?php esc_html_e( '18 Options', 'web-barracks-speed-engine' ); ?></span>
								</th>
								<th class="wbse-th-col<?php echo ( $active_preset === 'aggressive' ) ? ' is-active-col' : ''; ?>">
									<span><?php esc_html_e( 'Maximum Turbo', 'web-barracks-speed-engine' ); ?></span>
									<span class="wbse-th-sub"><?php esc_html_e( '23 Options', 'web-barracks-speed-engine' ); ?></span>
								</th>
								<th class="wbse-th-col<?php echo ( $active_preset === 'custom' ) ? ' is-active-col' : ''; ?>">
									<span><?php esc_html_e( 'Custom Tuning', 'web-barracks-speed-engine' ); ?></span>
									<?php /* translators: %d: active count */ ?>
									<span class="wbse-th-sub"><?php echo esc_html( sprintf( __( '%d Active', 'web-barracks-speed-engine' ), $custom_active_count ) ); ?></span>
								</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $feature_matrix as $wbse_cat_key => $wbse_cat_data ) : ?>
								<tr class="wbse-matrix-cat-row">
									<td colspan="5">
										<div class="wbse-matrix-cat-head">
											<?php echo $wbse_cat_data['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											<span><?php echo esc_html( $wbse_cat_data['category'] ); ?></span>
										</div>
									</td>
								</tr>
								<?php foreach ( $wbse_cat_data['items'] as $wbse_item_key => $wbse_item ) : ?>
									<?php
									$wbse_basic_has      = ! empty( $presets['basic']['settings'][ $wbse_item_key ] );
									$wbse_balanced_has   = ! empty( $presets['balanced']['settings'][ $wbse_item_key ] );
									$wbse_aggressive_has = ! empty( $presets['aggressive']['settings'][ $wbse_item_key ] );
									$wbse_custom_has     = ! empty( $settings[ $wbse_item_key ] ) && 'disable' !== $settings[ $wbse_item_key ];
									?>
									<tr class="wbse-matrix-row">
										<td class="wbse-td-feature">
											<strong class="wbse-feature-name"><?php echo esc_html( $wbse_item['label'] ); ?></strong>
											<span class="wbse-feature-desc"><?php echo esc_html( $wbse_item['desc'] ); ?></span>
										</td>
										<td class="wbse-td-col<?php echo ( $active_preset === 'basic' ) ? ' is-active-col' : ''; ?>">
											<?php if ( $wbse_basic_has ) : ?>
												<span class="wbse-check-badge is-included" title="<?php esc_attr_e( 'Enabled in Basic Safe', 'web-barracks-speed-engine' ); ?>">
													<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
												</span>
											<?php else : ?>
												<span class="wbse-check-badge is-excluded" title="<?php esc_attr_e( 'Disabled in Basic Safe', 'web-barracks-speed-engine' ); ?>">&mdash;</span>
											<?php endif; ?>
										</td>
										<td class="wbse-td-col<?php echo ( $active_preset === 'balanced' ) ? ' is-active-col' : ''; ?>">
											<?php if ( $wbse_balanced_has ) : ?>
												<span class="wbse-check-badge is-included" title="<?php esc_attr_e( 'Enabled in Balanced', 'web-barracks-speed-engine' ); ?>">
													<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
												</span>
											<?php else : ?>
												<span class="wbse-check-badge is-excluded" title="<?php esc_attr_e( 'Disabled in Balanced', 'web-barracks-speed-engine' ); ?>">&mdash;</span>
											<?php endif; ?>
										</td>
										<td class="wbse-td-col<?php echo ( $active_preset === 'aggressive' ) ? ' is-active-col' : ''; ?>">
											<?php if ( $wbse_aggressive_has ) : ?>
												<span class="wbse-check-badge is-included" title="<?php esc_attr_e( 'Enabled in Maximum Turbo', 'web-barracks-speed-engine' ); ?>">
													<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
												</span>
											<?php else : ?>
												<span class="wbse-check-badge is-excluded" title="<?php esc_attr_e( 'Disabled in Maximum Turbo', 'web-barracks-speed-engine' ); ?>">&mdash;</span>
											<?php endif; ?>
										</td>
										<td class="wbse-td-col<?php echo ( $active_preset === 'custom' ) ? ' is-active-col' : ''; ?>">
											<?php if ( $wbse_custom_has ) : ?>
												<span class="wbse-check-badge is-included is-live" title="<?php esc_attr_e( 'Currently active in your settings', 'web-barracks-speed-engine' ); ?>">
													<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
												</span>
											<?php else : ?>
												<span class="wbse-check-badge is-excluded" title="<?php esc_attr_e( 'Currently inactive in your settings', 'web-barracks-speed-engine' ); ?>">&mdash;</span>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</section>

	<!-- ==========================================
	     2. PAGE CACHE PANEL
	     ========================================== -->
	<section class="wbse-panel" id="wbse-panel-cache" data-wbse-panel="cache">
		<div class="wbse-card">
			<div class="wbse-section-head">
				<div class="wbse-section-head-title">
					<h2><?php esc_html_e( 'Page Cache Configuration', 'web-barracks-speed-engine' ); ?></h2>
					<p><?php esc_html_e( 'Store pre-rendered HTML static pages on disk for near-instant responses. Admin, carts, and checkout remain uncached.', 'web-barracks-speed-engine' ); ?></p>
				</div>
				<div class="wbse-section-status">
					<span class="wbse-pill <?php echo ! empty( $settings['page_cache'] ) ? 'wbse-pill-status' : ''; ?>">
						<span class="wbse-status-dot"></span>
						<?php echo ! empty( $settings['page_cache'] ) ? esc_html__( 'Cache Active', 'web-barracks-speed-engine' ) : esc_html__( 'Cache Disabled', 'web-barracks-speed-engine' ); ?>
					</span>
				</div>
			</div>

			<!-- Core Cache Controls -->
			<div class="wbse-setting-group">
				<!-- Disk Page Cache -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-primary">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 7h14v11H5zM8 7V5h8v2"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-page-cache" class="wbse-setting-title"><?php esc_html_e( 'Disk Page Cache', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-primary"><?php esc_html_e( 'Core Engine', 'web-barracks-speed-engine' ); ?></span>
								<span class="wbse-tag wbse-tag-rec"><?php esc_html_e( 'Recommended', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Generates and serves static HTML files directly from disk, drastically decreasing Server Response Time (TTFB).', 'web-barracks-speed-engine' ); ?></p>
							<?php if ( 'cache_blocked_conflict' === $cache_state['blocked'] ) : ?>
								<p class="wbse-alert wbse-alert-warn"><?php esc_html_e( 'Another cache plugin is active. Deactivate it to enable this engine.', 'web-barracks-speed-engine' ); ?></p>
							<?php endif; ?>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-page-cache">
							<input type="hidden" name="wbse_settings[page_cache]" value="0">
							<input id="wbse-page-cache" type="checkbox" name="wbse_settings[page_cache]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['page_cache'] ) ); ?> <?php disabled( '' !== $cache_state['blocked'] ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['page_cache'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Early Cache Drop-in -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-success">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polyline></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-confirm-wp-cache" class="wbse-setting-title"><?php esc_html_e( 'Early Cache Drop-in (advanced-cache.php)', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-rec"><?php esc_html_e( 'Ultra Low CPU', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php echo $cache_state['wp_cache'] ? esc_html__( 'WP_CACHE is active. Stored pages are served immediately before WordPress core boots.', 'web-barracks-speed-engine' ) : esc_html__( 'Synchronizes WP_CACHE in wp-config.php and deploys advanced-cache.php to serve pages with minimal CPU usage.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-confirm-wp-cache">
							<input id="wbse-confirm-wp-cache" type="checkbox" name="wbse_confirm_wp_cache" value="1" class="wbse-switch-input" <?php checked( $cache_state['wp_cache'] ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo $cache_state['wp_cache'] ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Mobile Cache -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-cache-mobile" class="wbse-setting-title"><?php esc_html_e( 'Separate Mobile Cache', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-neutral"><?php esc_html_e( 'Mobile / AMP', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Generates and stores dedicated cache copies for smartphone visitors. Essential if your theme has mobile-only markup.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-cache-mobile">
							<input type="hidden" name="wbse_settings[cache_mobile]" value="0">
							<input id="wbse-cache-mobile" type="checkbox" name="wbse_settings[cache_mobile]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['cache_mobile'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['cache_mobile'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Logged-in User Cache -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-cache-logged-in" class="wbse-setting-title"><?php esc_html_e( 'Logged-in User Cache', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-cwv"><?php esc_html_e( 'Private Cache', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Keep OFF for membership, community, and eCommerce sites to prevent user data cross-contamination.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-cache-logged-in">
							<input type="hidden" name="wbse_settings[cache_logged_in]" value="0">
							<input id="wbse-cache-logged-in" type="checkbox" name="wbse_settings[cache_logged_in]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['cache_logged_in'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['cache_logged_in'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Query Strings Caching -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-cache-query" class="wbse-setting-title"><?php esc_html_e( 'Cache Query Strings (GET Parameters)', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Caches URLs containing query parameters as distinct pages. Marketing parameters below are stripped and share cache.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-cache-query">
							<input type="hidden" name="wbse_settings[cache_with_query]" value="0">
							<input id="wbse-cache-query" type="checkbox" name="wbse_settings[cache_with_query]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['cache_with_query'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['cache_with_query'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- REST API Caching -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-cache-rest" class="wbse-setting-title"><?php esc_html_e( 'Cache REST API Responses', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-primary"><?php esc_html_e( 'Headless / App', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Caches public WordPress REST API GET requests for headless frontends and mobile apps.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-cache-rest">
							<input type="hidden" name="wbse_settings[cache_rest]" value="0">
							<input id="wbse-cache-rest" type="checkbox" name="wbse_settings[cache_rest]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['cache_rest'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['cache_rest'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Feeds Caching -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 11a9 9 0 0 1 9 9"></path><path d="M4 4a16 16 0 0 1 16 16"></path><circle cx="5" cy="19" r="1"></circle></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-cache-feed" class="wbse-setting-title"><?php esc_html_e( 'Cache RSS / Atom Feeds', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Caches blog RSS and Atom feed requests to prevent server spikes during feed reader crawls.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-cache-feed">
							<input type="hidden" name="wbse_settings[cache_feed]" value="0">
							<input id="wbse-cache-feed" type="checkbox" name="wbse_settings[cache_feed]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['cache_feed'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['cache_feed'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>
				<!-- PRO FEATURE: Multisite Global Network Cache & Edge Sync -->
				<div class="wbse-setting-row wbse-setting-row--pro">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-pro">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<span class="wbse-setting-title"><?php esc_html_e( 'Multisite Global Network Cache & Edge Sync', 'web-barracks-speed-engine' ); ?></span>
								<span class="wbse-tag-pro"><?php esc_html_e( 'PRO', 'web-barracks-speed-engine' ); ?></span>
								<span class="wbse-tag wbse-tag-primary"><?php esc_html_e( 'Enterprise', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Specialized drop-in caching optimized for WordPress Multisite networks, subdomains, and multi-domain mapping with isolated cache trees.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<a href="<?php echo esc_url( function_exists( 'wbse' ) ? wbse()->pro()->get_upgrade_url( 'multisite_cache' ) : 'https://webbarracks.com/speed-engine-pro/' ); ?>" target="_blank" rel="noopener noreferrer" class="wbse-btn-pro-unlock">
							<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
							<span><?php esc_html_e( 'Unlock in Pro', 'web-barracks-speed-engine' ); ?></span>
						</a>
					</div>
				</div>
			</div>

			<!-- Multiline Exclusions & Marketing Parameters -->
			<div class="wbse-setting-card">
				<div class="wbse-setting-card-head">
					<div class="wbse-setting-card-title-wrap">
						<div class="wbse-setting-icon-box is-amber">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
						</div>
						<div>
							<h3 class="wbse-setting-card-title"><?php esc_html_e( 'Ignored Marketing Parameters (Drop Query String)', 'web-barracks-speed-engine' ); ?></h3>
							<p class="wbse-setting-card-desc"><?php esc_html_e( 'One parameter per line. URLs with these parameters will share the primary cached page (e.g. Google Ads, Facebook, Mailchimp click IDs).', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<span class="wbse-tag wbse-tag-outline"><?php esc_html_e( '1 per line', 'web-barracks-speed-engine' ); ?></span>
				</div>
				<textarea id="wbse-ignored-query" class="wbse-code-textarea" name="wbse_settings[ignored_query_args]" rows="6"><?php echo esc_textarea( (string) $settings['ignored_query_args'] ); ?></textarea>
			</div>

			<div class="wbse-setting-card">
				<div class="wbse-setting-card-head">
					<div class="wbse-setting-card-title-wrap">
						<div class="wbse-setting-icon-box">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg>
						</div>
						<div>
							<h3 class="wbse-setting-card-title"><?php esc_html_e( 'Never Cache URLs (URI Exclusions)', 'web-barracks-speed-engine' ); ?></h3>
							<p class="wbse-setting-card-desc"><?php esc_html_e( 'One relative path per line (e.g. /custom-checkout/ or /members/). Note: wp-admin, login, cart, and account pages are skipped automatically.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<span class="wbse-tag wbse-tag-outline"><?php esc_html_e( 'Path patterns', 'web-barracks-speed-engine' ); ?></span>
				</div>
				<textarea id="wbse-reject-paths" class="wbse-code-textarea" name="wbse_settings[cache_reject_paths]" rows="5" placeholder="/custom-cart/&#10;/dashboard/"><?php echo esc_textarea( (string) $settings['cache_reject_paths'] ); ?></textarea>
			</div>

			<div class="wbse-grid">
				<div class="wbse-setting-card" style="margin-bottom: 0;">
					<div class="wbse-setting-card-head">
						<div class="wbse-setting-card-title-wrap">
							<h3 class="wbse-setting-card-title"><?php esc_html_e( 'Never Cache Cookies', 'web-barracks-speed-engine' ); ?></h3>
						</div>
						<span class="wbse-tag wbse-tag-outline"><?php esc_html_e( 'Cookie name', 'web-barracks-speed-engine' ); ?></span>
					</div>
					<p class="wbse-setting-card-desc" style="margin-bottom: 10px;"><?php esc_html_e( 'Visitors with matching cookie names bypass the page cache.', 'web-barracks-speed-engine' ); ?></p>
					<textarea id="wbse-reject-cookies" class="wbse-code-textarea" name="wbse_settings[cache_reject_cookies]" rows="4" placeholder="custom_session_id&#10;my_auth"><?php echo esc_textarea( (string) $settings['cache_reject_cookies'] ); ?></textarea>
				</div>

				<div class="wbse-setting-card" style="margin-bottom: 0;">
					<div class="wbse-setting-card-head">
						<div class="wbse-setting-card-title-wrap">
							<h3 class="wbse-setting-card-title"><?php esc_html_e( 'Never Cache User Agents', 'web-barracks-speed-engine' ); ?></h3>
						</div>
						<span class="wbse-tag wbse-tag-outline"><?php esc_html_e( 'User agent substring', 'web-barracks-speed-engine' ); ?></span>
					</div>
					<p class="wbse-setting-card-desc" style="margin-bottom: 10px;"><?php esc_html_e( 'Specific crawlers or browsers that should always bypass cache.', 'web-barracks-speed-engine' ); ?></p>
					<textarea id="wbse-reject-ua" class="wbse-code-textarea" name="wbse_settings[cache_reject_ua]" rows="4" placeholder="CustomBot&#10;InternalCrawler"><?php echo esc_textarea( (string) $settings['cache_reject_ua'] ); ?></textarea>
				</div>
			</div>
		</div>
	</section>

	<!-- ==========================================
	     3. PURGE & TTL PANEL (LiteSpeed Purge/TTL equivalent)
	     ========================================== -->
	<section class="wbse-panel" id="wbse-panel-ttl_purge" data-wbse-panel="ttl_purge">
		<div class="wbse-card">
			<div class="wbse-section-head">
				<div class="wbse-section-head-title">
					<h2><?php esc_html_e( 'Cache Expiry (TTL) & Automated Purge Rules', 'web-barracks-speed-engine' ); ?></h2>
					<p><?php esc_html_e( 'Granular control over cache lifetime and which archives or pages are automatically purged when content updates.', 'web-barracks-speed-engine' ); ?></p>
				</div>
				<button type="button" class="wbse-btn wbse-btn-outline" data-wbse-action="purge_cache">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
					<?php esc_html_e( 'Purge All Cache Now', 'web-barracks-speed-engine' ); ?>
				</button>
			</div>

			<!-- TTL Controls -->
			<div class="wbse-setting-group">
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-primary">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-cache-lifetime" class="wbse-setting-title"><?php esc_html_e( 'Default Cache Lifetime (Standard Pages)', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-primary"><?php esc_html_e( 'Default TTL', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'How long static cached HTML files stay valid on disk before being regenerated.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<div class="wbse-input-unit-group">
							<input id="wbse-cache-lifetime" class="wbse-input-styled" type="number" min="1" max="168" name="wbse_settings[cache_lifetime_hours]" value="<?php echo esc_attr( (string) $settings['cache_lifetime_hours'] ); ?>">
							<span class="wbse-input-unit-badge"><?php esc_html_e( 'Hours', 'web-barracks-speed-engine' ); ?></span>
						</div>
					</div>
				</div>

				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-ttl-front" class="wbse-setting-title"><?php esc_html_e( 'Front Page TTL', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Dedicated expiry for your front page in seconds (default 604,800 = 7 days). Front page auto-purges whenever any post publishes.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<div class="wbse-input-unit-group">
							<input id="wbse-ttl-front" class="wbse-input-styled" type="number" min="300" max="2592000" name="wbse_settings[cache_ttl_front]" value="<?php echo esc_attr( (string) ( $settings['cache_ttl_front'] ?? 604800 ) ); ?>">
							<span class="wbse-input-unit-badge"><?php esc_html_e( 'Sec', 'web-barracks-speed-engine' ); ?></span>
						</div>
					</div>
				</div>

				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-ttl-404" class="wbse-setting-title"><?php esc_html_e( '404 Error Pages TTL', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Cache duration for 404 Not Found pages to protect your database during crawler scans (default: 3600 seconds).', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<div class="wbse-input-unit-group">
							<input id="wbse-ttl-404" class="wbse-input-styled" type="number" min="0" max="86400" name="wbse_settings[cache_ttl_404]" value="<?php echo esc_attr( (string) ( $settings['cache_ttl_404'] ?? 3600 ) ); ?>">
							<span class="wbse-input-unit-badge"><?php esc_html_e( 'Sec', 'web-barracks-speed-engine' ); ?></span>
						</div>
					</div>
				</div>
			</div>

			<!-- Automated Purge Rules -->
			<div class="wbse-section-head" style="margin-top: 30px;">
				<div class="wbse-section-head-title">
					<h2><?php esc_html_e( 'Automatic Purge Rules on Post Publish & Update', 'web-barracks-speed-engine' ); ?></h2>
					<p><?php esc_html_e( 'Select which associated archives and pages are automatically cleared when a post or page is published or edited.', 'web-barracks-speed-engine' ); ?></p>
				</div>
			</div>

			<div class="wbse-setting-group">
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-success">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-purge-front" class="wbse-setting-title"><?php esc_html_e( 'Purge Front Page & Home', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-rec"><?php esc_html_e( 'Recommended', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Automatically purges the site front page and blog index so latest articles appear instantly.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-purge-front">
							<input type="hidden" name="wbse_settings[purge_front_page]" value="0">
							<input id="wbse-purge-front" type="checkbox" name="wbse_settings[purge_front_page]" value="1" class="wbse-switch-input" <?php checked( ! isset( $settings['purge_front_page'] ) || ! empty( $settings['purge_front_page'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ( ! isset( $settings['purge_front_page'] ) || ! empty( $settings['purge_front_page'] ) ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-purge-terms" class="wbse-setting-title"><?php esc_html_e( 'Purge Category & Tag Archives', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-rec"><?php esc_html_e( 'Recommended', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Purges taxonomy term archive pages assigned to the updated post.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-purge-terms">
							<input type="hidden" name="wbse_settings[purge_term]" value="0">
							<input id="wbse-purge-terms" type="checkbox" name="wbse_settings[purge_term]" value="1" class="wbse-switch-input" <?php checked( ! isset( $settings['purge_term'] ) || ! empty( $settings['purge_term'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ( ! isset( $settings['purge_term'] ) || ! empty( $settings['purge_term'] ) ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-purge-upgrade" class="wbse-setting-title"><?php esc_html_e( 'Purge All on WordPress / Plugin Upgrade', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Automatically purges all cached HTML and assets whenever WordPress core, active themes, or plugins update.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-purge-upgrade">
							<input type="hidden" name="wbse_settings[purge_on_upgrade]" value="0">
							<input id="wbse-purge-upgrade" type="checkbox" name="wbse_settings[purge_on_upgrade]" value="1" class="wbse-switch-input" <?php checked( ! isset( $settings['purge_on_upgrade'] ) || ! empty( $settings['purge_on_upgrade'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ( ! isset( $settings['purge_on_upgrade'] ) || ! empty( $settings['purge_on_upgrade'] ) ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- ==========================================
	     4. BROWSER CACHE & SERVER COMPRESSION
	     ========================================== -->
	<section class="wbse-panel" id="wbse-panel-browser" data-wbse-panel="browser">
		<div class="wbse-card">
			<div class="wbse-section-head">
				<div class="wbse-section-head-title">
					<h2><?php esc_html_e( 'Browser Caching & Server Compression', 'web-barracks-speed-engine' ); ?></h2>
					<p><?php esc_html_e( 'Instruct visitors\' browsers to store static files (CSS, JS, images, fonts) locally for repeat visits, eliminating repeat HTTP downloads.', 'web-barracks-speed-engine' ); ?></p>
				</div>
			</div>

			<div class="wbse-setting-group">
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-primary">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"></polygon></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-browser-cache" class="wbse-setting-title"><?php esc_html_e( 'Browser Caching (Expires & Cache-Control)', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-primary"><?php esc_html_e( 'PageSpeed CWV', 'web-barracks-speed-engine' ); ?></span>
								<span class="wbse-tag wbse-tag-rec"><?php esc_html_e( 'Recommended', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Configures long-lived HTTP caching headers (Cache-Control: max-age, public, immutable) for static media and stylesheets.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-browser-cache">
							<input type="hidden" name="wbse_settings[browser_cache]" value="0">
							<input id="wbse-browser-cache" type="checkbox" name="wbse_settings[browser_cache]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['browser_cache'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['browser_cache'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-browser-ttl" class="wbse-setting-title"><?php esc_html_e( 'Browser Cache Duration (TTL)', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Recommended duration: 365 days. Static assets utilize cache-busting query versioning when modified.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<div class="wbse-input-unit-group">
							<input id="wbse-browser-ttl" class="wbse-input-styled" type="number" min="1" max="730" name="wbse_settings[browser_cache_ttl]" value="<?php echo esc_attr( (string) ( $settings['browser_cache_ttl'] ?? 365 ) ); ?>">
							<span class="wbse-input-unit-badge"><?php esc_html_e( 'Days', 'web-barracks-speed-engine' ); ?></span>
						</div>
					</div>
				</div>

				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-success">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"></path><path d="m8 17 4-4 4 4"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-gzip-compression" class="wbse-setting-title"><?php esc_html_e( 'Server Gzip & Brotli Compression', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-rec"><?php esc_html_e( 'Bandwidth Saver', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Compresses text, JSON, HTML, and SVG assets before sending them over the wire via mod_deflate.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-gzip-compression">
							<input type="hidden" name="wbse_settings[gzip_compression]" value="0">
							<input id="wbse-gzip-compression" type="checkbox" name="wbse_settings[gzip_compression]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['gzip_compression'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['gzip_compression'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- ==========================================
	     5. OBJECT CACHE PANEL (Redis & Memcached)
	     ========================================== -->
	<section class="wbse-panel" id="wbse-panel-object" data-wbse-panel="object">
		<div class="wbse-card">
			<div class="wbse-section-head">
				<div class="wbse-section-head-title">
					<h2><?php esc_html_e( 'Object Cache Configuration (Redis & Memcached)', 'web-barracks-speed-engine' ); ?></h2>
					<p><?php esc_html_e( 'Store database queries and complex objects in high-speed RAM to eliminate redundant MySQL queries.', 'web-barracks-speed-engine' ); ?></p>
				</div>
				<div class="wbse-section-status">
					<span class="wbse-pill <?php echo ! empty( $object_cache_diag['redis_ext'] ) || ! empty( $object_cache_diag['memcached_ext'] ) ? 'wbse-pill-status' : 'wbse-pill-warn'; ?>">
						<span class="wbse-status-dot"></span>
						<?php echo ! empty( $object_cache_diag['redis_ext'] ) ? esc_html__( 'Redis PHP Ready', 'web-barracks-speed-engine' ) : ( ! empty( $object_cache_diag['memcached_ext'] ) ? esc_html__( 'Memcached PHP Ready', 'web-barracks-speed-engine' ) : esc_html__( 'No Memory Driver Detected', 'web-barracks-speed-engine' ) ); ?>
					</span>
				</div>
			</div>

			<div class="wbse-setting-group">
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-primary">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-object-cache" class="wbse-setting-title"><?php esc_html_e( 'Object Cache', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Connects WordPress object cache to your in-memory Redis or Memcached server.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-object-cache">
							<input type="hidden" name="wbse_settings[object_cache]" value="0">
							<input id="wbse-object-cache" type="checkbox" name="wbse_settings[object_cache]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['object_cache'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['object_cache'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label class="wbse-setting-title"><?php esc_html_e( 'Memory Engine Method', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Choose which memory daemon to use for storing cached objects.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<div class="wbse-segmented-control">
							<label class="wbse-segment">
								<input type="radio" name="wbse_settings[object_cache_method]" value="redis" <?php checked( ( $settings['object_cache_method'] ?? 'redis' ), 'redis' ); ?>>
								<span class="wbse-segment-text">Redis</span>
							</label>
							<label class="wbse-segment">
								<input type="radio" name="wbse_settings[object_cache_method]" value="memcached" <?php checked( ( $settings['object_cache_method'] ?? 'redis' ), 'memcached' ); ?>>
								<span class="wbse-segment-text">Memcached</span>
							</label>
						</div>
					</div>
				</div>
			</div>

			<!-- Connection Settings Grid -->
			<div class="wbse-setting-card">
				<div class="wbse-setting-card-head">
					<div class="wbse-setting-card-title-wrap">
						<h3 class="wbse-setting-card-title"><?php esc_html_e( 'Server Connection Details', 'web-barracks-speed-engine' ); ?></h3>
					</div>
					<button type="button" id="wbse-btn-test-object-cache" class="wbse-btn wbse-btn-outline">
						<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
						<?php esc_html_e( 'Test Server Connection', 'web-barracks-speed-engine' ); ?>
					</button>
				</div>

				<div id="wbse-object-cache-test-result" style="display: none; margin-bottom: 16px;"></div>

				<div class="wbse-grid">
					<div>
						<label class="wbse-setting-title" for="wbse-oc-host"><?php esc_html_e( 'Host IP / Socket', 'web-barracks-speed-engine' ); ?></label>
						<p class="wbse-setting-desc" style="margin-bottom: 8px;"><?php esc_html_e( 'Usually 127.0.0.1 or localhost.', 'web-barracks-speed-engine' ); ?></p>
						<input id="wbse-oc-host" class="wbse-input" style="width: 100%;" type="text" name="wbse_settings[object_cache_host]" value="<?php echo esc_attr( (string) ( $settings['object_cache_host'] ?? '127.0.0.1' ) ); ?>">
					</div>

					<div>
						<label class="wbse-setting-title" for="wbse-oc-port"><?php esc_html_e( 'Port', 'web-barracks-speed-engine' ); ?></label>
						<p class="wbse-setting-desc" style="margin-bottom: 8px;"><?php esc_html_e( 'Default: 6379 for Redis, 11211 for Memcached.', 'web-barracks-speed-engine' ); ?></p>
						<input id="wbse-oc-port" class="wbse-input" style="width: 100%;" type="number" min="1" max="65535" name="wbse_settings[object_cache_port]" value="<?php echo esc_attr( (string) ( $settings['object_cache_port'] ?? 6379 ) ); ?>">
					</div>
				</div>

				<div class="wbse-grid" style="margin-top: 16px; margin-bottom: 0;">
					<div>
						<label class="wbse-setting-title" for="wbse-oc-password"><?php esc_html_e( 'Password (Optional)', 'web-barracks-speed-engine' ); ?></label>
						<p class="wbse-setting-desc" style="margin-bottom: 8px;"><?php esc_html_e( 'Authentication password if required by Redis.', 'web-barracks-speed-engine' ); ?></p>
						<input id="wbse-oc-password" class="wbse-input" style="width: 100%;" type="password" name="wbse_settings[object_cache_password]" value="<?php echo esc_attr( (string) ( $settings['object_cache_password'] ?? '' ) ); ?>">
					</div>

					<div>
						<label class="wbse-setting-title" for="wbse-oc-db"><?php esc_html_e( 'Database Index (Redis only)', 'web-barracks-speed-engine' ); ?></label>
						<p class="wbse-setting-desc" style="margin-bottom: 8px;"><?php esc_html_e( 'Default is 0 (0-15).', 'web-barracks-speed-engine' ); ?></p>
						<input id="wbse-oc-db" class="wbse-input" style="width: 100%;" type="number" min="0" max="15" name="wbse_settings[object_cache_db]" value="<?php echo esc_attr( (string) ( $settings['object_cache_db'] ?? 0 ) ); ?>">
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- ==========================================
	     6. CSS OPTIMIZE PANEL
	     ========================================== -->
	<section class="wbse-panel" id="wbse-panel-css" data-wbse-panel="css">
		<div class="wbse-card">
			<div class="wbse-section-head">
				<div class="wbse-section-head-title">
					<h2><?php esc_html_e( 'CSS Stylesheet Optimization', 'web-barracks-speed-engine' ); ?></h2>
					<p><?php esc_html_e( 'Minify, combine, and eliminate render-blocking CSS to accelerate First Contentful Paint.', 'web-barracks-speed-engine' ); ?></p>
				</div>
			</div>

			<div class="wbse-setting-group">
				<!-- CSS Minify -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-primary">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-css-minify" class="wbse-setting-title"><?php esc_html_e( 'CSS Minify', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-primary"><?php esc_html_e( 'Safe', 'web-barracks-speed-engine' ); ?></span>
								<span class="wbse-tag wbse-tag-rec"><?php esc_html_e( 'Recommended', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Removes comments, whitespace, and unnecessary formatting from local stylesheets.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-css-minify">
							<input type="hidden" name="wbse_settings[css_minify]" value="0">
							<input id="wbse-css-minify" type="checkbox" name="wbse_settings[css_minify]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['css_minify'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['css_minify'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- CSS Combine -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="9" y1="3" x2="9" y2="21"></line></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-css-combine" class="wbse-setting-title"><?php esc_html_e( 'CSS Combine', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-neutral"><?php esc_html_e( 'HTTP/1 & HTTP/2', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Combines consecutive local stylesheets into single files to reduce HTTP request count.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-css-combine">
							<input type="hidden" name="wbse_settings[css_combine]" value="0">
							<input id="wbse-css-combine" type="checkbox" name="wbse_settings[css_combine]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['css_combine'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['css_combine'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Critical / Asynchronous CSS -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-amber">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polyline></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-critical-css" class="wbse-setting-title"><?php esc_html_e( 'Asynchronous CSS (Eliminate Render Blocking)', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-cwv"><?php esc_html_e( 'PageSpeed 95+', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Loads non-critical CSS asynchronously via preload with noscript fallback, eliminating render-blocking CSS delays.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-critical-css">
							<input type="hidden" name="wbse_settings[critical_css]" value="0">
							<input id="wbse-critical-css" type="checkbox" name="wbse_settings[critical_css]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['critical_css'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['critical_css'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Font Display Swap -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-success">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V4h16v3M9 20h6M12 4v16"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-font-swap" class="wbse-setting-title"><?php esc_html_e( 'Font Display Swap (font-display: swap)', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-rec"><?php esc_html_e( 'Fix FOIT', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Appends display=swap to Google Fonts to guarantee text remains visible while webfonts are downloading.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-font-swap">
							<input type="hidden" name="wbse_settings[font_swap]" value="0">
							<input id="wbse-font-swap" type="checkbox" name="wbse_settings[font_swap]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['font_swap'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['font_swap'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>
				<!-- PRO FEATURE: Dynamic Unused CSS (UCCS) Removal -->
				<div class="wbse-setting-row wbse-setting-row--pro">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-pro">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polyline></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<span class="wbse-setting-title"><?php esc_html_e( 'Dynamic Unused CSS (UCCS) Removal', 'web-barracks-speed-engine' ); ?></span>
								<span class="wbse-tag-pro"><?php esc_html_e( 'PRO', 'web-barracks-speed-engine' ); ?></span>
								<span class="wbse-tag wbse-tag-primary"><?php esc_html_e( 'FCP & LCP Boost', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Scans each page and automatically tree-shakes 100% of unused CSS rules, reducing stylesheet payload by up to 90%.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<a href="<?php echo esc_url( function_exists( 'wbse' ) ? wbse()->pro()->get_upgrade_url( 'unused_css' ) : 'https://webbarracks.com/speed-engine-pro/' ); ?>" target="_blank" rel="noopener noreferrer" class="wbse-btn-pro-unlock">
							<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
							<span><?php esc_html_e( 'Unlock in Pro', 'web-barracks-speed-engine' ); ?></span>
						</a>
					</div>
				</div>

				<!-- PRO FEATURE: Cloud Critical CSS Generator -->
				<div class="wbse-setting-row wbse-setting-row--pro">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-pro">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polygon points="12 6 12 12 16 14"></polygon></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<span class="wbse-setting-title"><?php esc_html_e( 'Automated Cloud Critical CSS', 'web-barracks-speed-engine' ); ?></span>
								<span class="wbse-tag-pro"><?php esc_html_e( 'PRO', 'web-barracks-speed-engine' ); ?></span>
								<span class="wbse-tag wbse-tag-cwv"><?php esc_html_e( 'Score 98-100', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Generates exact above-the-fold Critical CSS on cloud clusters per page type (mobile and desktop) and inlines it automatically.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<a href="<?php echo esc_url( function_exists( 'wbse' ) ? wbse()->pro()->get_upgrade_url( 'critical_css' ) : 'https://webbarracks.com/speed-engine-pro/' ); ?>" target="_blank" rel="noopener noreferrer" class="wbse-btn-pro-unlock">
							<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
							<span><?php esc_html_e( 'Unlock in Pro', 'web-barracks-speed-engine' ); ?></span>
						</a>
					</div>
				</div>
			</div>

			<!-- CSS Exclusions -->
			<div class="wbse-setting-card">
				<div class="wbse-setting-card-head">
					<div class="wbse-setting-card-title-wrap">
						<h3 class="wbse-setting-card-title"><?php esc_html_e( 'Exclude CSS from Optimization', 'web-barracks-speed-engine' ); ?></h3>
					</div>
					<span class="wbse-tag wbse-tag-outline"><?php esc_html_e( 'URL substring', 'web-barracks-speed-engine' ); ?></span>
				</div>
				<p class="wbse-setting-card-desc" style="margin-bottom: 10px;"><?php esc_html_e( 'Stylesheets matching any of these lines will be left completely untouched.', 'web-barracks-speed-engine' ); ?></p>
				<textarea id="wbse-exclude-css" class="wbse-code-textarea" name="wbse_settings[exclude_css]" rows="5" placeholder="elementor-post-&#10;woocommerce.css"><?php echo esc_textarea( (string) $settings['exclude_css'] ); ?></textarea>
			</div>
		</div>
	</section>

	<!-- ==========================================
	     7. JS OPTIMIZE PANEL
	     ========================================== -->
	<section class="wbse-panel" id="wbse-panel-js" data-wbse-panel="js">
		<div class="wbse-card">
			<div class="wbse-section-head">
				<div class="wbse-section-head-title">
					<h2><?php esc_html_e( 'JavaScript Optimization & Execution Timing', 'web-barracks-speed-engine' ); ?></h2>
					<p><?php esc_html_e( 'Defer or delay non-critical JavaScript to achieve maximum Google PageSpeed and Lighthouse Interaction scores.', 'web-barracks-speed-engine' ); ?></p>
				</div>
			</div>

			<div class="wbse-setting-group">
				<!-- JS Defer -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-primary">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-js-defer" class="wbse-setting-title"><?php esc_html_e( 'Load JS Deferred', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-primary"><?php esc_html_e( 'Safe Defer', 'web-barracks-speed-engine' ); ?></span>
								<span class="wbse-tag wbse-tag-rec"><?php esc_html_e( 'Recommended', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Adds defer attribute to scripts, downloading them in background without blocking initial HTML rendering.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-js-defer">
							<input type="hidden" name="wbse_settings[js_defer]" value="0">
							<input id="wbse-js-defer" type="checkbox" name="wbse_settings[js_defer]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['js_defer'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['js_defer'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Delay JS Execution -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-amber">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-js-delay" class="wbse-setting-title"><?php esc_html_e( 'Delay JavaScript Execution (Until User Interaction)', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-cwv"><?php esc_html_e( 'PageSpeed 95-100', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Delays execution of heavy scripts until user touches, scrolls, or moves mouse. Massive improvement to Total Blocking Time (TBT).', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-js-delay">
							<input type="hidden" name="wbse_settings[js_delay]" value="0">
							<input id="wbse-js-delay" type="checkbox" name="wbse_settings[js_delay]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['js_delay'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['js_delay'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Delay JS Timeout -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-delay-timeout" class="wbse-setting-title"><?php esc_html_e( 'Delay Execution Timeout', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Automatically triggers delayed scripts after this many seconds if visitor does not interact (default: 5 seconds).', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<div class="wbse-input-unit-group">
							<input id="wbse-delay-timeout" class="wbse-input-styled" type="number" min="1" max="30" name="wbse_settings[delay_js_timeout]" value="<?php echo esc_attr( (string) ( $settings['delay_js_timeout'] ?? 5 ) ); ?>">
							<span class="wbse-input-unit-badge"><?php esc_html_e( 'Sec', 'web-barracks-speed-engine' ); ?></span>
						</div>
					</div>
				</div>

				<!-- JS Minify -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-js-minify" class="wbse-setting-title"><?php esc_html_e( 'JS Minify', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Removes comments, spaces, and newline bloat from local script files.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-js-minify">
							<input type="hidden" name="wbse_settings[js_minify]" value="0">
							<input id="wbse-js-minify" type="checkbox" name="wbse_settings[js_minify]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['js_minify'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['js_minify'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Remove Query Strings -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-success">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-remove-query" class="wbse-setting-title"><?php esc_html_e( 'Remove Query Strings from Static Resources (?ver=)', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-rec"><?php esc_html_e( 'Proxy Cache', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Removes version query strings from script and stylesheet tags to improve proxy caching.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-remove-query">
							<input type="hidden" name="wbse_settings[remove_query_strings]" value="0">
							<input id="wbse-remove-query" type="checkbox" name="wbse_settings[remove_query_strings]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['remove_query_strings'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['remove_query_strings'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>
			</div>

			<!-- Excluded JS & Delay List -->
			<div class="wbse-grid">
				<div class="wbse-setting-card" style="margin-bottom: 0;">
					<div class="wbse-setting-card-head">
						<div class="wbse-setting-card-title-wrap">
							<h3 class="wbse-setting-card-title"><?php esc_html_e( 'Exclude JS from Optimization', 'web-barracks-speed-engine' ); ?></h3>
						</div>
						<span class="wbse-tag wbse-tag-outline"><?php esc_html_e( 'URL substring', 'web-barracks-speed-engine' ); ?></span>
					</div>
					<p class="wbse-setting-card-desc" style="margin-bottom: 10px;"><?php esc_html_e( 'Scripts matching these keywords are not deferred or minified (e.g. jquery.js).', 'web-barracks-speed-engine' ); ?></p>
					<textarea id="wbse-exclude-js" class="wbse-code-textarea" name="wbse_settings[exclude_js]" rows="5" placeholder="jquery.min.js&#10;gtag"><?php echo esc_textarea( (string) $settings['exclude_js'] ); ?></textarea>
				</div>

				<div class="wbse-setting-card" style="margin-bottom: 0;">
					<div class="wbse-setting-card-head">
						<div class="wbse-setting-card-title-wrap">
							<h3 class="wbse-setting-card-title"><?php esc_html_e( 'Delay JS Execution List', 'web-barracks-speed-engine' ); ?></h3>
						</div>
						<span class="wbse-tag wbse-tag-outline"><?php esc_html_e( 'Keywords', 'web-barracks-speed-engine' ); ?></span>
					</div>
					<p class="wbse-setting-card-desc" style="margin-bottom: 10px;"><?php esc_html_e( 'Specific scripts to delay (leave blank to delay all eligible non-critical scripts).', 'web-barracks-speed-engine' ); ?></p>
					<textarea id="wbse-delay-js-list" class="wbse-code-textarea" name="wbse_settings[delay_js_list]" rows="5" placeholder="analytics&#10;fbevents.js&#10;hotjar"><?php echo esc_textarea( (string) $settings['delay_js_list'] ); ?></textarea>
				</div>
			</div>
		</div>
	</section>

	<!-- ==========================================
	     8. MEDIA & IMAGES PANEL
	     ========================================== -->
	<section class="wbse-panel" id="wbse-panel-media" data-wbse-panel="media">
		<div class="wbse-card">
			<div class="wbse-section-head">
				<div class="wbse-section-head-title">
					<h2><?php esc_html_e( 'Media & Image Optimizations', 'web-barracks-speed-engine' ); ?></h2>
					<p><?php esc_html_e( 'Fix Cumulative Layout Shift (CLS), lazy load media below fold, and serve modern WebP formats.', 'web-barracks-speed-engine' ); ?></p>
				</div>
			</div>

			<div class="wbse-setting-group">
				<!-- Image LazyLoad -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-primary">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-lazyload-images" class="wbse-setting-title"><?php esc_html_e( 'Image Lazy Loading', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-rec"><?php esc_html_e( 'Core Web Vitals', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Delays loading images until they are scrolled near the visitor viewport, drastically reducing initial page weight.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-lazyload-images">
							<input type="hidden" name="wbse_settings[lazyload_images]" value="0">
							<input id="wbse-lazyload-images" type="checkbox" name="wbse_settings[lazyload_images]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['lazyload_images'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['lazyload_images'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Missing Image Dimensions -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-success">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 3 21 3 21 9"></polyline><polyline points="9 21 3 21 3 15"></polyline><line x1="21" y1="3" x2="14" y2="10"></line><line x1="3" y1="21" x2="10" y2="14"></line></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-image-dimensions" class="wbse-setting-title"><?php esc_html_e( 'Add Missing Image Dimensions (Fix CLS)', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-primary"><?php esc_html_e( 'Zero Layout Shift', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Automatically inspects images and injects missing width and height attributes so browser reserves space before rendering.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-image-dimensions">
							<input type="hidden" name="wbse_settings[image_dimensions]" value="0">
							<input id="wbse-image-dimensions" type="checkbox" name="wbse_settings[image_dimensions]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['image_dimensions'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['image_dimensions'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- WebP Image Replacement -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-amber">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-webp-replacement" class="wbse-setting-title"><?php esc_html_e( 'WebP Image Delivery', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Automatically replaces JPG and PNG image URLs and srcset attributes with their .webp alternatives when found in uploads.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-webp-replacement">
							<input type="hidden" name="wbse_settings[webp_replacement]" value="0">
							<input id="wbse-webp-replacement" type="checkbox" name="wbse_settings[webp_replacement]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['webp_replacement'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['webp_replacement'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Iframe & Video Lazy Loading -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="23 7 16 12 23 17 23 7"></polygon><rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-lazyload-iframes" class="wbse-setting-title"><?php esc_html_e( 'Iframe & Video Lazy Loading (YouTube / Vimeo)', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-primary"><?php esc_html_e( 'Heavy Embeds', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Replaces embedded YouTube and Vimeo players with lightweight preview thumbnails until the visitor clicks play.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-lazyload-iframes">
							<input type="hidden" name="wbse_settings[lazyload_iframes]" value="0">
							<input id="wbse-lazyload-iframes" type="checkbox" name="wbse_settings[lazyload_iframes]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['lazyload_iframes'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['lazyload_iframes'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>
				<!-- PRO FEATURE: Cloud Next-Gen Image Conversion (WebP & AVIF) -->
				<div class="wbse-setting-row wbse-setting-row--pro">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-pro">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<span class="wbse-setting-title"><?php esc_html_e( 'Cloud Next-Gen Image Conversion (WebP & AVIF)', 'web-barracks-speed-engine' ); ?></span>
								<span class="wbse-tag-pro"><?php esc_html_e( 'PRO', 'web-barracks-speed-engine' ); ?></span>
								<span class="wbse-tag wbse-tag-rec"><?php esc_html_e( 'Lossless & Lossy', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Automatically optimizes and converts existing and newly uploaded media library images to WebP & AVIF formats in the cloud with zero server CPU load.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<a href="<?php echo esc_url( function_exists( 'wbse' ) ? wbse()->pro()->get_upgrade_url( 'webp_cloud' ) : 'https://webbarracks.com/speed-engine-pro/' ); ?>" target="_blank" rel="noopener noreferrer" class="wbse-btn-pro-unlock">
							<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
							<span><?php esc_html_e( 'Unlock in Pro', 'web-barracks-speed-engine' ); ?></span>
						</a>
					</div>
				</div>
			</div>

			<!-- Exclude Images from Lazy Load -->
			<div class="wbse-setting-card">
				<div class="wbse-setting-card-head">
					<div class="wbse-setting-card-title-wrap">
						<h3 class="wbse-setting-card-title"><?php esc_html_e( 'Exclude Images from Lazy Load', 'web-barracks-speed-engine' ); ?></h3>
					</div>
					<span class="wbse-tag wbse-tag-outline"><?php esc_html_e( 'Hero / Above the fold', 'web-barracks-speed-engine' ); ?></span>
				</div>
				<p class="wbse-setting-card-desc" style="margin-bottom: 10px;"><?php esc_html_e( 'Add image filename substrings or class names to exclude (e.g. site-logo or hero-banner.jpg) to optimize LCP.', 'web-barracks-speed-engine' ); ?></p>
				<textarea id="wbse-exclude-lazyload" class="wbse-code-textarea" name="wbse_settings[exclude_lazyload]" rows="5" placeholder="custom-logo&#10;hero-banner.jpg"><?php echo esc_textarea( (string) $settings['exclude_lazyload'] ); ?></textarea>
			</div>
		</div>
	</section>

	<!-- ==========================================
	     9. PRELOAD & DNS PANEL
	     ========================================== -->
	<section class="wbse-panel" id="wbse-panel-preload" data-wbse-panel="preload">
		<div class="wbse-card">
			<div class="wbse-section-head">
				<div class="wbse-section-head-title">
					<h2><?php esc_html_e( 'Instant Page Preload & DNS Resource Hints', 'web-barracks-speed-engine' ); ?></h2>
					<p><?php esc_html_e( 'Preload internal pages on link hover and resolve third-party DNS connections before requests occur.', 'web-barracks-speed-engine' ); ?></p>
				</div>
			</div>

			<div class="wbse-setting-group">
				<!-- Instant Page -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-primary">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-instant-page" class="wbse-setting-title"><?php esc_html_e( 'Instant Page (Hover & Touch Preload)', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-primary"><?php esc_html_e( '0ms Perceived Delay', 'web-barracks-speed-engine' ); ?></span>
								<span class="wbse-tag wbse-tag-rec"><?php esc_html_e( 'Recommended', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Injects a tiny <1KB micro-script that preloads HTML in the background right as a visitor hovers or touches internal navigation links.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-instant-page">
							<input type="hidden" name="wbse_settings[instant_page]" value="0">
							<input id="wbse-instant-page" type="checkbox" name="wbse_settings[instant_page]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['instant_page'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['instant_page'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- DNS Prefetch -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-success">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-dns-prefetch" class="wbse-setting-title"><?php esc_html_e( 'DNS Prefetch', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Resolves domain names for third-party scripts (fonts, CDNs, analytics) in advance in parallel with page loading.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-dns-prefetch">
							<input type="hidden" name="wbse_settings[dns_prefetch]" value="0">
							<input id="wbse-dns-prefetch" type="checkbox" name="wbse_settings[dns_prefetch]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['dns_prefetch'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['dns_prefetch'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Preconnect -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-preconnect" class="wbse-setting-title"><?php esc_html_e( 'Preconnect External Origins', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Establishes early TCP handshake and TLS negotiation with critical third-party hosts.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-preconnect">
							<input type="hidden" name="wbse_settings[preconnect]" value="0">
							<input id="wbse-preconnect" type="checkbox" name="wbse_settings[preconnect]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['preconnect'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['preconnect'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>
			</div>

			<!-- Hosts List -->
			<div class="wbse-grid">
				<div class="wbse-setting-card" style="margin-bottom: 0;">
					<div class="wbse-setting-card-head">
						<h3 class="wbse-setting-card-title"><?php esc_html_e( 'Prefetch / Preconnect Hostnames', 'web-barracks-speed-engine' ); ?></h3>
						<span class="wbse-tag wbse-tag-outline"><?php esc_html_e( '1 per line', 'web-barracks-speed-engine' ); ?></span>
					</div>
					<p class="wbse-setting-card-desc" style="margin-bottom: 10px;"><?php esc_html_e( 'Domains to resolve early (e.g. fonts.googleapis.com, cdn.example.com).', 'web-barracks-speed-engine' ); ?></p>
					<textarea id="wbse-hint-hosts" class="wbse-code-textarea" name="wbse_settings[hint_hosts]" rows="5" placeholder="fonts.googleapis.com&#10;fonts.gstatic.com"><?php echo esc_textarea( (string) $settings['hint_hosts'] ); ?></textarea>
				</div>

				<div class="wbse-setting-card" style="margin-bottom: 0;">
					<div class="wbse-setting-card-head">
						<h3 class="wbse-setting-card-title"><?php esc_html_e( 'Preload Webfonts', 'web-barracks-speed-engine' ); ?></h3>
						<span class="wbse-tag wbse-tag-outline"><?php esc_html_e( 'WOFF2 URL', 'web-barracks-speed-engine' ); ?></span>
					</div>
					<p class="wbse-setting-card-desc" style="margin-bottom: 10px;"><?php esc_html_e( 'Preloads key font files so text renders without flashing.', 'web-barracks-speed-engine' ); ?></p>
					<textarea id="wbse-preload-fonts" class="wbse-code-textarea" name="wbse_settings[preload_fonts]" rows="5" placeholder="/wp-content/themes/mytheme/fonts/inter.woff2"><?php echo esc_textarea( (string) $settings['preload_fonts'] ); ?></textarea>
				</div>
			</div>
		</div>
	</section>

	<!-- ==========================================
	     10. DATABASE OPTIMIZER PANEL
	     ========================================== -->
	<section class="wbse-panel" id="wbse-panel-database" data-wbse-panel="database">
		<div class="wbse-card">
			<div class="wbse-section-head">
				<div class="wbse-section-head-title">
					<h2><?php esc_html_e( 'Database Cleaner & Optimization Tool', 'web-barracks-speed-engine' ); ?></h2>
					<p><?php esc_html_e( 'Clean post revisions, auto-drafts, spam comments, and optimize database tables to reduce overhead.', 'web-barracks-speed-engine' ); ?></p>
				</div>
				<button type="button" class="wbse-btn wbse-btn-primary" data-clean-db-target="all">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"></path></svg>
					<?php esc_html_e( 'Clean & Optimize All Database Items', 'web-barracks-speed-engine' ); ?>
				</button>
			</div>

			<div class="wbse-db-grid">
				<!-- Post Revisions -->
				<div class="wbse-db-card">
					<div class="wbse-db-info">
						<span class="wbse-db-title"><?php esc_html_e( 'Post Revisions', 'web-barracks-speed-engine' ); ?></span>
						<span class="wbse-db-count" data-db-count="revisions"><?php echo esc_html( (string) ( $db_counts['revisions'] ?? 0 ) ); ?></span>
					</div>
					<p class="wbse-db-desc"><?php esc_html_e( 'Old saved versions of posts and pages stored in database.', 'web-barracks-speed-engine' ); ?></p>
					<button type="button" class="wbse-btn wbse-btn-outline wbse-db-single-btn" data-clean-db-target="revisions" <?php disabled( ( $db_counts['revisions'] ?? 0 ) < 1 ); ?>><?php esc_html_e( 'Clean Revisions', 'web-barracks-speed-engine' ); ?></button>
				</div>

				<!-- Auto Drafts -->
				<div class="wbse-db-card">
					<div class="wbse-db-info">
						<span class="wbse-db-title"><?php esc_html_e( 'Auto Drafts', 'web-barracks-speed-engine' ); ?></span>
						<span class="wbse-db-count" data-db-count="auto_drafts"><?php echo esc_html( (string) ( $db_counts['auto_drafts'] ?? 0 ) ); ?></span>
					</div>
					<p class="wbse-db-desc"><?php esc_html_e( 'Abandoned auto-saved draft posts created by editor.', 'web-barracks-speed-engine' ); ?></p>
					<button type="button" class="wbse-btn wbse-btn-outline wbse-db-single-btn" data-clean-db-target="auto_drafts" <?php disabled( ( $db_counts['auto_drafts'] ?? 0 ) < 1 ); ?>><?php esc_html_e( 'Clean Auto Drafts', 'web-barracks-speed-engine' ); ?></button>
				</div>

				<!-- Trashed Posts -->
				<div class="wbse-db-card">
					<div class="wbse-db-info">
						<span class="wbse-db-title"><?php esc_html_e( 'Trash Posts', 'web-barracks-speed-engine' ); ?></span>
						<span class="wbse-db-count" data-db-count="trashed_posts"><?php echo esc_html( (string) ( $db_counts['trashed_posts'] ?? 0 ) ); ?></span>
					</div>
					<p class="wbse-db-desc"><?php esc_html_e( 'Articles and pages currently residing in the trash.', 'web-barracks-speed-engine' ); ?></p>
					<button type="button" class="wbse-btn wbse-btn-outline wbse-db-single-btn" data-clean-db-target="trashed_posts" <?php disabled( ( $db_counts['trashed_posts'] ?? 0 ) < 1 ); ?>><?php esc_html_e( 'Empty Trash Posts', 'web-barracks-speed-engine' ); ?></button>
				</div>

				<!-- Spam Comments -->
				<div class="wbse-db-card">
					<div class="wbse-db-info">
						<span class="wbse-db-title"><?php esc_html_e( 'Spam Comments', 'web-barracks-speed-engine' ); ?></span>
						<span class="wbse-db-count" data-db-count="spam_comments"><?php echo esc_html( (string) ( $db_counts['spam_comments'] ?? 0 ) ); ?></span>
					</div>
					<p class="wbse-db-desc"><?php esc_html_e( 'Comments tagged as spam by moderators or filters.', 'web-barracks-speed-engine' ); ?></p>
					<button type="button" class="wbse-btn wbse-btn-outline wbse-db-single-btn" data-clean-db-target="spam_comments" <?php disabled( ( $db_counts['spam_comments'] ?? 0 ) < 1 ); ?>><?php esc_html_e( 'Purge Spam', 'web-barracks-speed-engine' ); ?></button>
				</div>

				<!-- Expired Transients -->
				<div class="wbse-db-card">
					<div class="wbse-db-info">
						<span class="wbse-db-title"><?php esc_html_e( 'Expired Transients', 'web-barracks-speed-engine' ); ?></span>
						<span class="wbse-db-count" data-db-count="expired_transients"><?php echo esc_html( (string) ( $db_counts['expired_transients'] ?? 0 ) ); ?></span>
					</div>
					<p class="wbse-db-desc"><?php esc_html_e( 'Stale transient records from options table.', 'web-barracks-speed-engine' ); ?></p>
					<button type="button" class="wbse-btn wbse-btn-outline wbse-db-single-btn" data-clean-db-target="expired_transients" <?php disabled( ( $db_counts['expired_transients'] ?? 0 ) < 1 ); ?>><?php esc_html_e( 'Clear Expired Transients', 'web-barracks-speed-engine' ); ?></button>
				</div>

				<!-- Optimize Tables -->
				<div class="wbse-db-card">
					<div class="wbse-db-info">
						<span class="wbse-db-title"><?php esc_html_e( 'Database Tables', 'web-barracks-speed-engine' ); ?></span>
						<span class="wbse-db-count" data-db-count="tables_count"><?php echo esc_html( (string) ( $db_counts['tables_count'] ?? 0 ) ); ?></span>
					</div>
					<p class="wbse-db-desc"><?php esc_html_e( 'Defragment and optimize MySQL / MariaDB tables.', 'web-barracks-speed-engine' ); ?></p>
					<button type="button" class="wbse-btn wbse-btn-outline wbse-db-single-btn" data-clean-db-target="tables"><?php esc_html_e( 'Optimize Tables', 'web-barracks-speed-engine' ); ?></button>
				</div>
			</div>

			<!-- PRO FEATURE: Automated Scheduled Database Maintenance -->
			<div class="wbse-setting-card wbse-setting-card--pro" style="margin-top: 24px; border-left: 3px solid #7c3aed; background: linear-gradient(to right, rgba(124, 58, 237, 0.02) 0%, #ffffff 100%);">
				<div class="wbse-setting-card-head">
					<div class="wbse-setting-card-title-wrap">
						<div class="wbse-setting-title-line">
							<h3 class="wbse-setting-card-title"><?php esc_html_e( 'Automated Scheduled Database Maintenance (Cron)', 'web-barracks-speed-engine' ); ?></h3>
							<span class="wbse-tag-pro"><?php esc_html_e( 'PRO', 'web-barracks-speed-engine' ); ?></span>
							<span class="wbse-tag wbse-tag-rec"><?php esc_html_e( 'Hands-Free', 'web-barracks-speed-engine' ); ?></span>
						</div>
						<p class="wbse-setting-card-desc"><?php esc_html_e( 'Run automated weekly or monthly background cron optimization tasks to purge post revisions, transients, trash, and keep MySQL table overhead at zero automatically.', 'web-barracks-speed-engine' ); ?></p>
					</div>
					<a href="<?php echo esc_url( function_exists( 'wbse' ) ? wbse()->pro()->get_upgrade_url( 'database_cron' ) : 'https://webbarracks.com/speed-engine-pro/' ); ?>" target="_blank" rel="noopener noreferrer" class="wbse-btn-pro-unlock">
						<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
						<span><?php esc_html_e( 'Unlock in Pro', 'web-barracks-speed-engine' ); ?></span>
					</a>
				</div>
			</div>
		</div>
	</section>

	<!-- ==========================================
	     11. CDN & CLOUDFLARE PANEL
	     ========================================== -->
	<section class="wbse-panel" id="wbse-panel-cdn" data-wbse-panel="cdn">
		<div class="wbse-card">
			<div class="wbse-section-head">
				<div class="wbse-section-head-title">
					<h2><?php esc_html_e( 'Content Delivery Network (CDN) & Cloudflare API', 'web-barracks-speed-engine' ); ?></h2>
					<p><?php esc_html_e( 'Rewrite static URLs to your CDN hostname and connect directly to Cloudflare for remote instant cache purge.', 'web-barracks-speed-engine' ); ?></p>
				</div>
			</div>

			<div class="wbse-setting-group">
				<!-- CDN Toggle -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-primary">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 10h-1.26A8 8 0 1 0 9 20h9a5 5 0 0 0 0-10z"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-cdn-enabled" class="wbse-setting-title"><?php esc_html_e( 'Enable Static CDN Rewriting', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Replaces your domain with your CDN URL for static assets like images, scripts, and stylesheets.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-cdn-enabled">
							<input type="hidden" name="wbse_settings[cdn_enabled]" value="0">
							<input id="wbse-cdn-enabled" type="checkbox" name="wbse_settings[cdn_enabled]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['cdn_enabled'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['cdn_enabled'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- CDN URL -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-cdn-url" class="wbse-setting-title"><?php esc_html_e( 'CDN Hostname / URL', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Example: https://cdn.example.com or https://example.b-cdn.net (must include https://).', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action" style="flex: 1; max-width: 400px;">
						<input id="wbse-cdn-url" class="wbse-input" style="width: 100%;" type="url" name="wbse_settings[cdn_url]" value="<?php echo esc_attr( (string) $settings['cdn_url'] ); ?>" placeholder="https://cdn.example.com">
					</div>
				</div>
			</div>

			<!-- Cloudflare Remote Purge Integration -->
			<div class="wbse-setting-card">
				<div class="wbse-setting-card-head">
					<div class="wbse-setting-card-title-wrap">
						<div class="wbse-setting-icon-box is-amber">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
						</div>
						<div>
							<h3 class="wbse-setting-card-title"><?php esc_html_e( 'Cloudflare API Integration', 'web-barracks-speed-engine' ); ?></h3>
							<p class="wbse-setting-card-desc"><?php esc_html_e( 'Integrates Cloudflare to automatically purge edge cache whenever site cache is cleared.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<?php if ( ! empty( $settings['cloudflare_enabled'] ) && ! empty( $settings['cloudflare_zone_id'] ) && ! empty( $settings['cloudflare_api_token'] ) ) : ?>
						<button type="button" class="wbse-btn wbse-btn-outline" data-wbse-action="purge_cloudflare">
							<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"></path></svg>
							<?php esc_html_e( 'Purge Cloudflare Cache Now', 'web-barracks-speed-engine' ); ?>
						</button>
					<?php endif; ?>
				</div>

				<div class="wbse-setting-row" style="padding: 12px 0 16px; border-bottom: 1px solid var(--wbse-slate-100); margin-bottom: 16px;">
					<div class="wbse-setting-main">
						<div>
							<span class="wbse-setting-title"><?php esc_html_e( 'Enable Cloudflare Remote Purge', 'web-barracks-speed-engine' ); ?></span>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Send automatic purge calls to Cloudflare when clearing cache in WordPress.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-cloudflare-enabled">
							<input type="hidden" name="wbse_settings[cloudflare_enabled]" value="0">
							<input id="wbse-cloudflare-enabled" type="checkbox" name="wbse_settings[cloudflare_enabled]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['cloudflare_enabled'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['cloudflare_enabled'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<div class="wbse-grid" style="margin-bottom: 0;">
					<div>
						<label class="wbse-setting-title" for="wbse-cf-zone"><?php esc_html_e( 'Cloudflare Zone ID', 'web-barracks-speed-engine' ); ?></label>
						<p class="wbse-setting-desc" style="margin-bottom: 8px;"><?php esc_html_e( 'Found in Cloudflare Dashboard > Overview (right sidebar).', 'web-barracks-speed-engine' ); ?></p>
						<input id="wbse-cf-zone" class="wbse-input" style="width: 100%;" type="text" name="wbse_settings[cloudflare_zone_id]" value="<?php echo esc_attr( (string) $settings['cloudflare_zone_id'] ); ?>" placeholder="32-character zone id">
					</div>

					<div>
						<label class="wbse-setting-title" for="wbse-cf-token"><?php esc_html_e( 'Cloudflare API Token', 'web-barracks-speed-engine' ); ?></label>
						<p class="wbse-setting-desc" style="margin-bottom: 8px;"><?php esc_html_e( 'API Token with Zone.Cache Purge permissions.', 'web-barracks-speed-engine' ); ?></p>
						<input id="wbse-cf-token" class="wbse-input" style="width: 100%;" type="password" name="wbse_settings[cloudflare_api_token]" value="<?php echo esc_attr( (string) $settings['cloudflare_api_token'] ); ?>" placeholder="Bearer API token">
					</div>
				</div>
			</div>

			<!-- PRO FEATURE: Cloudflare Automatic Platform Optimization (APO) -->
			<div class="wbse-setting-card wbse-setting-card--pro" style="margin-top: 20px; border-left: 3px solid #7c3aed; background: linear-gradient(to right, rgba(124, 58, 237, 0.02) 0%, #ffffff 100%);">
				<div class="wbse-setting-card-head">
					<div class="wbse-setting-card-title-wrap">
						<div class="wbse-setting-title-line">
							<h3 class="wbse-setting-card-title"><?php esc_html_e( 'Cloudflare Automatic Platform Optimization (APO)', 'web-barracks-speed-engine' ); ?></h3>
							<span class="wbse-tag-pro"><?php esc_html_e( 'PRO', 'web-barracks-speed-engine' ); ?></span>
							<span class="wbse-tag wbse-tag-primary"><?php esc_html_e( 'Sub-50ms TTFB', 'web-barracks-speed-engine' ); ?></span>
						</div>
						<p class="wbse-setting-card-desc"><?php esc_html_e( 'Serves static and dynamic HTML directly from 300+ global Cloudflare edge locations, giving global visitors blazing fast sub-50ms TTFB with instant edge cache invalidation.', 'web-barracks-speed-engine' ); ?></p>
					</div>
					<a href="<?php echo esc_url( function_exists( 'wbse' ) ? wbse()->pro()->get_upgrade_url( 'cloudflare_apo' ) : 'https://webbarracks.com/speed-engine-pro/' ); ?>" target="_blank" rel="noopener noreferrer" class="wbse-btn-pro-unlock">
						<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
						<span><?php esc_html_e( 'Unlock in Pro', 'web-barracks-speed-engine' ); ?></span>
					</a>
				</div>
			</div>
		</div>
	</section>

	<!-- ==========================================
	     12. HEARTBEAT & BLOAT PANEL
	     ========================================== -->
	<section class="wbse-panel" id="wbse-panel-bloat" data-wbse-panel="bloat">
		<div class="wbse-card">
			<div class="wbse-section-head">
				<div class="wbse-section-head-title">
					<h2><?php esc_html_e( 'WordPress Heartbeat & Code Bloat Removal', 'web-barracks-speed-engine' ); ?></h2>
					<p><?php esc_html_e( 'Strip unused WordPress core assets, disable emoji scripts, and throttle background admin AJAX requests.', 'web-barracks-speed-engine' ); ?></p>
				</div>
			</div>

			<div class="wbse-setting-group">
				<!-- Disable Emojis -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-primary">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><path d="M8 14s1.5 2 4 2 4-2 4-2"></path><line x1="9" y1="9" x2="9.01" y2="9"></line><line x1="15" y1="9" x2="15.01" y2="9"></line></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-disable-emojis" class="wbse-setting-title"><?php esc_html_e( 'Disable WordPress Emojis', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-rec"><?php esc_html_e( 'Recommended', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Removes the extra emoji JS script and styles loaded on every front-end page.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-disable-emojis">
							<input type="hidden" name="wbse_settings[disable_emojis]" value="0">
							<input id="wbse-disable-emojis" type="checkbox" name="wbse_settings[disable_emojis]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['disable_emojis'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['disable_emojis'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Disable Embeds -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-disable-embeds" class="wbse-setting-title"><?php esc_html_e( 'Disable WordPress oEmbeds', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-rec"><?php esc_html_e( 'Recommended', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Disables wp-embed.js script loading on all visitor pages.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-disable-embeds">
							<input type="hidden" name="wbse_settings[disable_embeds]" value="0">
							<input id="wbse-disable-embeds" type="checkbox" name="wbse_settings[disable_embeds]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['disable_embeds'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['disable_embeds'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Clean Header Bloat -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-success">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-clean-bloat" class="wbse-setting-title"><?php esc_html_e( 'Clean Head Tags Bloat (RSD, WLW, Shortlink)', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-primary"><?php esc_html_e( 'Clean DOM', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Removes WordPress version meta generator, Really Simple Discovery (RSD), and Windows Live Writer manifest headers.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-clean-bloat">
							<input type="hidden" name="wbse_settings[clean_header_bloat]" value="0">
							<input id="wbse-clean-bloat" type="checkbox" name="wbse_settings[clean_header_bloat]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['clean_header_bloat'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['clean_header_bloat'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>
			</div>

			<!-- Heartbeat Controls -->
			<div class="wbse-setting-card">
				<div class="wbse-setting-card-head">
					<div class="wbse-setting-card-title-wrap">
						<div class="wbse-setting-icon-box is-amber">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
						</div>
						<div>
							<h3 class="wbse-setting-card-title"><?php esc_html_e( 'WordPress Heartbeat Frequency Control', 'web-barracks-speed-engine' ); ?></h3>
							<p class="wbse-setting-card-desc"><?php esc_html_e( 'Controls the background AJAX polling rate of the WordPress Heartbeat API to reduce admin CPU usage.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
				</div>

				<div class="wbse-setting-row" style="padding: 12px 0;">
					<div class="wbse-setting-main">
						<div>
							<span class="wbse-setting-title"><?php esc_html_e( 'Frontend Heartbeat', 'web-barracks-speed-engine' ); ?></span>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Recommended: Disable on front-end unless plugins require real-time notifications.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<div class="wbse-segmented-control">
							<label class="wbse-segment">
								<input type="radio" name="wbse_settings[heartbeat_frontend]" value="default" <?php checked( $settings['heartbeat_frontend'], 'default' ); ?>>
								<span class="wbse-segment-text"><?php esc_html_e( 'Default (15s)', 'web-barracks-speed-engine' ); ?></span>
							</label>
							<label class="wbse-segment">
								<input type="radio" name="wbse_settings[heartbeat_frontend]" value="reduce" <?php checked( $settings['heartbeat_frontend'], 'reduce' ); ?>>
								<span class="wbse-segment-text"><?php esc_html_e( 'Throttle (60s)', 'web-barracks-speed-engine' ); ?></span>
							</label>
							<label class="wbse-segment">
								<input type="radio" name="wbse_settings[heartbeat_frontend]" value="disable" <?php checked( $settings['heartbeat_frontend'], 'disable' ); ?>>
								<span class="wbse-segment-text"><?php esc_html_e( 'Disable', 'web-barracks-speed-engine' ); ?></span>
							</label>
						</div>
					</div>
				</div>

				<div class="wbse-setting-row" style="padding: 12px 0 0;">
					<div class="wbse-setting-main">
						<div>
							<span class="wbse-setting-title"><?php esc_html_e( 'Post Editor Heartbeat', 'web-barracks-speed-engine' ); ?></span>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Controls autosave and post-lock frequency while editing articles.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<div class="wbse-segmented-control">
							<label class="wbse-segment">
								<input type="radio" name="wbse_settings[heartbeat_editor]" value="default" <?php checked( $settings['heartbeat_editor'], 'default' ); ?>>
								<span class="wbse-segment-text"><?php esc_html_e( 'Default (15s)', 'web-barracks-speed-engine' ); ?></span>
							</label>
							<label class="wbse-segment">
								<input type="radio" name="wbse_settings[heartbeat_editor]" value="reduce" <?php checked( $settings['heartbeat_editor'], 'reduce' ); ?>>
								<span class="wbse-segment-text"><?php esc_html_e( 'Throttle (60s)', 'web-barracks-speed-engine' ); ?></span>
							</label>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- ==========================================
	     13. TOOLS & SYSTEM PANEL
	     ========================================== -->
	<section class="wbse-panel" id="wbse-panel-tools" data-wbse-panel="tools">
		<div class="wbse-card">
			<div class="wbse-section-head">
				<div class="wbse-section-head-title">
					<h2><?php esc_html_e( 'System Diagnostics, Backup & Configuration Tools', 'web-barracks-speed-engine' ); ?></h2>
					<p><?php esc_html_e( 'Export settings, pause front-end optimization in Safe Mode, or reset configuration to factory defaults.', 'web-barracks-speed-engine' ); ?></p>
				</div>
			</div>

			<div class="wbse-setting-group">
				<!-- Safe Mode -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-amber">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-safe-mode" class="wbse-setting-title"><?php esc_html_e( 'Safe Mode (Emergency Pause)', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-cwv"><?php esc_html_e( 'Troubleshooting', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Temporarily disables all front-end optimizers and caching while keeping your saved settings intact.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-safe-mode">
							<input type="hidden" name="wbse_settings[safe_mode]" value="0">
							<input id="wbse-safe-mode" type="checkbox" name="wbse_settings[safe_mode]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['safe_mode'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['safe_mode'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Debug Logging -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-debug-logging" class="wbse-setting-title"><?php esc_html_e( 'Diagnostic Debug Logging', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Logs engine events and cache regenerations into WordPress debug.log.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<label class="wbse-switch" for="wbse-debug-logging">
							<input type="hidden" name="wbse_settings[debug_logging]" value="0">
							<input id="wbse-debug-logging" type="checkbox" name="wbse_settings[debug_logging]" value="1" class="wbse-switch-input" <?php checked( ! empty( $settings['debug_logging'] ) ); ?>>
							<span class="wbse-switch-track"><span class="wbse-switch-thumb"></span></span>
							<span class="wbse-switch-state"><?php echo ! empty( $settings['debug_logging'] ) ? 'ON' : 'OFF'; ?></span>
						</label>
					</div>
				</div>

				<!-- Google PageSpeed Insights API Key -->
				<div class="wbse-setting-row" style="align-items: flex-start;">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-primary">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-pagespeed-api-key" class="wbse-setting-title"><?php esc_html_e( 'Google PageSpeed Insights API Key', 'web-barracks-speed-engine' ); ?></label>
								<span class="wbse-tag wbse-tag-cwv"><?php esc_html_e( 'Optional', 'web-barracks-speed-engine' ); ?></span>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'Enter your free Google Cloud PageSpeed Insights API key for higher hourly scan quotas. If left blank, the public API quota will be used.', 'web-barracks-speed-engine' ); ?> <a href="https://developers.google.com/speed/docs/insights/v5/get-started" target="_blank" rel="noopener noreferrer" style="color: #4f46e5; font-weight: 600;"><?php esc_html_e( 'Get API Key â†’', 'web-barracks-speed-engine' ); ?></a></p>
						</div>
					</div>
					<div class="wbse-setting-action" style="flex: 1; max-width: 400px;">
						<input id="wbse-pagespeed-api-key" type="password" name="wbse_settings[pagespeed_api_key]" value="<?php echo esc_attr( (string) ( $settings['pagespeed_api_key'] ?? '' ) ); ?>" class="wbse-input" placeholder="AIzaSy..." autocomplete="off" style="width: 100%;">
					</div>
				</div>

				<!-- Speed Insights Cache Expiration -->
				<div class="wbse-setting-row">
					<div class="wbse-setting-main">
						<div class="wbse-setting-icon-box is-cyan">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
						</div>
						<div class="wbse-setting-content">
							<div class="wbse-setting-title-line">
								<label for="wbse-insights-cache-ttl" class="wbse-setting-title"><?php esc_html_e( 'Insights Scan Cache Duration', 'web-barracks-speed-engine' ); ?></label>
							</div>
							<p class="wbse-setting-desc"><?php esc_html_e( 'How many days before a page performance report is marked for refresh.', 'web-barracks-speed-engine' ); ?></p>
						</div>
					</div>
					<div class="wbse-setting-action">
						<div class="wbse-input-unit-group">
							<input id="wbse-insights-cache-ttl" class="wbse-input-styled" type="number" min="1" max="90" step="1" name="wbse_settings[insights_cache_ttl]" value="<?php echo esc_attr( (string) ( $settings['insights_cache_ttl'] ?? 7 ) ); ?>">
							<span class="wbse-input-unit-badge"><?php esc_html_e( 'Days', 'web-barracks-speed-engine' ); ?></span>
						</div>
					</div>
				</div>
			</div>

			<!-- Export / Import & System Report Grid -->
			<div class="wbse-grid" style="grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); margin-top: 24px;">
				<!-- Export Settings Card -->
				<div class="wbse-setting-card" style="margin-bottom: 0;">
					<div class="wbse-setting-icon-box is-primary" style="margin-bottom: 14px;">
						<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
					</div>
					<h3 class="wbse-setting-card-title"><?php esc_html_e( 'Export Plugin Settings', 'web-barracks-speed-engine' ); ?></h3>
					<p class="wbse-setting-card-desc"><?php esc_html_e( 'Download all your caching rules, file optimizations, and engine configurations into a portable JSON backup file.', 'web-barracks-speed-engine' ); ?></p>
					<div style="margin-top: 16px;">
						<a href="<?php echo esc_url( $export_url ); ?>" class="wbse-btn wbse-btn-primary">
							<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
							<span><?php esc_html_e( 'Download Settings JSON', 'web-barracks-speed-engine' ); ?></span>
						</a>
					</div>
				</div>

				<!-- Import Settings with FilePond Card -->
				<div class="wbse-setting-card wbse-filepond-card" style="margin-bottom: 0;">
					<div class="wbse-setting-icon-box is-cyan" style="margin-bottom: 14px;">
						<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
					</div>
					<h3 class="wbse-setting-card-title"><?php esc_html_e( 'Import Settings', 'web-barracks-speed-engine' ); ?></h3>
					<p class="wbse-setting-card-desc"><?php esc_html_e( 'Drag and drop your exported JSON configuration file below to restore or migrate settings instantly.', 'web-barracks-speed-engine' ); ?></p>
					
					<div class="wbse-filepond-wrapper" style="margin-top: 16px;">
						<input type="file" id="wbse-filepond-import" class="filepond" name="settings_file" accept=".json,application/json">
					</div>
					<div id="wbse-import-feedback" class="wbse-import-feedback" style="display:none; margin-top: 12px;"></div>
				</div>

				<!-- System Diagnostic Report Card -->
				<div class="wbse-setting-card" style="margin-bottom: 0;">
					<div class="wbse-setting-icon-box is-purple" style="margin-bottom: 14px;">
						<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
					</div>
					<h3 class="wbse-setting-card-title"><?php esc_html_e( 'System Diagnostic Report', 'web-barracks-speed-engine' ); ?></h3>
					<p class="wbse-setting-card-desc"><?php esc_html_e( 'Copy technical server environment diagnostics, cache stats, and server drops for support and audits.', 'web-barracks-speed-engine' ); ?></p>
					<div style="margin-top: 16px;">
						<button type="button" id="wbse-btn-copy-report" class="wbse-btn wbse-btn-outline" data-report-content="<?php echo esc_attr( $report_text ); ?>">
							<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
							<span><?php esc_html_e( 'Copy System Report', 'web-barracks-speed-engine' ); ?></span>
						</button>
					</div>
				</div>
			</div>
		</div>
	</section>
</form>
</main><!-- /.wbse-main -->
</div><!-- /.wbse-layout -->
</div><!-- /.wbse-wrap -->
<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
