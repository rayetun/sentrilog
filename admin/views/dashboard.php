<?php
/**
 * Admin view: Dashboard
 *
 * @package LoginSentinel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$rayetun_lsn_is_pro       = rayetun_login_sentinel_is_pro_active();
$rayetun_lsn_total_threats = $stats['failures_today'] + $stats['lockouts_today'];
$rayetun_lsn_threat_level = 'low';
if ( $rayetun_lsn_total_threats > 50 ) {
	$rayetun_lsn_threat_level = 'critical';
} elseif ( $rayetun_lsn_total_threats > 20 ) {
	$rayetun_lsn_threat_level = 'high';
} elseif ( $rayetun_lsn_total_threats > 5 ) {
	$rayetun_lsn_threat_level = 'medium';
}
$rayetun_lsn_threat_labels = array(
	'low'      => __( 'All Clear', 'sentrilog' ),
	'medium'   => __( 'Moderate Activity', 'sentrilog' ),
	'high'     => __( 'High Activity', 'sentrilog' ),
	'critical' => __( 'Under Attack', 'sentrilog' ),
);
?>

<div class="lsn-dashboard">

	<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag set by our own redirect.
	if ( isset( $_GET['cleared'] ) ) : ?>
		<div class="lsn-notice lsn-notice--success" role="status"><?php esc_html_e( 'Lockout removed. That IP can try to log in again.', 'sentrilog' ); ?></div>
	<?php endif; ?>

	<?php /* ── Security status banner ─────────────────────────────────── */ ?>
	<div class="lsn-status-banner lsn-status-banner--<?php echo esc_attr( $rayetun_lsn_threat_level ); ?>">
		<div class="lsn-status-banner__icon">
			<?php if ( 'low' === $rayetun_lsn_threat_level ) : ?>
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
			<?php elseif ( 'medium' === $rayetun_lsn_threat_level ) : ?>
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
			<?php else : ?>
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
			<?php endif; ?>
		</div>
		<div class="lsn-status-banner__text">
			<strong><?php echo esc_html( $rayetun_lsn_threat_labels[ $rayetun_lsn_threat_level ] ); ?></strong>
			<span>
				<?php
				if ( 'low' === $rayetun_lsn_threat_level ) {
					esc_html_e( 'No significant login threats detected in the last 24 hours.', 'sentrilog' );
				} else {
					printf(
						/* translators: 1: failure count, 2: lockout count */
						esc_html__( '%1$s failed attempts and %2$s lockouts in the last 24 hours.', 'sentrilog' ),
						'<strong>' . esc_html( number_format_i18n( $stats['failures_today'] ) ) . '</strong>',
						'<strong>' . esc_html( number_format_i18n( $stats['lockouts_today'] ) ) . '</strong>'
					);
				}
				?>
			</span>
		</div>
		<div class="lsn-status-banner__actions">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=login-sentinel-log' ) ); ?>" class="lsn-status-btn">
				<?php esc_html_e( 'View Log', 'sentrilog' ); ?>
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
			</a>
		</div>
	</div>

	<?php
	/* 7-day series for card sparklines (real data from the daily summary). */
	$lsn_logins_series  = array_map( 'intval', wp_list_pluck( (array) $daily_summary, 'logins' ) );
	$lsn_fail_series    = array_map( 'intval', wp_list_pluck( (array) $daily_summary, 'failures' ) );
	$lsn_lockout_series = array_map( 'intval', wp_list_pluck( (array) $daily_summary, 'lockouts' ) );

	$rayetun_lsn_prot_on    = count( array_filter( wp_list_pluck( $protection, 'on' ) ) );
	$rayetun_lsn_prot_total = count( $protection );
	$rayetun_lsn_prot_pct   = $rayetun_lsn_prot_total ? (int) round( 100 * $rayetun_lsn_prot_on / $rayetun_lsn_prot_total ) : 0;
	$rayetun_lsn_prot_icons = array(
		'lockout'   => '<rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path>',
		'2fa'       => '<rect x="5" y="2" width="14" height="20" rx="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line>',
		'captcha'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 12 11 14 15 10"></polyline>',
		'login_url' => '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path><line x1="1" y1="1" x2="23" y2="23"></line>',
		'alerts'    => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline>',
	);
	?>

	<?php /* ── Protection status ─────────────────────────────────────────── */ ?>
	<div class="lsn-panel lsn-protection">
		<div class="lsn-panel__header">
			<div class="lsn-panel__title">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
				<?php esc_html_e( 'Protection status', 'sentrilog' ); ?>
			</div>
			<div class="lsn-protection__score">
				<span>
					<?php
					printf(
						/* translators: 1: protections switched on, 2: total protections */
						esc_html__( '%1$d of %2$d on', 'sentrilog' ),
						(int) $rayetun_lsn_prot_on,
						(int) $rayetun_lsn_prot_total
					);
					?>
				</span>
				<span class="lsn-protection__meter" role="progressbar" aria-valuemin="0" aria-valuemax="<?php echo esc_attr( $rayetun_lsn_prot_total ); ?>" aria-valuenow="<?php echo esc_attr( $rayetun_lsn_prot_on ); ?>" aria-label="<?php esc_attr_e( 'Protections switched on', 'sentrilog' ); ?>">
					<span style="width:<?php echo esc_attr( $rayetun_lsn_prot_pct ); ?>%"></span>
				</span>
			</div>
		</div>
		<ul class="lsn-protection__grid">
			<?php foreach ( $protection as $rayetun_lsn_item ) : ?>
			<li class="lsn-protection__item <?php echo $rayetun_lsn_item['on'] ? 'is-on' : 'is-off'; ?>">
				<span class="lsn-protection__icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><?php echo $rayetun_lsn_prot_icons[ $rayetun_lsn_item['key'] ] ?? ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup defined above. ?></svg>
				</span>
				<span class="lsn-protection__text">
					<strong><?php echo esc_html( $rayetun_lsn_item['label'] ); ?></strong>
					<span><?php echo esc_html( $rayetun_lsn_item['detail'] ); ?></span>
				</span>
				<?php if ( $rayetun_lsn_item['on'] ) : ?>
					<span class="lsn-protection__state"><?php esc_html_e( 'On', 'sentrilog' ); ?></span>
				<?php else : ?>
					<a class="lsn-protection__cta" href="<?php echo esc_url( $rayetun_lsn_item['url'] ); ?>"><?php echo esc_html( $rayetun_lsn_item['cta'] ); ?> &rarr;</a>
				<?php endif; ?>
			</li>
			<?php endforeach; ?>
		</ul>
	</div>

	<?php /* ── Stat cards ───────────────────────────────────────────────── */ ?>
		<div class="lsn-metrics-grid">

		<div class="lsn-metric-card lsn-metric-card--success">
			<div class="lsn-metric-card__inner">
				<div class="lsn-metric-card__icon">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
				</div>
				<div class="lsn-metric-card__data">
					<div class="lsn-metric-card__value"><?php echo esc_html( number_format_i18n( $stats['logins_today'] ) ); ?></div>
					<div class="lsn-metric-card__label"><?php esc_html_e( 'Logins (24h)', 'sentrilog' ); ?></div>
				</div>
			</div>
			<div class="lsn-metric-card__footer">
				<span><?php echo esc_html( number_format_i18n( $stats['logins_week'] ) ); ?> <?php esc_html_e( 'this week', 'sentrilog' ); ?></span>
			</div>
			<?php echo Rayetun_LSN_Helpers::sparkline( $lsn_logins_series ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns pre-escaped SVG. ?>
		</div>

		<div class="lsn-metric-card lsn-metric-card--warning">
			<div class="lsn-metric-card__inner">
				<div class="lsn-metric-card__icon">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
				</div>
				<div class="lsn-metric-card__data">
					<div class="lsn-metric-card__value"><?php echo esc_html( number_format_i18n( $stats['failures_today'] ) ); ?></div>
					<div class="lsn-metric-card__label"><?php esc_html_e( 'Failures (24h)', 'sentrilog' ); ?></div>
				</div>
			</div>
			<div class="lsn-metric-card__footer">
				<span><?php echo esc_html( number_format_i18n( $stats['failures_week'] ) ); ?> <?php esc_html_e( 'this week', 'sentrilog' ); ?></span>
			</div>
			<?php echo Rayetun_LSN_Helpers::sparkline( $lsn_fail_series ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns pre-escaped SVG. ?>
		</div>

		<div class="lsn-metric-card lsn-metric-card--danger">
			<div class="lsn-metric-card__inner">
				<div class="lsn-metric-card__icon">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
				</div>
				<div class="lsn-metric-card__data">
					<div class="lsn-metric-card__value"><?php echo esc_html( number_format_i18n( $stats['lockouts_today'] ) ); ?></div>
					<div class="lsn-metric-card__label"><?php esc_html_e( 'Lockouts (24h)', 'sentrilog' ); ?></div>
				</div>
			</div>
			<div class="lsn-metric-card__footer">
				<span><?php echo esc_html( number_format_i18n( $stats['lockouts_week'] ) ); ?> <?php esc_html_e( 'this week', 'sentrilog' ); ?></span>
			</div>
			<?php echo Rayetun_LSN_Helpers::sparkline( $lsn_lockout_series ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns pre-escaped SVG. ?>
		</div>

		<?php /* 4th card: Active Lockouts (replaces Failures 7-day which duplicated failures_today) */ ?>
		<div class="lsn-metric-card <?php echo $stats['active_lockouts'] > 0 ? 'lsn-metric-card--danger' : 'lsn-metric-card--neutral'; ?>">
			<div class="lsn-metric-card__inner">
				<div class="lsn-metric-card__icon">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
				</div>
				<div class="lsn-metric-card__data">
					<div class="lsn-metric-card__value"><?php echo esc_html( number_format_i18n( $stats['active_lockouts'] ) ); ?></div>
					<div class="lsn-metric-card__label"><?php esc_html_e( 'Active Lockouts', 'sentrilog' ); ?></div>
				</div>
			</div>
			<div class="lsn-metric-card__footer lsn-metric-card__footer--split">
				<span>
					<?php
					printf(
						/* translators: %s: number of permanent lockouts */
						esc_html__( '%s permanent', 'sentrilog' ),
						esc_html( number_format_i18n( $stats['permanent_locks'] ) )
					);
					?>
				</span>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=login-sentinel-lockouts' ) ); ?>">
					<?php esc_html_e( 'Manage', 'sentrilog' ); ?> →
				</a>
			</div>
		</div>

	</div>

	<?php /* ── 7-day login trend chart ──────────────────────────────────── */ ?>
	<?php
	$rayetun_lsn_chart_labels   = array();
	$rayetun_lsn_chart_logins   = array();
	$rayetun_lsn_chart_failures = array();
	foreach ( (array) $daily_summary as $rayetun_lsn_day ) {
		$rayetun_lsn_ts               = strtotime( (string) $rayetun_lsn_day['date'] );
		$rayetun_lsn_chart_labels[]   = $rayetun_lsn_ts ? wp_date( 'M j', $rayetun_lsn_ts ) : (string) $rayetun_lsn_day['date'];
		$rayetun_lsn_chart_logins[]   = (int) $rayetun_lsn_day['logins'];
		$rayetun_lsn_chart_failures[] = (int) $rayetun_lsn_day['failures'];
	}
	?>
	<?php $rayetun_lsn_has_data = ! empty( $recent_log['total'] ); ?>
	<?php if ( ! $rayetun_lsn_has_data ) : ?>
	<div class="lsn-panel lsn-welcome">
		<div class="lsn-welcome__icon" aria-hidden="true">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="28" height="28"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 12 11 14 15 10"></polyline></svg>
		</div>
		<div class="lsn-welcome__text">
			<h2><?php esc_html_e( 'SentriLog is already protecting your login', 'sentrilog' ); ?></h2>
			<p><?php esc_html_e( 'Failed logins are counted and repeat offenders are locked out automatically. Every login, failure and lockout will show up here as it happens: a 7-day trend, the IPs attacking you, and who is locked out right now.', 'sentrilog' ); ?></p>
			<?php if ( $rayetun_lsn_prot_on < $rayetun_lsn_prot_total ) : ?>
			<p class="lsn-welcome__next"><?php esc_html_e( 'Next step: switch on the protections marked above that are still off. Each takes about a minute.', 'sentrilog' ); ?></p>
			<?php endif; ?>
		</div>
	</div>
	<?php else : ?>
	<div class="lsn-panel" style="margin-bottom:20px;">
		<div class="lsn-panel__header">
			<div class="lsn-panel__title">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
				<?php esc_html_e( '7-Day Login Trend', 'sentrilog' ); ?>
			</div>
		</div>
		<div class="lsn-panel__body">
			<div class="lsn-trend-chart">
				<canvas id="lsn-trend-chart" role="img" aria-label="<?php esc_attr_e( 'Failed attempts and successful logins per day for the last 7 days', 'sentrilog' ); ?>"></canvas>
			</div>
		</div>
	</div>
	<?php
	if ( wp_script_is( 'rayetun-lsn-chartjs', 'enqueued' ) ) {
		// Failed attempts are bars on the left axis; successful logins are a
		// line on their own right axis, so a busy attack week does not flatten
		// the logins line to zero.
		$rayetun_lsn_chart_init = sprintf(
			'(function(){var el=document.getElementById("lsn-trend-chart");if(!el||typeof Chart==="undefined"){return;}'
			. 'var dark=document.body.classList.contains("lsn-theme-dark");var grid=dark?"rgba(148,163,184,0.12)":"rgba(15,23,42,0.06)";var tick=dark?"#93a4bf":"#64748b";'
			. 'new Chart(el,{data:{labels:%1$s,datasets:['
			. '{type:"bar",label:%2$s,data:%3$s,yAxisID:"y",backgroundColor:"rgba(220,38,38,0.78)",hoverBackgroundColor:"#dc2626",borderRadius:5,maxBarThickness:38,order:2},'
			. '{type:"line",label:%4$s,data:%5$s,yAxisID:"y1",borderColor:"#16a34a",backgroundColor:"#16a34a",tension:0.35,borderWidth:2.5,pointRadius:3.5,pointHoverRadius:5,order:1}'
			. ']},options:{responsive:true,maintainAspectRatio:false,interaction:{mode:"index",intersect:false},'
			. 'plugins:{legend:{position:"top",align:"end",labels:{usePointStyle:true,pointStyle:"circle",boxWidth:8,boxHeight:8,color:tick}}},'
			. 'scales:{x:{grid:{display:false},ticks:{color:tick}},'
			. 'y:{beginAtZero:true,position:"left",grid:{color:grid},border:{display:false},ticks:{precision:0,color:"#dc2626"},title:{display:true,text:%2$s,color:"#dc2626"}},'
			. 'y1:{beginAtZero:true,position:"right",grid:{drawOnChartArea:false},border:{display:false},suggestedMax:5,ticks:{precision:0,color:"#16a34a"},title:{display:true,text:%4$s,color:"#16a34a"}}}}});})();',
			wp_json_encode( $rayetun_lsn_chart_labels ),
			wp_json_encode( __( 'Failed attempts', 'sentrilog' ) ),
			wp_json_encode( $rayetun_lsn_chart_failures ),
			wp_json_encode( __( 'Successful logins', 'sentrilog' ) ),
			wp_json_encode( $rayetun_lsn_chart_logins )
		);
		wp_add_inline_script( 'rayetun-lsn-chartjs', $rayetun_lsn_chart_init, 'after' );
	}
	?>
	<?php endif; ?>

	<?php /* ── Main content grid (hidden on a fresh install: the welcome panel covers it) ── */ ?>
	<?php if ( $rayetun_lsn_has_data ) : ?>
	<div class="lsn-dashboard-grid">

		<?php /* Recent Activity */ ?>
		<div class="lsn-panel">
			<div class="lsn-panel__header">
				<div class="lsn-panel__title">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
					<?php esc_html_e( 'Recent Activity', 'sentrilog' ); ?>
				</div>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=login-sentinel-log' ) ); ?>" class="lsn-panel__action">
					<?php esc_html_e( 'View All', 'sentrilog' ); ?>
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="12" height="12"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
				</a>
			</div>
			<div class="lsn-panel__body lsn-panel__body--flush">
				<?php if ( ! empty( $recent_log['groups'] ) ) : ?>
					<table class="lsn-data-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Event', 'sentrilog' ); ?></th>
								<th><?php esc_html_e( 'User', 'sentrilog' ); ?></th>
								<th><?php esc_html_e( 'IP Address', 'sentrilog' ); ?></th>
								<?php if ( $rayetun_lsn_is_pro ) : ?>
								<th><?php esc_html_e( 'Location', 'sentrilog' ); ?></th>
								<?php endif; ?>
								<th><?php esc_html_e( 'Time', 'sentrilog' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							foreach ( $recent_log['groups'] as $rayetun_lsn_group ) :
								$rayetun_lsn_entry = $rayetun_lsn_group['entry'];
								$rayetun_lsn_ts    = strtotime( $rayetun_lsn_entry->event_time . ' UTC' );
								?>
							<tr class="lsn-sev-<?php echo esc_attr( Rayetun_LSN_Helpers::get_event_severity( $rayetun_lsn_entry->event_type ) ); ?>">
								<td>
									<span class="lsn-badge <?php echo esc_attr( Rayetun_LSN_Helpers::get_event_badge_class( $rayetun_lsn_entry->event_type ) ); ?>">
										<?php echo esc_html( Rayetun_LSN_Helpers::get_event_label( $rayetun_lsn_entry->event_type ) ); ?>
									</span>
									<?php if ( $rayetun_lsn_group['count'] > 1 ) : ?>
										<span class="lsn-repeat-count" title="<?php echo esc_attr( sprintf( /* translators: %d: number of identical events in a row */ _n( '%d time in a row', '%d times in a row', $rayetun_lsn_group['count'], 'sentrilog' ), $rayetun_lsn_group['count'] ) ); ?>">&times;<?php echo esc_html( number_format_i18n( $rayetun_lsn_group['count'] ) ); ?></span>
									<?php endif; ?>
								</td>
								<td class="lsn-cell-mono"><?php echo esc_html( $rayetun_lsn_entry->username ?: '—' ); ?></td>
								<td>
									<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'login-sentinel-log', 'ip' => rawurlencode( $rayetun_lsn_entry->ip_address ) ), admin_url( 'admin.php' ) ) ); ?>" class="lsn-ip-link">
										<?php echo esc_html( $rayetun_lsn_entry->ip_address ); ?>
									</a>
								</td>
								<?php if ( $rayetun_lsn_is_pro ) : ?>
								<td>
									<?php if ( ! empty( $rayetun_lsn_entry->country_code ) ) : ?>
										<span class="lsn-location-pill" title="<?php echo esc_attr( ! empty( $rayetun_lsn_entry->city ) ? $rayetun_lsn_entry->city . ', ' . $rayetun_lsn_entry->country_code : $rayetun_lsn_entry->country_code ); ?>">
											<span class="lsn-country-code"><?php echo esc_html( strtoupper( $rayetun_lsn_entry->country_code ) ); ?></span>
											<?php if ( ! empty( $rayetun_lsn_entry->city ) ) : ?>
											<span><?php echo esc_html( $rayetun_lsn_entry->city ); ?></span>
											<?php endif; ?>
										</span>
									<?php else : ?>
										<span class="lsn-cell-time">—</span>
									<?php endif; ?>
								</td>
								<?php endif; ?>
								<td class="lsn-cell-time">
									<time datetime="<?php echo esc_attr( gmdate( 'c', (int) $rayetun_lsn_ts ) ); ?>" title="<?php echo esc_attr( Rayetun_LSN_Helpers::format_datetime( $rayetun_lsn_entry->event_time ) ); ?>">
										<?php
										printf(
											/* translators: %s: human-readable time difference, e.g. "5 mins" */
											esc_html__( '%s ago', 'sentrilog' ),
											esc_html( human_time_diff( (int) $rayetun_lsn_ts, time() ) )
										);
										?>
									</time>
								</td>
							</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php else : ?>
					<div class="lsn-empty-state">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="40" height="40"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
						<p><?php esc_html_e( 'No activity recorded yet.', 'sentrilog' ); ?></p>
					</div>
				<?php endif; ?>
			</div>
		</div>

		<?php /* Right column */ ?>
		<div class="lsn-dashboard-sidebar">

			<?php /* Top Attackers — replaces Protection Status */ ?>
			<div class="lsn-panel">
				<div class="lsn-panel__header">
					<div class="lsn-panel__title">
						<svg viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" width="16" height="16"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
						<?php esc_html_e( 'Top Attackers (24h)', 'sentrilog' ); ?>
					</div>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=login-sentinel-log&event_type=login_failed' ) ); ?>" class="lsn-panel__action">
						<?php esc_html_e( 'View Log', 'sentrilog' ); ?>
					</a>
				</div>
				<div class="lsn-panel__body lsn-panel__body--flush">
					<?php if ( ! empty( $top_attackers ) ) : ?>
						<table class="lsn-data-table" id="lsn-top-attackers-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'IP Address', 'sentrilog' ); ?></th>
									<th><?php esc_html_e( 'Attempts', 'sentrilog' ); ?></th>
									<th style="width:70px;"><?php esc_html_e( 'Action', 'sentrilog' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $top_attackers as $rayetun_lsn_attacker ) : ?>
								<tr id="lsn-attacker-row-<?php echo esc_attr( md5( $rayetun_lsn_attacker->ip_address ) ); ?>">
									<td class="lsn-cell-mono">
										<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'login-sentinel-log', 'ip' => rawurlencode( $rayetun_lsn_attacker->ip_address ) ), admin_url( 'admin.php' ) ) ); ?>" class="lsn-ip-link">
											<?php echo esc_html( $rayetun_lsn_attacker->ip_address ); ?>
										</a>
									</td>
									<td>
										<span class="lsn-badge lsn-badge--danger" style="font-size:11px;">
											<?php echo esc_html( number_format_i18n( $rayetun_lsn_attacker->cnt ) ); ?>
										</span>
									</td>
									<td>
										<button
											type="button"
											class="lsn-clear-btn lsn-block-ip-btn"
											data-ip="<?php echo esc_attr( $rayetun_lsn_attacker->ip_address ); ?>"
											data-nonce="<?php echo esc_attr( wp_create_nonce( 'rayetun_lsn_block_ip_' . $rayetun_lsn_attacker->ip_address ) ); ?>"
										><?php esc_html_e( 'Block', 'sentrilog' ); ?></button>
									</td>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php else : ?>
						<div class="lsn-empty-state lsn-empty-state--success">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="36" height="36"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
							<p><?php esc_html_e( 'No failed attempts in the last 24 hours.', 'sentrilog' ); ?></p>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<?php /* Active Lockouts */ ?>
			<div class="lsn-panel">
				<div class="lsn-panel__header">
					<div class="lsn-panel__title">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
						<?php esc_html_e( 'Active Lockouts', 'sentrilog' ); ?>
						<?php if ( ! empty( $recent_lockouts['total'] ) ) : ?>
							<span class="lsn-count-badge"><?php echo esc_html( number_format_i18n( $recent_lockouts['total'] ) ); ?></span>
						<?php endif; ?>
					</div>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=login-sentinel-lockouts' ) ); ?>" class="lsn-panel__action">
						<?php esc_html_e( 'Manage', 'sentrilog' ); ?>
					</a>
				</div>
				<div class="lsn-panel__body lsn-panel__body--flush">
					<?php if ( ! empty( $recent_lockouts['items'] ) ) : ?>
						<table class="lsn-data-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'IP / User', 'sentrilog' ); ?></th>
									<th><?php esc_html_e( 'Expires', 'sentrilog' ); ?></th>
									<th><span class="screen-reader-text"><?php esc_html_e( 'Action', 'sentrilog' ); ?></span></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $recent_lockouts['items'] as $rayetun_lsn_lockout ) : ?>
								<tr>
									<td class="lsn-lock-who">
										<span class="lsn-cell-mono"><?php echo esc_html( $rayetun_lsn_lockout->ip_address ); ?></span>
										<span class="lsn-lock-who__user"><?php echo esc_html( $rayetun_lsn_lockout->username ?: '—' ); ?></span>
									</td>
									<td>
										<?php if ( $rayetun_lsn_lockout->is_permanent ) : ?>
											<span class="lsn-badge lsn-badge--danger"><?php esc_html_e( 'Permanent', 'sentrilog' ); ?></span>
										<?php else : ?>
											<span class="lsn-countdown lsn-cell-time" data-until="<?php echo esc_attr( strtotime( $rayetun_lsn_lockout->lockout_until . ' UTC' ) ); ?>"></span>
										<?php endif; ?>
									</td>
									<td class="lsn-lock-action">
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
											<?php wp_nonce_field( 'rayetun_lsn_clear_lockout' ); ?>
											<input type="hidden" name="action" value="rayetun_lsn_clear_lockout">
											<input type="hidden" name="lsn_return" value="dashboard">
											<input type="hidden" name="ip" value="<?php echo esc_attr( $rayetun_lsn_lockout->ip_address ); ?>">
											<input type="hidden" name="username" value="<?php echo esc_attr( $rayetun_lsn_lockout->username ); ?>">
											<button type="submit" class="lsn-clear-btn lsn-confirm-clear-one"><?php esc_html_e( 'Unlock', 'sentrilog' ); ?></button>
										</form>
									</td>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php else : ?>
						<div class="lsn-empty-state lsn-empty-state--success">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="36" height="36"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
							<p><?php esc_html_e( 'No active lockouts.', 'sentrilog' ); ?></p>
						</div>
					<?php endif; ?>
				</div>
			</div>

		</div>
	</div>
	<?php endif; ?>

</div><!-- .lsn-dashboard -->

<?php
/* ── Block IP AJAX handler (enqueued as inline script) ─────────────── */
ob_start();
?>
document.querySelectorAll( '.lsn-block-ip-btn' ).forEach( function( btn ) {
	btn.addEventListener( 'click', function() {
		var ip    = this.dataset.ip;
		var nonce = this.dataset.nonce;
		var row   = document.getElementById( 'lsn-attacker-row-' + nonce.substring(0,8) );
		var self  = this;

		// If Pro is active, use LSNP IP Rules to add a block rule.
		<?php if ( $rayetun_lsn_is_pro ) : ?>
		if ( ! confirm( '<?php echo esc_js( __( 'Block this IP permanently? It will be added to your IP Blocklist.', 'sentrilog' ) ); ?>' ) ) return;
		self.disabled = true;
		fetch( '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: 'action=rayetun_lsnp_add_ip_rule&nonce=' + encodeURIComponent( '<?php echo esc_js( wp_create_nonce( 'rayetun_lsnp_admin_nonce' ) ); ?>' ) + '&ip_cidr=' + encodeURIComponent( ip ) + '&rule_type=block&note=' + encodeURIComponent( '<?php echo esc_js( __( 'Blocked from dashboard', 'sentrilog' ) ); ?>' )
		} )
		.then( function( r ) { return r.json(); } )
		.then( function( d ) {
			if ( d.success ) {
				self.textContent = '<?php echo esc_js( __( 'Blocked', 'sentrilog' ) ); ?>';
				self.style.color = 'var(--lsn-success)';
				self.disabled = true;
			} else {
				self.disabled = false;
				alert( d.data?.message || '<?php echo esc_js( __( 'An error occurred.', 'sentrilog' ) ); ?>' );
			}
		} )
		.catch( function() { self.disabled = false; } );
		<?php else : ?>
		// Free users: add a permanent lockout via Rayetun_LSN_Lockout.
		if ( ! confirm( '<?php echo esc_js( __( 'Lock out this IP? It will be permanently blocked from logging in.', 'sentrilog' ) ); ?>' ) ) return;
		self.disabled = true;
		fetch( '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: 'action=rayetun_lsn_block_ip_dashboard&nonce=' + encodeURIComponent( nonce ) + '&ip=' + encodeURIComponent( ip )
		} )
		.then( function( r ) { return r.json(); } )
		.then( function( d ) {
			if ( d.success ) {
				self.textContent = '<?php echo esc_js( __( 'Blocked', 'sentrilog' ) ); ?>';
				self.style.color = 'var(--lsn-success)';
				self.disabled = true;
			} else {
				self.disabled = false;
				alert( '<?php echo esc_js( __( 'An error occurred.', 'sentrilog' ) ); ?>' );
			}
		} )
		.catch( function() { self.disabled = false; } );
		<?php endif; ?>
	} );
} );
<?php wp_add_inline_script( 'rayetun-lsn-admin', ob_get_clean() ); ?>
