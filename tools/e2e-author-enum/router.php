<?php
$p = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
if ( $p !== '/' && is_file( __DIR__ . '/site' . $p ) ) return false;
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/site/index.php';
