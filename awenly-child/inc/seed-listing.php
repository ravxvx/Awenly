<?php
/**
 * One-time: fill in the directory fields of the Shamanic Reiki Healing Ireland
 * listing (location + map pin, format, links, services). Runs once, then stops.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	if ( get_option( 'awenly_seed_listing_v1' ) ) {
		return;
	}
	$id = 11188;
	if ( 'awenly_practitioner' !== get_post_type( $id ) ) {
		update_option( 'awenly_seed_listing_v1', 'skipped', false );
		return;
	}
	$loc  = 'Ballincollig, Co. Cork, Ireland';
	$mode = 'Both';
	$meta = array(
		'_awd_type'              => 'practitioner',
		'_awenly_location'       => $loc,
		'_awenly_mode'           => $mode,
		'_awenly_qualifications' => 'Trained with Shamanism Ireland',
		'_awenly_website'        => 'https://shamanic-reiki-healing.com/',
		'_awenly_booking_url'    => 'https://shamanic-reiki-healing.com/contact/',
		'_awd_lat'               => '51.8879',
		'_awd_lng'               => '-8.5932',
		'_awd_geo_for'           => $loc . '|' . $mode,
		'_awd_approved'          => 1,
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
	delete_post_meta( $id, '_awd_geo_fail' );
	update_post_meta( $id, '_awd_services', array(
		array( 'name' => 'Shamanic healing', 'duration' => '', 'price' => '', 'desc' => 'Including soul retrieval and shamanic journey', 'url' => 'https://shamanic-reiki-healing.com/contact/' ),
		array( 'name' => 'Reiki / distance healing', 'duration' => '', 'price' => '', 'desc' => 'In person in Ballincollig or online', 'url' => 'https://shamanic-reiki-healing.com/contact/' ),
		array( 'name' => 'Sound healing', 'duration' => '', 'price' => '', 'desc' => 'Tuning forks and shamanic drumming', 'url' => 'https://shamanic-reiki-healing.com/contact/' ),
		array( 'name' => 'Vedic astrology reading', 'duration' => '', 'price' => '', 'desc' => '', 'url' => 'https://shamanic-reiki-healing.com/contact/' ),
	) );
	if ( 'publish' !== get_post_status( $id ) ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
	}
	if ( function_exists( 'litespeed_purge_all' ) ) {
		litespeed_purge_all();
	} else {
		do_action( 'litespeed_purge_all' );
	}
	update_option( 'awenly_seed_listing_v1', time(), false );
}, 30 );
