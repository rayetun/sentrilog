<?php
/**
 * SentriLog demo seed — used by the WordPress.org Live Preview (Playground
 * blueprint) and for listing screenshots.
 *
 * Fills a fresh site with a believable week of login activity for a fictional
 * studio: real logins from a small team, a background of bot traffic against
 * the login page, active lockouts, and a couple of Magic Login links, so no
 * screen opens empty.
 *
 * All IP addresses are from the RFC 5737 documentation ranges (192.0.2.0/24,
 * 198.51.100.0/24, 203.0.113.0/24) and all email addresses use example.com, so
 * nothing here points at a real network or inbox.
 *
 * Embedded into .wordpress-org/blueprints/blueprint.json by
 * tools/build-blueprint.php — never shipped in the plugin zip.
 *
 * @package LoginSentinel
 */

require_once '/wordpress/wp-load.php';

// Idempotent, and never fatal if the plugin failed to load.
if ( get_option( 'rayetun_lsn_preview_seeded' ) ) {
	return;
}
if ( ! class_exists( 'Rayetun_LSN_Install' ) || ! class_exists( 'Rayetun_LSN_Temp_Links' ) ) {
	return;
}

global $wpdb;

// The activation hook may not have run inside the sandbox: create the tables
// and default options with the plugin's own installer (idempotent).
Rayetun_LSN_Install::activate();

// runPHP has no logged-in user; act as the site admin.
wp_set_current_user( 1 );

mt_srand( 20261226 );

// ── Team accounts ─────────────────────────────────────────────────────────
$rayetun_lsn_team = array(
	array( 'jordan', 'Jordan Blake', 'editor' ),
	array( 'priya', 'Priya Nair', 'author' ),
	array( 'sam', 'Sam Ortiz', 'contributor' ),
);
$rayetun_lsn_ids = array( 'admin' => 1 );
foreach ( $rayetun_lsn_team as $rayetun_lsn_u ) {
	$rayetun_lsn_id = username_exists( $rayetun_lsn_u[0] );
	if ( ! $rayetun_lsn_id ) {
		$rayetun_lsn_id = wp_insert_user(
			array(
				'user_login'   => $rayetun_lsn_u[0],
				'user_email'   => $rayetun_lsn_u[0] . '@example.com',
				'display_name' => $rayetun_lsn_u[1],
				'first_name'   => strtok( $rayetun_lsn_u[1], ' ' ),
				'role'         => $rayetun_lsn_u[2],
				'user_pass'    => wp_generate_password( 24 ),
			)
		);
	}
	if ( ! is_wp_error( $rayetun_lsn_id ) ) {
		$rayetun_lsn_ids[ $rayetun_lsn_u[0] ] = (int) $rayetun_lsn_id;
	}
}

// ── Traffic sources ───────────────────────────────────────────────────────
$rayetun_lsn_team_sources = array(
	'admin'  => array( '192.0.2.10', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36' ),
	'jordan' => array( '192.0.2.24', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_6) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Safari/605.1.15' ),
	'priya'  => array( '192.0.2.37', 'Mozilla/5.0 (X11; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0' ),
	'sam'    => array( '192.0.2.51', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148' ),
);
$rayetun_lsn_bots = array(
	array( '203.0.113.14', 'python-requests/2.32.3' ),
	array( '203.0.113.87', 'Mozilla/5.0 (Windows NT 6.1; rv:60.0) Gecko/20100101 Firefox/60.0' ),
	array( '198.51.100.23', 'Go-http-client/1.1' ),
	array( '198.51.100.140', 'curl/8.5.0' ),
	array( '203.0.113.201', 'Mozilla/5.0 (compatible; MSIE 9.0; Windows NT 6.1)' ),
	array( '198.51.100.66', 'WordPress/6.4; https://example.com' ),
	array( '203.0.113.45', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0 Safari/537.36' ),
);
$rayetun_lsn_guesses = array( 'admin', 'admin', 'admin', 'administrator', 'root', 'wpadmin', 'test', 'user', 'northwind', 'info', 'webmaster', 'jordan' );

$rayetun_lsn_table = $wpdb->prefix . 'rayetun_lsn_activity_log';
$rayetun_lsn_rows  = 0;

/**
 * Insert one activity-log row with an explicit time and source.
 */
$rayetun_lsn_add = static function ( string $type, int $uid, string $user, string $ip, string $ua, int $ts, array $extra = array() ) use ( $wpdb, $rayetun_lsn_table, &$rayetun_lsn_rows ) {
	$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rayetun_lsn_table,
		array(
			'event_type'   => $type,
			'user_id'      => $uid,
			'username'     => $user,
			'ip_address'   => $ip,
			'user_agent'   => $ua,
			'country_code' => '',
			'city'         => '',
			'event_time'   => gmdate( 'Y-m-d H:i:s', $ts ),
			'extra_data'   => wp_json_encode( $extra ),
		),
		array( '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
	);
	++$rayetun_lsn_rows;
};

// ── A week of activity (day 6 = six days ago, day 0 = the last 24 hours) ──
$rayetun_lsn_now      = time();
$rayetun_lsn_failures = array( 6 => 34, 5 => 52, 4 => 27, 3 => 68, 2 => 41, 1 => 86, 0 => 59 );

for ( $rayetun_lsn_d = 6; $rayetun_lsn_d >= 0; $rayetun_lsn_d-- ) {
	$rayetun_lsn_day_start = $rayetun_lsn_now - ( $rayetun_lsn_d + 1 ) * DAY_IN_SECONDS + 600;
	$rayetun_lsn_span      = DAY_IN_SECONDS - 1200; // Keep "today" strictly in the past.

	// Team sign-ins (and some sign-outs) during working hours.
	foreach ( $rayetun_lsn_team_sources as $rayetun_lsn_name => $rayetun_lsn_src ) {
		if ( ! isset( $rayetun_lsn_ids[ $rayetun_lsn_name ] ) ) {
			continue;
		}
		$rayetun_lsn_n = ( 'admin' === $rayetun_lsn_name ) ? 2 : mt_rand( 0, 2 );
		for ( $rayetun_lsn_i = 0; $rayetun_lsn_i < $rayetun_lsn_n; $rayetun_lsn_i++ ) {
			$rayetun_lsn_ts = $rayetun_lsn_day_start + mt_rand( (int) ( $rayetun_lsn_span * 0.35 ), (int) ( $rayetun_lsn_span * 0.9 ) );
			$rayetun_lsn_add( 'login_success', $rayetun_lsn_ids[ $rayetun_lsn_name ], $rayetun_lsn_name, $rayetun_lsn_src[0], $rayetun_lsn_src[1], $rayetun_lsn_ts );
			if ( mt_rand( 0, 2 ) ) {
				$rayetun_lsn_add( 'logout', $rayetun_lsn_ids[ $rayetun_lsn_name ], $rayetun_lsn_name, $rayetun_lsn_src[0], $rayetun_lsn_src[1], min( $rayetun_lsn_now - 300, $rayetun_lsn_ts + mt_rand( 1800, 14400 ) ) );
			}
		}
	}

	// Bot traffic hammering wp-login.php, in bursts per source IP.
	$rayetun_lsn_left = $rayetun_lsn_failures[ $rayetun_lsn_d ];
	while ( $rayetun_lsn_left > 0 ) {
		$rayetun_lsn_bot   = $rayetun_lsn_bots[ mt_rand( 0, count( $rayetun_lsn_bots ) - 1 ) ];
		$rayetun_lsn_burst = min( $rayetun_lsn_left, mt_rand( 3, 11 ) );
		$rayetun_lsn_ts    = $rayetun_lsn_day_start + mt_rand( 0, $rayetun_lsn_span - 3600 );
		$rayetun_lsn_who   = $rayetun_lsn_guesses[ mt_rand( 0, count( $rayetun_lsn_guesses ) - 1 ) ];
		for ( $rayetun_lsn_i = 0; $rayetun_lsn_i < $rayetun_lsn_burst; $rayetun_lsn_i++ ) {
			$rayetun_lsn_ts += mt_rand( 4, 40 );
			$rayetun_lsn_add( 'login_failed', 0, $rayetun_lsn_who, $rayetun_lsn_bot[0], $rayetun_lsn_bot[1], $rayetun_lsn_ts );
		}
		if ( $rayetun_lsn_burst >= 5 ) {
			$rayetun_lsn_add( 'lockout', 0, $rayetun_lsn_who, $rayetun_lsn_bot[0], $rayetun_lsn_bot[1], $rayetun_lsn_ts + 2, array( 'duration_minutes' => ( $rayetun_lsn_burst >= 9 ? 1440 : 30 ), 'attempt_count' => 5 ) );
		}
		$rayetun_lsn_left -= $rayetun_lsn_burst;
	}

	// The occasional forgotten password.
	if ( in_array( $rayetun_lsn_d, array( 4, 1 ), true ) && isset( $rayetun_lsn_ids['priya'] ) ) {
		$rayetun_lsn_ts = $rayetun_lsn_day_start + (int) ( $rayetun_lsn_span * 0.4 );
		$rayetun_lsn_add( 'password_reset', $rayetun_lsn_ids['priya'], 'priya', $rayetun_lsn_team_sources['priya'][0], $rayetun_lsn_team_sources['priya'][1], $rayetun_lsn_ts );
		$rayetun_lsn_add( 'password_changed', $rayetun_lsn_ids['priya'], 'priya', $rayetun_lsn_team_sources['priya'][0], $rayetun_lsn_team_sources['priya'][1], $rayetun_lsn_ts + 240 );
	}
}

// A fresh admin sign-in a few minutes ago, so the log opens on a real person.
$rayetun_lsn_add( 'login_success', 1, 'admin', $rayetun_lsn_team_sources['admin'][0], $rayetun_lsn_team_sources['admin'][1], $rayetun_lsn_now - 240 );

// ── Lockouts table: active, permanent and expired ─────────────────────────
$rayetun_lsn_locks = $wpdb->prefix . 'rayetun_lsn_lockouts';
$rayetun_lsn_lock_rows = array(
	array( '203.0.113.14', 'admin', 15, $rayetun_lsn_now + 1380, 0 ),
	array( '198.51.100.23', 'administrator', 10, $rayetun_lsn_now + 540, 0 ),
	array( '203.0.113.87', 'wpadmin', 25, $rayetun_lsn_now + 80000, 0 ),
	array( '198.51.100.140', 'root', 40, null, 1 ),
	array( '203.0.113.201', 'test', 5, $rayetun_lsn_now - 7200, 0 ),
);
foreach ( $rayetun_lsn_lock_rows as $rayetun_lsn_l ) {
	$wpdb->replace( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rayetun_lsn_locks,
		array(
			'ip_address'    => $rayetun_lsn_l[0],
			'username'      => $rayetun_lsn_l[1],
			'attempt_count' => $rayetun_lsn_l[2],
			'lockout_until' => null === $rayetun_lsn_l[3] ? null : gmdate( 'Y-m-d H:i:s', $rayetun_lsn_l[3] ),
			'last_attempt'  => gmdate( 'Y-m-d H:i:s', $rayetun_lsn_now - mt_rand( 120, 3000 ) ),
			'is_permanent'  => $rayetun_lsn_l[4],
		)
	);
}

// ── Magic Login links, created with the plugin's own logic ────────────────
$rayetun_lsn_tl = Rayetun_LSN_Temp_Links::get_instance();
try {
	$rayetun_lsn_create = new ReflectionMethod( $rayetun_lsn_tl, 'create_temp_user' );
	$rayetun_lsn_token  = new ReflectionMethod( $rayetun_lsn_tl, 'generate_token' );
	$rayetun_lsn_create->setAccessible( true );
	$rayetun_lsn_token->setAccessible( true );
	foreach ( array(
		array( 'editor', 'dev@example.com', 'Theme developer: homepage fixes', 3 * DAY_IN_SECONDS ),
		array( 'author', 'guest@example.com', 'Guest writer: year-end post', DAY_IN_SECONDS ),
	) as $rayetun_lsn_link ) {
		$rayetun_lsn_uid = $rayetun_lsn_create->invoke( $rayetun_lsn_tl, $rayetun_lsn_link[0], $rayetun_lsn_link[1], $rayetun_lsn_link[2] );
		if ( ! is_wp_error( $rayetun_lsn_uid ) ) {
			$rayetun_lsn_token->invoke( $rayetun_lsn_tl, (int) $rayetun_lsn_uid, $rayetun_lsn_link[3], $rayetun_lsn_link[1], $rayetun_lsn_link[2] );
		}
	}
} catch ( Throwable $rayetun_lsn_e ) {
	// Magic Login is a nice-to-have in the demo; never break the preview over it.
}

update_option( 'rayetun_lsn_preview_seeded', 1 );
