<?php
/**
 * Admin view: Go Pro upgrade page
 * Updated to reflect v2.0 roadmap features.
 *
 * @package LoginSentinel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$rayetun_lsn_upgrade_url = 'https://checkout.freemius.com/plugin/39494/plan/67812/';

// ── Feature groups matching v2.0 roadmap ─────────────────────────────────────
$rayetun_lsn_feature_groups = array(

	array(
		'label'    => __( 'Authentication', 'sentrilog' ),
		'features' => array(
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>',
				'color' => '#6366f1',
				'bg'    => '#ede9fe',
				'title' => __( 'Two-Factor Authentication', 'sentrilog' ),
				'desc'  => __( 'TOTP (Google Authenticator / Authy) + email OTP. Trusted-device bypass for 30 days. Backup codes included.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
				'color' => '#ef4444',
				'bg'    => '#fee2e2',
				'title' => __( 'IP Allowlist & Blocklist', 'sentrilog' ),
				'desc'  => __( 'Block or whitelist individual IPs and CIDR ranges. Applied before any attempt is counted.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
				'color' => '#f59e0b',
				'bg'    => '#fef3c7',
				'title' => __( 'reCAPTCHA v2 / v3', 'sentrilog' ),
				'desc'  => __( 'Stop bot-driven brute-force at the form level on login, register, and lost-password forms.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M7 14a5 5 0 1 1 5-5"/><path d="M12 14v6"/><path d="M9 17h6"/><circle cx="7" cy="9" r="1"/></svg>',
				'color' => '#6366f1',
				'bg'    => '#ede9fe',
				'title' => __( 'Passkeys / WebAuthn', 'sentrilog' ),
				'desc'  => __( 'Passwordless sign-in with Face ID, Touch ID, Windows Hello, or a hardware security key. Phishing-proof — nothing to steal or reuse.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/><path d="M12 15v2"/></svg>',
				'color' => '#dc2626',
				'bg'    => '#fee2e2',
				'title' => __( 'Breached Password Protection', 'sentrilog' ),
				'desc'  => __( 'Blocks compromised passwords at registration, reset, and profile update using Have I Been Pwned k-anonymity — only a hash prefix ever leaves the site.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
				'color' => '#0ea5e9',
				'bg'    => '#e0f2fe',
				'title' => __( 'Business-Hours Access', 'sentrilog' ),
				'desc'  => __( 'Restrict admin sign-in to the days and hours you choose, with one-time emergency codes for out-of-hours access.', 'sentrilog' ),
				'badge' => 'Active',
			),
		),
	),

	array(
		'label'    => __( 'Protection', 'sentrilog' ),
		'features' => array(
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
				'color' => '#0ea5e9',
				'bg'    => '#e0f2fe',
				'title' => __( 'Country Blocking', 'sentrilog' ),
				'desc'  => __( 'Block login attempts from entire countries. Whitelist mode: allow only selected countries. Uses MaxMind GeoLite2 local database — no API calls.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
				'color' => '#0ea5e9',
				'bg'    => '#e0f2fe',
				'title' => __( 'Geo-IP Lookup', 'sentrilog' ),
				'desc'  => __( 'Country and city logged with every event. Get alerted when an account logs in from a new country.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><line x1="9" y1="3" x2="15" y2="3"/></svg>',
				'color' => '#dc2626',
				'bg'    => '#fee2e2',
				'title' => __( 'File Integrity Monitoring', 'sentrilog' ),
				'desc'  => __( 'Compares WordPress core files against official checksums. Alerts you instantly when any file is modified, added, or deleted — a clear sign of a hack.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>',
				'color' => '#f59e0b',
				'bg'    => '#fef3c7',
				'title' => __( 'Login Anomaly Detection', 'sentrilog' ),
				'desc'  => __( 'Flags impossible-travel logins (two far-apart locations too close in time) and sign-ins from never-before-seen devices, then alerts you.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
				'color' => '#dc2626',
				'bg'    => '#fee2e2',
				'title' => __( 'Threat Intelligence Feed', 'sentrilog' ),
				'desc'  => __( 'Checks login IPs against the AbuseIPDB reputation database and blocks addresses above your chosen confidence threshold.', 'sentrilog' ),
				'badge' => 'Active',
			),
		),
	),

	array(
		'label'    => __( 'Monitoring & Audit', 'sentrilog' ),
		'features' => array(
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>',
				'color' => '#10b981',
				'bg'    => '#d1fae5',
				'title' => __( 'Audit Log Export', 'sentrilog' ),
				'desc'  => __( 'Export the full activity log to CSV or Excel with date-range and event-type filtering. Up to 50,000 rows.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>',
				'color' => '#f59e0b',
				'bg'    => '#fef3c7',
				'title' => __( 'User Action Logging', 'sentrilog' ),
				'desc'  => __( 'Logs security-critical WordPress actions: role changes, admin user creation, plugin installs, settings changes, and password resets.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>',
				'color' => '#f59e0b',
				'bg'    => '#fef3c7',
				'title' => __( 'Weekly Security Digest', 'sentrilog' ),
				'desc'  => __( 'Automated weekly email with login trends, top attacking IPs, lockout summaries, and a security score overview.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
				'color' => '#10b981',
				'bg'    => '#d1fae5',
				'title' => __( 'Branded Client Reports', 'sentrilog' ),
				'desc'  => __( 'One-click, print-ready PDF security reports for any period — white-labeled with your own agency name to hand straight to clients.', 'sentrilog' ),
				'badge' => 'Active',
			),
		),
	),

	array(
		'label'    => __( 'Notifications', 'sentrilog' ),
		'features' => array(
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
				'color' => '#ec4899',
				'bg'    => '#fce7f3',
				'title' => __( 'Admin Login Notification', 'sentrilog' ),
				'desc'  => __( 'Instant email alert whenever any administrator account logs in. Excludable usernames list.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/></svg>',
				'color' => '#0ea5e9',
				'bg'    => '#e0f2fe',
				'title' => __( 'New Country Login Alert', 'sentrilog' ),
				'desc'  => __( 'Email alert when a user logs in from a country not seen in their login history — catches compromised accounts early.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>',
				'color' => '#ec4899',
				'bg'    => '#fce7f3',
				'title' => __( 'Slack, Discord & Webhook Alerts', 'sentrilog' ),
				'desc'  => __( 'Route lockouts, privileged logins, anomalies, and file-integrity issues to Slack, Discord, or any HTTPS endpoint (HMAC-signed).', 'sentrilog' ),
				'badge' => 'Active',
			),
		),
	),

	array(
		'label'    => __( 'Management', 'sentrilog' ),
		'features' => array(
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
				'color' => '#10b981',
				'bg'    => '#d1fae5',
				'title' => __( 'Role-Based Lockout Limits', 'sentrilog' ),
				'desc'  => __( 'Set different attempt limits and lockout durations per WordPress user role. Admins get stricter limits, subscribers get looser ones.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><circle cx="12" cy="12" r="10"/><path d="M8.56 2.75c4.37 6.03 6.02 9.42 8.03 17.72m2.54-15.38c-3.72 4.35-8.94 5.66-16.88 5.85m19.5 1.9c-3.5-.93-6.63-.82-8.94 0-2.58.92-5.01 2.86-7.44 6.32"/></svg>',
				'color' => '#6366f1',
				'bg'    => '#e0e7ff',
				'title' => __( 'White-Label Mode', 'sentrilog' ),
				'desc'  => __( 'Remove all SentriLog branding. Set a custom plugin name and logo. Ideal for agencies managing client sites.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>',
				'color' => '#10b981',
				'bg'    => '#d1fae5',
				'title' => __( 'Self-Service Lockout Recovery', 'sentrilog' ),
				'desc'  => __( 'Locked-out users get a one-time email link to restore their own access — cutting support tickets. The link only ever goes to the real account owner.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>',
				'color' => '#0ea5e9',
				'bg'    => '#e0f2fe',
				'title' => __( 'Settings Export, Import & Sync', 'sentrilog' ),
				'desc'  => __( 'Export your configuration to a file, import it elsewhere, or keep sites in step by pulling a baseline from a source site over a signed endpoint.', 'sentrilog' ),
				'badge' => 'Active',
			),
			array(
				'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>',
				'color' => '#6366f1',
				'bg'    => '#e0e7ff',
				'title' => __( 'Multisite Network Dashboard', 'sentrilog' ),
				'desc'  => __( 'A Network Admin overview of lockouts, failed logins, anomalies, and file issues across every subsite — plus one-click policy push to all of them.', 'sentrilog' ),
				'badge' => 'Active',
			),
		),
	),

);

$rayetun_lsn_plans = array(
	array(
		'name'  => __( 'Personal', 'sentrilog' ),
		'price' => '$39.99',
		'sites' => __( '1 site', 'sentrilog' ),
		'color' => '#2271b1',
	),
	array(
		'name'     => __( 'Business', 'sentrilog' ),
		'price'    => '$99.99',
		'sites'    => __( '5 sites', 'sentrilog' ),
		'color'    => '#0ea5e9',
		'featured' => true,
	),
	array(
		'name'  => __( 'Agency', 'sentrilog' ),
		'price' => '$149.99',
		'sites' => __( '10 sites', 'sentrilog' ),
		'color' => '#6366f1',
	),
);

// Count active vs coming soon.
$rayetun_lsn_active_count = 0;
$rayetun_lsn_soon_count   = 0;
foreach ( $rayetun_lsn_feature_groups as $rayetun_lsn_group ) {
	foreach ( $rayetun_lsn_group['features'] as $rayetun_lsn_f ) {
		if ( 'Active' === $rayetun_lsn_f['badge'] ) {
			$rayetun_lsn_active_count++;
		} else {
			$rayetun_lsn_soon_count++;
		}
	}
}
?>

<?php /* ── Hero ──────────────────────────────────────────────────────────── */ ?>
<div class="lsn-pro-hero">
	<div class="lsn-pro-hero__content">
		<div class="lsn-pro-hero__badge"><svg viewBox="0 0 24 24" fill="currentColor" width="13" height="13" aria-hidden="true"><path d="M3 6l4.5 4L12 4l4.5 6L21 6l-1.6 11H4.6L3 6z"/></svg> SentriLog Pro</div>
		<h2 class="lsn-pro-hero__title"><?php esc_html_e( 'Level up your site security', 'sentrilog' ); ?></h2>
		<p class="lsn-pro-hero__sub">
			<?php esc_html_e( 'Your free version is protecting your site. Upgrade to Pro to unlock Passkeys, 2FA, breached-password blocking, anomaly detection, country blocking, file integrity monitoring, and much more — with no monthly fees.', 'sentrilog' ); ?>
		</p>
		<div class="lsn-pro-hero__stats">
			<div class="lsn-pro-hero__stat">
				<strong><?php echo esc_html( $rayetun_lsn_active_count ); ?></strong>
				<span><?php esc_html_e( 'Pro features active', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-pro-hero__stat-divider"></div>
			<div class="lsn-pro-hero__stat">
				<strong><?php esc_html_e( '14-day', 'sentrilog' ); ?></strong>
				<span><?php esc_html_e( 'free trial', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-pro-hero__stat-divider"></div>
			<div class="lsn-pro-hero__stat">
				<strong><?php esc_html_e( 'No', 'sentrilog' ); ?></strong>
				<span><?php esc_html_e( 'monthly fees', 'sentrilog' ); ?></span>
			</div>
		</div>
		<div class="lsn-pro-hero__actions">
			<a href="<?php echo esc_url( $rayetun_lsn_upgrade_url ); ?>" target="_blank" rel="noopener noreferrer" class="lsn-pro-hero__cta">
				<?php esc_html_e( 'Get SentriLog Pro', 'sentrilog' ); ?>
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
			</a>
			<span class="lsn-pro-hero__trial"><?php esc_html_e( '14-day free trial · Annual billing · Cancel anytime', 'sentrilog' ); ?></span>
		</div>
	</div>
	<div class="lsn-pro-hero__shield" aria-hidden="true">
		<svg viewBox="0 0 120 140" fill="none" xmlns="http://www.w3.org/2000/svg">
			<path d="M60 4L8 24V64C8 95.4 30.4 124.7 60 132C89.6 124.7 112 95.4 112 64V24L60 4Z" fill="rgba(255,255,255,0.1)" stroke="rgba(255,255,255,0.3)" stroke-width="2"/>
			<path d="M60 20L22 36V64C22 88.5 38.9 111.3 60 117.5C81.1 111.3 98 88.5 98 64V36L60 20Z" fill="rgba(255,255,255,0.08)"/>
			<polyline points="42,68 55,81 80,56" stroke="rgba(255,255,255,0.9)" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
		</svg>
	</div>
</div>

<?php /* ── Pricing ───────────────────────────────────────────────────────── */ ?>
<div class="lsn-pricing-section">
	<h3 class="lsn-pricing-section__title"><?php esc_html_e( 'Simple, transparent pricing', 'sentrilog' ); ?></h3>
	<p class="lsn-pricing-section__sub"><?php esc_html_e( 'All plans include every Pro feature — now and in future updates. Pay once per year, no hidden fees.', 'sentrilog' ); ?></p>
	<div class="lsn-pricing-grid">
		<?php foreach ( $rayetun_lsn_plans as $rayetun_lsn_plan ) : ?>
		<div class="lsn-plan-card <?php echo ! empty( $rayetun_lsn_plan['featured'] ) ? 'lsn-plan-card--featured' : ''; ?>" style="--plan-color: <?php echo esc_attr( $rayetun_lsn_plan['color'] ); ?>">
			<?php if ( ! empty( $rayetun_lsn_plan['featured'] ) ) : ?>
				<div class="lsn-plan-card__popular"><?php esc_html_e( 'Most Popular', 'sentrilog' ); ?></div>
			<?php endif; ?>
			<div class="lsn-plan-card__name"><?php echo esc_html( $rayetun_lsn_plan['name'] ); ?></div>
			<div class="lsn-plan-card__price">
				<?php echo esc_html( $rayetun_lsn_plan['price'] ); ?>
				<span>/<?php esc_html_e( 'yr', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-plan-card__sites"><?php echo esc_html( $rayetun_lsn_plan['sites'] ); ?></div>
			<a href="<?php echo esc_url( $rayetun_lsn_upgrade_url ); ?>" target="_blank" rel="noopener noreferrer" class="lsn-plan-card__btn">
				<?php esc_html_e( 'Get Started', 'sentrilog' ); ?>
			</a>
		</div>
		<?php endforeach; ?>
	</div>
</div>

<?php /* ── Feature groups ────────────────────────────────────────────────── */ ?>
<div class="lsn-pro-features-section">
	<h3 class="lsn-pro-features-section__title"><?php esc_html_e( 'Everything in Pro', 'sentrilog' ); ?></h3>
	<p class="lsn-pro-features-section__sub"><?php esc_html_e( 'Every feature is included in every plan — the only difference is how many sites you can activate on.', 'sentrilog' ); ?></p>

	<?php foreach ( $rayetun_lsn_feature_groups as $rayetun_lsn_group ) : ?>
	<div class="lsn-pro-feature-group">
		<div class="lsn-pro-feature-group__label"><?php echo esc_html( $rayetun_lsn_group['label'] ); ?></div>
		<div class="lsn-pro-features-grid">
			<?php foreach ( $rayetun_lsn_group['features'] as $rayetun_lsn_feature ) : ?>
			<div class="lsn-pro-feature-item">
				<div class="lsn-pro-feature-item__icon" style="background:<?php echo esc_attr( $rayetun_lsn_feature['bg'] ); ?>;color:<?php echo esc_attr( $rayetun_lsn_feature['color'] ); ?>">
					<?php echo $rayetun_lsn_feature['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="lsn-pro-feature-item__text">
					<div class="lsn-pro-feature-item__title">
						<strong><?php echo esc_html( $rayetun_lsn_feature['title'] ); ?></strong>
						<?php if ( 'Coming Soon' === $rayetun_lsn_feature['badge'] ) : ?>
							<span class="lsn-pro-soon-badge"><?php esc_html_e( 'Coming Soon', 'sentrilog' ); ?></span>
						<?php else : ?>
							<span class="lsn-pro-active-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" width="11" height="11"><polyline points="20 6 9 17 4 12"/></svg></span>
						<?php endif; ?>
					</div>
					<span><?php echo esc_html( $rayetun_lsn_feature['desc'] ); ?></span>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php endforeach; ?>
</div>

<?php /* ── Bottom CTA ────────────────────────────────────────────────────── */ ?>
<div class="lsn-pro-bottom-cta">
	<p><?php esc_html_e( 'Start your 14-day free trial today.', 'sentrilog' ); ?></p>
	<a href="<?php echo esc_url( $rayetun_lsn_upgrade_url ); ?>" target="_blank" rel="noopener noreferrer" class="lsn-pro-hero__cta">
		<?php esc_html_e( 'View Pricing & Start Free Trial', 'sentrilog' ); ?>
		<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
	</a>
</div>
