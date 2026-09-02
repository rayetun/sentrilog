<?php
/**
 * Admin view: Activity Log
 *
 * @package LoginSentinel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$rayetun_lsn_is_pro    = rayetun_login_sentinel_is_pro_active();
$rayetun_lsn_per_page  = 25;
$rayetun_lsn_total     = (int) $log_data['total'];
$rayetun_lsn_items     = $log_data['items'];
$rayetun_lsn_num_pages = (int) ceil( $rayetun_lsn_total / $rayetun_lsn_per_page );
$rayetun_lsn_base_url  = admin_url( 'admin.php?page=login-sentinel-log' );

$rayetun_lsn_event_types_base = array(
	'login_success'    => __( 'Login Success', 'sentrilog' ),
	'login_failed'     => __( 'Login Failed', 'sentrilog' ),
	'logout'           => __( 'Logout', 'sentrilog' ),
	'lockout'          => __( 'Lockout', 'sentrilog' ),
	'password_reset'   => __( 'Password Reset', 'sentrilog' ),
	'password_changed' => __( 'Password Changed', 'sentrilog' ),
);

// Allow Pro plugin to add more event types to the filter dropdown.
$rayetun_lsn_event_types_base = apply_filters( 'rayetun_lsn_activity_log_event_types', $rayetun_lsn_event_types_base );

// All Events must always be first.
$rayetun_lsn_event_types = array( '' => __( 'All Events', 'sentrilog' ) ) + $rayetun_lsn_event_types_base;

// Build export URL — passes current filters so export matches what's on screen.
$rayetun_lsn_export_url = wp_nonce_url(
	add_query_arg(
		array_filter( array(
			'action'     => 'rayetun_lsn_export_log',
			'event_type' => $filter_type,
			'username'   => $filter_user,
			'ip'         => $filter_ip,
			'date_from'  => $filter_from,
			'date_to'    => $filter_to,
		) ),
		admin_url( 'admin-post.php' )
	),
	'rayetun_lsn_export_log'
);
?>

<div class="lsn-view-header">
	<div class="lsn-view-header__left">
		<h2 class="lsn-view-title">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
			<?php esc_html_e( 'Activity Log', 'sentrilog' ); ?>
		</h2>
		<span class="lsn-view-count">
			<?php echo esc_html( number_format_i18n( $rayetun_lsn_total ) ); ?> <?php echo esc_html( _n( 'entry', 'entries', $rayetun_lsn_total, 'sentrilog' ) ); ?>
		</span>
	</div>
	<div class="lsn-view-header__right">
		<a href="<?php echo esc_url( $rayetun_lsn_export_url ); ?>" class="lsn-header-btn">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
			<?php esc_html_e( 'Export CSV', 'sentrilog' ); ?>
		</a>
	</div>
</div>

<?php /* ── Filter bar ─────────────────────────────────────────────────────── */ ?>
<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="lsn-filter-panel">
	<input type="hidden" name="page" value="login-sentinel-log">
	<div class="lsn-filter-panel__fields">
		<div class="lsn-filter-field">
			<label for="lsn-filter-event"><?php esc_html_e( 'Event', 'sentrilog' ); ?></label>
			<select id="lsn-filter-event" name="event_type">
				<?php foreach ( $rayetun_lsn_event_types as $rayetun_lsn_slug => $rayetun_lsn_label ) : ?>
					<option value="<?php echo esc_attr( $rayetun_lsn_slug ); ?>" <?php selected( $filter_type, $rayetun_lsn_slug ); ?>><?php echo esc_html( $rayetun_lsn_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="lsn-filter-field">
			<label for="lsn-filter-user"><?php esc_html_e( 'Username', 'sentrilog' ); ?></label>
			<input id="lsn-filter-user" type="text" name="username" value="<?php echo esc_attr( $filter_user ); ?>" placeholder="<?php esc_attr_e( 'Any', 'sentrilog' ); ?>">
		</div>
		<div class="lsn-filter-field">
			<label for="lsn-filter-ip"><?php esc_html_e( 'IP Address', 'sentrilog' ); ?></label>
			<input id="lsn-filter-ip" type="text" name="ip" value="<?php echo esc_attr( $filter_ip ); ?>" placeholder="<?php esc_attr_e( 'Any', 'sentrilog' ); ?>">
		</div>
		<div class="lsn-filter-field">
			<label for="lsn-filter-from"><?php esc_html_e( 'From', 'sentrilog' ); ?></label>
			<input id="lsn-filter-from" type="date" name="date_from" value="<?php echo esc_attr( $filter_from ); ?>">
		</div>
		<div class="lsn-filter-field">
			<label for="lsn-filter-to"><?php esc_html_e( 'To', 'sentrilog' ); ?></label>
			<input id="lsn-filter-to" type="date" name="date_to" value="<?php echo esc_attr( $filter_to ); ?>">
		</div>
	</div>
	<div class="lsn-filter-panel__actions">
		<button type="submit" class="lsn-filter-btn lsn-filter-btn--primary">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
			<?php esc_html_e( 'Filter', 'sentrilog' ); ?>
		</button>
		<a href="<?php echo esc_url( $rayetun_lsn_base_url ); ?>" class="lsn-filter-btn lsn-filter-btn--ghost">
			<?php esc_html_e( 'Reset', 'sentrilog' ); ?>
		</a>
	</div>
</form>

<?php /* ── Log table ──────────────────────────────────────────────────────── */ ?>
<div class="lsn-panel">
	<div class="lsn-panel__body lsn-panel__body--flush">
		<table class="lsn-data-table">
			<thead>
				<tr>
					<th style="width:48px;">#</th>
					<th><?php esc_html_e( 'Event', 'sentrilog' ); ?></th>
					<th><?php esc_html_e( 'Username', 'sentrilog' ); ?></th>
					<th><?php esc_html_e( 'IP Address', 'sentrilog' ); ?></th>
					<?php if ( $rayetun_lsn_is_pro ) : ?>
					<th><?php esc_html_e( 'Location', 'sentrilog' ); ?></th>
					<?php endif; ?>
					<th><?php esc_html_e( 'User Agent', 'sentrilog' ); ?></th>
					<th><?php esc_html_e( 'Date / Time (UTC)', 'sentrilog' ); ?></th>
					<th style="width:80px;"><?php esc_html_e( 'Action', 'sentrilog' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( ! empty( $rayetun_lsn_items ) ) : ?>
				<?php foreach ( $rayetun_lsn_items as $rayetun_lsn_entry ) : ?>
				<tr id="lsn-log-row-<?php echo esc_attr( $rayetun_lsn_entry->id ); ?>" class="lsn-sev-<?php echo esc_attr( Rayetun_LSN_Helpers::get_event_severity( $rayetun_lsn_entry->event_type ) ); ?>">
					<td class="lsn-cell-id"><?php echo esc_html( number_format_i18n( $rayetun_lsn_entry->id ) ); ?></td>
					<td>
						<span class="lsn-badge <?php echo esc_attr( Rayetun_LSN_Helpers::get_event_badge_class( $rayetun_lsn_entry->event_type ) ); ?>">
							<?php echo esc_html( Rayetun_LSN_Helpers::get_event_label( $rayetun_lsn_entry->event_type ) ); ?>
						</span>
					</td>
					<td class="lsn-cell-mono">
						<?php if ( $rayetun_lsn_entry->user_id ) : ?>
							<a href="<?php echo esc_url( get_edit_user_link( $rayetun_lsn_entry->user_id ) ); ?>" class="lsn-user-link"><?php echo esc_html( $rayetun_lsn_entry->username ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $rayetun_lsn_entry->username ?: '—' ); ?>
						<?php endif; ?>
					</td>
					<td>
						<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'login-sentinel-log', 'ip' => rawurlencode( $rayetun_lsn_entry->ip_address ) ), admin_url( 'admin.php' ) ) ); ?>" class="lsn-ip-link">
							<?php echo esc_html( $rayetun_lsn_entry->ip_address ); ?>
						</a>
					</td>
					<?php if ( $rayetun_lsn_is_pro ) : ?>
					<td class="lsn-cell-location">
						<?php if ( ! empty( $rayetun_lsn_entry->country_code ) ) : ?>
							<span class="lsn-location-pill" title="<?php echo esc_attr( $rayetun_lsn_entry->country_code . ( ! empty( $rayetun_lsn_entry->city ) ? ' — ' . $rayetun_lsn_entry->city : '' ) ); ?>">
								<span class="lsn-country-code"><?php echo esc_html( strtoupper( $rayetun_lsn_entry->country_code ) ); ?></span>
								<span><?php echo esc_html( ! empty( $rayetun_lsn_entry->city ) ? $rayetun_lsn_entry->city . ', ' . $rayetun_lsn_entry->country_code : $rayetun_lsn_entry->country_code ); ?></span>
							</span>
						<?php else : ?>
							<span class="lsn-cell-time">—</span>
						<?php endif; ?>
					</td>
					<?php endif; ?>
					<td class="lsn-cell-ua" title="<?php echo esc_attr( $rayetun_lsn_entry->user_agent ); ?>">
						<?php echo esc_html( $rayetun_lsn_entry->user_agent ? wp_trim_words( $rayetun_lsn_entry->user_agent, 6, '…' ) : '—' ); ?>
					</td>
					<td class="lsn-cell-time"><?php echo esc_html( Rayetun_LSN_Helpers::format_datetime( $rayetun_lsn_entry->event_time ) ); ?></td>
					<td>
						<?php if ( ! empty( $rayetun_lsn_entry->ip_address ) && '0.0.0.0' !== $rayetun_lsn_entry->ip_address ) : ?>
						<button
							type="button"
							class="lsn-clear-btn lsn-log-block-ip"
							data-ip="<?php echo esc_attr( $rayetun_lsn_entry->ip_address ); ?>"
							<?php /* translators: %s: IP address to block */ ?>
							title="<?php echo esc_attr( sprintf( __( 'Block %s', 'sentrilog' ), $rayetun_lsn_entry->ip_address ) ); ?>"
						><?php esc_html_e( 'Block', 'sentrilog' ); ?></button>
						<?php endif; ?>
					</td>
				</tr>
				<?php endforeach; ?>
			<?php else : ?>
				<tr>
					<td colspan="<?php echo $rayetun_lsn_is_pro ? 8 : 7; ?>">
						<div class="lsn-empty-state">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="40" height="40"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
							<p><?php esc_html_e( 'No log entries match your filters.', 'sentrilog' ); ?></p>
						</div>
					</td>
				</tr>
			<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>

<?php /* ── Pagination ─────────────────────────────────────────────────────── */ ?>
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
		'add_args'  => array_filter( array(
			'event_type' => $filter_type,
			'username'   => $filter_user,
			'ip'         => $filter_ip,
			'date_from'  => $filter_from,
			'date_to'    => $filter_to,
		) ),
	) );
	if ( $rayetun_lsn_links ) {
		foreach ( $rayetun_lsn_links as $rayetun_lsn_link ) {
			echo wp_kses_post( $rayetun_lsn_link );
		}
	}
	?>
</div>
<?php endif; ?>

<?php
/* ── Block IP inline JS (enqueued as inline script) ──────────────────── */
ob_start();
?>
( function() {
	'use strict';
	document.querySelectorAll( '.lsn-log-block-ip' ).forEach( function( btn ) {
		btn.addEventListener( 'click', function() {
			var ip   = this.dataset.ip;
			var self = this;
			if ( ! confirm( '<?php echo esc_js( __( 'Block this IP address? It will be prevented from logging in.', 'sentrilog' ) ); ?> (' + ip + ')' ) ) return;
			self.disabled = true;
			self.textContent = '…';
			fetch( '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: 'action=rayetun_lsn_block_ip_log&nonce=<?php echo esc_js( wp_create_nonce( 'rayetun_lsn_admin_nonce' ) ); ?>&ip=' + encodeURIComponent( ip )
			} )
			.then( function( r ) { return r.json(); } )
			.then( function( d ) {
				if ( d.success ) {
					self.textContent = '<?php echo esc_js( __( 'Blocked', 'sentrilog' ) ); ?>';
					self.style.color = 'var(--lsn-success)';
					self.disabled = true;
				} else {
					self.textContent = '<?php echo esc_js( __( 'Block', 'sentrilog' ) ); ?>';
					self.disabled = false;
					alert( d.data?.message || '<?php echo esc_js( __( 'An error occurred.', 'sentrilog' ) ); ?>' );
				}
			} )
			.catch( function() {
				self.textContent = '<?php echo esc_js( __( 'Block', 'sentrilog' ) ); ?>';
				self.disabled = false;
			} );
		} );
	} );
} )();
<?php wp_add_inline_script( 'rayetun-lsn-admin', ob_get_clean() ); ?>
