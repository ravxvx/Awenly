<?php
/**
 * Unclaimed directory listings (added from public business information):
 * a clear "Is this your business?" box with Claim / Remove links.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function awenly_is_unclaimed( $id ) {
	return (bool) get_post_meta( $id, '_awd_unclaimed', true );
}

add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'awenly_practitioner' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$id = get_the_ID();
	if ( ! awenly_is_unclaimed( $id ) ) {
		return $content;
	}
	$name   = get_the_title( $id );
	$email  = 'awenlycircle@gmail.com';
	$url    = get_permalink( $id );
	$claim  = 'mailto:' . $email . '?subject=' . rawurlencode( 'Claim listing: ' . $name ) . '&body=' . rawurlencode( "Hi Awenly Circle,\n\nI manage \"{$name}\" and would like to claim this listing:\n{$url}\n\nMy name:\nMy role:\nBusiness email / website:\n\nThanks!" );
	if ( function_exists( 'ssm_ca_url' ) ) {
		$claim = ssm_ca_url( array( 'ssm_claim' => 'start', 'l' => $id ) );
	}
	$remove = 'mailto:' . $email . '?subject=' . rawurlencode( 'Remove listing: ' . $name ) . '&body=' . rawurlencode( "Please remove this listing:\n{$url}\n" );
	$web    = (string) get_post_meta( $id, '_awenly_website', true );
	if ( $web ) {
		$visit = '<a class="awu-claim__web" href="' . esc_url( $web ) . '" target="_blank" rel="noopener nofollow">' . esc_html__( 'Visit their website', 'awenly-child' ) . ' &rarr;</a>';
	} else {
		$q     = $name . ' ' . (string) get_post_meta( $id, '_awenly_location', true );
		$visit = '<a class="awu-claim__web" href="' . esc_url( 'https://www.google.com/search?q=' . rawurlencode( $q ) ) . '" target="_blank" rel="noopener nofollow">' . esc_html__( 'Find them online', 'awenly-child' ) . ' &rarr;</a>';
	}
	$box    = '<aside class="awu-claim" aria-label="' . esc_attr__( 'Listing status', 'awenly-child' ) . '">'
		. '<span class="awu-claim__badge">' . esc_html__( 'Unclaimed listing', 'awenly-child' ) . '</span>'
		. '<h3>' . esc_html__( 'Is this your business?', 'awenly-child' ) . '</h3>'
		. '<p>' . esc_html__( 'This listing was created from publicly available business information. Claim it for free – it takes two minutes – or ask us to remove it.', 'awenly-child' ) . '</p>'
		. '<ul class="awu-claim__perks">'
		. '<li>' . esc_html__( 'Add your own photos, services and prices', 'awenly-child' ) . '</li>'
		. '<li>' . esc_html__( 'Get enquiries and bookings straight to your inbox', 'awenly-child' ) . '</li>'
		. '<li>' . esc_html__( 'Show your events and workshops to the Awenly community', 'awenly-child' ) . '</li>'
		. '<li>' . esc_html__( 'Collect reviews and a Verified badge', 'awenly-child' ) . '</li>'
		. '<li>' . esc_html__( 'Free listing – no fees, no contract', 'awenly-child' ) . '</li>'
		. '</ul>'
		. '<p class="awu-claim__actions"><a class="awu-claim__btn" href="' . esc_url( $claim ) . '">' . esc_html__( 'Claim this listing', 'awenly-child' ) . '</a>'
		. $visit
		. '<a class="awu-claim__link" href="' . esc_url( $remove ) . '">' . esc_html__( 'Remove it', 'awenly-child' ) . '</a></p>'
		. '</aside>';
	return $box . $content;
}, 20 );

add_action( 'wp_head', function () {
	if ( ! is_singular( 'awenly_practitioner' ) || ! awenly_is_unclaimed( get_queried_object_id() ) ) {
		return;
	}
	?>
	<style id="awu-claim-css">
	.awu-claim{margin:0 0 24px;padding:20px 22px;border:1px dashed #b9a2e8;border-radius:16px;background:#f7f2ff}
	.awu-claim__badge{display:inline-block;padding:3px 10px;border-radius:999px;background:#ece3fb;color:#5b2bb5;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase}
	.awu-claim h3{margin:10px 0 6px;font-size:19px;color:#1d1537}
	.awu-claim p{margin:0 0 12px;color:#4a4560;font-size:15px;line-height:1.55}
	.awu-claim__perks{margin:0 0 14px;padding:0;list-style:none;display:grid;gap:6px}
	.awu-claim__perks li{position:relative;padding-left:26px;color:#2f2a45;font-size:15px}
	.awu-claim__perks li:before{content:"✓";position:absolute;left:0;top:0;width:18px;height:18px;border-radius:50%;background:#c8ec3f;color:#1d1537;font-size:12px;font-weight:800;line-height:18px;text-align:center}
	.awu-claim__actions{display:flex;flex-wrap:wrap;align-items:center;gap:14px;margin:0!important}
	.awu-claim__btn{display:inline-block;padding:10px 18px;border-radius:12px;background:#c8ec3f;color:#1d1537!important;font-weight:700;text-decoration:none!important}
	.awu-claim__btn:hover{background:#b8dd2c}
	.awu-claim__web{display:inline-block;padding:9px 16px;border-radius:12px;border:1px solid #b9a2e8;background:#fff;color:#5b2bb5!important;font-weight:600;text-decoration:none!important}
	.awu-claim__link{color:#5b2bb5!important;font-size:14px;text-decoration:underline}
	</style>
	<?php
} );
