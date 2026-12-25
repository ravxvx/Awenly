<?php
/**
 * Directory polish:
 * - one-time: themed photos for the 30 unclaimed UK centres and detach them from the
 *   admin account (so cards show the photo, not the admin avatar, and no "Message" to admin);
 * - map: re-fit the directory map to its markers once the page has its final size.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	if ( get_option( 'awenly_uk_centres_v2' ) ) {
		return;
	}
	$sound = 11832; $yoga = 11833; $massage = 11834; $acu = 11835; $talk = 11836; $spa = 11838; $reiki = 11841; $centre = 11842;
	$photos = array(
		11801 => $talk, 11802 => $massage, 11803 => $yoga, 11804 => $sound, 11805 => $reiki,
		11806 => $sound, 11807 => $massage, 11808 => $centre, 11809 => $reiki, 11810 => $acu,
		11811 => $centre, 11812 => $acu, 11813 => $talk, 11814 => $spa, 11815 => $centre,
		11816 => $acu, 11817 => $talk, 11818 => $sound, 11819 => $reiki, 11820 => $spa,
		11821 => $reiki, 11822 => $massage, 11823 => $talk, 11824 => $centre, 11825 => $yoga,
		11826 => $massage, 11827 => $acu, 11828 => $spa, 11829 => $centre, 11830 => $massage,
	);
	$done = 0;
	foreach ( $photos as $id => $img ) {
		if ( 'awenly_practitioner' !== get_post_type( $id ) || ! get_post_meta( $id, '_awd_unclaimed', true ) ) {
			continue;
		}
		if ( ! has_post_thumbnail( $id ) && wp_attachment_is_image( $img ) ) {
			set_post_thumbnail( $id, $img );
		}
		if ( (int) get_post_field( 'post_author', $id ) !== 0 ) {
			global $wpdb;
			$wpdb->update( $wpdb->posts, array( 'post_author' => 0 ), array( 'ID' => $id ), array( '%d' ), array( '%d' ) );
			clean_post_cache( $id );
		}
		$done++;
	}
	// Websites found later, and a corrected location.
	$web = array(
		11807 => 'https://bodytonicclinic.co.uk/',
		11808 => 'https://lightcentre.com/clapham',
		11811 => 'https://www.thenaturalhealthclinic.com/',
		11816 => 'https://bristolchinesemedicine.co.uk/',
	);
	foreach ( $web as $id => $url ) {
		if ( ! get_post_meta( $id, '_awenly_website', true ) ) {
			update_post_meta( $id, '_awenly_website', $url );
		}
	}
	update_post_meta( 11808, '_awenly_location', 'Clapham High Street, London, UK' );
	update_post_meta( 11808, '_awd_lat', '51.4627' );
	update_post_meta( 11808, '_awd_lng', '-0.1365' );
	update_post_meta( 11808, '_awd_geo_for', 'Clapham High Street, London, UK|In person' );
	update_post_meta( 11813, '_awenly_location', 'Westbury-on-Trym, Bristol, UK' );
	update_post_meta( 11813, '_awd_lat', '51.4935' );
	update_post_meta( 11813, '_awd_lng', '-2.6185' );
	update_post_meta( 11813, '_awd_geo_for', 'Westbury-on-Trym, Bristol, UK|In person' );
	if ( function_exists( 'litespeed_purge_all' ) ) {
		litespeed_purge_all();
	} else {
		do_action( 'litespeed_purge_all' );
	}
	update_option( 'awenly_uk_centres_v2', $done, false );
}, 32 );

add_action( 'wp_footer', function () {
	if ( ! is_post_type_archive( 'awenly_practitioner' ) && ! is_singular( 'awenly_practitioner' ) && ! is_page( 'practitioners' ) ) {
		return;
	}
	?>
	<script>
	(function () {
		function refit() {
			document.querySelectorAll('.awd-map').forEach(function (el) {
				var map = el._awdMap;
				if (!map || !window.L) { return; }
				map.invalidateSize();
				var pts = [];
				map.eachLayer(function (l) { if (l instanceof L.Marker) { pts.push(l.getLatLng()); } });
				if (pts.length > 1) { map.fitBounds(L.latLngBounds(pts), { padding: [30, 30], maxZoom: 11 }); }
				else if (pts.length === 1) { map.setView(pts[0], el.classList.contains('awd-map--single') ? 12 : 9); }
			});
		}
		window.addEventListener('load', function () { setTimeout(refit, 700); setTimeout(refit, 2000); });
		window.addEventListener('resize', function () { clearTimeout(window._awdRefit); window._awdRefit = setTimeout(refit, 300); });
	})();
	</script>
	<?php
}, 99 );

/**
 * Unclaimed listings: each gets its own cover banner (its themed photo,
 * softened) instead of the shared default, and no "Listed by" row.
 */
add_action( 'wp_head', function () {
	if ( ! is_singular( 'awenly_practitioner' ) ) {
		return;
	}
	$id = get_queried_object_id();
	if ( ! get_post_meta( $id, '_awd_unclaimed', true ) ) {
		return;
	}
	$img = get_the_post_thumbnail_url( $id, 'full' );
	echo '<style id="awu-cover-css">';
	if ( $img ) {
		echo '.awd-single__cover{background-image:linear-gradient(180deg,rgba(29,21,55,.15),rgba(29,21,55,.55)),url(' . esc_url( $img ) . ')!important;background-size:cover!important;background-position:center 40%!important}';
	}
	echo '.awd-single__by{display:none!important}</style>';
}, 30 );

/** One-time: remove the doubled full stop in imported listings' SEO descriptions. */
add_action( 'init', function () {
	if ( get_option( 'awenly_fix_dots_v1' ) ) {
		return;
	}
	global $wpdb;
	$wpdb->query( "UPDATE {$wpdb->postmeta} SET meta_value = REPLACE( meta_value, '..', '.' ) WHERE meta_key = 'rank_math_description' AND meta_value LIKE '%..%' AND post_id IN ( SELECT ID FROM {$wpdb->posts} WHERE post_type = 'awenly_practitioner' )" );
	wp_cache_flush();
	if ( function_exists( 'litespeed_purge_all' ) ) {
		litespeed_purge_all();
	} else {
		do_action( 'litespeed_purge_all' );
	}
	update_option( 'awenly_fix_dots_v1', 1, false );
}, 50 );
