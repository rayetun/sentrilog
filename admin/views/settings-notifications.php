<?php
/**
 * Settings panel — Notifications tab.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$rayetun_lsn_settings = Rayetun_LSN_Settings::get_instance();
$rayetun_lsn_is_pro   = rayetun_login_sentinel_is_pro_active();
?>

<form method="post" action="options.php">
<?php settings_fields( 'rayetun_lsn_notification_settings' ); ?>

<?php /* ── Email Alerts ─────────────────────────────────────────────────── */ ?>
<div class="lsn-sc lsn-sc--blue">
	<div class="lsn-sc__header">
		<div class="lsn-sc__icon">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
		</div>
		<div class="lsn-sc__header-text">
			<h3 class="lsn-sc__title">
				<?php esc_html_e( 'Email Alerts', 'sentrilog' ); ?>
				<?php if ( $rayetun_lsn_settings->email_alerts_enabled() ) : ?>
				<span class="lsn-sc__badge lsn-sc__badge--active">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="10" height="10"><polyline points="20 6 9 17 4 12"/></svg>
					<?php esc_html_e( 'Active', 'sentrilog' ); ?>
				</span>
				<?php else : ?>
				<span class="lsn-sc__badge lsn-sc__badge--inactive"><?php esc_html_e( 'Disabled', 'sentrilog' ); ?></span>
				<?php endif; ?>
			</h3>
			<p class="lsn-sc__desc"><?php esc_html_e( 'Get notified by email when suspicious login activity is detected. The master switch controls all email notifications at once.', 'sentrilog' ); ?></p>
		</div>
	</div>
	<div class="lsn-sc__body">

		<div class="lsn-sf lsn-sf--toggle">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_email_alerts"><?php esc_html_e( 'Enable Email Alerts', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Master switch. When off, no alert emails are sent regardless of other settings.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<label class="lsn-toggle">
					<input type="checkbox" id="rayetun_lsn_email_alerts" name="rayetun_lsn_email_alerts" value="1" <?php checked( $rayetun_lsn_settings->email_alerts_enabled() ); ?>>
					<span class="lsn-toggle__track"></span>
				</label>
			</div>
		</div>

		<div class="lsn-sf">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_alert_email"><?php esc_html_e( 'Alert Email Address', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'All security alerts are sent to this address. Leave blank to use the WordPress admin email.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control lsn-sf__control--wide">
				<input
					type="email"
					id="rayetun_lsn_alert_email"
					name="rayetun_lsn_alert_email"
					value="<?php echo esc_attr( $rayetun_lsn_settings->get_alert_email() ); ?>"
					class="lsnp-input"
					placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"
				/>
			</div>
		</div>

		<div class="lsn-sf lsn-sf--toggle">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_alert_on_lockout"><?php esc_html_e( 'Alert on Lockout', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Send an email each time an IP address is locked out.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<label class="lsn-toggle">
					<input type="checkbox" id="rayetun_lsn_alert_on_lockout" name="rayetun_lsn_alert_on_lockout" value="1" <?php checked( $rayetun_lsn_settings->alert_on_lockout() ); ?>>
					<span class="lsn-toggle__track"></span>
				</label>
			</div>
		</div>

		<?php if ( $rayetun_lsn_is_pro ) : ?>
		<div class="lsn-sf lsn-sf--toggle">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_alert_on_new_country"><?php esc_html_e( 'New Country Login Alert', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Alert when a user logs in from a country not previously seen in their login history — an early indicator of account compromise.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<label class="lsn-toggle">
					<input type="checkbox" id="rayetun_lsn_alert_on_new_country" name="rayetun_lsn_alert_on_new_country" value="1" <?php checked( $rayetun_lsn_settings->alert_on_new_country() ); ?>>
					<span class="lsn-toggle__track"></span>
				</label>
			</div>
		</div>
		<?php elseif ( RAYETUN_LOGIN_SENTINEL_SHOW_PRO ) : ?>
		<div class="lsn-sf lsn-sf--toggle lsn-sf--locked">
			<div class="lsn-sf__label">
				<label><?php esc_html_e( 'New Country Login Alert', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Alert when a user logs in from a country not previously seen in their login history.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<a href="https://rayetun.com/login-sentinel-pro/" target="_blank" rel="noopener noreferrer" class="lsn-pro-lock-badge">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="11" height="11"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
					Pro
				</a>
			</div>
		</div>
		<?php endif; ?>

	</div>
</div>

<div class="lsn-settings-footer">
	<?php submit_button( __( 'Save Notification Settings', 'sentrilog' ), 'primary lsn-btn lsn-btn--primary', 'submit', false,
		array( 'style' => 'padding:10px 28px;font-size:14px;height:auto;' ) ); ?>
</div>
</form>

<?php /* ── Test Email ───────────────────────────────────────────────────── */ ?>
<div class="lsn-sc lsn-sc--green" style="margin-top:20px;">
	<div class="lsn-sc__header">
		<div class="lsn-sc__icon">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><polyline points="22 2 15 22 11 13 2 9 22 2"/></svg>
		</div>
		<div class="lsn-sc__header-text">
			<h3 class="lsn-sc__title"><?php esc_html_e( 'Test Email Delivery', 'sentrilog' ); ?></h3>
			<p class="lsn-sc__desc">
				<?php
				printf(
					/* translators: %s: email address */
					esc_html__( 'Send a test alert to %s to verify your email setup is working correctly before a real security event occurs.', 'sentrilog' ),
					'<strong>' . esc_html( $rayetun_lsn_settings->get_alert_email() ) . '</strong>'
				);
				?>
			</p>
		</div>
	</div>
	<div class="lsn-sc__body">
		<div class="lsn-sf lsn-sf--toggle">
			<div class="lsn-sf__label">
				<label><?php esc_html_e( 'Send Test Email', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Sends a sample lockout notification immediately so you can confirm delivery and check spam filters.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'rayetun_lsn_send_test_email' ); ?>
					<input type="hidden" name="action" value="rayetun_lsn_send_test_email">
					<button type="submit" class="lsn-btn lsn-btn--ghost" style="white-space:nowrap;">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><polyline points="22 2 15 22 11 13 2 9 22 2"/></svg>
						<?php esc_html_e( 'Send Test', 'sentrilog' ); ?>
					</button>
				</form>
			</div>
		</div>
	</div>
</div>
