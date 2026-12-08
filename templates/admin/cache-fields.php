<?php
/**
 * Page cache and file optimization fields.
 *
 * @package WebBarracks\SpeedEngine
 *
 * @var array<string, mixed> $settings
 * @var array{wp_cache: bool, dropin: string, blocked: string, stats: array{files: int, bytes: int, limited: bool}, queue: int} $cache_state
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template view variables.

$wbse_optimizer_fields = array(
	'html_minify'    => array( __( 'Minify HTML', 'web-barracks-speed-engine' ), __( 'Collapse whitespace outside script, style, pre, textarea, and code.', 'web-barracks-speed-engine' ) ),
	'css_minify'     => array( __( 'Minify CSS', 'web-barracks-speed-engine' ), __( 'Minify same-site stylesheets. Files that are already minified are left as they are.', 'web-barracks-speed-engine' ) ),
	'css_combine'    => array( __( 'Combine CSS', 'web-barracks-speed-engine' ), __( 'Combine consecutive same-site stylesheets. On HTTP/2 and HTTP/3 this often adds delay instead of removing it, so leave it off unless you have measured a gain.', 'web-barracks-speed-engine' ) ),
	'js_minify'      => array( __( 'Minify JavaScript', 'web-barracks-speed-engine' ), __( 'Lightly minify same-site classic scripts. Module scripts and jQuery are not rewritten.', 'web-barracks-speed-engine' ) ),
	'js_combine'     => array( __( 'Combine JavaScript', 'web-barracks-speed-engine' ), __( 'Combine consecutive classic same-site scripts. This can break scripts that expect their own file. Leave it off on HTTP/2 and HTTP/3 unless you have measured a gain.', 'web-barracks-speed-engine' ) ),
	'js_defer'       => array( __( 'Defer JavaScript', 'web-barracks-speed-engine' ), __( 'Add defer to classic scripts. Modules, async scripts, and jQuery stay unchanged.', 'web-barracks-speed-engine' ) ),
	'js_delay'       => array( __( 'Delay listed JavaScript', 'web-barracks-speed-engine' ), __( 'Delay only scripts whose address or id matches the list below. Nothing is delayed when that list is empty.', 'web-barracks-speed-engine' ) ),
	'disable_emojis' => array( __( 'Disable emoji scripts', 'web-barracks-speed-engine' ), __( 'Remove the front-end emoji detection script and style.', 'web-barracks-speed-engine' ) ),
	'dns_prefetch'   => array( __( 'DNS prefetch', 'web-barracks-speed-engine' ), __( 'Prefetch only the hosts listed below, up to eight.', 'web-barracks-speed-engine' ) ),
	'preconnect'     => array( __( 'Preconnect', 'web-barracks-speed-engine' ), __( 'Preconnect only to the hosts listed below, over HTTPS.', 'web-barracks-speed-engine' ) ),
	'font_preload'   => array( __( 'Preload fonts', 'web-barracks-speed-engine' ), __( 'Preload only the same-site font files listed below.', 'web-barracks-speed-engine' ) ),
);

$paused = ! empty( $settings['safe_mode'] );
?>
<section class="wbse-panel" id="wbse-panel-cache" data-wbse-panel="cache">
<div class="wbse-card">
	<div class="wbse-section-head">
		<h2><?php esc_html_e( 'Page cache', 'web-barracks-speed-engine' ); ?></h2>
		<p><?php esc_html_e( 'Store public pages for anonymous visitors. Logged-in visitors, carts, and admin screens stay uncached.', 'web-barracks-speed-engine' ); ?></p>
	</div>
	<div class="wbse-inset">
<table class="form-table" role="presentation">
	<tr>
		<th scope="row"><?php esc_html_e( 'Disk cache', 'web-barracks-speed-engine' ); ?></th>
		<td>
			<input type="hidden" name="wbse_settings[page_cache]" value="0">
			<label for="wbse-page-cache">
				<input id="wbse-page-cache" class="wbse-toggle" type="checkbox" name="wbse_settings[page_cache]" value="1" <?php checked( ! empty( $settings['page_cache'] ) ); ?> <?php disabled( '' !== $cache_state['blocked'] ); ?>>
				<?php esc_html_e( 'Store public GET pages for anonymous visitors', 'web-barracks-speed-engine' ); ?>
			</label>
			<p class="wbse-help"><?php esc_html_e( 'Logged-in visitors, POST requests, admin screens, login, cart, checkout, and account URLs are not stored. Turning this on does not edit wp-config.php unless you also check the confirmation below.', 'web-barracks-speed-engine' ); ?></p>
			<?php if ( 'cache_blocked_conflict' === $cache_state['blocked'] ) : ?>
				<p class="wbse-help"><?php esc_html_e( 'Another cache plugin is active, so this control cannot be turned on.', 'web-barracks-speed-engine' ); ?></p>
			<?php elseif ( 'cache_blocked_dropin' === $cache_state['blocked'] ) : ?>
				<p class="wbse-help"><?php esc_html_e( 'advanced-cache.php belongs to another plugin and will not be replaced.', 'web-barracks-speed-engine' ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Early cache', 'web-barracks-speed-engine' ); ?></th>
		<td>
			<label for="wbse-confirm-wp-cache">
				<input id="wbse-confirm-wp-cache" type="checkbox" name="wbse_confirm_wp_cache" value="1">
				<?php esc_html_e( 'Add WP_CACHE to wp-config.php after saving a backup', 'web-barracks-speed-engine' ); ?>
			</label>
			<p class="wbse-help">
				<?php
				echo esc_html(
					$cache_state['wp_cache']
						? __( 'WP_CACHE is already enabled.', 'web-barracks-speed-engine' )
						: __( 'WP_CACHE is not enabled. Without it, cached pages are served after WordPress loads instead of from the early drop-in.', 'web-barracks-speed-engine' )
				);
				?>
			</p>
			<p class="wbse-help">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: drop-in state */
						__( 'Drop-in: %s.', 'web-barracks-speed-engine' ),
						$cache_state['dropin']
					)
				);
				?>
			</p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="wbse-cache-lifetime"><?php esc_html_e( 'Lifetime (hours)', 'web-barracks-speed-engine' ); ?></label></th>
		<td>
			<input id="wbse-cache-lifetime" class="small-text" type="number" min="1" max="168" name="wbse_settings[cache_lifetime_hours]" value="<?php echo esc_attr( (string) $settings['cache_lifetime_hours'] ); ?>">
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Separate mobile files', 'web-barracks-speed-engine' ); ?></th>
		<td>
			<input type="hidden" name="wbse_settings[cache_mobile]" value="0">
			<label for="wbse-cache-mobile">
				<input id="wbse-cache-mobile" class="wbse-toggle" type="checkbox" name="wbse_settings[cache_mobile]" value="1" <?php checked( ! empty( $settings['cache_mobile'] ) ); ?>>
				<?php esc_html_e( 'Store a second file for common mobile browsers', 'web-barracks-speed-engine' ); ?>
			</label>
			<p class="wbse-help"><?php esc_html_e( 'Leave this off unless the site renders a different public page for phones.', 'web-barracks-speed-engine' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Query strings', 'web-barracks-speed-engine' ); ?></th>
		<td>
			<input type="hidden" name="wbse_settings[cache_with_query]" value="0">
			<label for="wbse-cache-query">
				<input id="wbse-cache-query" class="wbse-toggle" type="checkbox" name="wbse_settings[cache_with_query]" value="1" <?php checked( ! empty( $settings['cache_with_query'] ) ); ?>>
				<?php esc_html_e( 'Cache URLs that still have a query string after ignored parameters are removed', 'web-barracks-speed-engine' ); ?>
			</label>
			<p class="wbse-help"><?php esc_html_e( 'Off is the safer choice. Search, preview, and cart query keys are never cached.', 'web-barracks-speed-engine' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="wbse-ignored-query"><?php esc_html_e( 'Ignored query keys', 'web-barracks-speed-engine' ); ?></label></th>
		<td>
			<textarea id="wbse-ignored-query" class="wbse-list-input" name="wbse_settings[ignored_query_args]" rows="6"><?php echo esc_textarea( (string) $settings['ignored_query_args'] ); ?></textarea>
			<p class="wbse-help"><?php esc_html_e( 'One key per line. These parameters do not create a separate cache file. Keys that start with utm_ are ignored as well.', 'web-barracks-speed-engine' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="wbse-reject-paths"><?php esc_html_e( 'Extra paths to skip', 'web-barracks-speed-engine' ); ?></label></th>
		<td>
			<textarea id="wbse-reject-paths" class="wbse-list-input" name="wbse_settings[cache_reject_paths]" rows="4"><?php echo esc_textarea( (string) $settings['cache_reject_paths'] ); ?></textarea>
			<p class="wbse-help"><?php esc_html_e( 'One path fragment per line. Login, admin, cart, checkout, and account paths are already skipped.', 'web-barracks-speed-engine' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="wbse-reject-cookies"><?php esc_html_e( 'Extra cookies to skip', 'web-barracks-speed-engine' ); ?></label></th>
		<td>
			<textarea id="wbse-reject-cookies" class="wbse-list-input" name="wbse_settings[cache_reject_cookies]" rows="3"><?php echo esc_textarea( (string) $settings['cache_reject_cookies'] ); ?></textarea>
			<p class="wbse-help"><?php esc_html_e( 'One cookie prefix per line. Logged-in and WooCommerce session cookies are already skipped.', 'web-barracks-speed-engine' ); ?></p>
		</td>
	</tr>
</table>
	</div>
</div>
<div class="wbse-card">
	<div class="wbse-section-head">
		<h2><?php esc_html_e( 'Preload', 'web-barracks-speed-engine' ); ?></h2>
		<p><?php esc_html_e( 'Warm public URLs from this site on a schedule. Other hosts are never requested.', 'web-barracks-speed-engine' ); ?></p>
	</div>
<table class="form-table" role="presentation">
	<tr>
		<th scope="row"><?php esc_html_e( 'Scheduled warm-up', 'web-barracks-speed-engine' ); ?></th>
		<td>
			<input type="hidden" name="wbse_settings[preload_enabled]" value="0">
			<label for="wbse-preload">
				<input id="wbse-preload" class="wbse-toggle" type="checkbox" name="wbse_settings[preload_enabled]" value="1" <?php checked( ! empty( $settings['preload_enabled'] ) ); ?>>
				<?php esc_html_e( 'Request public URLs from this site on a schedule', 'web-barracks-speed-engine' ); ?>
			</label>
			<p class="wbse-help"><?php esc_html_e( 'Preload uses the WordPress sitemap when it is available, then a short list of published posts and pages. It does not request other hosts.', 'web-barracks-speed-engine' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="wbse-preload-interval"><?php esc_html_e( 'Interval (minutes)', 'web-barracks-speed-engine' ); ?></label></th>
		<td><input id="wbse-preload-interval" class="small-text" type="number" min="15" max="1440" name="wbse_settings[preload_interval_minutes]" value="<?php echo esc_attr( (string) $settings['preload_interval_minutes'] ); ?>"></td>
	</tr>
	<tr>
		<th scope="row"><label for="wbse-preload-batch"><?php esc_html_e( 'URLs per batch', 'web-barracks-speed-engine' ); ?></label></th>
		<td><input id="wbse-preload-batch" class="small-text" type="number" min="1" max="25" name="wbse_settings[preload_batch]" value="<?php echo esc_attr( (string) $settings['preload_batch'] ); ?>"></td>
	</tr>
</table>
</div>
</section>

<section class="wbse-panel" id="wbse-panel-optimize" data-wbse-panel="optimize">
<div class="wbse-card">
	<div class="wbse-section-head">
		<h2><?php esc_html_e( 'File optimization', 'web-barracks-speed-engine' ); ?></h2>
		<p><?php esc_html_e( 'Each option works on its own. All of them start off. Safe mode forces them off and remembers the choices.', 'web-barracks-speed-engine' ); ?></p>
	</div>
	<div class="wbse-choice-grid">
		<?php foreach ( $wbse_optimizer_fields as $key => $field ) : ?>
			<label class="wbse-choice" for="wbse-<?php echo esc_attr( str_replace( '_', '-', $key ) ); ?>">
				<input type="hidden" name="wbse_settings[<?php echo esc_attr( $key ); ?>]" value="0">
				<input id="wbse-<?php echo esc_attr( str_replace( '_', '-', $key ) ); ?>" type="checkbox" name="wbse_settings[<?php echo esc_attr( $key ); ?>]" value="1" data-wbse-optimizer="1" <?php checked( ! empty( $settings[ $key ] ) ); ?> <?php disabled( $paused ); ?>>
				<span class="wbse-choice-icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="18" height="18" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.8 4.8L19 9.5l-5.2 1.7L12 16l-1.8-4.8L5 9.5l5.2-1.7z"></path></svg>
				</span>
				<span class="wbse-choice-title"><?php echo esc_html( $field[0] ); ?></span>
				<span class="wbse-choice-text"><?php echo esc_html( $field[1] ); ?></span>
			</label>
		<?php endforeach; ?>
	</div>
<table class="form-table" role="presentation">
	<tr>
		<th scope="row"><label for="wbse-delay-list"><?php esc_html_e( 'Scripts to delay', 'web-barracks-speed-engine' ); ?></label></th>
		<td><textarea id="wbse-delay-list" class="wbse-list-input" name="wbse_settings[delay_js_list]" rows="4" data-wbse-optimizer="1" <?php disabled( $paused ); ?>><?php echo esc_textarea( (string) $settings['delay_js_list'] ); ?></textarea></td>
	</tr>
	<tr>
		<th scope="row"><label for="wbse-hint-hosts"><?php esc_html_e( 'Hint hosts', 'web-barracks-speed-engine' ); ?></label></th>
		<td>
			<textarea id="wbse-hint-hosts" class="wbse-list-input" name="wbse_settings[hint_hosts]" rows="4" data-wbse-optimizer="1" <?php disabled( $paused ); ?>><?php echo esc_textarea( (string) $settings['hint_hosts'] ); ?></textarea>
			<p class="wbse-help"><?php esc_html_e( 'One hostname per line, such as fonts.example.com. No addresses are added automatically.', 'web-barracks-speed-engine' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="wbse-preload-fonts"><?php esc_html_e( 'Font files', 'web-barracks-speed-engine' ); ?></label></th>
		<td><textarea id="wbse-preload-fonts" class="wbse-list-input" name="wbse_settings[preload_fonts]" rows="3" data-wbse-optimizer="1" <?php disabled( $paused ); ?>><?php echo esc_textarea( (string) $settings['preload_fonts'] ); ?></textarea></td>
	</tr>
</table>
</div>
<div class="wbse-card">
	<div class="wbse-section-head">
		<h2><?php esc_html_e( 'Exclusions', 'web-barracks-speed-engine' ); ?></h2>
		<p><?php esc_html_e( 'Skip these URLs and files when optimization is on. One item per line.', 'web-barracks-speed-engine' ); ?></p>
	</div>
<table class="form-table" role="presentation">
	<tr>
		<th scope="row"><label for="wbse-exclude-urls"><?php esc_html_e( 'URLs', 'web-barracks-speed-engine' ); ?></label></th>
		<td><textarea id="wbse-exclude-urls" class="wbse-list-input" name="wbse_settings[exclude_urls]" rows="3"><?php echo esc_textarea( (string) $settings['exclude_urls'] ); ?></textarea></td>
	</tr>
	<tr>
		<th scope="row"><label for="wbse-exclude-css"><?php esc_html_e( 'CSS files', 'web-barracks-speed-engine' ); ?></label></th>
		<td><textarea id="wbse-exclude-css" class="wbse-list-input" name="wbse_settings[exclude_css]" rows="3"><?php echo esc_textarea( (string) $settings['exclude_css'] ); ?></textarea></td>
	</tr>
	<tr>
		<th scope="row"><label for="wbse-exclude-js"><?php esc_html_e( 'JavaScript files', 'web-barracks-speed-engine' ); ?></label></th>
		<td><textarea id="wbse-exclude-js" class="wbse-list-input" name="wbse_settings[exclude_js]" rows="3"><?php echo esc_textarea( (string) $settings['exclude_js'] ); ?></textarea></td>
	</tr>
	<tr>
		<th scope="row"><label for="wbse-exclude-inline"><?php esc_html_e( 'Inline script fragments', 'web-barracks-speed-engine' ); ?></label></th>
		<td><textarea id="wbse-exclude-inline" class="wbse-list-input" name="wbse_settings[exclude_inline_js]" rows="3"><?php echo esc_textarea( (string) $settings['exclude_inline_js'] ); ?></textarea></td>
	</tr>
</table>
<?php if ( $paused && ! empty( $settings['safe_mode_snapshot'] ) && is_array( $settings['safe_mode_snapshot'] ) ) : ?>
	<?php
	$remembered = array();
	foreach ( $wbse_optimizer_fields as $key => $field ) {
		if ( ! empty( $settings['safe_mode_snapshot'][ $key ] ) ) {
			$remembered[] = $field[0];
		}
	}
	?>
	<?php if ( $remembered ) : ?>
		<p class="wbse-help">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: comma-separated feature names */
					__( 'Turning safe mode off restores: %s.', 'web-barracks-speed-engine' ),
					implode( ', ', $remembered )
				)
			);
			?>
		</p>
	<?php endif; ?>
<?php endif; ?>
</div>
</section>
<?php
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

