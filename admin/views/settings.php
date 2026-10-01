<?php
/**
 * Admin view — Settings page wrapper.
 * Loads the correct settings-{tab}.php panel file.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// Define core settings tabs.
$rayetun_lsn_core_tabs = array(
	'lockout' => array(
		'label' => __( 'Lockout', 'sentrilog' ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
	),
	'security' => array(
		'label' => __( 'Security', 'sentrilog' ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
	),
	'logging' => array(
		'label' => __( 'Logging', 'sentrilog' ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>',
	),
	'notifications' => array(
		'label' => __( 'Notifications', 'sentrilog' ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
	),
);

// Allow Pro or other plugins to add tabs.
$rayetun_lsn_all_tabs = apply_filters( 'rayetun_login_sentinel_settings_tabs', $rayetun_lsn_core_tabs );

// Determine active tab.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$rayetun_lsn_active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'lockout';
if ( ! array_key_exists( $rayetun_lsn_active_tab, $rayetun_lsn_all_tabs ) ) {
	$rayetun_lsn_active_tab = 'lockout';
}
?>

<?php /* ── Page header ──────────────────────────────────────────────────── */ ?>
<div class="lsn-view-header">
	<div class="lsn-view-header__left">
		<h2 class="lsn-view-title">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
			<?php esc_html_e( 'Settings', 'sentrilog' ); ?>
		</h2>
	</div>
</div>

<?php /* ── Sub-tab navigation ─────────────────────────────────────────────── */ ?>
<nav class="lsn-sub-nav">
	<?php foreach ( $rayetun_lsn_all_tabs as $rayetun_lsn_tab_slug => $rayetun_lsn_tab_data ) : ?>
		<a
			href="<?php echo esc_url( add_query_arg( array( 'page' => 'login-sentinel-settings', 'tab' => $rayetun_lsn_tab_slug ), admin_url( 'admin.php' ) ) ); ?>"
			class="lsn-sub-nav__item <?php echo $rayetun_lsn_active_tab === $rayetun_lsn_tab_slug ? 'is-active' : ''; ?>"
		>
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14" aria-hidden="true"><?php echo wp_kses( Rayetun_LSN_Helpers::svg_inner( $rayetun_lsn_tab_data['icon'] ?? '' ), Rayetun_LSN_Helpers::svg_kses() ); ?></svg>
			<?php echo esc_html( $rayetun_lsn_tab_data['label'] ); ?>
		</a>
	<?php endforeach; ?>
</nav>

<?php /* ── Tab content ──────────────────────────────────────────────────── */ ?>
<div class="lsn-page-content">
	<?php
	/**
	 * Allow plugins to render content for custom tabs.
	 * If this action has no callbacks for the current tab,
	 * we fall through to the default file-based panel loader.
	 */
	$rayetun_lsn_custom_rendered = false;
	if ( has_action( 'rayetun_login_sentinel_settings_panel_' . $rayetun_lsn_active_tab ) ) {
		do_action( 'rayetun_login_sentinel_settings_panel_' . $rayetun_lsn_active_tab );
		$rayetun_lsn_custom_rendered = true;
	}

	// Load default panel file if no custom renderer fired.
	if ( ! $rayetun_lsn_custom_rendered ) {
		$rayetun_lsn_panel_file = RAYETUN_LOGIN_SENTINEL_PLUGIN_DIR . 'admin/views/settings-' . $rayetun_lsn_active_tab . '.php';
		if ( file_exists( $rayetun_lsn_panel_file ) ) {
			require $rayetun_lsn_panel_file;
		}
	}
	?>
</div>
