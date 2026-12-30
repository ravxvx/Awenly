<?php
/**
 * Verified badge, activity post on approval, view counter, map (OpenStreetMap), practitioner events.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ===================== Verified badge ===================== */

function awd_is_verified( $post_id ) {
	return (bool) get_post_meta( $post_id, '_awd_verified', true );
}

function awd_verified_badge( $small = false ) {
	return '<span class="awd-verified' . ( $small ? ' awd-verified--sm' : '' ) . '" title="' . esc_attr__( 'Verified by Awenly Circle', 'awenly-directory' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 1.8 14.6 4l3.4-.3.9 3.3 3 1.7-1.2 3.2 1.2 3.2-3 1.7-.9 3.3-3.4-.3L12 22.2 9.4 20l-3.4.3-.9-3.3-3-1.7 1.2-3.2L2.1 8.9l3-1.7L6 3.9l3.4.3z"/><path d="m7.8 12.2 2.7 2.7 5.7-5.8" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>' . ( $small ? '' : '<span>' . esc_html__( 'Verified', 'awenly-directory' ) . '</span>' ) . '</span>';
}

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'awd-verified', __( 'Awenly verification', 'awenly-directory' ), function ( $post ) {
		wp_nonce_field( 'awd_verified', 'awd_verified_nonce' );
		echo '<label><input type="checkbox" name="awd_verified" value="1" ' . checked( awd_is_verified( $post->ID ), true, false ) . '> ' . esc_html__( 'Verified (qualifications / business checked)', 'awenly-directory' ) . '</label>';
		$r   = awd_rating( $post->ID );
		$lat = get_post_meta( $post->ID, '_awd_lat', true );
		echo '<p>' . ( '' !== $lat ? esc_html__( 'Map: shown', 'awenly-directory' ) : esc_html__( 'Map: no location found yet', 'awenly-directory' ) . ( get_option( 'awd_geo_last_error' ) ? '<br><small>' . esc_html( get_option( 'awd_geo_last_error' ) ) . '</small>' : '' ) ) . '</p>';
		echo '<p style="margin-top:10px">' . esc_html( sprintf( __( 'Rating: %1$s (%2$d reviews) · Views: %3$d', 'awenly-directory' ), number_format_i18n( $r['avg'], 1 ), $r['count'], (int) get_post_meta( $post->ID, '_awd_views', true ) ) ) . '</p>';
	}, AWD_CPT, 'side', 'high' );
} );
add_action( 'save_post_' . AWD_CPT, function ( $post_id ) {
	if ( ! isset( $_POST['awd_verified_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['awd_verified_nonce'] ) ), 'awd_verified' ) || ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	update_post_meta( $post_id, '_awd_verified', empty( $_POST['awd_verified'] ) ? 0 : 1 );
} );
add_filter( 'manage_' . AWD_CPT . '_posts_columns', function ( $cols ) {
	$cols['awd_verified'] = __( 'Verified', 'awenly-directory' );
	$cols['awd_rating']   = __( 'Rating', 'awenly-directory' );
	return $cols;
}, 20 );
add_action( 'manage_' . AWD_CPT . '_posts_custom_column', function ( $col, $post_id ) {
	if ( 'awd_verified' === $col ) {
		echo awd_is_verified( $post_id ) ? '✔' : '—';
	}
	if ( 'awd_rating' === $col ) {
		$r = awd_rating( $post_id );
		echo $r['count'] ? esc_html( number_format_i18n( $r['avg'], 1 ) . ' ★ (' . $r['count'] . ')' ) : '—';
	}
}, 10, 2 );

/* ===================== Defaults so sorting by rating includes everyone ===================== */

add_action( 'save_post_' . AWD_CPT, function ( $post_id ) {
	foreach ( array( '_awd_rating_avg' => 0, '_awd_rating_count' => 0, '_awd_verified' => 0, '_awd_views' => 0 ) as $k => $v ) {
		if ( '' === get_post_meta( $post_id, $k, true ) ) {
			update_post_meta( $post_id, $k, $v );
		}
	}
}, 5 );

/* ===================== Activity post on approval ===================== */

add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( AWD_CPT !== $post->post_type || 'publish' !== $new || 'publish' === $old || get_post_meta( $post->ID, '_awd_activity_posted', true ) ) {
		return;
	}
	if ( ! function_exists( 'bp_activity_add' ) || ! bp_is_active( 'activity' ) ) {
		return;
	}
	$uid = (int) $post->post_author;
	$id  = bp_activity_add( array(
		'user_id'      => $uid,
		'component'    => 'members',
		'type'         => 'awd_listing_published',
		'action'       => sprintf( __( '%1$s added a new listing to the Awenly Directory: %2$s', 'awenly-directory' ), bp_core_get_userlink( $uid ), '<a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( $post->post_title ) . '</a>' ),
		'primary_link' => get_permalink( $post ),
		'item_id'      => $post->ID,
	) );
	if ( $id ) {
		update_post_meta( $post->ID, '_awd_activity_posted', $id );
	}
}, 20, 3 );

/* ===================== View counter ===================== */

add_action( 'template_redirect', function () {
	if ( ! is_singular( AWD_CPT ) || is_preview() ) {
		return;
	}
	$post = get_queried_object();
	if ( get_current_user_id() === (int) $post->post_author || current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	$ua = strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ) );
	if ( '' === $ua || preg_match( '/bot|crawl|spider|slurp|preview|monitor|headless/', $ua ) ) {
		return;
	}
	// 1.9.13: views are counted by the browser (awd_view), which also works for cached pages.
	return;
}, 5 );

/* ===================== Map: geocoding (OpenStreetMap Nominatim) ===================== */

/**
 * Geocode a place name with free services (no API key): Nominatim → Open-Meteo → Photon.
 */
function awd_geocode( $place ) {
	$key    = 'awd_geo_' . md5( strtolower( $place ) );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$args = array( 'timeout' => 6, 'user-agent' => 'AwenlyCircle/1.1 (' . home_url() . '; ' . get_option( 'admin_email' ) . ')', 'headers' => array( 'Accept-Language' => 'en' ) );
	$try  = array(
		array( add_query_arg( array( 'format' => 'json', 'limit' => 1, 'q' => rawurlencode( $place ) ), 'https://nominatim.openstreetmap.org/search' ), function ( $d ) {
			return isset( $d[0]['lat'], $d[0]['lon'] ) ? array( (float) $d[0]['lat'], (float) $d[0]['lon'] ) : null;
		} ),
		array( add_query_arg( array( 'count' => 1, 'language' => 'en', 'name' => rawurlencode( trim( explode( ',', $place )[0] ) ) ), 'https://geocoding-api.open-meteo.com/v1/search' ), function ( $d ) {
			return isset( $d['results'][0]['latitude'] ) ? array( (float) $d['results'][0]['latitude'], (float) $d['results'][0]['longitude'] ) : null;
		} ),
		array( add_query_arg( array( 'limit' => 1, 'q' => rawurlencode( $place ) ), 'https://photon.komoot.io/api/' ), function ( $d ) {
			return isset( $d['features'][0]['geometry']['coordinates'] ) ? array( (float) $d['features'][0]['geometry']['coordinates'][1], (float) $d['features'][0]['geometry']['coordinates'][0] ) : null;
		} ),
	);
	$errors = array();
	foreach ( $try as $t ) {
		$res = wp_remote_get( $t[0], $args );
		if ( is_wp_error( $res ) ) {
			$errors[] = $res->get_error_message();
			continue;
		}
		$code = wp_remote_retrieve_response_code( $res );
		if ( 200 !== (int) $code ) {
			$errors[] = wp_parse_url( $t[0], PHP_URL_HOST ) . ' HTTP ' . $code;
			continue;
		}
		$c = call_user_func( $t[1], json_decode( wp_remote_retrieve_body( $res ), true ) );
		if ( $c ) {
			set_transient( $key, $c, 30 * DAY_IN_SECONDS );
			return $c;
		}
		$errors[] = wp_parse_url( $t[0], PHP_URL_HOST ) . ' no result';
	}
	update_option( 'awd_geo_last_error', gmdate( 'Y-m-d H:i' ) . ' "' . $place . '": ' . implode( ' | ', $errors ), false );
	return null;
}

function awd_geocode_listing( $post_id ) {
	$loc  = trim( awd_meta( $post_id, 'location' ) );
	$mode = awd_meta( $post_id, 'mode' );
	if ( '' === $loc ) {
		delete_post_meta( $post_id, '_awd_lat' );
		delete_post_meta( $post_id, '_awd_lng' );
		update_post_meta( $post_id, '_awd_geo_for', $loc . '|' . $mode );
		return;
	}
	if ( get_post_meta( $post_id, '_awd_geo_for', true ) === $loc . '|' . $mode ) {
		return; // unchanged
	}
	$fail = (int) get_post_meta( $post_id, '_awd_geo_fail', true );
	if ( $fail && time() - $fail < 6 * HOUR_IN_SECONDS ) {
		return; // recently failed, try again later
	}
	$coords = awd_geocode( $loc );
	if ( ! $coords ) {
		update_post_meta( $post_id, '_awd_geo_fail', time() );
		return;
	}
	delete_post_meta( $post_id, '_awd_geo_fail' );
	update_post_meta( $post_id, '_awd_lat', $coords[0] );
	update_post_meta( $post_id, '_awd_lng', $coords[1] );
	update_post_meta( $post_id, '_awd_geo_for', $loc . '|' . $mode );
}
add_action( 'awd_listing_saved', function ( $post_id ) {
	delete_post_meta( $post_id, '_awd_geo_fail' );
	awd_geocode_listing( $post_id );
} );
add_action( 'save_post_' . AWD_CPT, function ( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
		return;
	}
	delete_post_meta( $post_id, '_awd_geo_fail' );
	awd_geocode_listing( $post_id );
}, 99 );

function awd_map_points( $post_ids ) {
	$out    = array();
	$budget = 3; // geocode at most a few older listings per page view
	foreach ( $post_ids as $id ) {
		$loc = trim( awd_meta( $id, 'location' ) );
		if ( $budget > 0 && '' !== $loc && get_post_meta( $id, '_awd_geo_for', true ) !== $loc . '|' . awd_meta( $id, 'mode' ) ) {
			awd_geocode_listing( $id );
			$budget--;
		}
		$lat = get_post_meta( $id, '_awd_lat', true );
		$lng = get_post_meta( $id, '_awd_lng', true );
		if ( '' === $lat || '' === $lng ) {
			if ( '' !== $loc ) { // let the browser geocode it
				$out[] = array(
					'q'     => $loc,
					'title' => get_the_title( $id ),
					'place' => $loc . ( 'Online' === awd_meta( $id, 'mode' ) ? ' · ' . __( 'sessions online', 'awenly-directory' ) : '' ),
					'url'   => get_permalink( $id ),
				);
			}
			continue;
		}
		$out[] = array(
			'lat'   => (float) $lat,
			'lng'   => (float) $lng,
			'title' => get_the_title( $id ),
			'place' => awd_meta( $id, 'location' ) . ( 'Online' === awd_meta( $id, 'mode' ) ? ' · ' . __( 'sessions online', 'awenly-directory' ) : '' ),
			'url'   => get_permalink( $id ),
		);
	}
	return $out;
}

function awd_enqueue_map() {
	wp_enqueue_style( 'leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', array(), '1.9.4' );
	wp_enqueue_script( 'leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', true );
	wp_enqueue_script( 'awenly-directory-map', AWD_URI . 'assets/map.js', array( 'leaflet' ), AWD_VERSION, true );
}

function awd_render_map( $points, $class = '' ) {
	if ( ! $points ) {
		return;
	}
	awd_enqueue_map();
	echo '<div class="awd-map ' . esc_attr( $class ) . '" data-points="' . esc_attr( wp_json_encode( $points ) ) . '" role="region" aria-label="' . esc_attr__( 'Map of listings', 'awenly-directory' ) . '"></div>';
}

add_filter( 'litespeed_optimize_js_excludes', function ( $list ) {
	$list[] = 'leaflet';
	$list[] = 'awenly-directory/assets/map.js';
	return $list;
} );

/* ===================== Practitioner events (The Events Calendar) ===================== */

function awd_events_active() {
	return function_exists( 'tribe_get_events' ) && post_type_exists( 'tribe_events' );
}

function awd_practitioner_events( $user_id, $limit = 4 ) {
	if ( ! awd_events_active() || ! $user_id ) {
		return array();
	}
	return tribe_get_events( array(
		'author'         => (int) $user_id,
		'posts_per_page' => $limit,
		'start_date'     => 'now',
		'eventDisplay'   => 'list',
	) );
}

/**
 * Event submission from the "My Practice" tab → pending tribe_events post.
 */
add_action( 'bp_actions', function () {
	if ( empty( $_POST['awd_action'] ) || 'submit_event' !== $_POST['awd_action'] || ! is_user_logged_in() || ! awd_events_active() ) {
		return;
	}
	$user_id = get_current_user_id();
	if ( (int) bp_displayed_user_id() !== $user_id ) {
		return;
	}
	if ( ! isset( $_POST['awd_enonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['awd_enonce'] ) ), 'awd_event_' . $user_id ) ) {
		wp_die( esc_html__( 'Your session expired. Please go back and try again.', 'awenly-directory' ) );
	}
	$back    = trailingslashit( bp_loggedin_user_domain() ) . 'practice/#events';
	$pub     = awd_get_user_listings( $user_id, true );
	$listing = $pub ? $pub[0] : null;
	if ( ! $listing ) {
		wp_safe_redirect( add_query_arg( 'awd', 'event_needs_listing', $back ) );
		exit;
	}
	$title = sanitize_text_field( wp_unslash( $_POST['awd_ev_title'] ?? '' ) );
	$date  = sanitize_text_field( wp_unslash( $_POST['awd_ev_date'] ?? '' ) );
	$start = sanitize_text_field( wp_unslash( $_POST['awd_ev_start'] ?? '' ) );
	$end   = sanitize_text_field( wp_unslash( $_POST['awd_ev_end'] ?? '' ) );
	$where = sanitize_text_field( wp_unslash( $_POST['awd_ev_where'] ?? '' ) );
	$link  = esc_url_raw( wp_unslash( $_POST['awd_ev_link'] ?? '' ), array( 'http', 'https' ) );
	$desc  = wp_kses_post( wp_unslash( $_POST['awd_ev_desc'] ?? '' ) );
	$valid = $title && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) && preg_match( '/^\d{2}:\d{2}$/', $start ) && strtotime( $date . ' ' . $start ) > time();
	if ( ! $valid ) {
		wp_safe_redirect( add_query_arg( 'awd', 'event_invalid', $back ) );
		exit;
	}
	if ( ! preg_match( '/^\d{2}:\d{2}$/', $end ) || $end <= $start ) {
		$end = gmdate( 'H:i', strtotime( $date . ' ' . $start ) + HOUR_IN_SECONDS );
	}
	$desc .= $where ? "\n\n<p><strong>" . esc_html__( 'Where:', 'awenly-directory' ) . '</strong> ' . esc_html( $where ) . '</p>' : '';
	$args = array(
		'post_title'     => mb_substr( $title, 0, 140 ),
		'post_content'   => $desc,
		'post_status'    => 'pending',
		'post_author'    => $user_id,
		'EventStartDate' => $date,
		'EventEndDate'   => $date,
		'EventStartHour' => substr( $start, 0, 2 ),
		'EventStartMinute' => substr( $start, 3, 2 ),
		'EventEndHour'   => substr( $end, 0, 2 ),
		'EventEndMinute' => substr( $end, 3, 2 ),
		'EventURL'       => $link,
	);
	$event_id = function_exists( 'tribe_create_event' ) ? tribe_create_event( $args ) : 0;
	if ( $event_id ) {
		update_post_meta( $event_id, '_awenly_event_location', $where );
		update_post_meta( $event_id, '_awd_listing', $listing->ID );
		wp_mail(
			get_option( 'admin_email' ),
			sprintf( '[%s] New event to approve: %s', wp_specialchars_decode( get_bloginfo( 'name' ) ), $title ),
			sprintf( "%s submitted an event (%s %s).\n\nReview and publish it here:\n%s\n", wp_get_current_user()->display_name, $date, $start, admin_url( 'post.php?post=' . $event_id . '&action=edit' ) )
		);
	}
	wp_safe_redirect( add_query_arg( 'awd', $event_id ? 'event_submitted' : 'error', $back ) );
	exit;
} );

/**
 * "My events" block inside the My Practice tab.
 */
function awd_render_event_form( $listing ) {
	if ( ! awd_events_active() ) {
		return;
	}
	$user_id = get_current_user_id();
	$mine    = get_posts( array(
		'post_type'      => 'tribe_events',
		'author'         => $user_id,
		'post_status'    => array( 'publish', 'pending', 'draft' ),
		'posts_per_page' => 10,
		'meta_key'       => '_EventStartDate',
		'orderby'        => 'meta_value',
		'order'          => 'DESC',
	) );
	?>
	<section class="awd-events-box" id="events">
		<h3><?php esc_html_e( 'My events', 'awenly-directory' ); ?></h3>
		<?php if ( ! $listing || 'publish' !== $listing->post_status ) : ?>
			<p class="awd-muted"><?php esc_html_e( 'Once your listing is approved you can add your workshops, circles and sessions here.', 'awenly-directory' ); ?></p>
		<?php else : ?>
			<?php if ( $mine ) : ?>
				<ul class="awd-my-events">
					<?php foreach ( $mine as $e ) :
						$st = 'publish' === $e->post_status ? array( 'live', __( 'Live', 'awenly-directory' ) ) : array( 'pending', __( 'Waiting for approval', 'awenly-directory' ) ); ?>
						<li><span class="awd-status--<?php echo esc_attr( $st[0] ); ?>"><span><?php echo esc_html( $st[1] ); ?></span></span>
							<strong><?php echo esc_html( get_the_title( $e ) ); ?></strong>
							<em><?php echo esc_html( function_exists( 'tribe_get_start_date' ) ? tribe_get_start_date( $e->ID, true, 'D j M Y' ) : '' ); ?></em>
							<?php if ( 'publish' === $e->post_status ) : ?><a href="<?php echo esc_url( get_permalink( $e ) ); ?>"><?php esc_html_e( 'View', 'awenly-directory' ); ?></a><?php endif; ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<details class="awd-event-add"><summary class="awd-btn awd-btn--ghost"><?php esc_html_e( '+ Add an event', 'awenly-directory' ); ?></summary>
				<form class="awd-form" method="post">
					<?php wp_nonce_field( 'awd_event_' . $user_id, 'awd_enonce' ); ?>
					<input type="hidden" name="awd_action" value="submit_event">
					<div class="awd-grid">
						<label class="awd-field awd-field--wide"><span><?php esc_html_e( 'Event title *', 'awenly-directory' ); ?></span><input type="text" name="awd_ev_title" required maxlength="140"></label>
						<label class="awd-field"><span><?php esc_html_e( 'Date *', 'awenly-directory' ); ?></span><input type="date" name="awd_ev_date" required min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"></label>
						<label class="awd-field"><span><?php esc_html_e( 'Where (city, venue or "Online")', 'awenly-directory' ); ?></span><input type="text" name="awd_ev_where" maxlength="120"></label>
						<label class="awd-field"><span><?php esc_html_e( 'Start time *', 'awenly-directory' ); ?></span><input type="time" name="awd_ev_start" required></label>
						<label class="awd-field"><span><?php esc_html_e( 'End time', 'awenly-directory' ); ?></span><input type="time" name="awd_ev_end"></label>
						<label class="awd-field awd-field--wide"><span><?php esc_html_e( 'Booking / Zoom link', 'awenly-directory' ); ?></span><input type="url" name="awd_ev_link" placeholder="https://"></label>
						<label class="awd-field awd-field--wide"><span><?php esc_html_e( 'Description', 'awenly-directory' ); ?></span><textarea name="awd_ev_desc" rows="5"></textarea></label>
					</div>
					<button class="awd-btn" type="submit"><?php esc_html_e( 'Submit event for review', 'awenly-directory' ); ?></button>
				</form>
			</details>
		<?php endif; ?>
	</section>
	<?php
}


// 1.9.1: refresh only the directory page (not the whole cache), at most every 10 minutes.
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( AWD_CPT !== $post->post_type || ( 'publish' !== $new && 'publish' !== $old ) ) {
		return;
	}
	update_option( 'awd_pts_ver', time(), false );
	if ( get_transient( 'awd_dir_purged' ) ) {
		return;
	}
	set_transient( 'awd_dir_purged', 1, 10 * MINUTE_IN_SECONDS );
	add_action( 'shutdown', function () {
		$page = function_exists( 'awd_directory_url' ) ? awd_directory_url() : home_url( '/practitioners/' );
		do_action( 'litespeed_purge_url', $page );
	} );
}, 10, 3 );


/** 1.9.0: a background of its own for every listing without a cover photo. */
function awd_cover_gradient( $id ) {
	$sets = array(
		array( '#3b1d8f', '#6d3fe0', '#a88bff' ),
		array( '#0f4c5c', '#1f7a8c', '#7fc8c2' ),
		array( '#2f4f3a', '#4f7d5c', '#a8c99a' ),
		array( '#7a2e3b', '#c0566b', '#f1a7a0' ),
		array( '#1d2f6f', '#3a5bc7', '#8fb1ff' ),
		array( '#5a2a6e', '#a04f9a', '#f0a6d0' ),
		array( '#6b3e12', '#c07a2c', '#f3c77a' ),
		array( '#123c55', '#2a7fa8', '#9ad7e8' ),
		array( '#3d2a5c', '#7a4fb0', '#c6f24e' ),
		array( '#24443b', '#3c8c7a', '#e8d48b' ),
	);
	$c   = $sets[ absint( crc32( 'awd' . $id ) ) % count( $sets ) ];
	$ang = 100 + ( absint( crc32( 'a' . $id ) ) % 60 );
	$x   = 10 + ( absint( crc32( 'x' . $id ) ) % 70 );
	return sprintf( 'background:radial-gradient(circle at %1$d%% 25%%, rgba(255,255,255,.28), transparent 42%%),radial-gradient(circle at %2$d%% 85%%, rgba(198,242,78,.25), transparent 40%%),linear-gradient(%3$ddeg,%4$s,%5$s 50%%,%6$s)', $x, 100 - $x, $ang, $c[0], $c[1], $c[2] );
}

/** 1.9.0: on unclaimed listings, show what the owner could add after claiming. */
function awd_render_claim_teaser( $post, $details, $services, $gallery, $video ) {
	$have = array();
	foreach ( $details as $d ) {
		$have[ $d[0] ] = '' !== $d[2];
	}
	$items = array();
	if ( empty( $have['clock'] ) ) { $items[] = array( 'clock', __( 'Opening hours', 'awenly-directory' ) ); }
	if ( empty( $have['tag'] ) && ! $services ) { $items[] = array( 'tag', __( 'Prices per session', 'awenly-directory' ) ); }
	if ( ! awd_meta( $post->ID, 'whatsapp' ) ) { $items[] = array( 'msg', __( 'WhatsApp & direct messages', 'awenly-directory' ) ); }
	if ( ! awd_meta( $post->ID, 'online_link' ) ) { $items[] = array( 'video', __( 'Online sessions (Zoom link)', 'awenly-directory' ) ); }
	if ( ! awd_meta( $post->ID, 'booking_url' ) ) { $items[] = array( 'cal', __( 'Booking form & events', 'awenly-directory' ) ); }
	if ( ! $video ) { $items[] = array( 'video', __( 'Intro video', 'awenly-directory' ) ); }
	if ( ! $gallery ) { $items[] = array( 'sun', __( 'Photo gallery', 'awenly-directory' ) ); }
	if ( ! awd_meta( $post->ID, 'group_url' ) ) { $items[] = array( 'users', __( 'Your own group with Zoom meetings', 'awenly-directory' ) ); }
	if ( ! $items ) {
		return;
	}
	$url = function_exists( 'ssm_ca_url' ) ? ssm_ca_url( array( 'ssm_claim' => 'start', 'l' => $post->ID ) ) : get_permalink( $post );
	echo '<div class="awd-teaser"><h3>' . esc_html__( 'Is this your business?', 'awenly-directory' ) . '</h3><p class="awd-teaser-views" data-awd-views-teaser hidden></p><p>' . esc_html__( 'Claim it for free to add:', 'awenly-directory' ) . '</p><ul>';
	foreach ( $items as $it ) {
		echo '<li>' . awd_icon( $it[0] ) . '<span>' . esc_html( $it[1] ) . '</span><em aria-hidden="true">&#128274;</em></li>'; // phpcs:ignore
	}
	echo '</ul><a class="awd-btn awd-btn--sm" href="' . esc_url( $url ) . '">' . esc_html__( 'Claim this listing', 'awenly-directory' ) . '</a></div>';
	echo '<style>.awd-teaser{margin:18px 0;padding:16px 16px 18px;border:1px dashed #b9a2e8;border-radius:14px;background:#f7f2ff}.awd-teaser h3{margin:0 0 4px;font-size:17px;color:#1d1537}.awd-teaser .awd-teaser-views{margin:6px 0 10px;padding:8px 10px;background:#fff;border-radius:10px;color:#5b2bb5;font-weight:600;font-size:14px}.awd-teaser p{margin:0 0 10px;color:#4a4560;font-size:14px}.awd-teaser ul{list-style:none;margin:0 0 14px;padding:0;display:grid;gap:7px}.awd-teaser li{display:flex;align-items:center;gap:8px;color:#6b6585;font-size:14px}.awd-teaser li svg{width:16px;height:16px;opacity:.6}.awd-teaser li span{flex:1}.awd-teaser li em{font-style:normal;font-size:12px;opacity:.7}</style>';
}

/* ------------------------------------------------------------------ *
 * 1.9.4: fuller pages for unclaimed (imported) listings.
 * ------------------------------------------------------------------ */
function awd_category_guide( $cat ) {
	$c = strtolower( $cat );
	$g = array(
		'yoga'        => 'Yoga combines physical postures, breathing and relaxation. Classes range from gentle and restorative to dynamic styles such as vinyasa or hot yoga. Most studios have beginner classes and provide mats, so you usually just need comfortable clothes.',
		'pilates'     => 'Pilates focuses on core strength, posture and controlled movement. It is taught on mats or on reformer machines, usually in small groups, and suits most fitness levels.',
		'reiki'       => 'Reiki is a gentle energy practice in which the practitioner places their hands on or just above the body. A session usually lasts 45 to 90 minutes; you stay fully clothed and simply relax.',
		'energy'      => 'Energy healing covers gentle practices such as Reiki and other hands-on or distance methods. Sessions are calm and you stay fully clothed.',
		'massage'     => 'Massage therapy ranges from relaxing Swedish and aromatherapy massage to deep tissue and sports massage. Sessions usually last 30 to 90 minutes. Tell the therapist about any injuries or health conditions before you start.',
		'acupuncture' => 'Acupuncture uses very fine needles placed at specific points, based on traditional Chinese medicine. A first appointment normally starts with a consultation about your health and what you hope to get from treatment.',
		'meditation'  => 'Meditation and mindfulness sessions teach simple practices to calm the mind and build attention, from guided group sittings to courses and retreats. No experience is needed.',
		'mindful'     => 'Mindfulness courses and sessions teach simple practices to calm the mind and build attention. No experience is needed.',
		'sound'       => 'Sound healing and sound baths use instruments such as singing bowls, gongs and chimes. You usually lie down on a mat and simply listen.',
		'reflexology' => 'Reflexology applies gentle pressure to points on the feet, hands or ears. Sessions are relaxing and usually last around an hour.',
		'hypno'       => 'Hypnotherapy uses guided relaxation and focused attention, often for habits, confidence or stress. It usually begins with a consultation about your goals.',
		'counsel'     => 'Counselling and psychotherapy offer confidential talking sessions with a trained therapist, usually about 50 minutes long and often weekly.',
		'psychothera' => 'Psychotherapy offers confidential talking sessions with a trained therapist, usually about 50 minutes long and often weekly.',
		'spa'         => 'Spas and wellness centres offer treatments and facilities such as saunas, steam rooms, float tanks and massage. Booking ahead is recommended.',
		'float'       => 'Floatation therapy means floating in warm, salt-rich water in a quiet float tank or pod, usually for about an hour.',
		'coach'       => 'Coaching sessions help you set goals and work through change in your life or work, in person or online.',
		'dance'       => 'Dance and movement classes range from conscious and ecstatic dance to structured styles. Most welcome beginners.',
		'retreat'     => 'Retreats offer time away to rest and practise, from a single day to a week or more, often with meals and accommodation included.',
	);
	foreach ( $g as $k => $text ) {
		if ( false !== strpos( $c, $k ) ) {
			return $text;
		}
	}
	return 'Holistic therapies look at wellbeing as a whole: body, mind and lifestyle. If you are new, contact them first to ask what a session involves, how long it lasts and what it costs.';
}

add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( AWD_CPT ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$id = get_the_ID();
	if ( ! get_post_meta( $id, '_awd_unclaimed', true ) ) {
		return $content;
	}
	// The claim boxes already say this.
	$content = preg_replace( '#<p>The owner can claim this free listing on [^<]*</p>#', '', $content );
	// Long website links: show the domain only.
	$content = preg_replace_callback( '#(<a href="(https?://[^"]+)"[^>]*>)[^<]{40,}(</a>)#', function ( $m ) {
		$host = preg_replace( '/^www\./', '', (string) wp_parse_url( $m[2], PHP_URL_HOST ) );
		return $m[1] . esc_html( $host ) . $m[3];
	}, $content );
	$terms = wp_get_object_terms( $id, AWD_TAX );
	$term  = ( ! is_wp_error( $terms ) && $terms ) ? $terms[0] : null;
	$cat   = $term ? $term->name : __( 'Holistic therapies', 'awenly-directory' );
	$loc   = (string) get_post_meta( $id, '_awenly_location', true );
	$town  = trim( strtok( $loc, ',' ) );
	$place = function_exists( 'awd_seo_place' ) ? awd_seo_place( $id ) : array( 'town' => $town );
	$town  = $place['town'] ? $place['town'] : $town;
	$more  = ( $term && function_exists( 'awd_find_url_for' ) ) ? awd_find_url_for( $term->slug, $town ) : '';
	$more  = $more ? $more : add_query_arg( array_filter( array( 'specialty' => $term ? $term->slug : '', 'location' => $town ) ), awd_directory_url() );
	$add   = '<h3 class="awd-guide-h">' . esc_html( sprintf( __( 'About %s', 'awenly-directory' ), $cat ) ) . '</h3>'
		. '<p>' . esc_html( awd_category_guide( $cat ) ) . '</p>'
		. '<p class="awd-guide-tip"><strong>' . esc_html__( 'Before you book:', 'awenly-directory' ) . '</strong> ' . esc_html__( 'check the latest times, prices and availability on their website or by contacting them directly.', 'awenly-directory' ) . '</p>'
		. ( $town ? '<p><a class="awd-guide-more" href="' . esc_url( $more ) . '">' . esc_html( sprintf( __( 'More %1$s in %2$s →', 'awenly-directory' ), strtolower( $cat ), $town ) ) . '</a></p>' : '' );
	$credit = '';
	if ( preg_match( '#\s*<p class="ssm-osm-credit">.*?</p>#s', $content, $m ) ) {
		$credit  = $m[0];
		$content = str_replace( $m[0], '', $content );
	}
	return $content . $add . $credit . '<style>.awd-guide-h{margin:26px 0 8px;font-size:19px;color:#1d1537}.awd-guide-tip{background:#f7f2ff;border-radius:10px;padding:10px 14px;font-size:15px}.awd-guide-more{font-weight:600;color:#5b2bb5;text-decoration:none}</style>';
}, 20 );

/* ------------------------------------------------------------------ *
 * 1.9.7: SEO for listings – clean place names, natural titles and
 * descriptions (Rank Math), richer LocalBusiness schema.
 * Applies to unclaimed listings and to any listing still using the
 * auto-generated Rank Math text; owners' own SEO text is kept.
 * ------------------------------------------------------------------ */
function awd_seo_place( $id ) {
	$loc   = html_entity_decode( (string) get_post_meta( $id, '_awenly_location', true ), ENT_QUOTES );
	$parts = array_values( array_filter( array_map( 'trim', explode( ',', $loc ) ) ) );
	$countries = '/^(ireland|united kingdom|uk|england|scotland|wales|northern ireland|malta|usa|united states|canada|gibraltar|isle of man|jersey|guernsey)$/i';
	$parts = array_values( array_filter( $parts, function ( $p ) use ( $countries ) {
		return ! preg_match( $countries, $p ) && ! preg_match( '/^[A-Z]\d{2}\s?[A-Z0-9]{4}$/i', $p ) && ! preg_match( '/^[A-Z]{1,2}\d[A-Z\d]?\s*\d[A-Z]{2}$/i', $p ) && ! preg_match( '/^\d/', $p );
	} ) );
	if ( ! $parts ) {
		return array( 'town' => '', 'full' => '' );
	}
	$county = '';
	// US states / Canadian provinces (name or code, optionally with ZIP): town is the part before.
	$regions = '/^((?i:alabama|alaska|arizona|arkansas|california|colorado|connecticut|delaware|florida|georgia|hawaii|idaho|illinois|indiana|iowa|kansas|kentucky|louisiana|maine|maryland|massachusetts|michigan|minnesota|mississippi|missouri|montana|nebraska|nevada|new hampshire|new jersey|new mexico|new york|north carolina|north dakota|ohio|oklahoma|oregon|pennsylvania|rhode island|south carolina|south dakota|tennessee|texas|utah|vermont|virginia|washington|west virginia|wisconsin|wyoming|district of columbia|ontario|quebec|british columbia|alberta|manitoba|saskatchewan|nova scotia|new brunswick|newfoundland and labrador|prince edward island)|[A-Z]{2})(\s+[A-Z0-9]{3,5}(-\d{4})?(\s?[A-Z0-9]{3})?)?$/';
	$last    = end( $parts );
	if ( count( $parts ) > 1 && preg_match( $regions, $last ) && ! preg_match( '/^(co\.?|county)\s/i', $last ) ) {
		$county = preg_replace( '/\s+[A-Z0-9]{3,5}(-\d{4})?(\s?[A-Z0-9]{3})?$/', '', $last );
		array_pop( $parts );
		$town = end( $parts );
		return array( 'town' => $town, 'county' => $county, 'full' => $town . ', ' . $county );
	}
	foreach ( $parts as $i => $p ) {
		if ( preg_match( '/^(co\.?|county)\s+/i', $p ) ) {
			$county = preg_replace( '/^county\s+/i', 'Co. ', $p );
			unset( $parts[ $i ] );
		}
	}
	$parts = array_values( $parts );
	$town  = $parts ? end( $parts ) : '';
	$town  = preg_replace( '/^(Dublin)\s+\d{1,2}[Ww]?$/', '$1', $town );
	if ( $county && $town && false !== stripos( $county, $town ) ) {
		$county = '';
	}
	return array( 'town' => $town, 'county' => $county, 'full' => trim( $town . ( $county ? ', ' . $county : '' ), ', ' ) );
}

function awd_seo_auto( $id ) {
	if ( get_post_meta( $id, '_awd_unclaimed', true ) ) {
		return true;
	}
	$d = (string) get_post_meta( $id, 'rank_math_description', true );
	return '' === $d || ( false !== strpos( $d, ' offers ' ) && false !== strpos( $d, 'Details on' ) );
}

function awd_seo_category( $id ) {
	$terms = wp_get_object_terms( $id, AWD_TAX );
	return ( ! is_wp_error( $terms ) && $terms ) ? html_entity_decode( $terms[0]->name, ENT_QUOTES ) : __( 'Holistic therapies', 'awenly-directory' );
}

function awd_seo_title( $id ) {
	$name  = html_entity_decode( get_the_title( $id ), ENT_QUOTES );
	$cat   = awd_seo_category( $id );
	$place = awd_seo_place( $id );
	$t     = $name . ' – ' . $cat . ( $place['full'] ? ' in ' . $place['full'] : '' );
	if ( mb_strlen( $t ) > 62 && $place['town'] ) {
		$t = $name . ' – ' . $cat . ' in ' . $place['town'];
	}
	if ( mb_strlen( $t ) > 62 ) {
		$t = $name . ( $place['town'] ? ', ' . $place['town'] : '' );
	}
	if ( mb_strlen( $t . ' | ' . get_bloginfo( 'name' ) ) <= 65 ) {
		$t .= ' | ' . get_bloginfo( 'name' );
	}
	return $t;
}

function awd_seo_description( $id ) {
	$post  = get_post( $id );
	$name  = html_entity_decode( get_the_title( $id ), ENT_QUOTES );
	$cat   = strtolower( awd_seo_category( $id ) );
	$place = awd_seo_place( $id );
	$where = $place['full'] ? ' in ' . $place['full'] : '';
	$snip  = '';
	if ( $post && preg_match( '#From their website:</strong>\s*“([^”]+)”#u', $post->post_content, $m ) ) {
		$snip = html_entity_decode( $m[1], ENT_QUOTES );
	} elseif ( $post && ! get_post_meta( $id, '_awd_unclaimed', true ) ) {
		$snip = wp_strip_all_tags( $post->post_excerpt ? $post->post_excerpt : $post->post_content );
	}
	$lead = $name . ' – ' . $cat . $where . '.';
	if ( $snip ) {
		$d = trim( preg_replace( '/\s+/', ' ', $lead . ' ' . $snip ) );
	} else {
		$site = get_bloginfo( 'name' );
		$d    = '';
		foreach ( array(
			' Contact details, website, opening times and more ' . $cat . ( $place['town'] ? ' near ' . $place['town'] : '' ) . ' on ' . $site . '.',
			' Contact details, website and more ' . $cat . ( $place['town'] ? ' near ' . $place['town'] : '' ) . ' on ' . $site . '.',
			' Contact details, website and opening times on ' . $site . '.',
			' Details on ' . $site . '.',
		) as $tail ) {
			$d = trim( preg_replace( '/\s+/', ' ', $lead . $tail ) );
			if ( mb_strlen( $d ) <= 158 ) {
				break;
			}
		}
	}
	if ( mb_strlen( $d ) > 158 ) {
		$d = rtrim( mb_substr( $d, 0, 155 ), " ,.;:–-" ) . '…';
	}
	return $d;
}

add_filter( 'rank_math/frontend/title', function ( $title ) {
	if ( is_singular( AWD_CPT ) && awd_seo_auto( get_queried_object_id() ) ) {
		return awd_seo_title( get_queried_object_id() );
	}
	return $title;
}, 20 );

add_filter( 'rank_math/frontend/description', function ( $desc ) {
	if ( is_singular( AWD_CPT ) && awd_seo_auto( get_queried_object_id() ) ) {
		return awd_seo_description( get_queried_object_id() );
	}
	return $desc;
}, 20 );

foreach ( array( 'rank_math/opengraph/facebook/og_title', 'rank_math/opengraph/twitter/twitter_title' ) as $awd_hook ) {
	add_filter( $awd_hook, function ( $t ) {
		return ( is_singular( AWD_CPT ) && awd_seo_auto( get_queried_object_id() ) ) ? awd_seo_title( get_queried_object_id() ) : $t;
	}, 20 );
}
foreach ( array( 'rank_math/opengraph/facebook/og_description', 'rank_math/opengraph/twitter/twitter_description' ) as $awd_hook ) {
	add_filter( $awd_hook, function ( $d ) {
		return ( is_singular( AWD_CPT ) && awd_seo_auto( get_queried_object_id() ) ) ? awd_seo_description( get_queried_object_id() ) : $d;
	}, 20 );
}
