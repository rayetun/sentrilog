<?php
/**
 * Admin view: Lockouts
 *
 * @package LoginSentinel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$rayetun_lsn_per_page  = 25;
$rayetun_lsn_items     = $lockout_data['items'];
$rayetun_lsn_total     = (int) $lockout_data['total'];
$rayetun_lsn_num_pages = (int) ceil( $rayetun_lsn_total / $rayetun_lsn_per_page );
$rayetun_lsn_base_url  = admin_url( 'admin.php?page=login-sentinel-lockouts' );
$rayetun_lsn_now       = time();
$rayetun_lsn_active_count = 0;
foreach ( $rayetun_lsn_items as $rayetun_lsn_item ) {
	if ( $rayetun_lsn_item->is_permanent || strtotime( $rayetun_lsn_item->lockout_until ) > $rayetun_lsn_now ) {
		$rayetun_lsn_active_count++;
	}
}
?>

<div class="lsn-view-header">
	<div class="lsn-view-header__left">
		<h2 class="lsn-view-title">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
			<?php esc_html_e( 'Lockouts', 'sentrilog' ); ?>
		</h2>
		<?php if ( $rayetun_lsn_active_count > 0 ) : ?>
			<span class="lsn-view-count lsn-view-count--danger">
				<?php echo esc_html( number_format_i18n( $rayetun_lsn_active_count ) ); ?> <?php echo esc_html( _n( 'active', 'active', $rayetun_lsn_active_count, 'sentrilog' ) ); ?>
			</span>
		<?php endif; ?>
	</div>
	<?php if ( ! empty( $rayetun_lsn_items ) ) : ?>
	<div class="lsn-view-header__right">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'rayetun_lsn_clear_all_lockouts' ); ?>
			<input type="hidden" name="action" value="rayetun_lsn_clear_all_lockouts">
			<button type="submit" class="lsn-header-btn lsn-header-btn--danger lsn-confirm-clear-all">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
				<?php esc_html_e( 'Clear All', 'sentrilog' ); ?>
			</button>
		</form>
	</div>
	<?php endif; ?>
</div>

<?php if ( empty( $rayetun_lsn_items ) ) : ?>

	<div class="lsn-panel">
		<div class="lsn-panel__body">
			<div class="lsn-empty-state lsn-empty-state--success" style="padding: 48px 20px;">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="52" height="52"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
				<p style="font-size:15px; font-weight:600;"><?php esc_html_e( 'No active lockouts', 'sentrilog' ); ?></p>
				<p style="font-size:13px; color:#8c8f94; margin:0;"><?php esc_html_e( 'Your site is clean. No IPs are currently locked out.', 'sentrilog' ); ?></p>
			</div>
		</div>
	</div>

<?php else : ?>

	<div class="lsn-panel">
		<div class="lsn-panel__body lsn-panel__body--flush">
			<table class="lsn-data-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'IP Address', 'sentrilog' ); ?></th>
						<th><?php esc_html_e( 'Username', 'sentrilog' ); ?></th>
						<th><?php esc_html_e( 'Attempts', 'sentrilog' ); ?></th>
						<th><?php esc_html_e( 'Last Attempt', 'sentrilog' ); ?></th>
						<th><?php esc_html_e( 'Status / Expires', 'sentrilog' ); ?></th>
						<th style="width:80px;"><?php esc_html_e( 'Action', 'sentrilog' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $rayetun_lsn_items as $rayetun_lsn_lockout ) : ?>
					<?php
					$rayetun_lsn_lockout_until_ts = strtotime( $rayetun_lsn_lockout->lockout_until );
					$rayetun_lsn_is_active        = (bool) $rayetun_lsn_lockout->is_permanent || $rayetun_lsn_lockout_until_ts > $rayetun_lsn_now;
					?>
					<tr class="<?php echo $rayetun_lsn_is_active ? 'lsn-row--active' : 'lsn-row--expired'; ?>">
						<td>
							<span class="lsn-cell-mono"><?php echo esc_html( $rayetun_lsn_lockout->ip_address ); ?></span>
							<?php if ( $rayetun_lsn_is_active ) : ?>
								<span class="lsn-live-dot" title="<?php esc_attr_e( 'Currently blocked', 'sentrilog' ); ?>"></span>
							<?php endif; ?>
						</td>
						<td class="lsn-cell-mono"><?php echo esc_html( $rayetun_lsn_lockout->username ?: '—' ); ?></td>
						<td>
							<span class="lsn-attempt-badge"><?php echo esc_html( number_format_i18n( $rayetun_lsn_lockout->attempt_count ) ); ?></span>
						</td>
						<td class="lsn-cell-time"><?php echo esc_html( Rayetun_LSN_Helpers::format_datetime( $rayetun_lsn_lockout->last_attempt ) ); ?></td>
						<td>
							<?php if ( $rayetun_lsn_lockout->is_permanent ) : ?>
								<span class="lsn-badge lsn-badge--danger"><?php esc_html_e( 'Permanent', 'sentrilog' ); ?></span>
							<?php elseif ( $rayetun_lsn_is_active ) : ?>
								<span class="lsn-badge lsn-badge--warning">
									<span class="lsn-countdown" data-until="<?php echo esc_attr( $rayetun_lsn_lockout_until_ts ); ?>"></span>
								</span>
							<?php else : ?>
								<span class="lsn-badge lsn-badge--default"><?php esc_html_e( 'Expired', 'sentrilog' ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php wp_nonce_field( 'rayetun_lsn_clear_lockout' ); ?>
								<input type="hidden" name="action"   value="rayetun_lsn_clear_lockout">
								<input type="hidden" name="ip"       value="<?php echo esc_attr( $rayetun_lsn_lockout->ip_address ); ?>">
								<input type="hidden" name="username" value="<?php echo esc_attr( $rayetun_lsn_lockout->username ); ?>">
								<button type="submit" class="lsn-clear-btn lsn-confirm-clear-one">
									<?php esc_html_e( 'Clear', 'sentrilog' ); ?>
								</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>

	<?php if ( $rayetun_lsn_num_pages > 1 ) : ?>
	<div class="lsn-pagination">
		<?php
		$rayetun_lsn_links = paginate_links( array(
			'base'      => add_query_arg( 'paged', '%#%', $rayetun_lsn_base_url ),
			'format'    => '',
			'current'   => $current_page,
			'total'     => $rayetun_lsn_num_pages,
			'prev_text' => '&larr;',
			'next_text' => '&rarr;',
			'type'      => 'array',
		) );
		if ( $rayetun_lsn_links ) {
			foreach ( $rayetun_lsn_links as $rayetun_lsn_link ) {
				echo wp_kses_post( $rayetun_lsn_link );
			}
		}
		?>
	</div>
	<?php endif; ?>

<?php endif; ?>

<?php /* ── Pro upsell ─────────────────────────────────────────────────────── */ ?>
<?php if ( ! rayetun_login_sentinel_is_pro_active() && RAYETUN_LOGIN_SENTINEL_SHOW_PRO ) : ?>
<div class="lsn-upsell-bar">
	<div class="lsn-upsell-bar__icon">
		<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
	</div>
	<span><?php esc_html_e( 'Permanently block IPs and CIDR ranges with SentriLog Pro.', 'sentrilog' ); ?></span>
	<a href="https://rayetun.com/login-sentinel-pro/" target="_blank" rel="noopener noreferrer" class="lsn-upsell-bar__btn">
		<?php esc_html_e( 'Upgrade to Pro →', 'sentrilog' ); ?>
	</a>
</div>
<?php endif; ?>
