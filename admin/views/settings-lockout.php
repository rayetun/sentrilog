<?php
/**
 * Settings panel — Lockout tab.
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
<?php settings_fields( 'rayetun_lsn_lockout_settings' ); ?>

<?php /* ── Attempt Limits ───────────────────────────────────────────────── */ ?>
<div class="lsn-sc lsn-sc--red">
	<div class="lsn-sc__header">
		<div class="lsn-sc__icon">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
		</div>
		<div class="lsn-sc__header-text">
			<h3 class="lsn-sc__title"><?php esc_html_e( 'Attempt Limits', 'sentrilog' ); ?></h3>
			<p class="lsn-sc__desc"><?php esc_html_e( 'Configure how many failed login attempts are allowed before an IP is locked out, and for how long. Repeat offenders receive a longer lockout automatically.', 'sentrilog' ); ?></p>
		</div>
	</div>
	<div class="lsn-sc__body">

		<div class="lsn-sf">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_max_attempts"><?php esc_html_e( 'Maximum Login Attempts', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Number of failed attempts before lockout is triggered. 5 is the recommended default.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<input type="number" id="rayetun_lsn_max_attempts" name="rayetun_lsn_max_attempts"
					value="<?php echo esc_attr( $rayetun_lsn_settings->get_max_attempts() ); ?>"
					min="1" max="100" class="lsn-input-number">
				<span class="lsn-input-unit"><?php esc_html_e( 'attempts', 'sentrilog' ); ?></span>
			</div>
		</div>

		<div class="lsn-sf">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_attempt_window"><?php esc_html_e( 'Attempt Window', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Rolling time window in which failed attempts are counted. Attempts older than this are forgotten.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<input type="number" id="rayetun_lsn_attempt_window" name="rayetun_lsn_attempt_window"
					value="<?php echo esc_attr( $rayetun_lsn_settings->get_attempt_window() ); ?>"
					min="1" max="1440" class="lsn-input-number">
				<span class="lsn-input-unit"><?php esc_html_e( 'minutes', 'sentrilog' ); ?></span>
			</div>
		</div>

		<div class="lsn-sf">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_lockout_duration"><?php esc_html_e( 'Lockout Duration', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'How long an IP is blocked after reaching the attempt limit.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<input type="number" id="rayetun_lsn_lockout_duration" name="rayetun_lsn_lockout_duration"
					value="<?php echo esc_attr( $rayetun_lsn_settings->get_lockout_duration() ); ?>"
					min="1" max="10080" class="lsn-input-number">
				<span class="lsn-input-unit"><?php esc_html_e( 'minutes', 'sentrilog' ); ?></span>
			</div>
		</div>

		<div class="lsn-sf">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_notify_after"><?php esc_html_e( 'Alert After N Failures', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Send an alert email after this many consecutive failures from one IP. Set to 0 to disable per-failure alerts.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<input type="number" id="rayetun_lsn_notify_after" name="rayetun_lsn_notify_after"
					value="<?php echo esc_attr( $rayetun_lsn_settings->get_notify_after() ); ?>"
					min="1" max="100" class="lsn-input-number">
				<span class="lsn-input-unit"><?php esc_html_e( 'attempts', 'sentrilog' ); ?></span>
			</div>
		</div>

	</div>
</div>

<?php /* ── Extended Lockout (Repeat Offenders) ─────────────────────────── */ ?>
<div class="lsn-sc lsn-sc--amber">
	<div class="lsn-sc__header">
		<div class="lsn-sc__icon">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
		</div>
		<div class="lsn-sc__header-text">
			<h3 class="lsn-sc__title"><?php esc_html_e( 'Extended Lockout', 'sentrilog' ); ?></h3>
			<p class="lsn-sc__desc"><?php esc_html_e( 'Apply a longer lockout to repeat offenders — IPs that have triggered the standard lockout multiple times. This escalating response deters persistent attackers without permanently blocking legitimate users.', 'sentrilog' ); ?></p>
		</div>
	</div>
	<div class="lsn-sc__body">

		<div class="lsn-sf">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_extended_threshold"><?php esc_html_e( 'Extended Lockout Threshold', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Number of lockout events from the same IP before the extended duration is applied.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<input type="number" id="rayetun_lsn_extended_threshold" name="rayetun_lsn_extended_threshold"
					value="<?php echo esc_attr( $rayetun_lsn_settings->get_extended_threshold() ); ?>"
					min="2" max="20" class="lsn-input-number">
				<span class="lsn-input-unit"><?php esc_html_e( 'lockouts', 'sentrilog' ); ?></span>
			</div>
		</div>

		<div class="lsn-sf">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_extended_lockout"><?php esc_html_e( 'Extended Lockout Duration', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'The longer lockout duration applied to repeat offenders once the threshold above is reached.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<input type="number" id="rayetun_lsn_extended_lockout" name="rayetun_lsn_extended_lockout"
					value="<?php echo esc_attr( $rayetun_lsn_settings->get_extended_lockout() ); ?>"
					min="1" max="43200" class="lsn-input-number">
				<span class="lsn-input-unit"><?php esc_html_e( 'minutes', 'sentrilog' ); ?></span>
			</div>
		</div>

	</div>
</div>

<?php /* ── Lockout Message ─────────────────────────────────────────────── */ ?>
<div class="lsn-sc lsn-sc--blue">
	<div class="lsn-sc__header">
		<div class="lsn-sc__icon">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
		</div>
		<div class="lsn-sc__header-text">
			<h3 class="lsn-sc__title"><?php esc_html_e( 'Lockout Messages', 'sentrilog' ); ?></h3>
			<p class="lsn-sc__desc"><?php esc_html_e( 'Control how much information is shown to users on the login form before and during a lockout. Showing fewer details reduces information leakage to attackers.', 'sentrilog' ); ?></p>
		</div>
	</div>
	<div class="lsn-sc__body">

		<div class="lsn-sf lsn-sf--toggle">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_show_remaining_attempts"><?php esc_html_e( 'Show Remaining Attempts', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Display how many attempts remain before lockout is triggered. Helpful for legitimate users, but also tells attackers how close they are.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<label class="lsn-toggle">
					<input type="checkbox" id="rayetun_lsn_show_remaining_attempts" name="rayetun_lsn_show_remaining_attempts" value="1" <?php checked( $rayetun_lsn_settings->show_remaining_attempts() ); ?>>
					<span class="lsn-toggle__track"></span>
				</label>
			</div>
		</div>

		<div class="lsn-sf lsn-sf--toggle">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_show_lockout_timer"><?php esc_html_e( 'Show Lockout Expiry Time', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Include the exact expiry time in the lockout error message so users know when they can try again.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<label class="lsn-toggle">
					<input type="checkbox" id="rayetun_lsn_show_lockout_timer" name="rayetun_lsn_show_lockout_timer" value="1" <?php checked( $rayetun_lsn_settings->show_lockout_timer() ); ?>>
					<span class="lsn-toggle__track"></span>
				</label>
			</div>
		</div>

	</div>
</div>

<div class="lsn-settings-footer">
	<?php submit_button( __( 'Save Lockout Settings', 'sentrilog' ), 'primary lsn-btn lsn-btn--primary', 'submit', false,
		array( 'style' => 'padding:10px 28px;font-size:14px;height:auto;' ) ); ?>
</div>
</form>
