<?php
/**
 * Small helpers: escaping, money, redirects, CSRF, pagination.
 *
 * @package vizora-pos
 */

declare( strict_types = 1 );

/**
 * Escape for HTML output.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function e( $value ): string {
	return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
}

/**
 * Format an amount with the store currency.
 *
 * @param float $amount Amount.
 * @return string
 */
function money( float $amount ): string {
	return VIZORA_CURRENCY . number_format( $amount, 2, '.', ',' );
}

/**
 * Redirect and stop.
 *
 * @param string $url Target.
 */
function redirect( string $url ): void {
	header( 'Location: ' . $url );
	exit;
}

/**
 * Current CSRF token for this session.
 *
 * @return string
 */
function csrf_token(): string {
	if ( empty( $_SESSION['csrf'] ) ) {
		$_SESSION['csrf'] = bin2hex( random_bytes( 16 ) );
	}
	return $_SESSION['csrf'];
}

/**
 * Verify a posted CSRF token.
 *
 * @param string|null $token Posted token.
 * @return bool
 */
function csrf_ok( ?string $token ): bool {
	return is_string( $token ) && ! empty( $_SESSION['csrf'] ) && hash_equals( $_SESSION['csrf'], $token );
}

/**
 * Read a request value as a trimmed string.
 *
 * @param string $key     Key in $_GET or $_POST.
 * @param string $default Fallback.
 * @return string
 */
function input( string $key, string $default = '' ): string {
	$raw = $_POST[ $key ] ?? $_GET[ $key ] ?? $default;
	return is_string( $raw ) ? trim( $raw ) : $default;
}

/**
 * Read a request value as an integer.
 *
 * @param string $key     Key.
 * @param int    $default Fallback.
 * @return int
 */
function input_int( string $key, int $default = 0 ): int {
	$raw = $_POST[ $key ] ?? $_GET[ $key ] ?? null;
	return null === $raw || '' === $raw ? $default : (int) $raw;
}

/**
 * Read a request value as a float.
 *
 * @param string $key     Key.
 * @param float  $default Fallback.
 * @return float
 */
function input_float( string $key, float $default = 0.0 ): float {
	$raw = $_POST[ $key ] ?? $_GET[ $key ] ?? null;
	return null === $raw || '' === $raw ? $default : (float) $raw;
}

/**
 * One-line flash message, stored in the session.
 *
 * @param string|null $message Message to store, or null to read and clear.
 * @param string      $type    ok|err.
 * @return array{0:string,1:string}|null
 */
function flash( ?string $message = null, string $type = 'ok' ): ?array {
	if ( null !== $message ) {
		$_SESSION['flash'] = array( $message, $type );
		return null;
	}
	if ( empty( $_SESSION['flash'] ) ) {
		return null;
	}
	$out = $_SESSION['flash'];
	unset( $_SESSION['flash'] );
	return $out;
}
