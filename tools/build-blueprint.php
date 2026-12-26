<?php
/**
 * Build the WordPress.org Live Preview blueprint.
 *
 *   php tools/build-blueprint.php
 *
 * Writes .wordpress-org/blueprints/blueprint.json, which the assets workflow
 * syncs to SVN assets/blueprints/. The demo seed lives in
 * tools/demo-setup/seed.php and is embedded with php_strip_whitespace().
 *
 * WordPress.org silently drops a blueprint over 100 KB on the next release, so
 * this refuses to write one that is too big.
 */

$root = dirname( __DIR__ );
$seed = $root . '/tools/demo-setup/seed.php';
$out  = $root . '/.wordpress-org/blueprints/blueprint.json';

if ( ! is_file( $seed ) ) {
	fwrite( STDERR, "Seed not found: $seed\n" );
	exit( 1 );
}

$blueprint = array(
	'$schema'           => 'https://playground.wordpress.net/blueprint-schema.json',
	'landingPage'       => '/wp-admin/admin.php?page=login-sentinel',
	'preferredVersions' => array(
		'php' => '8.2',
		'wp'  => 'latest',
	),
	'steps'             => array(
		array(
			'step'       => 'installPlugin',
			'pluginData' => array(
				'resource' => 'wordpress.org/plugins',
				'slug'     => 'sentrilog',
			),
			'options'    => array( 'activate' => true ),
		),
		array(
			'step'     => 'login',
			'username' => 'admin',
		),
		array(
			'step'    => 'setSiteOptions',
			'options' => array(
				'blogname'        => 'Northwind Studio',
				'blogdescription' => 'A small design studio',
			),
		),
		array(
			'step' => 'runPHP',
			'code' => php_strip_whitespace( $seed ),
		),
	),
);

$json  = json_encode( $blueprint, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";
$bytes = strlen( $json );
$limit = 102400;

if ( $bytes > $limit ) {
	fwrite( STDERR, sprintf( "Refusing to write: %d bytes is over the %d-byte WordPress.org limit.\n", $bytes, $limit ) );
	exit( 1 );
}

if ( ! is_dir( dirname( $out ) ) ) {
	mkdir( dirname( $out ), 0755, true );
}
file_put_contents( $out, $json );
printf( "Wrote %s (%d bytes, %.1f%% of the 100 KB limit)\n", $out, $bytes, 100 * $bytes / $limit );
