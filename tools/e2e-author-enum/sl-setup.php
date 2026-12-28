<?php
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899'; $_SERVER['REQUEST_URI'] = '/';
require $argv[1] . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$r = activate_plugin( 'sentrilog/sentrilog.php' ); echo 'sentrilog: ', is_wp_error( $r ) ? $r->get_error_message() : 'active', "\n";
update_option( 'permalink_structure', '/%postname%/' ); flush_rewrite_rules();
$uid = username_exists( 'janedoe' ) ?: wp_insert_user( array( 'user_login' => 'janedoe', 'user_pass' => wp_generate_password( 24 ), 'user_email' => 'jane@example.test', 'role' => 'author', 'display_name' => 'Jane D' ) );
$pid = get_page_by_path( 'jane-post', OBJECT, 'post' );
if ( ! $pid ) {
	$pid = wp_insert_post( array( 'post_title' => 'Jane post', 'post_name' => 'jane-post', 'post_content' => 'Hello from Jane.', 'post_status' => 'publish', 'post_author' => $uid ) );
	wp_insert_comment( array( 'comment_post_ID' => $pid, 'comment_content' => 'Jane comments', 'user_id' => $uid, 'comment_author' => 'Jane D', 'comment_approved' => 1 ) );
} else { $pid = $pid->ID; }
echo "uid=$uid pid=$pid theme=", get_stylesheet(), " enum=", var_export( get_option( 'rayetun_lsn_enum_protection', true ), true ), " author_scan=", var_export( get_option( 'rayetun_lsn_block_author_scan', true ), true ), "\n";
