<?php
/**
 * Plugin Name: Elvane – cacheable guest pages
 * Description: Stops Facebook's _fbp/_fbc cookies being set from the server for guests, so the guest page cache can store pages.
 *
 * Facebook for WooCommerce sets a random _fbp cookie on every page from PHP.
 * nginx never caches a response that sets a cookie (it would hand one
 * visitor's ID to everyone), so no guest page could be cached. The Facebook
 * pixel script, when a pixel is connected, sets these cookies in the browser
 * itself, so nothing is lost. Logged-in users are not affected.
 *
 * @package Elvane
 */

defined( 'ABSPATH' ) || exit;

if ( PHP_SAPI !== 'cli' && empty( array_filter( array_keys( $_COOKIE ), static function ( $name ) {
	return 0 === strpos( $name, 'wordpress_logged_in_' );
} ) ) ) {
	header_register_callback( static function () {
		$keep = array();
		foreach ( headers_list() as $header ) {
			if ( 0 === stripos( $header, 'Set-Cookie:' ) ) {
				if ( preg_match( '/^Set-Cookie:\s*_fb[pc]=/i', $header ) ) {
					continue;
				}
				$keep[] = $header;
			}
		}
		header_remove( 'Set-Cookie' );
		foreach ( $keep as $header ) {
			header( $header, false );
		}
	} );
}
