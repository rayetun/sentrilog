<?php
/**
 * Settings panel — CAPTCHA tab (free): Google reCAPTCHA or Cloudflare Turnstile.
 *
 * @package LoginSentinel
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$rayetun_lsn_rc = Rayetun_LSN_Recaptcha::get_instance();

// ── Handle save ───────────────────────────────────────────────────────────
if (
	isset( $_POST['rayetun_lsn_recaptcha_save'] ) &&
	isset( $_POST['_wpnonce_recaptcha'] ) &&
	wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce_recaptcha'] ) ), 'rayetun_lsn_recaptcha_settings' )
) {
	$rayetun_lsn_ver_raw  = isset( $_POST['rayetun_lsn_recaptcha_version'] ) ? sanitize_key( wp_unslash( $_POST['rayetun_lsn_recaptcha_version'] ) ) : 'v3';
	$rayetun_lsn_provider = in_array( $rayetun_lsn_ver_raw, array( 'v2', 'v3', 'turnstile' ), true ) ? $rayetun_lsn_ver_raw : 'v3';
	update_option( 'rayetun_lsn_recaptcha_version',        $rayetun_lsn_provider );
	update_option( 'rayetun_lsn_recaptcha_site_key',       sanitize_text_field( wp_unslash( $_POST['rayetun_lsn_recaptcha_site_key'] ?? '' ) ) );
	update_option( 'rayetun_lsn_recaptcha_secret_key',     sanitize_text_field( wp_unslash( $_POST['rayetun_lsn_recaptcha_secret_key'] ?? '' ) ) );
	update_option( 'rayetun_lsn_turnstile_site_key',       sanitize_text_field( wp_unslash( $_POST['rayetun_lsn_turnstile_site_key'] ?? '' ) ) );
	update_option( 'rayetun_lsn_turnstile_secret_key',     sanitize_text_field( wp_unslash( $_POST['rayetun_lsn_turnstile_secret_key'] ?? '' ) ) );
	$rayetun_lsn_thr_raw = isset( $_POST['rayetun_lsn_recaptcha_threshold'] ) ? (float) sanitize_text_field( wp_unslash( $_POST['rayetun_lsn_recaptcha_threshold'] ) ) : 0.5;
	update_option( 'rayetun_lsn_recaptcha_threshold',    (string) min( 1.0, max( 0.1, $rayetun_lsn_thr_raw ) ) );
	update_option( 'rayetun_lsn_recaptcha_login',        isset( $_POST['rayetun_lsn_recaptcha_login'] ) ? 1 : 0 );
	update_option( 'rayetun_lsn_recaptcha_lostpassword', isset( $_POST['rayetun_lsn_recaptcha_lostpassword'] ) ? 1 : 0 );
	update_option( 'rayetun_lsn_recaptcha_register',     isset( $_POST['rayetun_lsn_recaptcha_register'] ) ? 1 : 0 );

	echo '<div class="lsn-notice lsn-notice--success">
		<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><polyline points="20 6 9 17 4 12"/></svg>
		' . esc_html__( 'CAPTCHA settings saved.', 'sentrilog' ) . '
	</div>';
}

$rayetun_lsn_version    = $rayetun_lsn_rc->get_version();
$rayetun_lsn_site_key   = $rayetun_lsn_rc->get_site_key();
$rayetun_lsn_secret_key = $rayetun_lsn_rc->get_secret_key();
$rayetun_lsn_ts_site    = $rayetun_lsn_rc->get_turnstile_site_key();
$rayetun_lsn_ts_secret  = $rayetun_lsn_rc->get_turnstile_secret_key();
$rayetun_lsn_threshold  = (string) $rayetun_lsn_rc->get_threshold();
$rayetun_lsn_login      = $rayetun_lsn_rc->protect_login();
$rayetun_lsn_lostpw     = $rayetun_lsn_rc->protect_lost_password();
$rayetun_lsn_register   = $rayetun_lsn_rc->protect_register();
$rayetun_lsn_configured = $rayetun_lsn_rc->is_configured();
$rayetun_lsn_is_ts      = $rayetun_lsn_rc->is_turnstile();
?>

<div class="lsn-view-header">
	<div class="lsn-view-header__left">
		<h2 class="lsn-view-title">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
			<?php esc_html_e( 'CAPTCHA', 'sentrilog' ); ?>
		</h2>
		<?php if ( $rayetun_lsn_configured ) : ?>
		<span class="lsn-view-count" style="background:#dcfce7;color:#16a34a;"><?php esc_html_e( 'Active', 'sentrilog' ); ?></span>
		<?php else : ?>
		<span class="lsn-view-count" style="background:#fef9c3;color:#92400e;"><?php esc_html_e( 'Not configured', 'sentrilog' ); ?></span>
		<?php endif; ?>
	</div>
</div>

<?php /* ── Privacy / external-service notice ─────────────────────────────── */ ?>
<div class="lsn-sc-callout lsn-sc-callout--warning" style="margin-bottom:20px;">
	<div class="lsn-sc-callout__icon">
		<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
	</div>
	<div class="lsn-sc-callout__text">
		<strong><?php esc_html_e( 'This feature uses a third-party CAPTCHA service.', 'sentrilog' ); ?></strong>
		<p>
			<?php esc_html_e( 'When enabled, visitors load your chosen provider and the CAPTCHA token plus the visitor IP are sent to it for verification. Nothing is sent while CAPTCHA is off.', 'sentrilog' ); ?>
			<?php esc_html_e( 'Get free keys:', 'sentrilog' ); ?>
			<a href="https://www.google.com/recaptcha/admin" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Google reCAPTCHA', 'sentrilog' ); ?></a>
			(<a href="https://policies.google.com/terms" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Terms', 'sentrilog' ); ?></a>,
			<a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Privacy', 'sentrilog' ); ?></a>)
			<?php esc_html_e( 'or', 'sentrilog' ); ?>
			<a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Cloudflare Turnstile', 'sentrilog' ); ?></a>
			(<a href="https://www.cloudflare.com/website-terms/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Terms', 'sentrilog' ); ?></a>,
			<a href="https://www.cloudflare.com/privacypolicy/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Privacy', 'sentrilog' ); ?></a>).
			<?php esc_html_e( 'Turnstile is privacy-first and does not track users.', 'sentrilog' ); ?>
		</p>
	</div>
</div>

<form method="post" action="">
	<?php wp_nonce_field( 'rayetun_lsn_recaptcha_settings', '_wpnonce_recaptcha' ); ?>

	<?php /* ── Provider + API Keys ─────────────────────────────────────────── */ ?>
	<div class="lsn-sc lsn-sc--blue">
		<div class="lsn-sc__header">
			<div class="lsn-sc__icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
			</div>
			<div class="lsn-sc__header-text">
				<h3 class="lsn-sc__title">
					<?php esc_html_e( 'Provider & API Keys', 'sentrilog' ); ?>
					<?php if ( $rayetun_lsn_configured ) : ?>
					<span class="lsn-sc__badge lsn-sc__badge--active">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="10" height="10"><polyline points="20 6 9 17 4 12"/></svg>
						<?php esc_html_e( 'Configured', 'sentrilog' ); ?>
					</span>
					<?php endif; ?>
				</h3>
				<p class="lsn-sc__desc"><?php esc_html_e( 'Pick a CAPTCHA provider, then paste that provider\'s keys.', 'sentrilog' ); ?></p>
			</div>
		</div>
		<div class="lsn-sc__body">

			<div class="lsn-sf">
				<div class="lsn-sf__label">
					<label><?php esc_html_e( 'Provider', 'sentrilog' ); ?></label>
					<span class="lsn-sf__desc"><?php esc_html_e( 'reCAPTCHA v3 is invisible; v2 shows a checkbox; Turnstile is a privacy-first checkbox.', 'sentrilog' ); ?></span>
				</div>
				<div class="lsn-sf__control" style="gap:10px;flex-wrap:wrap;">
					<label class="lsn-rc-version-card <?php echo 'v3' === $rayetun_lsn_version ? 'is-selected' : ''; ?>">
						<input type="radio" name="rayetun_lsn_recaptcha_version" value="v3" class="lsn-rc-version-card__radio" <?php checked( $rayetun_lsn_version, 'v3' ); ?> style="position:absolute;opacity:0;">
						<span style="font-weight:700;font-size:13px;"><?php esc_html_e( 'reCAPTCHA v3', 'sentrilog' ); ?></span>
						<span style="font-size:11px;color:var(--lsn-text-muted);"><?php esc_html_e( 'Invisible', 'sentrilog' ); ?></span>
					</label>
					<label class="lsn-rc-version-card <?php echo 'v2' === $rayetun_lsn_version ? 'is-selected' : ''; ?>">
						<input type="radio" name="rayetun_lsn_recaptcha_version" value="v2" class="lsn-rc-version-card__radio" <?php checked( $rayetun_lsn_version, 'v2' ); ?> style="position:absolute;opacity:0;">
						<span style="font-weight:700;font-size:13px;"><?php esc_html_e( 'reCAPTCHA v2', 'sentrilog' ); ?></span>
						<span style="font-size:11px;color:var(--lsn-text-muted);"><?php esc_html_e( 'Checkbox', 'sentrilog' ); ?></span>
					</label>
					<label class="lsn-rc-version-card <?php echo 'turnstile' === $rayetun_lsn_version ? 'is-selected' : ''; ?>">
						<input type="radio" name="rayetun_lsn_recaptcha_version" value="turnstile" class="lsn-rc-version-card__radio" <?php checked( $rayetun_lsn_version, 'turnstile' ); ?> style="position:absolute;opacity:0;">
						<span style="font-weight:700;font-size:13px;"><?php esc_html_e( 'Turnstile', 'sentrilog' ); ?></span>
						<span style="font-size:11px;color:var(--lsn-text-muted);"><?php esc_html_e( 'Privacy-first', 'sentrilog' ); ?></span>
					</label>
				</div>
			</div>

			<?php /* reCAPTCHA keys (v2 / v3) */ ?>
			<div id="lsn-rc-keys" <?php echo $rayetun_lsn_is_ts ? 'style="display:none;"' : ''; ?>>
				<div class="lsn-sf">
					<div class="lsn-sf__label">
						<label for="rayetun_lsn_recaptcha_site_key"><?php esc_html_e( 'reCAPTCHA Site Key', 'sentrilog' ); ?></label>
						<span class="lsn-sf__desc"><?php esc_html_e( 'Public key added to your pages. Safe to share.', 'sentrilog' ); ?></span>
					</div>
					<div class="lsn-sf__control lsn-sf__control--wide">
						<input type="text" id="rayetun_lsn_recaptcha_site_key" name="rayetun_lsn_recaptcha_site_key" value="<?php echo esc_attr( $rayetun_lsn_site_key ); ?>" class="lsnp-input" placeholder="6Le..." autocomplete="off" style="width:100%;">
					</div>
				</div>
				<div class="lsn-sf">
					<div class="lsn-sf__label">
						<label for="rayetun_lsn_recaptcha_secret_key"><?php esc_html_e( 'reCAPTCHA Secret Key', 'sentrilog' ); ?></label>
						<span class="lsn-sf__desc"><?php esc_html_e( 'Private key, used server-side only. Never share this.', 'sentrilog' ); ?></span>
					</div>
					<div class="lsn-sf__control lsn-sf__control--wide">
						<input type="password" id="rayetun_lsn_recaptcha_secret_key" name="rayetun_lsn_recaptcha_secret_key" value="<?php echo esc_attr( $rayetun_lsn_secret_key ); ?>" class="lsnp-input" placeholder="6Le..." autocomplete="new-password" style="width:100%;">
					</div>
				</div>
			</div>

			<?php /* Turnstile keys */ ?>
			<div id="lsn-ts-keys" <?php echo $rayetun_lsn_is_ts ? '' : 'style="display:none;"'; ?>>
				<div class="lsn-sf">
					<div class="lsn-sf__label">
						<label for="rayetun_lsn_turnstile_site_key"><?php esc_html_e( 'Turnstile Site Key', 'sentrilog' ); ?></label>
						<span class="lsn-sf__desc"><?php esc_html_e( 'Public key added to your pages. Safe to share.', 'sentrilog' ); ?></span>
					</div>
					<div class="lsn-sf__control lsn-sf__control--wide">
						<input type="text" id="rayetun_lsn_turnstile_site_key" name="rayetun_lsn_turnstile_site_key" value="<?php echo esc_attr( $rayetun_lsn_ts_site ); ?>" class="lsnp-input" placeholder="0x4AAA..." autocomplete="off" style="width:100%;">
					</div>
				</div>
				<div class="lsn-sf">
					<div class="lsn-sf__label">
						<label for="rayetun_lsn_turnstile_secret_key"><?php esc_html_e( 'Turnstile Secret Key', 'sentrilog' ); ?></label>
						<span class="lsn-sf__desc"><?php esc_html_e( 'Private key, used server-side only. Never share this.', 'sentrilog' ); ?></span>
					</div>
					<div class="lsn-sf__control lsn-sf__control--wide">
						<input type="password" id="rayetun_lsn_turnstile_secret_key" name="rayetun_lsn_turnstile_secret_key" value="<?php echo esc_attr( $rayetun_lsn_ts_secret ); ?>" class="lsnp-input" placeholder="0x4AAA..." autocomplete="new-password" style="width:100%;">
					</div>
				</div>
			</div>

		</div>
	</div>

	<?php /* ── Score threshold (reCAPTCHA v3 only) ───────────────────────── */ ?>
	<div class="lsn-sc lsn-sc--blue" id="lsn-rc-threshold" <?php echo 'v3' === $rayetun_lsn_version ? '' : 'style="display:none;"'; ?>>
		<div class="lsn-sc__header">
			<div class="lsn-sc__icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
			</div>
			<div class="lsn-sc__header-text">
				<h3 class="lsn-sc__title"><?php esc_html_e( 'Score Threshold', 'sentrilog' ); ?></h3>
				<p class="lsn-sc__desc"><?php esc_html_e( 'reCAPTCHA v3 scores each request from 0.0 (bot) to 1.0 (human). Requests below this score are blocked. 0.5 is Google\'s recommended default.', 'sentrilog' ); ?></p>
			</div>
		</div>
		<div class="lsn-sc__body">
			<div class="lsn-sf">
				<div class="lsn-sf__label">
					<label for="rayetun_lsn_recaptcha_threshold"><?php esc_html_e( 'Minimum Score', 'sentrilog' ); ?></label>
					<span class="lsn-sf__desc"><?php esc_html_e( 'Raise toward 0.7 to be stricter, lower toward 0.3 to be more lenient.', 'sentrilog' ); ?></span>
				</div>
				<div class="lsn-sf__control" style="display:flex;align-items:center;gap:12px;max-width:380px;">
					<input type="range" id="rayetun_lsn_recaptcha_threshold_range" min="0.1" max="1.0" step="0.1" value="<?php echo esc_attr( $rayetun_lsn_threshold ); ?>" style="flex:1;">
					<input type="number" id="rayetun_lsn_recaptcha_threshold" name="rayetun_lsn_recaptcha_threshold" min="0.1" max="1.0" step="0.1" value="<?php echo esc_attr( $rayetun_lsn_threshold ); ?>" class="lsnp-input" style="width:70px;">
				</div>
			</div>
		</div>
	</div>

	<?php /* ── Protected forms ─────────────────────────────────────────────── */ ?>
	<div class="lsn-sc lsn-sc--blue">
		<div class="lsn-sc__header">
			<div class="lsn-sc__icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
			</div>
			<div class="lsn-sc__header-text">
				<h3 class="lsn-sc__title"><?php esc_html_e( 'Protected Forms', 'sentrilog' ); ?></h3>
				<p class="lsn-sc__desc"><?php esc_html_e( 'Choose which WordPress forms require CAPTCHA verification.', 'sentrilog' ); ?></p>
			</div>
		</div>
		<div class="lsn-sc__body">
			<div class="lsn-sf lsn-sf--toggle">
				<div class="lsn-sf__label">
					<label for="rayetun_lsn_recaptcha_login"><?php esc_html_e( 'Login Form', 'sentrilog' ); ?></label>
					<span class="lsn-sf__desc"><?php esc_html_e( 'Protects wp-login.php — blocks bots before any attempt is counted.', 'sentrilog' ); ?></span>
				</div>
				<div class="lsn-sf__control">
					<label class="lsn-toggle">
						<input type="checkbox" id="rayetun_lsn_recaptcha_login" name="rayetun_lsn_recaptcha_login" value="1" <?php checked( $rayetun_lsn_login ); ?>>
						<span class="lsn-toggle__track"></span>
					</label>
				</div>
			</div>
			<div class="lsn-sf lsn-sf--toggle">
				<div class="lsn-sf__label">
					<label for="rayetun_lsn_recaptcha_lostpassword"><?php esc_html_e( 'Lost Password Form', 'sentrilog' ); ?></label>
					<span class="lsn-sf__desc"><?php esc_html_e( 'Stops bots from abusing password reset to probe for valid usernames.', 'sentrilog' ); ?></span>
				</div>
				<div class="lsn-sf__control">
					<label class="lsn-toggle">
						<input type="checkbox" id="rayetun_lsn_recaptcha_lostpassword" name="rayetun_lsn_recaptcha_lostpassword" value="1" <?php checked( $rayetun_lsn_lostpw ); ?>>
						<span class="lsn-toggle__track"></span>
					</label>
				</div>
			</div>
			<div class="lsn-sf lsn-sf--toggle">
				<div class="lsn-sf__label">
					<label for="rayetun_lsn_recaptcha_register"><?php esc_html_e( 'Registration Form', 'sentrilog' ); ?></label>
					<span class="lsn-sf__desc"><?php esc_html_e( 'Prevents automated sign-ups. Enable only if user registration is open.', 'sentrilog' ); ?></span>
				</div>
				<div class="lsn-sf__control">
					<label class="lsn-toggle">
						<input type="checkbox" id="rayetun_lsn_recaptcha_register" name="rayetun_lsn_recaptcha_register" value="1" <?php checked( $rayetun_lsn_register ); ?>>
						<span class="lsn-toggle__track"></span>
					</label>
				</div>
			</div>
		</div>
	</div>

	<div class="lsn-settings-footer">
		<button type="submit" name="rayetun_lsn_recaptcha_save" value="1" class="lsn-btn lsn-btn--primary" style="padding:10px 28px;font-size:14px;">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
			<?php esc_html_e( 'Save CAPTCHA Settings', 'sentrilog' ); ?>
		</button>
	</div>

</form>
