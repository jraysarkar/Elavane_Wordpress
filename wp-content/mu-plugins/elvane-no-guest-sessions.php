<?php
/**
 * Plugin Name: Elvane – No PHP sessions for shoppers
 * Description: The iCarry plugin calls session_start() on every request. For visitors who are not logged in that sends a PHPSESSID cookie and "no-store" headers (so no page can be cached) and makes each visitor's requests wait for one another on the session lock. iCarry only uses the session in the admin, so for shoppers the session is replaced with an empty one that stores nothing, sends no cookie and holds no lock. Logged-in users and Facebook's Open Bridge endpoint keep real sessions.
 */

defined( 'ABSPATH' ) || exit;

/**
 * A session that keeps nothing: every read is empty, every write is dropped.
 */
class Elvane_Null_Session_Handler implements SessionHandlerInterface {
	public function open( string $path, string $name ): bool {
		return true;
	}

	public function close(): bool {
		return true;
	}

	public function read( string $id ): string|false {
		return '';
	}

	public function write( string $id, string $data ): bool {
		return true;
	}

	public function destroy( string $id ): bool {
		return true;
	}

	public function gc( int $max_lifetime ): int|false {
		return 0;
	}
}

( function () {
	if ( 'cli' === PHP_SAPI || PHP_SESSION_NONE !== session_status() || headers_sent() ) {
		return;
	}
	foreach ( array_keys( $_COOKIE ) as $name ) {
		if ( 0 === strpos( $name, 'wordpress_logged_in_' ) ) {
			return; // Logged in: the admin (iCarry) needs a real session.
		}
	}
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	if ( false !== strpos( $uri, 'open-bridge' ) ) {
		return; // Facebook's server-side events keep their visitor id in the session.
	}
	ini_set( 'session.use_cookies', '0' );
	ini_set( 'session.use_only_cookies', '1' );
	ini_set( 'session.use_trans_sid', '0' );
	ini_set( 'session.cache_limiter', '' );
	session_set_save_handler( new Elvane_Null_Session_Handler(), true );
} )();
