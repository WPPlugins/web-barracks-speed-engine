<?php
/**
 * Cache tools that call the purger and preloader.
 *
 * @package WebBarracks\SpeedEngine
 *
 * @var array{wp_cache: bool, dropin: string, blocked: string, stats: array{files: int, bytes: int, limited: bool}, queue: int} $cache_state
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="wbse-card">
	<h2><?php esc_html_e( 'Cache tools', 'web-barracks-speed-engine' ); ?></h2>
	<p class="wbse-help">
		<?php
		echo esc_html(
			sprintf(
				/* translators: %d: number of stored pages */
				__( 'Stored public pages: %d.', 'web-barracks-speed-engine' ),
				(int) $cache_state['stats']['files']
			)
		);
		echo ' ';
		echo esc_html(
			sprintf(
				/* translators: %d: number of queued URLs */
				__( 'Preload queue: %d.', 'web-barracks-speed-engine' ),
				(int) $cache_state['queue']
			)
		);
		?>
	</p>
	<div class="wbse-split">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wbse-confirm="<?php esc_attr_e( 'Clear the stored public pages?', 'web-barracks-speed-engine' ); ?>">
			<?php wp_nonce_field( 'wbse_purge_cache' ); ?>
			<input type="hidden" name="action" value="wbse_purge_cache">
			<input type="hidden" name="wbse_redirect" value="settings">
			<?php submit_button( __( 'Clear page cache', 'web-barracks-speed-engine' ), 'secondary', 'submit', false ); ?>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'wbse_preload_now' ); ?>
			<input type="hidden" name="action" value="wbse_preload_now">
			<input type="hidden" name="wbse_redirect" value="settings">
			<?php submit_button( __( 'Preload public URLs', 'web-barracks-speed-engine' ), 'secondary', 'submit', false ); ?>
		</form>
	</div>
</section>
