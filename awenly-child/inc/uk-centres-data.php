<?php
/**
 * One-time: finish the 30 unclaimed UK centre listings (drafts 11801-11830):
 * location + map pin, website, SEO title/description/keyword, 'unclaimed' flag, publish.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function awenly_uk_centres() {
	return array(
		11801 => array( 'loc' => 'Edinburgh Old Town, Scotland', 'lat' => '55.9503', 'lng' => '-3.1887', 'web' => '', 'kw' => 'counselling & complementary therapy Edinburgh', 'seo' => 'The Whole Works – Counselling & Complementary Therapy Centre in Edinburgh' ),
		11802 => array( 'loc' => 'Waterloo, London, UK', 'lat' => '51.5033', 'lng' => '-0.1145', 'web' => '', 'kw' => 'wellbeing centre Waterloo London', 'seo' => 'Breathe London – Massage & Wellbeing Centre in Waterloo, London' ),
		11803 => array( 'loc' => 'Notting Hill, London, UK', 'lat' => '51.5094', 'lng' => '-0.196', 'web' => 'https://www.thelifecentre.com/', 'kw' => 'yoga and sound bath Notting Hill', 'seo' => 'The Life Centre Notting Hill – Yoga & Sound Baths in Notting Hill, London' ),
		11804 => array( 'loc' => 'Belgravia, London, UK', 'lat' => '51.4964', 'lng' => '-0.149', 'web' => 'https://remindstudio.co.uk/', 'kw' => 'sound bath meditation London', 'seo' => 'Re:Mind Studio – Meditation & Sound Bath Studio in Belgravia, London' ),
		11805 => array( 'loc' => 'Fulham, London, UK', 'lat' => '51.4749', 'lng' => '-0.1976', 'web' => 'https://sacredtones.co.uk/', 'kw' => 'sound healing Fulham London', 'seo' => 'Sacred Tones – Sound Healing, Breathwork & Reiki in Fulham, London' ),
		11806 => array( 'loc' => 'Ealing, London, UK', 'lat' => '51.513', 'lng' => '-0.3089', 'web' => '', 'kw' => 'sound healing Ealing', 'seo' => 'Sound Sanctuary London – Sound Healing & Sound Meditation in Ealing, London' ),
		11807 => array( 'loc' => 'Bermondsey, London, UK', 'lat' => '51.4975', 'lng' => '-0.055', 'web' => '', 'kw' => 'multidisciplinary clinic London', 'seo' => 'Bodytonic Clinic – Osteopathy, Physio & Massage Clinic in London' ),
		11808 => array( 'loc' => 'Clapham, London, UK', 'lat' => '51.4618', 'lng' => '-0.1384', 'web' => '', 'kw' => 'wellbeing centre Clapham', 'seo' => 'The Light Centre Clapham – Wellbeing Centre in Clapham, London' ),
		11809 => array( 'loc' => 'East Finchley, London, UK', 'lat' => '51.5874', 'lng' => '-0.165', 'web' => '', 'kw' => 'holistic therapy East Finchley', 'seo' => 'Utopia Therapy Centre – Holistic Therapy Centre in East Finchley, London' ),
		11810 => array( 'loc' => 'Wimbledon, London, UK', 'lat' => '51.4214', 'lng' => '-0.2064', 'web' => '', 'kw' => 'natural medicine Wimbledon', 'seo' => 'Wimbledon Clinic of Natural Medicine – Natural Medicine Clinic in Wimbledon, London' ),
		11811 => array( 'loc' => 'Cotham, Bristol, UK', 'lat' => '51.4646', 'lng' => '-2.6003', 'web' => '', 'kw' => 'complementary medicine Bristol', 'seo' => 'The Natural Health Clinic Bristol – Complementary Medicine Centre in Bristol' ),
		11812 => array( 'loc' => 'Clifton, Bristol, UK', 'lat' => '51.461', 'lng' => '-2.619', 'web' => '', 'kw' => 'complementary therapies Clifton Bristol', 'seo' => 'Alma Vale Centre – Complementary Therapies Centre in Clifton, Bristol' ),
		11813 => array( 'loc' => 'Westbury Park, Bristol, UK', 'lat' => '51.483', 'lng' => '-2.599', 'web' => '', 'kw' => 'holistic therapy centre Bristol', 'seo' => 'Chiron Centre – Holistic Therapy & Counselling Centre in Bristol' ),
		11814 => array( 'loc' => 'Clifton, Bristol, UK', 'lat' => '51.456', 'lng' => '-2.615', 'web' => '', 'kw' => 'relaxation centre Bristol', 'seo' => 'The Relaxation Centre – Holistic Treatments & Relaxation in Clifton, Bristol' ),
		11815 => array( 'loc' => 'Central Bristol, UK', 'lat' => '51.4545', 'lng' => '-2.5879', 'web' => 'https://www.pennybrohn.org.uk/', 'kw' => 'holistic practitioners Bristol', 'seo' => 'Penny Brohn UK Hub – Wellbeing Rooms & Holistic Practitioners in Bristol' ),
		11816 => array( 'loc' => 'Westbury Park, Bristol, UK', 'lat' => '51.4835', 'lng' => '-2.598', 'web' => '', 'kw' => 'acupuncture Bristol', 'seo' => 'Bristol Chinese Medicine Centre – Acupuncture & Chinese Medicine in Bristol' ),
		11817 => array( 'loc' => 'Whalley Range, Manchester, UK', 'lat' => '53.452', 'lng' => '-2.263', 'web' => '', 'kw' => 'holistic therapy Manchester', 'seo' => 'The Manchester Therapy Centre – Holistic Therapies & Courses in Manchester' ),
		11818 => array( 'loc' => 'Dukinfield, Greater Manchester, UK', 'lat' => '53.474', 'lng' => '-2.089', 'web' => '', 'kw' => 'holistic therapy training Greater Manchester', 'seo' => 'The Full Spectrum Centre – Holistic Wellness & Training Centre in Greater Manchester' ),
		11819 => array( 'loc' => 'Prestwich, Greater Manchester, UK', 'lat' => '53.533', 'lng' => '-2.283', 'web' => '', 'kw' => 'holistic centre Prestwich', 'seo' => 'Prestwich Holistic Centre – Holistic Centre in Prestwich, Manchester' ),
		11820 => array( 'loc' => 'Manchester city centre, UK', 'lat' => '53.4808', 'lng' => '-2.2426', 'web' => '', 'kw' => 'reflexology Reiki Manchester', 'seo' => 'Balance + Me – Reflexology, Reiki & Holistic Massage in Manchester' ),
		11821 => array( 'loc' => 'Worsley, Greater Manchester, UK', 'lat' => '53.501', 'lng' => '-2.38', 'web' => '', 'kw' => 'Reiki crystal healing Worsley', 'seo' => 'The Holistic House – Reiki & Energy Healing in Worsley, Manchester' ),
		11822 => array( 'loc' => 'Hale, Cheshire, UK', 'lat' => '53.378', 'lng' => '-2.347', 'web' => '', 'kw' => 'holistic therapy Hale Cheshire', 'seo' => 'Precious Health – Holistic Therapy Centre in Hale, Cheshire' ),
		11823 => array( 'loc' => 'Edinburgh, Scotland', 'lat' => '55.9533', 'lng' => '-3.1883', 'web' => '', 'kw' => 'holistic therapies Edinburgh', 'seo' => 'Mulberry House Edinburgh – Counselling, Bodywork & Natural Medicine in Edinburgh' ),
		11824 => array( 'loc' => 'Bread Street, Edinburgh, Scotland', 'lat' => '55.9465', 'lng' => '-3.203', 'web' => '', 'kw' => 'holistic health centre Edinburgh', 'seo' => 'The Healthy Life Centre – Holistic Health Centre in Central Edinburgh' ),
		11825 => array( 'loc' => 'Preston Circus, Brighton, UK', 'lat' => '50.835', 'lng' => '-0.139', 'web' => '', 'kw' => 'holistic health clinic Brighton', 'seo' => 'Holistic Health Clinic Brighton – Complementary Therapies & Yoga in Brighton' ),
		11826 => array( 'loc' => 'North Laine, Brighton, UK', 'lat' => '50.828', 'lng' => '-0.138', 'web' => '', 'kw' => 'holistic clinic Brighton', 'seo' => 'The Sun Clinic – Holistic Healthcare Clinic in Brighton' ),
		11827 => array( 'loc' => 'Brighton, UK', 'lat' => '50.8225', 'lng' => '-0.1372', 'web' => 'https://tolcentre.janeapp.co.uk/', 'kw' => 'acupuncture massage Brighton', 'seo' => 'TOL Centre – Acupuncture & Massage Centre in Brighton' ),
		11828 => array( 'loc' => 'Hove, Brighton & Hove, UK', 'lat' => '50.833', 'lng' => '-0.195', 'web' => '', 'kw' => 'holistic clinic Hove', 'seo' => 'Essence Clinic Hove – Holistic Health Clinic in Hove' ),
		11829 => array( 'loc' => 'Chichester, West Sussex, UK', 'lat' => '50.8376', 'lng' => '-0.7749', 'web' => '', 'kw' => 'holistic centre Chichester', 'seo' => 'Chichester Holistic Centre – Holistic & Complementary Health Centre in Chichester' ),
		11830 => array( 'loc' => 'Dundee, Scotland', 'lat' => '56.462', 'lng' => '-2.9707', 'web' => '', 'kw' => 'complementary therapy Dundee', 'seo' => 'Natural Balance Therapy Centre – Complementary Therapy Centre in Dundee' ),
	);
}
add_action( 'init', function () {
	if ( get_option( 'awenly_uk_centres_v1' ) ) {
		return;
	}
	$done = 0;
	foreach ( awenly_uk_centres() as $id => $c ) {
		if ( 'awenly_practitioner' !== get_post_type( $id ) ) {
			continue;
		}
		$meta = array(
			'_awd_type'               => 'centre',
			'_awenly_location'        => $c['loc'],
			'_awenly_mode'            => 'In person',
			'_awenly_website'         => $c['web'],
			'_awd_lat'                => $c['lat'],
			'_awd_lng'                => $c['lng'],
			'_awd_geo_for'            => $c['loc'] . '|In person',
			'_awd_approved'           => 1,
			'_awd_unclaimed'          => 1,
			'_awd_activity_posted'    => 'skipped-import',
			'rank_math_title'         => $c['seo'] . ' %sep% %sitename%',
			'rank_math_description'   => wp_trim_words( get_post_field( 'post_excerpt', $id ), 30, '' ) . '. Find details, location and how to book on Awenly Circle.',
			'rank_math_focus_keyword' => $c['kw'],
		);
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, $k, $v );
		}
		if ( 'publish' !== get_post_status( $id ) ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		}
		$done++;
	}
	if ( function_exists( 'litespeed_purge_all' ) ) {
		litespeed_purge_all();
	} else {
		do_action( 'litespeed_purge_all' );
	}
	update_option( 'awenly_uk_centres_v1', $done, false );
}, 31 );
