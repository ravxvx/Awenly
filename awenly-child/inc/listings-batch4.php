<?php
/**
 * One-time import of directory listings, batch 4 (UK, Northern Ireland, USA).
 * Business listings only, created from public business information, marked unclaimed.
 */
defined( 'ABSPATH' ) || exit;

function awenly_listings_batch4() {
	return array(
		array( 'name' => 'Houston Zen Center', 'loc' => 'Houston Heights, Houston, Texas, USA', 'lat' => '29.7960', 'lng' => '-95.3990', 'type' => 'centre', 'web' => 'https://www.houstonzen.org/', 'terms' => array(1792,1789), 'photo' => '11833', 'excerpt' => 'Houston Zen Center on Heights Boulevard is a place to practise meditation in the Zen tradition, offering a free monthly introduction to Zen meditation and regular dharma talks, also shared as recordings and podcasts.', 'seo' => 'Houston Zen Center – Yoga & Meditation in Houston', 'desc' => 'Houston Zen Center on Heights Boulevard is a place to practise meditation in the Zen tradition, offering a free monthly introduction to Zen…', 'kw' => 'yoga and meditation Houston', 'email' => 'info@houstonzen.org', 'esrc' => 'https://www.houstonzen.org/ (contact)', 'content' => '<p>Houston Zen Center on Heights Boulevard is a place to practise meditation in the Zen tradition, offering a free monthly introduction to Zen meditation and regular dharma talks, also shared as recordings and podcasts.</p>

<p>Houston is a large and diverse city with a growing community of meditation centres, yoga studios and holistic practitioners, from the Heights and Montrose to the suburbs.</p>

<p>Yoga and meditation classes help build strength, flexibility and a calmer mind. Most studios welcome complete beginners and offer gentler classes alongside more dynamic ones. Arrive a few minutes early for your first class, let the teacher know about any injuries, and do not worry about flexibility: classes are for every level.</p>

<p>The owner can claim this free listing on Awenly Circle to add photos, services, prices and a booking link. Treatments, prices and opening times can change, so please contact them directly or visit their website before booking.</p>' ),
		array( 'name' => 'Kadampa Meditation Center Houston', 'loc' => 'Montrose, Houston, Texas, USA', 'lat' => '29.7445', 'lng' => '-95.3910', 'type' => 'centre', 'web' => 'https://meditationinhouston.org/', 'terms' => array(1792,1789), 'photo' => '11833', 'excerpt' => 'Kadampa Meditation Center Houston is a non-profit centre offering meditation classes with guided meditation and Buddhist teachings, plus workshops, retreats and live-streamed classes open to everyone.', 'seo' => 'Kadampa Meditation Center Houston – Yoga & Meditation in Houston', 'desc' => 'Kadampa Meditation Center Houston is a non-profit centre offering meditation classes with guided meditation and Buddhist teachings, plus workshops…', 'kw' => 'yoga and meditation Houston', 'email' => 'info@meditationinhouston.org', 'esrc' => 'https://meditationinhouston.org/', 'content' => '<p>Kadampa Meditation Center Houston is a non-profit centre offering meditation classes with guided meditation and Buddhist teachings, plus workshops, retreats and live-streamed classes open to everyone.</p>

<p>Houston is a large and diverse city with a growing community of meditation centres, yoga studios and holistic practitioners, from the Heights and Montrose to the suburbs.</p>

<p>Regular meditation and mindful movement are among the simplest ways to manage stress, and a studio gives you a teacher and a community to practise with. Arrive a few minutes early for your first class, let the teacher know about any injuries, and do not worry about flexibility: classes are for every level.</p>

<p>The owner can claim this free listing on Awenly Circle to add photos, services, prices and a booking link. For up-to-date details on sessions, prices and availability, please get in touch with them directly.</p>' ),
		array( 'name' => 'Kadampa Meditation Center Austin', 'loc' => 'Austin, Texas, USA', 'lat' => '30.2672', 'lng' => '-97.7431', 'type' => 'centre', 'web' => 'https://meditationinaustin.org/', 'terms' => array(1792,1789), 'photo' => '11833', 'excerpt' => 'Kadampa Meditation Center Austin runs weekly drop-in meditation classes, each combining a Buddhist teaching with guided meditation, along with beginners\' workshops and a branch class in San Marcos.', 'seo' => 'Kadampa Meditation Center Austin – Yoga & Meditation in Austin', 'desc' => 'Kadampa Meditation Center Austin runs weekly drop-in meditation classes, each combining a Buddhist teaching with guided meditation, along with…', 'kw' => 'yoga and meditation Austin', 'email' => 'info@meditationinaustin.org', 'esrc' => 'https://meditationinaustin.org/', 'content' => '<p>Kadampa Meditation Center Austin runs weekly drop-in meditation classes, each combining a Buddhist teaching with guided meditation, along with beginners\' workshops and a branch class in San Marcos.</p>

<p>Austin has a strong culture of holistic health, with acupuncture clinics, yoga studios and integrative centres spread from downtown to the northern and western suburbs.</p>

<p>Yoga and meditation classes help build strength, flexibility and a calmer mind. Most studios welcome complete beginners and offer gentler classes alongside more dynamic ones. Arrive a few minutes early for your first class, let the teacher know about any injuries, and do not worry about flexibility: classes are for every level.</p>

<p>The owner can claim this free listing on Awenly Circle to add photos, services, prices and a booking link. Please check with them directly for current services, practitioners and booking options.</p>' ),
		array( 'name' => 'HealFlow Wellness Centre', 'loc' => 'Yonge & St. Clair, Toronto, Ontario, Canada', 'lat' => '43.6875', 'lng' => '-79.3990', 'type' => 'centre', 'web' => 'https://healflow.ca/', 'terms' => array(1801,1794), 'photo' => '11834', 'excerpt' => 'HealFlow Wellness Centre near Yonge and St.', 'seo' => 'HealFlow Wellness Centre – Massage & Bodywork in Toronto', 'desc' => 'HealFlow Wellness Centre near Yonge and St. Details and how to book on Awenly Circle.', 'kw' => 'massage therapy Toronto', 'email' => 'reservations@healflow.ca', 'esrc' => 'https://healflow.ca/', 'content' => '<p>HealFlow Wellness Centre near Yonge and St. Clair in Toronto offers massage therapy, lymphatic drainage, acupuncture and Reiki sessions in a calm, personalised setting.</p>

<p>Toronto has one of Canada\'s biggest holistic health communities, with wellness centres, yoga studios and natural health clinics in neighbourhoods across the city.</p>

<p>Hands-on treatments such as therapeutic, deep tissue or holistic massage work on both body and mind, releasing tension and giving you time to switch off. Before a first treatment you will usually be asked about any injuries, health conditions or areas of tension, and the pressure can always be adjusted to what feels right.</p>

<p>The owner can claim this free listing on Awenly Circle to add photos, services, prices and a booking link. Treatments, prices and opening times can change, so please contact them directly or visit their website before booking.</p>' ),
	);
}

/**
 * Imports the batch in chunks of 20 per request (no timeouts), skipping any
 * name that already exists. Listings belong to no user, are unclaimed, get a
 * themed photo, map pin and Rank Math SEO, and never create an activity post.
 */
add_action( 'init', function () {
	$flag = 'awenly_batch4_pos';
	$rows = awenly_listings_batch4();
	$pos  = (int) get_option( $flag, 0 );
	if ( $pos >= count( $rows ) || ! post_type_exists( 'awenly_practitioner' ) ) {
		return;
	}
	if ( get_transient( 'awenly_batch4_lock' ) ) {
		return;
	}
	set_transient( 'awenly_batch4_lock', 1, 60 );
	global $wpdb;
	$end = min( count( $rows ), $pos + 20 );
	for ( $i = $pos; $i < $end; $i++ ) {
		$r      = $rows[ $i ];
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'awenly_practitioner' AND post_title = %s AND post_status <> 'trash' LIMIT 1", $r['name'] ) );
		if ( $exists ) {
			continue;
		}
		$id = wp_insert_post( array(
			'post_type'    => 'awenly_practitioner',
			'post_status'  => 'publish',
			'post_title'   => $r['name'],
			'post_content' => $r['content'],
			'post_excerpt' => $r['excerpt'],
			'post_author'  => 0,
			'meta_input'   => array(
				'_awd_type'               => $r['type'],
				'_awenly_location'        => $r['loc'],
				'_awenly_mode'            => 'In person',
				'_awenly_website'         => $r['web'],
				'_awd_lat'                => $r['lat'],
				'_awd_lng'                => $r['lng'],
				'_awd_geo_for'            => $r['loc'] . '|In person',
				'_awd_approved'           => 1,
				'_awd_unclaimed'          => 1,
				'_awd_activity_posted'    => 'skipped-import',
				'_awd_batch'              => 4,
				'_ssm_claim_email'        => isset( $r['email'] ) ? $r['email'] : '',
				'_ssm_claim_email_note'   => isset( $r['esrc'] ) ? $r['esrc'] : '',
				'rank_math_title'         => $r['seo'] . ' %sep% %sitename%',
				'rank_math_description'   => $r['desc'],
				'rank_math_focus_keyword' => $r['kw'],
			),
		), true );
		if ( is_wp_error( $id ) || ! $id ) {
			continue;
		}
		if ( empty( $r['email'] ) ) {
			delete_post_meta( $id, '_ssm_claim_email' );
			delete_post_meta( $id, '_ssm_claim_email_note' );
		}
		$wpdb->update( $wpdb->posts, array( 'post_author' => 0 ), array( 'ID' => $id ) );
		clean_post_cache( $id );
		wp_set_object_terms( $id, array_map( 'intval', $r['terms'] ), 'awenly_specialty' );
		set_post_thumbnail( $id, (int) $r['photo'] );
	}
	update_option( $flag, $end, false );
	delete_transient( 'awenly_batch4_lock' );
	if ( $end >= count( $rows ) ) {
		if ( function_exists( 'litespeed_purge_all' ) ) {
			litespeed_purge_all();
		} else {
			do_action( 'litespeed_purge_all' );
		}
	}
}, 40 );
