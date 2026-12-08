<?php
/**
 * Demo entry point: runs the real app with a request injected by the browser harness.
 * The session is kept in a JSON file so the cart and flash messages survive between requests.
 *
 * @package vizora-pos
 */

define( 'VIZORA_DEMO_MODE', true ); // The hosted demo always loads the sample data.

$req = json_decode( (string) file_get_contents( '/app/_req.json' ), true );
$req = is_array( $req ) ? $req : array();

$_GET    = isset( $req['get'] ) && is_array( $req['get'] ) ? $req['get'] : array();
$_POST   = isset( $req['post'] ) && is_array( $req['post'] ) ? $req['post'] : array();
$method  = isset( $req['method'] ) ? (string) $req['method'] : 'GET';
$_SERVER['REQUEST_METHOD'] = 'POST' === $method ? 'POST' : 'GET';
$_SERVER['HTTPS']          = '';

if ( PHP_SESSION_NONE === session_status() ) {
	session_start();
}

$sess_file = '/app/_session.json';
$saved     = is_file( $sess_file ) ? json_decode( (string) file_get_contents( $sess_file ), true ) : array();
$_SESSION  = is_array( $saved ) ? $saved : array();
register_shutdown_function(
	static function () use ( $sess_file ) {
		file_put_contents( $sess_file, json_encode( $_SESSION ) );
	}
);

if ( 'login' === ( $_GET['r'] ?? '' ) && 'GET' === $_SERVER['REQUEST_METHOD'] ) {
	unset( $_SESSION['uid'] );
}

// The demo opens already signed in as the demo cashier, except on the login screen.
if ( 'login' !== ( $_GET['r'] ?? '' ) && empty( $_SESSION['uid'] ) ) {
	$_SESSION['uid'] = 1;
}
if ( empty( $_SESSION['csrf'] ) ) {
	$_SESSION['csrf'] = 'demo-csrf-token';
}

require '/app/index.php';
