<?php
/**
 * One address for the whole site: send awenlycircle.com/... to
 * https://www.awenlycircle.com/... (301). Login cookies are set per host,
 * so without this a visitor logged in on one host looks logged out on the other.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	if ( ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_cron() || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
		return;
	}
	$home = wp_parse_url( home_url() );
	$want = isset( $home['host'] ) ? strtolower( $home['host'] ) : '';
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( preg_replace( '/:\d+$/', '', wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : '';
	if ( ! $want || ! $host || $host === $want || 'www.' . $host !== $want ) {
		return;
	}
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( $_SERVER['REQUEST_METHOD'] ) : 'GET';
	if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
		return;
	}
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	wp_redirect( 'https://' . $want . $uri, 301, 'Awenly' );
	exit;
}, 0 );

/** One-time cache purge so cached copies on the bare domain are dropped. */
add_action( 'init', function () {
	if ( get_option( 'awenly_host_redirect_v1' ) ) {
		return;
	}
	update_option( 'awenly_host_redirect_v1', 1, false );
	if ( function_exists( 'litespeed_purge_all' ) ) {
		litespeed_purge_all();
	} else {
		do_action( 'litespeed_purge_all' );
	}
}, 70 );
