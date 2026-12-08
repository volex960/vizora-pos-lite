<?php
/**
 * VIZORA POS - front controller.
 *
 * Routes: dashboard, pos, receipt, sales, products, product, movement, movements, reports, export, login, logout.
 *
 * @package vizora-pos
 */

declare( strict_types = 1 );

require __DIR__ . '/config.php';
require __DIR__ . '/app/helpers.php';
require __DIR__ . '/app/db.php';
require __DIR__ . '/app/auth.php';
require __DIR__ . '/app/views.php';

vizora_session();

$pdo = vizora_db( VIZORA_DB_PATH );
if ( VIZORA_SEED_DEMO || ( defined( 'VIZORA_DEMO_MODE' ) && VIZORA_DEMO_MODE ) ) {
	vizora_seed( $pdo );
}

$route = input( 'r', 'dashboard' );
$user  = current_user( $pdo );

// First run: no accounts yet, so ask the owner to create the admin account.
$users_total = (int) $pdo->query( 'SELECT COUNT(*) FROM users' )->fetchColumn();
if ( 0 === $users_total ) {
	$setup_errors = array();
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
		if ( ! csrf_ok( input( 'csrf' ) ) ) {
			$setup_errors[] = 'The form expired. Please try again.';
		} else {
			$setup_name  = input( 'name' );
			$setup_email = input( 'email' );
			$setup_pass  = (string) ( $_POST['password'] ?? '' );
			$setup_pass2 = (string) ( $_POST['password2'] ?? '' );
			if ( '' === $setup_name ) {
				$setup_errors[] = 'Your name is required.';
			}
			if ( ! filter_var( $setup_email, FILTER_VALIDATE_EMAIL ) ) {
				$setup_errors[] = 'Enter a valid email address.';
			}
			if ( strlen( $setup_pass ) < 8 ) {
				$setup_errors[] = 'The password needs at least 8 characters.';
			}
			if ( $setup_pass !== $setup_pass2 ) {
				$setup_errors[] = 'The two passwords do not match.';
			}
			if ( ! $setup_errors ) {
				$pdo->prepare( 'INSERT INTO users ( email, pass_hash, name, created_at ) VALUES ( ?, ?, ?, ? )' )
					->execute( array( $setup_email, password_hash( $setup_pass, PASSWORD_DEFAULT ), $setup_name, gmdate( 'Y-m-d H:i:s' ) ) );
				session_regenerate_id( true );
				$_SESSION['uid'] = (int) $pdo->lastInsertId();
				redirect( 'index.php?r=pos' );
			}
		}
	}
	view_setup( $setup_errors );
	exit;
}

if ( 'login' === $route && 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
	if ( ! csrf_ok( input( 'csrf' ) ) ) {
		view_login( 'The form expired. Please try again.' );
		exit;
	}
	if ( attempt_login( $pdo, input( 'email' ), (string) ( $_POST['password'] ?? '' ) ) ) {
		redirect( 'index.php?r=pos' );
	}
	view_login( 'Wrong email or password.' );
	exit;
}

if ( 'logout' === $route ) {
	logout();
	redirect( 'index.php?r=login' );
}

if ( ! $user ) {
	view_login();
	exit;
}

$pages = array(
	'pos'       => 'page-pos.php',
	'receipt'   => 'page-receipt.php',
	'sales'     => 'page-sales.php',
	'product'   => 'page-product.php',
	'products'  => 'page-products.php',
	'movement'  => 'page-movement.php',
	'movements' => 'page-movements.php',
	'reports'   => 'page-reports.php',
	'export'    => 'page-export.php',
);
require __DIR__ . '/app/' . ( $pages[ $route ] ?? 'page-dashboard.php' );
