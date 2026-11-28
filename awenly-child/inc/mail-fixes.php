<?php
/**
 * 1) Pingbacks/trackbacks off: no self-pings between blog posts, no incoming pings,
 *    no "Pingback:" notification emails.
 * 2) Emails wrapped in an HTML template but sent as plain text get an HTML content type,
 *    so mail apps show the design instead of raw code.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Do not ping linked blogs from new posts, and close pings on new posts by default.
add_filter( 'pre_option_default_pingback_flag', '__return_zero' );
add_filter( 'pre_option_default_ping_status', function () {
	return 'closed';
} );

// Close pings on every existing post too.
add_filter( 'pings_open', '__return_false', 99 );

// Never ping our own site.
add_action( 'pre_ping', function ( &$links ) {
	$home = home_url();
	foreach ( $links as $i => $link ) {
		if ( 0 === strpos( $link, $home ) ) {
			unset( $links[ $i ] );
		}
	}
} );

// Remove the XML-RPC pingback endpoint and the X-Pingback header.
add_filter( 'xmlrpc_methods', function ( $methods ) {
	unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
	return $methods;
} );
add_filter( 'wp_headers', function ( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
} );

// No notification emails for pingbacks or trackbacks that already exist in the queue.
$awenly_no_ping_mail = function ( $notify, $comment_id ) {
	$c = get_comment( $comment_id );
	if ( $c && in_array( $c->comment_type, array( 'pingback', 'trackback' ), true ) ) {
		return false;
	}
	return $notify;
};
add_filter( 'notify_post_author', $awenly_no_ping_mail, 10, 2 );
add_filter( 'notify_moderator', $awenly_no_ping_mail, 10, 2 );

// HTML emails sent without an HTML content type: add it.
add_filter( 'wp_mail', function ( $args ) {
	$msg = isset( $args['message'] ) ? ltrim( (string) $args['message'] ) : '';
	if ( '' === $msg || ! preg_match( '/^(<!DOCTYPE html|<html)/i', $msg ) ) {
		return $args;
	}
	$headers = isset( $args['headers'] ) ? $args['headers'] : array();
	if ( ! is_array( $headers ) ) {
		$headers = '' === trim( (string) $headers ) ? array() : explode( "\n", str_replace( "\r\n", "\n", $headers ) );
	}
	foreach ( $headers as $h ) {
		if ( stripos( $h, 'content-type:' ) === 0 && stripos( $h, 'text/html' ) !== false ) {
			return $args;
		}
	}
	$headers = array_values( array_filter( $headers, function ( $h ) {
		return stripos( trim( $h ), 'content-type:' ) !== 0;
	} ) );
	$headers[]       = 'Content-Type: text/html; charset=UTF-8';
	$args['headers'] = $headers;
	return $args;
}, PHP_INT_MAX );
