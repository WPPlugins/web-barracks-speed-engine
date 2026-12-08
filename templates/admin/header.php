<?php
/**
 * Modern admin screen header and vertical left sidebar navigation.
 *
 * @package WebBarracks\SpeedEngine
 *
 * @var string                $current_page dashboard or settings.
 * @var array<string, string> $notice Optional notice with type and text.
 * @var array<string, mixed>  $settings Current settings when the screen has them.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template view variables.

$dashboard_url = admin_url( 'admin.php?page=wbse-dashboard' );
$settings_url  = admin_url( 'admin.php?page=wbse-settings' );
$on_settings   = 'settings' === $current_page;
$status_label  = __( 'System Operational', 'web-barracks-speed-engine' );
$status_class  = 'wbse-pill-status';

if ( isset( $settings ) && is_array( $settings ) ) {
	if ( ! empty( $settings['safe_mode'] ) ) {
		$status_label = __( 'Safe Mode Active', 'web-barracks-speed-engine' );
		$status_class = 'wbse-pill-warn';
	}
}

$banner_type = 'warning';
if ( ! empty( $notice['type'] ) && in_array( $notice['type'], array( 'success', 'error', 'warning' ), true ) ) {
	$banner_type = $notice['type'];
}

$tabs = array(
	'presets'   => array(
		'label' => __( 'Presets', 'web-barracks-speed-engine' ),
		'desc'  => __( '1-Click speed profiles', 'web-barracks-speed-engine' ),
		'badge' => '4',
		'icon'  => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>',
	),
	'cache'     => array(
		'label' => __( 'Page Cache', 'web-barracks-speed-engine' ),
		'desc'  => __( 'Cache drop-in & static HTML', 'web-barracks-speed-engine' ),
		'icon'  => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>',
	),
	'ttl_purge' => array(
		'label' => __( 'Purge & TTL', 'web-barracks-speed-engine' ),
		'desc'  => __( 'Cache lifetime & stale rules', 'web-barracks-speed-engine' ),
		'icon'  => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>',
	),
	'browser'   => array(
		'label' => __( 'Browser Cache', 'web-barracks-speed-engine' ),
		'desc'  => __( 'Static expires & headers', 'web-barracks-speed-engine' ),
		'icon'  => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"></polygon></svg>',
	),
	'object'    => array(
		'label' => __( 'Object Cache', 'web-barracks-speed-engine' ),
		'desc'  => __( 'Redis & Memcached memory', 'web-barracks-speed-engine' ),
		'icon'  => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>',
	),
	'css'       => array(
		'label' => __( 'CSS Optimize', 'web-barracks-speed-engine' ),
		'desc'  => __( 'Minify, combine & critical', 'web-barracks-speed-engine' ),
		'icon'  => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>',
	),
	'js'        => array(
		'label' => __( 'JS Optimize', 'web-barracks-speed-engine' ),
		'desc'  => __( 'Defer, delay & combine scripts', 'web-barracks-speed-engine' ),
		'icon'  => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>',
	),
	'media'     => array(
		'label' => __( 'Media', 'web-barracks-speed-engine' ),
		'desc'  => __( 'LazyLoad, WebP & responsive', 'web-barracks-speed-engine' ),
		'icon'  => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>',
	),
	'preload'   => array(
		'label' => __( 'Preload', 'web-barracks-speed-engine' ),
		'desc'  => __( 'Generate cache & DNS hints', 'web-barracks-speed-engine' ),
		'icon'  => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"></polyline><polyline points="1 20 1 14 7 14"></polyline><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg>',
	),
	'database'  => array(
		'label' => __( 'Database', 'web-barracks-speed-engine' ),
		'desc'  => __( 'Optimize & reduce bloat', 'web-barracks-speed-engine' ),
		'icon'  => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>',
	),
	'cdn'       => array(
		'label' => __( 'CDN & Cloudflare', 'web-barracks-speed-engine' ),
		'desc'  => __( 'Edge caching & APO purge', 'web-barracks-speed-engine' ),
		'icon'  => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>',
	),
	'bloat'     => array(
		'label' => __( 'Heartbeat & Bloat', 'web-barracks-speed-engine' ),
		'desc'  => __( 'Disable emojis & limit bloat', 'web-barracks-speed-engine' ),
		'icon'  => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>',
	),
	'tools'     => array(
		'label' => __( 'Tools & System', 'web-barracks-speed-engine' ),
		'desc'  => __( 'Export, import & diagnostics', 'web-barracks-speed-engine' ),
		'icon'  => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg>',
	),
);
?>
<div class="wrap wbse-wrap">
	<!-- Dedicated notices container placed cleanly outside the plugin UI -->
	<div class="wbse-notices-anchor">
		<hr class="wp-header-end" style="display:none; visibility:hidden; height:0; margin:0; padding:0; border:0;">
	</div>

	<!-- Top Modern Header Card -->
	<header class="wbse-topbar">
		<div class="wbse-brand">
			<div class="wbse-mark" aria-hidden="true">
				<svg viewBox="0 0 100 100" width="48" height="48" fill="none" xmlns="http://www.w3.org/2000/svg">
					<defs>
						<linearGradient id="wbseMarkBg" x1="12%" y1="8%" x2="88%" y2="92%">
							<stop offset="0%" stop-color="#6739B7"/>
							<stop offset="35%" stop-color="#5B3BE8"/>
							<stop offset="70%" stop-color="#3B82F6"/>
							<stop offset="100%" stop-color="#06B6D4"/>
						</linearGradient>
						<linearGradient id="wbseMarkTopRim" x1="0%" y1="0%" x2="100%" y2="100%">
							<stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.6"/>
							<stop offset="50%" stop-color="#FFFFFF" stop-opacity="0.1"/>
							<stop offset="100%" stop-color="#FFFFFF" stop-opacity="0"/>
						</linearGradient>
						<linearGradient id="wbseMarkFoldShadow" x1="0%" y1="100%" x2="100%" y2="0%">
							<stop offset="0%" stop-color="#0F172A" stop-opacity="0.35"/>
							<stop offset="100%" stop-color="#0F172A" stop-opacity="0"/>
						</linearGradient>
						<linearGradient id="wbseMarkRocketBody" x1="20%" y1="10%" x2="80%" y2="90%">
							<stop offset="0%" stop-color="#FFFFFF"/>
							<stop offset="45%" stop-color="#F8FAFC"/>
							<stop offset="80%" stop-color="#EDE9FE"/>
							<stop offset="100%" stop-color="#DDD6FE"/>
						</linearGradient>
						<linearGradient id="wbseMarkLeftWing" x1="0%" y1="0%" x2="100%" y2="100%">
							<stop offset="0%" stop-color="#8B5CF6"/>
							<stop offset="100%" stop-color="#4F46E5"/>
						</linearGradient>
						<linearGradient id="wbseMarkRightWing" x1="0%" y1="0%" x2="100%" y2="100%">
							<stop offset="0%" stop-color="#7C3AED"/>
							<stop offset="100%" stop-color="#3730A3"/>
						</linearGradient>
						<radialGradient id="wbseMarkWindow" cx="40%" cy="35%" r="65%">
							<stop offset="0%" stop-color="#38BDF8"/>
							<stop offset="55%" stop-color="#0284C7"/>
							<stop offset="100%" stop-color="#1E1B4B"/>
						</radialGradient>
						<linearGradient id="wbseMarkGoldStar" x1="0%" y1="0%" x2="100%" y2="100%">
							<stop offset="0%" stop-color="#FEF08A"/>
							<stop offset="30%" stop-color="#FDE047"/>
							<stop offset="70%" stop-color="#F59E0B"/>
							<stop offset="100%" stop-color="#D97706"/>
						</linearGradient>
						<linearGradient id="wbseMarkFlameOuter" x1="50%" y1="0%" x2="50%" y2="100%">
							<stop offset="0%" stop-color="#FDE047"/>
							<stop offset="35%" stop-color="#F97316"/>
							<stop offset="75%" stop-color="#EF4444"/>
							<stop offset="100%" stop-color="#DC2626" stop-opacity="0"/>
						</linearGradient>
						<linearGradient id="wbseMarkFlameInner" x1="50%" y1="0%" x2="50%" y2="100%">
							<stop offset="0%" stop-color="#FFFFFF"/>
							<stop offset="45%" stop-color="#FEF08A"/>
							<stop offset="100%" stop-color="#F59E0B" stop-opacity="0.3"/>
						</linearGradient>
						<filter id="wbseMarkRocketGlow" x="-20%" y="-20%" width="140%" height="140%">
							<feDropShadow dx="-1" dy="2" stdDeviation="2.5" flood-color="#1e1b4b" flood-opacity="0.35"/>
						</filter>
						<filter id="wbseMarkStarGlow" x="-30%" y="-30%" width="160%" height="160%">
							<feDropShadow dx="0" dy="0" stdDeviation="1.5" flood-color="#f59e0b" flood-opacity="0.6"/>
						</filter>
					</defs>
					<rect x="4" y="4" width="92" height="92" rx="26" fill="url(#wbseMarkBg)"/>
					<rect x="4" y="4" width="92" height="92" rx="26" stroke="url(#wbseMarkTopRim)" stroke-width="1.5"/>
					<path d="M 4 72 C 4 85.25 14.75 96 28 96 L 28 77 C 28 74.24 25.76 72 23 72 Z" fill="#E2E8F0" opacity="0.95"/>
					<path d="M 4 72 L 28 96 L 28 72 Z" fill="url(#wbseMarkFoldShadow)"/>
					<path d="M 27 20 Q 27 24 31 24 Q 27 24 27 28 Q 27 24 23 24 Q 27 24 27 20 Z" fill="#FFFFFF" opacity="0.9"/>
					<path d="M 83 40 Q 83 43 86 43 Q 83 43 83 46 Q 83 43 80 43 Q 83 43 83 40 Z" fill="#FFFFFF" opacity="0.85"/>
					<g transform="translate(51, 51) rotate(45)" filter="url(#wbseMarkRocketGlow)">
						<path d="M -5.5 15 C -8.5 22 -7.5 28 0 39 C 7.5 28 8.5 22 5.5 15 Z" fill="url(#wbseMarkFlameOuter)"/>
						<path d="M -3 15 C -4.5 20 -3.5 24 0 30 C 3.5 24 4.5 20 3 15 Z" fill="url(#wbseMarkFlameInner)"/>
						<circle cx="0" cy="43" r="1.5" fill="#FEF08A" opacity="0.8"/>
						<circle cx="-3" cy="34" r="1" fill="#FDE047" opacity="0.6"/>
						<circle cx="3" cy="35" r="1" fill="#FDE047" opacity="0.6"/>
						<path d="M -9 2 C -15 3 -20.5 10 -22 18 C -16.5 17 -11 16.5 -7.5 14.5 Z" fill="url(#wbseMarkLeftWing)"/>
						<path d="M -9 2 C -15 3 -20.5 10 -22 18" stroke="#FFFFFF" stroke-width="0.8" stroke-opacity="0.6"/>
						<path d="M 9 2 C 15 3 20.5 10 22 18 C 16.5 17 11 16.5 7.5 14.5 Z" fill="url(#wbseMarkRightWing)"/>
						<path d="M 9 2 C 15 3 20.5 10 22 18" stroke="#FFFFFF" stroke-width="0.8" stroke-opacity="0.4"/>
						<path d="M -5 14 L -4 17.5 L 4 17.5 L 5 14 Z" fill="#64748B"/>
						<line x1="-4" y1="17.5" x2="4" y2="17.5" stroke="#FDE047" stroke-width="0.8"/>
						<path d="M 0 -29 C -5.5 -22.5 -11 -10 -11 1.5 C -11 8.5 -8.5 14.5 -8 14.5 C -2.5 16 2.5 16 8 14.5 C 8.5 14.5 11 8.5 11 1.5 C 11 -10 5.5 -22.5 0 -29 Z" fill="url(#wbseMarkRocketBody)" stroke="#FFFFFF" stroke-width="1.2"/>
						<path d="M 0 -28 C -4.5 -22 -9.5 -10 -9.5 1.5 C -9.5 7.5 -7.5 13 -7 13.5 C -3 14.5 0 14.5 0 14.5 Z" fill="#FFFFFF" opacity="0.4"/>
						<path d="M 0 -29 C -2.6 -25.5 -5.2 -19.5 -6.2 -14.5 C -2 -15.8 2 -15.8 6.2 -14.5 C 5.2 -19.5 2.6 -25.5 0 -29 Z" fill="url(#wbseMarkLeftWing)"/>
						<path d="M 0 -29 C -2.6 -25.5 -5.2 -19.5 -6.2 -14.5" stroke="#FFFFFF" stroke-width="0.8" stroke-opacity="0.6"/>
						<path d="M -1.2 4 L 1.2 4 L 1.5 15 L -1.5 15 Z" fill="#6366F1" opacity="0.85" rx="0.8"/>
						<circle cx="0" cy="-5" r="6" fill="#FFFFFF"/>
						<circle cx="0" cy="-5" r="5" fill="#E2E8F0"/>
						<circle cx="0" cy="-5" r="4.2" fill="url(#wbseMarkWindow)"/>
						<path d="M -2.2 -7 C -0.8 -7.8 0.8 -7.8 2.2 -7 C 1.2 -6.2 -1.2 -6.2 -2.2 -7 Z" fill="#FFFFFF" opacity="0.9"/>
						<circle cx="-1.5" cy="-5.8" r="0.8" fill="#FFFFFF" opacity="0.95"/>
					</g>
					<g filter="url(#wbseMarkStarGlow)">
						<path d="M 74 12 Q 74 24 86 24 Q 74 24 74 36 Q 74 24 62 24 Q 74 24 74 12 Z" fill="url(#wbseMarkGoldStar)"/>
						<circle cx="74" cy="24" r="1.5" fill="#FFFFFF"/>
					</g>
				</svg>
			</div>
			<div class="wbse-brand-copy">
				<div class="wbse-brand-line">
					<h1 class="wbse-title"><?php esc_html_e( 'Web Barracks Speed Engine', 'web-barracks-speed-engine' ); ?></h1>
					<span class="wbse-pill wbse-pill-version"><?php echo esc_html( 'v' . WBSE_VERSION ); ?></span>
					<span class="wbse-pill <?php echo esc_attr( $status_class ); ?>">
						<span class="wbse-status-dot"></span>
						<?php echo esc_html( $status_label ); ?>
					</span>
					<span class="wbse-pill wbse-pill-author">
						<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
						<?php esc_html_e( 'By Web Barracks', 'web-barracks-speed-engine' ); ?>
					</span>
				</div>
				<p class="wbse-subtitle"><?php esc_html_e( 'High-performance full page caching, CSS/JS optimization, media lazy loading, database cleanup, CDN delivery & instant preload.', 'web-barracks-speed-engine' ); ?></p>
			</div>
		</div>

		<div class="wbse-top-actions">
			<a class="wbse-btn wbse-btn-pro" href="<?php echo esc_url( function_exists( 'wbse' ) ? wbse()->pro()->get_upgrade_url( 'topbar' ) : 'https://webbarracks.com/speed-engine-pro/' ); ?>" target="_blank" rel="noopener noreferrer">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
				<span><?php esc_html_e( 'Upgrade to Pro', 'web-barracks-speed-engine' ); ?></span>
			</a>

			<a class="wbse-btn wbse-btn-outline" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
				<span><?php esc_html_e( 'Open Site', 'web-barracks-speed-engine' ); ?></span>
			</a>

			<button type="button" class="wbse-btn wbse-btn-outline" id="wbse-purge-all-btn">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"></polyline><polyline points="1 20 1 14 7 14"></polyline><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg>
				<span><?php esc_html_e( 'Clear Cache', 'web-barracks-speed-engine' ); ?></span>
			</button>

			<a class="wbse-btn wbse-btn-outline" href="https://www.webbarracks.com/docs/webbarracks-speed-engine/" target="_blank" rel="noopener noreferrer">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
				<span><?php esc_html_e( 'Documentation', 'web-barracks-speed-engine' ); ?></span>
			</a>

			<?php if ( $on_settings ) : ?>
				<button type="submit" class="wbse-btn wbse-btn-primary" form="wbse-settings-form">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
					<span><?php esc_html_e( 'Save Changes', 'web-barracks-speed-engine' ); ?></span>
				</button>
			<?php else : ?>
				<a class="wbse-btn wbse-btn-primary" href="<?php echo esc_url( $settings_url ); ?>">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0 2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
					<span><?php esc_html_e( 'Open Settings', 'web-barracks-speed-engine' ); ?></span>
				</a>
			<?php endif; ?>
		</div>
	</header>

	<!-- Main Body Layout: Left Sidebar + Right Content Area -->
	<div class="wbse-layout">

		<!-- Mobile Navigation Toggle Bar (visible on mobile screens <= 782px) -->
		<div class="wbse-mobile-nav-bar">
			<button type="button" class="wbse-mobile-nav-toggle" id="wbse-mobile-nav-toggle" aria-expanded="false" aria-controls="wbse-sidebar">
				<span class="wbse-mobile-nav-info">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
					<span><?php esc_html_e( 'Section:', 'web-barracks-speed-engine' ); ?> <strong class="wbse-current-tab-text"><?php echo $on_settings ? esc_html__( 'Presets', 'web-barracks-speed-engine' ) : esc_html__( 'Dashboard', 'web-barracks-speed-engine' ); ?></strong></span>
				</span>
				<span class="wbse-mobile-chevron">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
				</span>
			</button>
		</div>

		<!-- Left Sidebar (WP Rocket reference screenshot 2 style) -->
		<aside class="wbse-sidebar" id="wbse-sidebar">
			<div class="wbse-sidebar-inner">
				<nav class="wbse-sidebar-nav" aria-label="<?php esc_attr_e( 'WB Speed Engine sections', 'web-barracks-speed-engine' ); ?>">
					<!-- Dashboard / Overview -->
					<a class="wbse-tab<?php echo $on_settings ? '' : ' is-active'; ?>" href="<?php echo esc_url( $dashboard_url ); ?>"<?php echo $on_settings ? '' : ' aria-current="page"'; ?>>
						<div class="wbse-tab-content">
							<span class="wbse-tab-title"><?php esc_html_e( 'Dashboard', 'web-barracks-speed-engine' ); ?></span>
							<span class="wbse-tab-desc"><?php esc_html_e( 'Get help, health & info', 'web-barracks-speed-engine' ); ?></span>
						</div>
						<div class="wbse-tab-icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
						</div>
					</a>

					<!-- Settings Section Tabs -->
					<?php foreach ( $tabs as $tab_id => $tab ) : ?>
						<a class="wbse-tab<?php echo ( $on_settings && 'presets' === $tab_id ) ? ' is-active' : ''; ?>" href="<?php echo esc_url( $on_settings ? '#' . $tab_id : $settings_url . '#' . $tab_id ); ?>"<?php echo $on_settings ? ' data-wbse-tab="' . esc_attr( $tab_id ) . '"' : ''; ?><?php echo ( $on_settings && 'presets' === $tab_id ) ? ' aria-current="page"' : ''; ?>>
							<div class="wbse-tab-content">
								<div class="wbse-tab-title-line">
									<span class="wbse-tab-title"><?php echo esc_html( $tab['label'] ); ?></span>
									<?php if ( ! empty( $tab['badge'] ) ) : ?>
										<span class="wbse-tab-badge"><?php echo esc_html( $tab['badge'] ); ?></span>
									<?php endif; ?>
								</div>
								<span class="wbse-tab-desc"><?php echo esc_html( $tab['desc'] ); ?></span>
							</div>
							<div class="wbse-tab-icon" aria-hidden="true">
								<?php echo $tab['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
						</a>
					<?php endforeach; ?>
				</nav>

				<!-- Sidebar Pro Promotion Card -->
				<div class="wbse-sidebar-pro-card">
					<div class="wbse-sidebar-pro-badge">
						<svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
						<span><?php esc_html_e( 'PRO FEATURES', 'web-barracks-speed-engine' ); ?></span>
					</div>
					<h4><?php esc_html_e( 'Unlock Turbo Speed', 'web-barracks-speed-engine' ); ?></h4>
					<p><?php esc_html_e( 'Automated Critical CSS, Dynamic Unused CSS, Cloud WebP & Cloudflare APO.', 'web-barracks-speed-engine' ); ?></p>
					<a href="<?php echo esc_url( function_exists( 'wbse' ) ? wbse()->pro()->get_upgrade_url( 'sidebar_card' ) : 'https://webbarracks.com/speed-engine-pro/' ); ?>" target="_blank" rel="noopener noreferrer" class="wbse-btn-pro-block">
						<span><?php esc_html_e( 'Explore Pro', 'web-barracks-speed-engine' ); ?></span>
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
					</a>
				</div>
			</div>
		</aside>

		<!-- Right Main Content Area -->
		<main class="wbse-main">
			<!-- Dedicated In-Page Notices Container -->
			<div id="wbse-notices-container" class="wbse-notices-container">
				<?php if ( ! empty( $notice['text'] ) ) : ?>
					<div class="wbse-banner is-<?php echo esc_attr( $banner_type ); ?>" role="status">
						<div class="wbse-banner-content">
							<?php if ( 'success' === $banner_type ) : ?>
								<svg class="wbse-banner-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
							<?php elseif ( 'error' === $banner_type ) : ?>
								<svg class="wbse-banner-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
							<?php else : ?>
								<svg class="wbse-banner-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
							<?php endif; ?>
							<span><?php echo esc_html( $notice['text'] ); ?></span>
						</div>
						<button type="button" class="wbse-banner-close" data-wbse-dismiss aria-label="<?php esc_attr_e( 'Dismiss this notice', 'web-barracks-speed-engine' ); ?>">&times;</button>
					</div>
				<?php endif; ?>
			</div>
<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
