<?php
/**
 * Default share image for Facebook / LinkedIn / X.
 *
 * When a post or page has no featured image, Rank Math printed no og:image and
 * Facebook picked the old, hidden BuddyBoss logo from the page instead. Rank Math's
 * own "default Open Graph image" setting is filled in (only while it is empty), so
 * every page always has an Awenly share image.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AWENLY_SHARE_IMAGE_ID', 11783 );

function awenly_share_image_url() {
	$url = wp_get_attachment_url( AWENLY_SHARE_IMAGE_ID );
	return $url ? $url : '';
}

/**
 * Fill the default image into Rank Math's settings array when it is empty.
 */
function awenly_share_fill_titles( $opts ) {
	if ( ! is_array( $opts ) ) {
		return $opts;
	}
	if ( empty( $opts['open_graph_image'] ) && empty( $opts['open_graph_image_id'] ) ) {
		$url = awenly_share_image_url();
		if ( $url ) {
			$opts['open_graph_image']    = $url;
			$opts['open_graph_image_id'] = AWENLY_SHARE_IMAGE_ID;
		}
	}
	return $opts;
}
add_filter( 'option_rank-math-options-titles', 'awenly_share_fill_titles' );

/*
 * Rank Math reads its settings before the theme loads, so the default image is
 * also saved into the stored setting, once.
 */
add_action( 'init', function () {
	if ( get_option( 'awenly_share_image_set' ) ) {
		return;
	}
	remove_filter( 'option_rank-math-options-titles', 'awenly_share_fill_titles' );
	$raw = get_option( 'rank-math-options-titles' );
	add_filter( 'option_rank-math-options-titles', 'awenly_share_fill_titles' );
	if ( ! is_array( $raw ) ) {
		return;
	}
	$filled = awenly_share_fill_titles( $raw );
	if ( $filled !== $raw ) {
		update_option( 'rank-math-options-titles', $filled );
	}
	if ( ! empty( $filled['open_graph_image_id'] ) ) {
		update_option( 'awenly_share_image_set', 1, false );
	}
}, 20 );

/*
 * Safety net: if Rank Math still printed no og:image on a page, print the default
 * one ourselves (after Rank Math's tags, which run at wp_head priority 1).
 */
$GLOBALS['awenly_og_image_printed'] = false;
add_filter( 'rank_math/opengraph/facebook/image', function ( $url ) {
	if ( $url ) {
		$GLOBALS['awenly_og_image_printed'] = true;
	}
	return $url;
} );
add_action( 'rank_math/opengraph/facebook/add_additional_images', function ( $image ) {
	if ( is_object( $image ) && method_exists( $image, 'has_images' ) && method_exists( $image, 'add_image' ) && ! $image->has_images() ) {
		$url = awenly_share_image_url();
		if ( $url ) {
			$image->add_image( $url );
		}
	}
} );
add_action( 'wp_head', function () {
	if ( ! empty( $GLOBALS['awenly_og_image_printed'] ) || is_admin() ) {
		return;
	}
	$url = awenly_share_image_url();
	if ( ! $url ) {
		return;
	}
	printf( "<meta property=\"og:image\" content=\"%s\" />\n", esc_url( $url ) );
	printf( "<meta property=\"og:image:secure_url\" content=\"%s\" />\n", esc_url( $url ) );
	echo "<meta property=\"og:image:width\" content=\"1200\" />\n<meta property=\"og:image:height\" content=\"630\" />\n";
	printf( "<meta property=\"og:image:alt\" content=\"%s\" />\n", esc_attr__( 'Awenly Circle – Community, Learning, Healing', 'awenly-child' ) );
	printf( "<meta name=\"twitter:image\" content=\"%s\" />\n", esc_url( $url ) );
}, 99 );
