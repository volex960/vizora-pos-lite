<?php
/**
 * Session authentication for the single admin account.
 *
 * @package vizora-pos
 */

declare( strict_types = 1 );

/**
 * Start the session with safe cookie flags.
 */
function vizora_session(): void {
	if ( PHP_SESSION_ACTIVE === session_status() ) {
		return;
	}
	session_set_cookie_params(
		array(
			'httponly' => true,
			'samesite' => 'Lax',
			'secure'   => ! empty( $_SERVER['HTTPS'] ),
		)
	);
	session_start();
}

/**
 * The signed-in user, or null.
 *
 * @param PDO $pdo Connection.
 * @return array|null
 */
function current_user( PDO $pdo ): ?array {
	if ( empty( $_SESSION['uid'] ) ) {
		return null;
	}
	$stmt = $pdo->prepare( 'SELECT id, email, name FROM users WHERE id = ?' );
	$stmt->execute( array( (int) $_SESSION['uid'] ) );
	$user = $stmt->fetch();
	return $user ?: null;
}

/**
 * Try to sign in.
 *
 * @param PDO    $pdo      Connection.
 * @param string $email    Email.
 * @param string $password Plain password.
 * @return bool
 */
function attempt_login( PDO $pdo, string $email, string $password ): bool {
	$stmt = $pdo->prepare( 'SELECT id, pass_hash FROM users WHERE email = ?' );
	$stmt->execute( array( $email ) );
	$row = $stmt->fetch();
	if ( ! $row || ! password_verify( $password, $row['pass_hash'] ) ) {
		return false;
	}
	session_regenerate_id( true );
	$_SESSION['uid'] = (int) $row['id'];
	return true;
}

/**
 * Sign out.
 */
function logout(): void {
	$_SESSION = array();
	session_destroy();
}
