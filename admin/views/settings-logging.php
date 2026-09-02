<?php
/**
 * Settings panel — Logging tab.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$rayetun_lsn_settings = Rayetun_LSN_Settings::get_instance();
?>

<form method="post" action="options.php">
<?php settings_fields( 'rayetun_lsn_log_settings' ); ?>

<?php /* ── Log Retention ───────────────────────────────────────────────── */ ?>
<div class="lsn-sc lsn-sc--blue">
	<div class="lsn-sc__header">
		<div class="lsn-sc__icon">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
		</div>
		<div class="lsn-sc__header-text">
			<h3 class="lsn-sc__title"><?php esc_html_e( 'Log Retention', 'sentrilog' ); ?></h3>
			<p class="lsn-sc__desc"><?php esc_html_e( 'Older log entries are pruned automatically each day via WP-Cron to keep your database lean. 90 days is a good balance between history and performance.', 'sentrilog' ); ?></p>
		</div>
	</div>
	<div class="lsn-sc__body">

		<div class="lsn-sf">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_log_retention_days"><?php esc_html_e( 'Retention Period', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Activity log entries older than this are deleted automatically. Minimum 7 days, maximum 10 years.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<div class="lsn-timeout-presets">
					<button type="button" class="lsn-preset-btn <?php echo 30 === (int) $rayetun_lsn_settings->get_log_retention_days() ? 'is-active' : ''; ?>" data-target="rayetun_lsn_log_retention_days" data-value="30">30</button>
					<button type="button" class="lsn-preset-btn <?php echo 90 === (int) $rayetun_lsn_settings->get_log_retention_days() ? 'is-active' : ''; ?>" data-target="rayetun_lsn_log_retention_days" data-value="90">90</button>
					<button type="button" class="lsn-preset-btn <?php echo 180 === (int) $rayetun_lsn_settings->get_log_retention_days() ? 'is-active' : ''; ?>" data-target="rayetun_lsn_log_retention_days" data-value="180">180</button>
					<button type="button" class="lsn-preset-btn <?php echo 365 === (int) $rayetun_lsn_settings->get_log_retention_days() ? 'is-active' : ''; ?>" data-target="rayetun_lsn_log_retention_days" data-value="365">365</button>
				</div>
				<input type="number" id="rayetun_lsn_log_retention_days" name="rayetun_lsn_log_retention_days"
					value="<?php echo esc_attr( $rayetun_lsn_settings->get_log_retention_days() ); ?>"
					min="7" max="3650" class="lsn-input-number">
				<span class="lsn-input-unit"><?php esc_html_e( 'days', 'sentrilog' ); ?></span>
			</div>
		</div>

	</div>
</div>

<?php /* ── Events to Log ──────────────────────────────────────────────── */ ?>
<div class="lsn-sc lsn-sc--green">
	<div class="lsn-sc__header">
		<div class="lsn-sc__icon">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
		</div>
		<div class="lsn-sc__header-text">
			<h3 class="lsn-sc__title"><?php esc_html_e( 'Events to Log', 'sentrilog' ); ?></h3>
			<p class="lsn-sc__desc"><?php esc_html_e( 'Choose which authentication events are recorded in the activity log. Keeping all of these on gives you the most complete audit trail.', 'sentrilog' ); ?></p>
		</div>
	</div>
	<div class="lsn-sc__body">

		<?php
		$rayetun_lsn_log_events = array(
			'rayetun_lsn_log_logins'          => array(
				'label'   => __( 'Successful Logins', 'sentrilog' ),
				'desc'    => __( 'Record every successful login with IP address, user agent, and timestamp.', 'sentrilog' ),
				'checked' => $rayetun_lsn_settings->log_logins(),
			),
			'rayetun_lsn_log_logouts'         => array(
				'label'   => __( 'Logouts', 'sentrilog' ),
				'desc'    => __( 'Record when users log out of the site.', 'sentrilog' ),
				'checked' => $rayetun_lsn_settings->log_logouts(),
			),
			'rayetun_lsn_log_failures'        => array(
				'label'   => __( 'Failed Login Attempts', 'sentrilog' ),
				'desc'    => __( 'Record every failed login attempt. Strongly recommended — this is the core of the activity log.', 'sentrilog' ),
				'checked' => $rayetun_lsn_settings->log_failures(),
			),
			'rayetun_lsn_log_password_resets' => array(
				'label'   => __( 'Password Reset Requests', 'sentrilog' ),
				'desc'    => __( 'Record password reset requests and completions. Useful for detecting account takeover attempts.', 'sentrilog' ),
				'checked' => $rayetun_lsn_settings->log_password_resets(),
			),
			'rayetun_lsn_log_lockouts'        => array(
				'label'   => __( 'Lockout Events', 'sentrilog' ),
				'desc'    => __( 'Record when IPs are locked out. Pairs with the Lockouts page for full audit visibility.', 'sentrilog' ),
				'checked' => $rayetun_lsn_settings->log_lockouts(),
			),
		);
		foreach ( $rayetun_lsn_log_events as $rayetun_lsn_key => $rayetun_lsn_event ) :
		?>
		<div class="lsn-sf lsn-sf--toggle">
			<div class="lsn-sf__label">
				<label for="<?php echo esc_attr( $rayetun_lsn_key ); ?>"><?php echo esc_html( $rayetun_lsn_event['label'] ); ?></label>
				<span class="lsn-sf__desc"><?php echo esc_html( $rayetun_lsn_event['desc'] ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<label class="lsn-toggle">
					<input type="checkbox" id="<?php echo esc_attr( $rayetun_lsn_key ); ?>" name="<?php echo esc_attr( $rayetun_lsn_key ); ?>" value="1" <?php checked( $rayetun_lsn_event['checked'] ); ?>>
					<span class="lsn-toggle__track"></span>
				</label>
			</div>
		</div>
		<?php endforeach; ?>

	</div>
</div>

<div class="lsn-settings-footer">
	<?php submit_button( __( 'Save Log Settings', 'sentrilog' ), 'primary lsn-btn lsn-btn--primary', 'submit', false,
		array( 'style' => 'padding:10px 28px;font-size:14px;height:auto;' ) ); ?>
</div>
</form>

<?php
ob_start();
?>
( function() {
	document.querySelectorAll( '.lsn-preset-btn[data-target]' ).forEach( function( btn ) {
		btn.addEventListener( 'click', function() {
			var targetId = this.dataset.target;
			document.getElementById( targetId ).value = this.dataset.value;
			document.querySelectorAll( '.lsn-preset-btn[data-target="' + targetId + '"]' ).forEach( function( b ) { b.classList.remove( 'is-active' ); } );
			this.classList.add( 'is-active' );
		} );
	} );
	var retInput = document.getElementById( 'rayetun_lsn_log_retention_days' );
	if ( retInput ) {
		retInput.addEventListener( 'input', function() {
			var val = parseInt( this.value, 10 );
			document.querySelectorAll( '.lsn-preset-btn[data-target="rayetun_lsn_log_retention_days"]' ).forEach( function( btn ) {
				btn.classList.toggle( 'is-active', parseInt( btn.dataset.value, 10 ) === val );
			} );
		} );
	}
} )();
<?php wp_add_inline_script( 'rayetun-lsn-admin', ob_get_clean() ); ?>
