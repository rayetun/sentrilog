<?php
/**
 * Settings panel — Security tab.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$rayetun_lsn_hardening  = Rayetun_LSN_Hardening::get_instance();
$rayetun_lsn_login_url  = class_exists( 'Rayetun_LSN_Login_URL' ) ? Rayetun_LSN_Login_URL::get_instance() : null;
$rayetun_lsn_login_url_ok = null !== $rayetun_lsn_login_url;

// ── Handle save ───────────────────────────────────────────────────────────
if (
	isset( $_POST['rayetun_lsn_security_save'] ) &&
	isset( $_POST['_wpnonce_security'] ) &&
	wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce_security'] ) ), 'rayetun_lsn_security_settings' )
) {
	update_option( 'rayetun_lsn_enum_protection',         isset( $_POST['rayetun_lsn_enum_protection'] ) ? 1 : 0 );
	update_option( 'rayetun_lsn_block_author_scan',       isset( $_POST['rayetun_lsn_block_author_scan'] ) ? 1 : 0 );
	update_option( 'rayetun_lsn_restrict_rest_users',     isset( $_POST['rayetun_lsn_restrict_rest_users'] ) ? 1 : 0 );
	update_option( 'rayetun_lsn_session_timeout_enabled', isset( $_POST['rayetun_lsn_session_timeout_enabled'] ) ? 1 : 0 );
	update_option( 'rayetun_lsn_session_timeout_minutes', absint( $_POST['rayetun_lsn_session_timeout_minutes'] ?? 30 ) );
	update_option( 'rayetun_lsn_session_timeout_admins',  isset( $_POST['rayetun_lsn_session_timeout_admins'] ) ? 1 : 0 );

	$rayetun_lsn_ip_source_raw   = isset( $_POST['rayetun_lsn_ip_source'] ) ? sanitize_key( wp_unslash( $_POST['rayetun_lsn_ip_source'] ) ) : 'auto';
	$rayetun_lsn_allowed_sources = array( 'auto', 'remote_addr', 'cf_connecting_ip', 'x_real_ip', 'x_forwarded_for' );
	update_option( 'rayetun_lsn_ip_source', in_array( $rayetun_lsn_ip_source_raw, $rayetun_lsn_allowed_sources, true ) ? $rayetun_lsn_ip_source_raw : 'auto' );

	echo '<div class="lsn-notice lsn-notice--success">
		<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><polyline points="20 6 9 17 4 12"/></svg>
		' . esc_html__( 'Security settings saved.', 'sentrilog' ) . '
	</div>';
}

// ── Handle Login URL Change save (separate form / nonce) ───────────────────
if (
	$rayetun_lsn_login_url_ok &&
	isset( $_POST['_wpnonce_loginurl'] ) &&
	wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce_loginurl'] ) ), 'rayetun_lsn_loginurl_settings' )
) {
	if ( isset( $_POST['rayetun_lsn_regen_recovery'] ) ) {
		$rayetun_lsn_login_url->regenerate_recovery_key();
		echo '<div class="lsn-notice lsn-notice--success">' . esc_html__( 'Recovery URL regenerated. The previous recovery link no longer works.', 'sentrilog' ) . '</div>';
	} else {
		$rayetun_lsn_slug_raw = isset( $_POST['rayetun_lsn_login_url_slug'] ) ? sanitize_title( wp_unslash( $_POST['rayetun_lsn_login_url_slug'] ) ) : '';
		if ( in_array( $rayetun_lsn_slug_raw, Rayetun_LSN_Login_URL::RESERVED_SLUGS, true ) ) {
			echo '<div class="lsn-notice lsn-notice--error">' . esc_html__( 'That login slug is reserved. Please choose a different one.', 'sentrilog' ) . '</div>';
			$rayetun_lsn_slug_raw = '';
		}
		update_option( 'rayetun_lsn_login_url_slug', $rayetun_lsn_slug_raw );
		update_option( 'rayetun_lsn_login_url_redirect', isset( $_POST['rayetun_lsn_login_url_redirect'] ) ? esc_url_raw( wp_unslash( $_POST['rayetun_lsn_login_url_redirect'] ) ) : '' );

		if ( '' !== $rayetun_lsn_slug_raw ) {
			echo '<div class="lsn-notice lsn-notice--success">'
				. esc_html__( 'Login URL updated. Your new login address is:', 'sentrilog' )
				. ' <strong>' . esc_html( home_url( '/' . $rayetun_lsn_slug_raw . '/' ) ) . '</strong>'
				. '</div>';
		} else {
			echo '<div class="lsn-notice lsn-notice--success">' . esc_html__( 'Custom login URL disabled. The default wp-login.php is active again.', 'sentrilog' ) . '</div>';
		}
	}
}

// ── Read current values ───────────────────────────────────────────────────
$rayetun_lsn_enum_on       = $rayetun_lsn_hardening->enum_protection_enabled();
$rayetun_lsn_author_on     = $rayetun_lsn_hardening->block_author_scan_enabled();
$rayetun_lsn_rest_on       = $rayetun_lsn_hardening->restrict_rest_users_enabled();
$rayetun_lsn_timeout_on    = $rayetun_lsn_hardening->session_timeout_enabled();
$rayetun_lsn_timeout_mins  = $rayetun_lsn_hardening->get_timeout_minutes();
$rayetun_lsn_timeout_admin = $rayetun_lsn_hardening->timeout_admins();
$rayetun_lsn_ip_source     = get_option( 'rayetun_lsn_ip_source', 'auto' );
$rayetun_lsn_url_slug      = (string) get_option( 'rayetun_lsn_login_url_slug', '' );
$rayetun_lsn_url_redirect  = (string) get_option( 'rayetun_lsn_login_url_redirect', '' );
$rayetun_lsn_url_active    = $rayetun_lsn_login_url_ok && $rayetun_lsn_login_url->is_active();
$rayetun_lsn_recovery_url  = $rayetun_lsn_login_url_ok ? $rayetun_lsn_login_url->get_recovery_url() : '';
?>

<?php
/* ── Two-Factor Authentication pointer (free 2FA only; Pro has its own menu) ── */
if ( ! rayetun_login_sentinel_is_pro_active() && class_exists( 'Rayetun_LSN_2FA' ) ) {
	Rayetun_LSN_2FA::get_instance()->render_security_settings_notice();
}
?>

<form method="post" action="">
<?php wp_nonce_field( 'rayetun_lsn_security_settings', '_wpnonce_security' ); ?>

<?php /* ═══════════════════════════════════════════════════════════════════
   SECTION 1 — Username Enumeration Protection
   Color: blue  |  Icon: user with shield
   ═══════════════════════════════════════════════════════════════════════ */ ?>
<div class="lsn-sc lsn-sc--blue">
	<div class="lsn-sc__header">
		<div class="lsn-sc__icon">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><path d="M17 11s2 1 2 3"/></svg>
		</div>
		<div class="lsn-sc__header-text">
			<h3 class="lsn-sc__title">
				<?php esc_html_e( 'Username Enumeration Protection', 'sentrilog' ); ?>
				<span class="lsn-sc__badge lsn-sc__badge--active">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="10" height="10"><polyline points="20 6 9 17 4 12"/></svg>
					<?php esc_html_e( 'Active', 'sentrilog' ); ?>
				</span>
			</h3>
			<p class="lsn-sc__desc"><?php esc_html_e( 'WordPress leaks usernames in three ways by default — login error messages, author archive URLs, and the REST API. These three settings close all those leaks.', 'sentrilog' ); ?></p>
		</div>
	</div>
	<div class="lsn-sc__body">

		<div class="lsn-sf lsn-sf--toggle">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_enum_protection"><?php esc_html_e( 'Normalise Login Error Messages', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Replace "The password you entered for the username X is incorrect" with a generic message. Prevents attackers from confirming whether a username exists.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<label class="lsn-toggle">
					<input type="checkbox" id="rayetun_lsn_enum_protection" name="rayetun_lsn_enum_protection" value="1" <?php checked( $rayetun_lsn_enum_on ); ?>>
					<span class="lsn-toggle__track"></span>
				</label>
			</div>
		</div>

		<div class="lsn-sf lsn-sf--toggle">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_block_author_scan"><?php esc_html_e( 'Block Author URL Enumeration', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Sends /?author=1 and /author/username/ to the homepage for non-admins, the same way for real and unknown users, and keeps usernames out of author links, oEmbed data, the users sitemap and comment classes. A display name that matches the username is still shown; change it under Users → Profile.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<label class="lsn-toggle">
					<input type="checkbox" id="rayetun_lsn_block_author_scan" name="rayetun_lsn_block_author_scan" value="1" <?php checked( $rayetun_lsn_author_on ); ?>>
					<span class="lsn-toggle__track"></span>
				</label>
			</div>
		</div>

		<div class="lsn-sf lsn-sf--toggle">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_restrict_rest_users"><?php esc_html_e( 'Restrict REST API User Endpoint', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Limits /wp-json/wp/v2/users to authenticated admins only. Without this, anyone can visit that URL and get a full list of your site\'s usernames.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<label class="lsn-toggle">
					<input type="checkbox" id="rayetun_lsn_restrict_rest_users" name="rayetun_lsn_restrict_rest_users" value="1" <?php checked( $rayetun_lsn_rest_on ); ?>>
					<span class="lsn-toggle__track"></span>
				</label>
			</div>
		</div>

	</div>
</div>

<?php /* ═══════════════════════════════════════════════════════════════════
   SECTION 2 — Client IP Source
   Color: red  |  Icon: server / network
   ═══════════════════════════════════════════════════════════════════════ */ ?>
<div class="lsn-sc lsn-sc--red">
	<div class="lsn-sc__header">
		<div class="lsn-sc__icon">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><rect x="2" y="3" width="20" height="6" rx="1"/><rect x="2" y="15" width="20" height="6" rx="1"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg>
		</div>
		<div class="lsn-sc__header-text">
			<h3 class="lsn-sc__title"><?php esc_html_e( 'Client IP Source', 'sentrilog' ); ?></h3>
			<p class="lsn-sc__desc"><?php esc_html_e( 'How SentriLog determines a visitor\'s IP address. Every lockout, block, and log entry depends on this. Only trust a proxy header if your site is genuinely behind that proxy — otherwise attackers can spoof it to evade lockouts or get other visitors blocked.', 'sentrilog' ); ?></p>
		</div>
	</div>
	<div class="lsn-sc__body">

		<div class="lsn-sf">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_ip_source"><?php esc_html_e( 'Detect visitor IP from', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Recommended: "Automatic (secure)" — uses the direct connection IP and only honours a proxy header when the request actually arrives from a trusted private/proxy address.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control lsn-sf__control--wide">
				<select id="rayetun_lsn_ip_source" name="rayetun_lsn_ip_source" class="lsn-input-number" style="min-width:280px;">
					<option value="auto"             <?php selected( $rayetun_lsn_ip_source, 'auto' ); ?>><?php esc_html_e( 'Automatic (secure) — recommended', 'sentrilog' ); ?></option>
					<option value="remote_addr"      <?php selected( $rayetun_lsn_ip_source, 'remote_addr' ); ?>><?php esc_html_e( 'Direct connection only (REMOTE_ADDR)', 'sentrilog' ); ?></option>
					<option value="cf_connecting_ip" <?php selected( $rayetun_lsn_ip_source, 'cf_connecting_ip' ); ?>><?php esc_html_e( 'Cloudflare (CF-Connecting-IP)', 'sentrilog' ); ?></option>
					<option value="x_real_ip"        <?php selected( $rayetun_lsn_ip_source, 'x_real_ip' ); ?>><?php esc_html_e( 'Reverse proxy (X-Real-IP)', 'sentrilog' ); ?></option>
					<option value="x_forwarded_for"  <?php selected( $rayetun_lsn_ip_source, 'x_forwarded_for' ); ?>><?php esc_html_e( 'Load balancer (X-Forwarded-For)', 'sentrilog' ); ?></option>
				</select>
				<p class="lsn-sf__status" style="margin-top:8px;">
					<?php
					printf(
						/* translators: %s: the IP address SentriLog currently sees for you. */
						esc_html__( 'Your current detected IP: %s', 'sentrilog' ),
						'<code>' . esc_html( Rayetun_LSN_Helpers::get_client_ip() ) . '</code>'
					);
					?>
				</p>
			</div>
		</div>

	</div>
</div>

<?php /* ═══════════════════════════════════════════════════════════════════
   SECTION 3 — Idle Session Timeout
   Color: amber  |  Icon: clock
   ═══════════════════════════════════════════════════════════════════════ */ ?>
<div class="lsn-sc lsn-sc--amber">
	<div class="lsn-sc__header">
		<div class="lsn-sc__icon">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
		</div>
		<div class="lsn-sc__header-text">
			<h3 class="lsn-sc__title">
				<?php esc_html_e( 'Idle Session Timeout', 'sentrilog' ); ?>
				<?php if ( $rayetun_lsn_timeout_on ) : ?>
					<span class="lsn-sc__badge lsn-sc__badge--active">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="10" height="10"><polyline points="20 6 9 17 4 12"/></svg>
						<?php esc_html_e( 'Active', 'sentrilog' ); ?>
					</span>
				<?php else : ?>
					<span class="lsn-sc__badge lsn-sc__badge--inactive"><?php esc_html_e( 'Disabled', 'sentrilog' ); ?></span>
				<?php endif; ?>
			</h3>
			<p class="lsn-sc__desc"><?php esc_html_e( 'Automatically log out users who have been idle for a set period. A JS heartbeat keeps the session alive while the user is actively working — timeout only triggers when the tab is idle or closed.', 'sentrilog' ); ?></p>
		</div>
	</div>
	<div class="lsn-sc__body">

		<div class="lsn-sf lsn-sf--toggle">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_session_timeout_enabled"><?php esc_html_e( 'Enable Idle Timeout', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Master switch. When off, all users remain logged in indefinitely regardless of activity.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<label class="lsn-toggle">
					<input type="checkbox" id="rayetun_lsn_session_timeout_enabled" name="rayetun_lsn_session_timeout_enabled" value="1" <?php checked( $rayetun_lsn_timeout_on ); ?>>
					<span class="lsn-toggle__track"></span>
				</label>
			</div>
		</div>

		<div class="lsn-sf">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_session_timeout_minutes"><?php esc_html_e( 'Timeout Duration', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Log out after this many minutes of inactivity. 30 minutes is the recommended default. Minimum is 5 minutes.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<div class="lsn-timeout-presets">
					<button type="button" class="lsn-preset-btn <?php echo 15 === $rayetun_lsn_timeout_mins ? 'is-active' : ''; ?>" data-target="rayetun_lsn_session_timeout_minutes" data-value="15">15</button>
					<button type="button" class="lsn-preset-btn <?php echo 30 === $rayetun_lsn_timeout_mins ? 'is-active' : ''; ?>" data-target="rayetun_lsn_session_timeout_minutes" data-value="30">30</button>
					<button type="button" class="lsn-preset-btn <?php echo 60 === $rayetun_lsn_timeout_mins ? 'is-active' : ''; ?>" data-target="rayetun_lsn_session_timeout_minutes" data-value="60">60</button>
					<button type="button" class="lsn-preset-btn <?php echo 120 === $rayetun_lsn_timeout_mins ? 'is-active' : ''; ?>" data-target="rayetun_lsn_session_timeout_minutes" data-value="120">120</button>
				</div>
				<input type="number" id="rayetun_lsn_session_timeout_minutes" name="rayetun_lsn_session_timeout_minutes" value="<?php echo esc_attr( $rayetun_lsn_timeout_mins ); ?>" min="5" max="1440" class="lsn-input-number">
				<span class="lsn-input-unit"><?php esc_html_e( 'min', 'sentrilog' ); ?></span>
			</div>
		</div>

		<div class="lsn-sf lsn-sf--toggle">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_session_timeout_admins"><?php esc_html_e( 'Apply to Administrators', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Administrators are exempt by default — this avoids disrupting long admin tasks like bulk imports or plugin updates. Enable only if all roles including admins must be timed out.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<label class="lsn-toggle">
					<input type="checkbox" id="rayetun_lsn_session_timeout_admins" name="rayetun_lsn_session_timeout_admins" value="1" <?php checked( $rayetun_lsn_timeout_admin ); ?>>
					<span class="lsn-toggle__track"></span>
				</label>
			</div>
		</div>

		<?php /* Callout only shown when timeout is enabled */ ?>
		<?php if ( $rayetun_lsn_timeout_on ) : ?>
		<div class="lsn-sc-callout lsn-sc-callout--info">
			<div class="lsn-sc-callout__icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
			</div>
			<div class="lsn-sc-callout__text">
				<strong><?php esc_html_e( 'How the heartbeat works', 'sentrilog' ); ?></strong>
				<p>
					<?php
					printf(
						/* translators: 1: heartbeat ping interval in minutes, 2: idle timeout in minutes */
						esc_html__( 'A JavaScript ping fires every %1$d minutes while your browser tab is active and focused. When you switch away or close the tab, the ping stops — and the session expires after %2$d minutes of true inactivity.', 'sentrilog' ),
						(int) floor( $rayetun_lsn_timeout_mins / 2 ),
						(int) $rayetun_lsn_timeout_mins
					);
					?>
				</p>
			</div>
		</div>
		<?php endif; ?>

	</div>
</div>

<div class="lsn-settings-footer">
	<button type="submit" name="rayetun_lsn_security_save" value="1" class="lsn-btn lsn-btn--primary" style="padding:10px 28px;font-size:14px;">
		<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
		<?php esc_html_e( 'Save Security Settings', 'sentrilog' ); ?>
	</button>
</div>
</form>

<?php if ( $rayetun_lsn_login_url_ok ) : ?>
<?php /* ═══════════════════════════════════════════════════════════════════
   SECTION 4 — Login URL Change  (separate form: has its own recovery action)
   ═══════════════════════════════════════════════════════════════════════ */ ?>
<form method="post" action="">
<?php wp_nonce_field( 'rayetun_lsn_loginurl_settings', '_wpnonce_loginurl' ); ?>
<div class="lsn-sc lsn-sc--blue">
	<div class="lsn-sc__header">
		<div class="lsn-sc__icon">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
		</div>
		<div class="lsn-sc__header-text">
			<h3 class="lsn-sc__title">
				<?php esc_html_e( 'Login URL Change', 'sentrilog' ); ?>
				<?php if ( $rayetun_lsn_url_active ) : ?>
					<span class="lsn-sc__badge lsn-sc__badge--active">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="10" height="10"><polyline points="20 6 9 17 4 12"/></svg>
						<?php esc_html_e( 'Active', 'sentrilog' ); ?>
					</span>
				<?php else : ?>
					<span class="lsn-sc__badge lsn-sc__badge--inactive"><?php esc_html_e( 'Disabled', 'sentrilog' ); ?></span>
				<?php endif; ?>
			</h3>
			<p class="lsn-sc__desc"><?php esc_html_e( 'Move the login form to a secret address and block the default wp-login.php. This stops the vast majority of automated brute-force bots, which only ever hit wp-login.php.', 'sentrilog' ); ?></p>
		</div>
	</div>
	<div class="lsn-sc__body">

		<div class="lsn-sf">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_login_url_slug"><?php esc_html_e( 'Login Slug', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Letters, numbers and hyphens only. Leave blank to disable and restore the default wp-login.php.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control lsn-sf__control--wide">
				<div style="display:flex;align-items:center;gap:4px;flex-wrap:wrap;">
					<span style="color:#64748b;font-size:13px;"><?php echo esc_html( trailingslashit( home_url() ) ); ?></span>
					<input type="text" id="rayetun_lsn_login_url_slug" name="rayetun_lsn_login_url_slug" value="<?php echo esc_attr( $rayetun_lsn_url_slug ); ?>" class="lsn-input-number" style="min-width:180px;" placeholder="my-secret-login" autocomplete="off">
					<span style="color:#64748b;font-size:13px;">/</span>
				</div>
			</div>
		</div>

		<div class="lsn-sf">
			<div class="lsn-sf__label">
				<label for="rayetun_lsn_login_url_redirect"><?php esc_html_e( 'Redirect Blocked Visitors To', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Where anyone hitting the old wp-login.php is sent. Defaults to your homepage.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control lsn-sf__control--wide">
				<input type="url" id="rayetun_lsn_login_url_redirect" name="rayetun_lsn_login_url_redirect" value="<?php echo esc_attr( $rayetun_lsn_url_redirect ); ?>" class="lsn-input-number" style="min-width:260px;" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>">
			</div>
		</div>

		<?php if ( $rayetun_lsn_url_active ) : ?>
		<div class="lsn-sc-callout lsn-sc-callout--info">
			<div class="lsn-sc-callout__icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
			</div>
			<div class="lsn-sc-callout__text">
				<strong><?php esc_html_e( 'Emergency recovery URL', 'sentrilog' ); ?></strong>
				<p><?php esc_html_e( 'Bookmark this now. If you ever forget the login slug, this link always reaches the standard login page:', 'sentrilog' ); ?></p>
				<code style="display:block;margin-top:6px;padding:8px;background:#f6f7f7;border-radius:5px;font-size:12px;word-break:break-all;"><?php echo esc_html( $rayetun_lsn_recovery_url ); ?></code>
				<button type="submit" name="rayetun_lsn_regen_recovery" value="1" class="lsn-btn" style="margin-top:8px;font-size:12px;padding:6px 12px;" onclick="return confirm('<?php echo esc_js( __( 'Regenerate the recovery URL? The current one will stop working.', 'sentrilog' ) ); ?>');">
					<?php esc_html_e( 'Regenerate recovery URL', 'sentrilog' ); ?>
				</button>
			</div>
		</div>
		<?php endif; ?>

	</div>
</div>

<div class="lsn-settings-footer">
	<button type="submit" name="rayetun_lsn_loginurl_save" value="1" class="lsn-btn lsn-btn--primary" style="padding:10px 28px;font-size:14px;">
		<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
		<?php esc_html_e( 'Save Login URL', 'sentrilog' ); ?>
	</button>
</div>
</form>
<?php endif; ?>

<?php
ob_start();
?>
( function() {
	// Preset buttons update linked input.
	document.querySelectorAll( '.lsn-preset-btn[data-target]' ).forEach( function( btn ) {
		btn.addEventListener( 'click', function() {
			var targetId = this.dataset.target;
			document.getElementById( targetId ).value = this.dataset.value;
			document.querySelectorAll( '.lsn-preset-btn[data-target="' + targetId + '"]' ).forEach( function( b ) {
				b.classList.remove( 'is-active' );
			} );
			this.classList.add( 'is-active' );
		} );
	} );

	// Sync preset highlights when typing.
	[ 'rayetun_lsn_session_timeout_minutes' ].forEach( function( id ) {
		var el = document.getElementById( id );
		if ( ! el ) return;
		el.addEventListener( 'input', function() {
			var val = parseInt( this.value, 10 );
			document.querySelectorAll( '.lsn-preset-btn[data-target="' + id + '"]' ).forEach( function( btn ) {
				btn.classList.toggle( 'is-active', parseInt( btn.dataset.value, 10 ) === val );
			} );
		} );
	} );
} )();
<?php wp_add_inline_script( 'rayetun-lsn-admin', ob_get_clean() ); ?>
