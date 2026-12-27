<?php
/**
 * Admin view — Temporary Login Links page.
 *
 * @package LoginSentinel
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$rayetun_lsn_temp_links = Rayetun_LSN_Temp_Links::get_instance();
$rayetun_lsn_links      = $rayetun_lsn_temp_links->get_all_links();
$rayetun_lsn_now        = time();

$rayetun_lsn_expiry_options = array(
	2  * HOUR_IN_SECONDS  => __( '2 hours',  'sentrilog' ),
	6  * HOUR_IN_SECONDS  => __( '6 hours',  'sentrilog' ),
	DAY_IN_SECONDS        => __( '24 hours', 'sentrilog' ),
	3  * DAY_IN_SECONDS   => __( '3 days',   'sentrilog' ),
	7  * DAY_IN_SECONDS   => __( '1 week',   'sentrilog' ),
	30 * DAY_IN_SECONDS   => __( '30 days',  'sentrilog' ),
);

$rayetun_lsn_roles = array(
	'administrator' => array( __( 'Administrator', 'sentrilog' ), __( 'Full access', 'sentrilog' ) ),
	'editor'        => array( __( 'Editor', 'sentrilog' ),        __( 'Content only', 'sentrilog' ) ),
	'author'        => array( __( 'Author', 'sentrilog' ),        __( 'Own posts only', 'sentrilog' ) ),
	'contributor'   => array( __( 'Contributor', 'sentrilog' ),   __( 'Write, no publish', 'sentrilog' ) ),
	'subscriber'    => array( __( 'Subscriber', 'sentrilog' ),    __( 'Read only', 'sentrilog' ) ),
);
?>

<div class="lsn-view-header">
	<div class="lsn-view-header__left">
		<h2 class="lsn-view-title">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
			<?php esc_html_e( 'Temporary Login Links', 'sentrilog' ); ?>
		</h2>
		<span class="lsn-view-count">
			<?php echo esc_html( count( $rayetun_lsn_links ) ); ?>
			<?php echo esc_html( _n( 'active link', 'active links', count( $rayetun_lsn_links ), 'sentrilog' ) ); ?>
		</span>
	</div>
</div>

<?php /* ── Generate card ─────────────────────────────────────────────── */ ?>
<div class="lsn-sc lsn-sc--purple">
	<div class="lsn-sc__header">
		<div class="lsn-sc__icon">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
		</div>
		<div class="lsn-sc__header-text">
			<h3 class="lsn-sc__title"><?php esc_html_e( 'Generate a Magic Link', 'sentrilog' ); ?></h3>
			<p class="lsn-sc__desc"><?php esc_html_e( 'Creates a temporary WordPress user with the role you choose. Share the link — the receiver clicks it and is instantly logged in. No account creation, no password, no friction.', 'sentrilog' ); ?></p>
		</div>
	</div>
	<div class="lsn-sc__body">

		<?php /* Role cards */ ?>
		<div class="lsn-sf">
			<div class="lsn-sf__label">
				<label><?php esc_html_e( 'Role', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Grant only what they need. Administrator for plugin/theme work; Editor for content tasks.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control lsn-sf__control--wide">
				<div class="lsn-tl-role-grid">
					<?php foreach ( $rayetun_lsn_roles as $rayetun_lsn_slug => $rayetun_lsn_info ) : ?>
					<label class="lsn-tl-role-card <?php echo 'editor' === $rayetun_lsn_slug ? 'is-selected' : ''; ?>" data-role="<?php echo esc_attr( $rayetun_lsn_slug ); ?>">
						<input type="radio" name="rayetun_lsn_tl_role_radio" value="<?php echo esc_attr( $rayetun_lsn_slug ); ?>" <?php checked( $rayetun_lsn_slug, 'editor' ); ?> style="position:absolute;opacity:0;pointer-events:none;">
						<span class="lsn-tl-role-card__name"><?php echo esc_html( $rayetun_lsn_info[0] ); ?></span>
						<span class="lsn-tl-role-card__desc"><?php echo esc_html( $rayetun_lsn_info[1] ); ?></span>
					</label>
					<?php endforeach; ?>
				</div>
				<input type="hidden" id="lsn-tl-role" value="editor">
			</div>
		</div>

		<?php /* Expiry presets */ ?>
		<div class="lsn-sf">
			<div class="lsn-sf__label">
				<label><?php esc_html_e( 'Link Expires In', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'The link and the temporary user account are deleted automatically after this time.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control">
				<div class="lsn-timeout-presets">
					<?php foreach ( $rayetun_lsn_expiry_options as $rayetun_lsn_secs => $rayetun_lsn_label ) : ?>
					<button type="button"
						class="lsn-preset-btn lsn-tl-expiry-btn <?php echo DAY_IN_SECONDS === $rayetun_lsn_secs ? 'is-active' : ''; ?>"
						data-value="<?php echo esc_attr( $rayetun_lsn_secs ); ?>">
						<?php echo esc_html( $rayetun_lsn_label ); ?>
					</button>
					<?php endforeach; ?>
				</div>
				<input type="hidden" id="lsn-tl-expiry" value="<?php echo esc_attr( DAY_IN_SECONDS ); ?>">
			</div>
		</div>

		<?php /* Email (optional) */ ?>
		<div class="lsn-sf">
			<div class="lsn-sf__label">
				<label for="lsn-tl-email"><?php esc_html_e( 'Email', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Optional. For your records only — no email is ever sent to the receiver.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control lsn-sf__control--wide">
				<input type="email" id="lsn-tl-email" class="lsnp-input" placeholder="<?php esc_attr_e( 'developer@example.com (optional)', 'sentrilog' ); ?>" style="width:100%;">
			</div>
		</div>

		<?php /* Note */ ?>
		<div class="lsn-sf">
			<div class="lsn-sf__label">
				<label for="lsn-tl-note"><?php esc_html_e( 'Admin Note', 'sentrilog' ); ?></label>
				<span class="lsn-sf__desc"><?php esc_html_e( 'Internal only. Never shown to the receiver. Appears in the Active Links table.', 'sentrilog' ); ?></span>
			</div>
			<div class="lsn-sf__control lsn-sf__control--wide">
				<input type="text" id="lsn-tl-note" class="lsnp-input" placeholder="<?php esc_attr_e( 'e.g. Fix checkout bug — Acme Dev', 'sentrilog' ); ?>" style="width:100%;">
			</div>
		</div>

		<?php /* Generate button */ ?>
		<div style="padding:16px 22px 20px;display:flex;align-items:center;gap:16px;border-top:1px solid var(--lsn-grey-100);">
			<button type="button" id="lsn-tl-generate-btn" class="lsn-btn lsn-btn--primary" style="padding:10px 28px;font-size:14px;">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
				<?php esc_html_e( 'Generate Magic Link', 'sentrilog' ); ?>
			</button>
			<span id="lsn-tl-feedback" aria-live="polite" style="font-size:13px;"></span>
		</div>

	</div>
</div>

<?php /* ── Result (hidden until generated) ──────────────────────────────── */ ?>
<div id="lsn-tl-result" style="display:none;margin-bottom:20px;">
	<div class="lsn-sc lsn-sc--green">
		<div class="lsn-sc__header">
			<div class="lsn-sc__icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><polyline points="20 6 9 17 4 12"/></svg>
			</div>
			<div class="lsn-sc__header-text">
				<h3 class="lsn-sc__title"><?php esc_html_e( 'Magic Link Ready — Copy Now', 'sentrilog' ); ?></h3>
				<p class="lsn-sc__desc"><?php esc_html_e( 'Shown once only. Cannot be retrieved after you leave this page. Receiver clicks it — instantly logged in.', 'sentrilog' ); ?></p>
			</div>
		</div>
		<div class="lsn-sc__body">
			<div class="lsn-sf">
				<div class="lsn-sf__label">
					<label><?php esc_html_e( 'Login URL', 'sentrilog' ); ?></label>
				</div>
				<div class="lsn-sf__control lsn-sf__control--wide">
					<div class="lsn-recovery-field">
						<input type="text" id="lsn-tl-url" class="lsn-recovery-field__input" readonly>
						<button type="button" id="lsn-tl-copy-btn" class="lsn-recovery-field__copy">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
							<?php esc_html_e( 'Copy', 'sentrilog' ); ?>
						</button>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<?php /* ── Active links table ───────────────────────────────────────────── */ ?>
<div class="lsn-panel">
	<div class="lsn-panel__header">
		<div class="lsn-panel__title">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
			<?php esc_html_e( 'Active Links', 'sentrilog' ); ?>
		</div>
	</div>
	<div class="lsn-panel__body lsn-panel__body--flush">
		<?php if ( empty( $rayetun_lsn_links ) ) : ?>
		<div class="lsn-empty-state">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="44" height="44"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
			<p><?php esc_html_e( 'No active links. Generate one above to give temporary access to a developer, client, or support agent.', 'sentrilog' ); ?></p>
		</div>
		<?php else : ?>
		<table class="lsn-data-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Note', 'sentrilog' ); ?></th>
					<th><?php esc_html_e( 'Role', 'sentrilog' ); ?></th>
					<th><?php esc_html_e( 'Email', 'sentrilog' ); ?></th>
					<th><?php esc_html_e( 'Expires', 'sentrilog' ); ?></th>
					<th><?php esc_html_e( 'Status', 'sentrilog' ); ?></th>
					<th style="width:90px;"><?php esc_html_e( 'Action', 'sentrilog' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rayetun_lsn_links as $rayetun_lsn_link ) :
					$rayetun_lsn_expires_ts = strtotime( $rayetun_lsn_link->expires_at );
					$rayetun_lsn_is_expired = $rayetun_lsn_expires_ts < $rayetun_lsn_now;
					$rayetun_lsn_expires_in = $rayetun_lsn_expires_ts - $rayetun_lsn_now;
					// Parse role from serialised capabilities meta.
					$rayetun_lsn_caps       = maybe_unserialize( $rayetun_lsn_link->role_caps ?? '' );
					$rayetun_lsn_role_label = '—';
					if ( is_array( $rayetun_lsn_caps ) ) {
						$rayetun_lsn_role_keys  = array_keys( $rayetun_lsn_caps );
						$rayetun_lsn_role_slug  = $rayetun_lsn_role_keys[0] ?? '';
						$rayetun_lsn_role_label = ! empty( $rayetun_lsn_role_slug )
							? translate_user_role( wp_roles()->roles[ $rayetun_lsn_role_slug ]['name'] ?? $rayetun_lsn_role_slug )
							: '—';
					}
				?>
				<tr id="lsn-tl-row-<?php echo esc_attr( $rayetun_lsn_link->id ); ?>">
					<td style="font-weight:600;"><?php echo esc_html( $rayetun_lsn_link->note ?: '—' ); ?></td>
					<td>
						<span class="lsn-badge <?php echo 'Administrator' === $rayetun_lsn_role_label ? 'lsn-badge--danger' : 'lsn-badge--info'; ?>">
							<?php echo esc_html( $rayetun_lsn_role_label ); ?>
						</span>
					</td>
					<td class="lsn-cell-time"><?php echo esc_html( ! empty( $rayetun_lsn_link->contact_email ) ? $rayetun_lsn_link->contact_email : ( ! empty( $rayetun_lsn_link->email ) ? $rayetun_lsn_link->email : '—' ) ); ?></td>
					<td class="lsn-cell-time"><?php echo esc_html( class_exists( 'Rayetun_LSN_Helpers' ) ? Rayetun_LSN_Helpers::format_datetime( $rayetun_lsn_link->expires_at ) : $rayetun_lsn_link->expires_at ); ?></td>
					<td>
						<?php if ( $rayetun_lsn_is_expired ) : ?>
							<span class="lsn-badge lsn-badge--default"><?php esc_html_e( 'Expired', 'sentrilog' ); ?></span>
						<?php elseif ( (int) $rayetun_lsn_link->use_count > 0 ) : ?>
							<span class="lsn-badge lsn-badge--info"><?php esc_html_e( 'Used, access until expiry', 'sentrilog' ); ?></span>
						<?php elseif ( $rayetun_lsn_expires_in < HOUR_IN_SECONDS ) : ?>
							<span class="lsn-badge lsn-badge--warning"><?php esc_html_e( 'Expiring soon', 'sentrilog' ); ?></span>
						<?php else : ?>
							<span class="lsn-badge lsn-badge--success"><?php esc_html_e( 'Active', 'sentrilog' ); ?></span>
						<?php endif; ?>
					</td>
					<td>
						<button type="button" class="lsn-clear-btn lsn-tl-revoke-btn" data-id="<?php echo esc_attr( $rayetun_lsn_link->id ); ?>">
							<?php esc_html_e( 'Revoke', 'sentrilog' ); ?>
						</button>
					</td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php endif; ?>
	</div>
</div>

<?php
ob_start();
?>
( function( $ ) {
	'use strict';

	// Role card selection.
	$( '.lsn-tl-role-card' ).on( 'click', function() {
		$( '.lsn-tl-role-card' ).removeClass( 'is-selected' );
		$( this ).addClass( 'is-selected' );
		$( '#lsn-tl-role' ).val( $( this ).data( 'role' ) );
	} );

	// Expiry preset buttons.
	$( '.lsn-tl-expiry-btn' ).on( 'click', function() {
		$( '.lsn-tl-expiry-btn' ).removeClass( 'is-active' );
		$( this ).addClass( 'is-active' );
		$( '#lsn-tl-expiry' ).val( $( this ).data( 'value' ) );
	} );

	// Generate.
	$( '#lsn-tl-generate-btn' ).on( 'click', function() {
		var role      = $( '#lsn-tl-role' ).val();
		var expiresIn = $( '#lsn-tl-expiry' ).val();
		var email     = $( '#lsn-tl-email' ).val();
		var note      = $( '#lsn-tl-note' ).val();
		var $btn      = $( this );
		var $feedback = $( '#lsn-tl-feedback' );

		$btn.prop( 'disabled', true );
		$feedback.css( 'color', '' ).text( '' );
		$( '#lsn-tl-result' ).hide();

		$.post( rayetunLsnAdmin.ajaxUrl, {
			action     : 'rayetun_lsn_generate_temp_link',
			nonce      : rayetunLsnAdmin.nonce,
			role       : btoa( role ),
			expires_in : expiresIn,
			email      : email,
			note       : note,
		} )
		.done( function( response ) {
			if ( response.success ) {
				$( '#lsn-tl-url' ).val( response.data.url );
				$( '#lsn-tl-result' ).slideDown( 200 );
				$( '#lsn-tl-email' ).val( '' );
				$( '#lsn-tl-note' ).val( '' );
				$feedback.css( 'color', 'var(--lsn-success)' ).text( '✓ ' + response.data.message );
			} else {
				$feedback.css( 'color', 'var(--lsn-danger)' ).text( response.data.message );
			}
		} )
		.fail( function() {
			$feedback.css( 'color', 'var(--lsn-danger)' ).text( rayetunLsnAdmin.strings.error );
		} )
		.always( function() { $btn.prop( 'disabled', false ); } );
	} );

	// Copy URL.
	$( '#lsn-tl-copy-btn' ).on( 'click', function() {
		var $input = $( '#lsn-tl-url' );
		$input[0].select();
		document.execCommand( 'copy' );
		var $btn = $( this );
		$btn.html( '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><polyline points="20 6 9 17 4 12"/></svg> <?php echo esc_js( __( 'Copied!', 'sentrilog' ) ); ?>' );
		setTimeout( function() {
			$btn.html( '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg> <?php echo esc_js( __( 'Copy', 'sentrilog' ) ); ?>' );
		}, 2000 );
	} );

	// Revoke.
	$( document ).on( 'click', '.lsn-tl-revoke-btn', function() {
		if ( ! confirm( '<?php echo esc_js( __( 'Revoke this link? The temporary user account will also be deleted.', 'sentrilog' ) ); ?>' ) ) return;
		var $btn = $( this );
		var id   = $btn.data( 'id' );
		var $row = $( '#lsn-tl-row-' + id );
		$row.css( 'opacity', 0.4 );
		$.post( rayetunLsnAdmin.ajaxUrl, { action: 'rayetun_lsn_revoke_temp_link', nonce: rayetunLsnAdmin.nonce, id: id } )
		.done( function( r ) {
			if ( r.success ) { $row.fadeOut( 250, function() { $row.remove(); } ); }
			else { $row.css( 'opacity', 1 ); alert( rayetunLsnAdmin.strings.error ); }
		} )
		.fail( function() { $row.css( 'opacity', 1 ); alert( rayetunLsnAdmin.strings.error ); } );
	} );

} )( jQuery );
<?php wp_add_inline_script( 'rayetun-lsn-admin', ob_get_clean() ); ?>
