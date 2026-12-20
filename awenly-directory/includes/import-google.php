<?php
/**
 * Import events from Google's events search (via SerpApi) by keywords and country.
 *
 * Events → Import from Google. Each run searches "<keyword> in <city/country>", skips events that
 * already exist or are in the past, and creates The Events Calendar events (draft by default) with
 * a short original summary and a "Tickets / more info" link to the organiser's page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AWD_GI_OPT  = 'awd_gimport';
const AWD_GI_LOG  = 'awd_gimport_log';
const AWD_GI_HOOK = 'awd_gimport_cron';

function awd_gi_defaults() {
	return array(
		'key'      => '',
		'keywords' => "sound bath\nreiki\nbreathwork\nmeditation workshop\nyoga retreat\nhealing circle\nwellbeing workshop",
		'country'  => 'Ireland',
		'cities'   => '',
		'status'   => 'publish',
		'autodel'  => 1,
		'limit'    => 200,
		'freq'     => 'off',
		'max_new'  => 20,
		'cat'      => 0,
		'online'   => 0,
		'images'   => 0,
	);
}

function awd_gi_get() {
	$o = get_option( AWD_GI_OPT, array() );
	return wp_parse_args( is_array( $o ) ? $o : array(), awd_gi_defaults() );
}

function awd_gi_lines( $text ) {
	return array_values( array_unique( array_filter( array_map( 'trim', preg_split( '/[\r\n]+/', (string) $text ) ) ) ) );
}

/** All "keyword in place" queries for one run. */
function awd_gi_queries( $o ) {
	$countries = awd_gi_lines( $o['country'] );
	$places    = awd_gi_lines( $o['cities'] );
	$places    = $places ? array_map( function ( $c ) use ( $countries ) {
		return 1 === count( $countries ) && false === strpos( $c, ',' ) ? $c . ', ' . $countries[0] : $c;
	}, $places ) : ( $countries ? $countries : array( '' ) );
	$q = array();
	foreach ( awd_gi_lines( $o['keywords'] ) as $kw ) {
		foreach ( $places as $p ) {
			// "United States (online only)" → search "online <keyword>" there and keep online events only.
			$ol = (bool) preg_match( '/\(\s*online( only)?\s*\)/i', $p );
			$p  = trim( preg_replace( '/\(\s*online( only)?\s*\)/i', '', $p ) );
			$q[] = array( 'kw' => $kw, 'q' => ( $ol ? 'online ' . $kw : $kw ) . ( $p ? ' in ' . $p : '' ), 'place' => $p, 'online_only' => $ol );
		}
	}
	return $q;
}

function awd_gi_runs_per_month( $freq ) {
	return array( 'daily' => 30, 'twicedaily' => 60, 'weekly' => 4, 'awd_3days' => 10 )[ $freq ] ?? 0;
}

add_filter( 'cron_schedules', function ( $s ) {
	$s['awd_3days'] = array( 'interval' => 3 * DAY_IN_SECONDS, 'display' => 'Every 3 days' );
	return $s;
} );

/** Searches used this calendar month (counted by the plugin, including tests). */
function awd_gi_used() {
	$u = get_option( 'awd_gi_used', array() );
	return ( $u['month'] ?? '' ) === gmdate( 'Y-m' ) ? (int) $u['n'] : 0;
}
function awd_gi_count( $n ) {
	update_option( 'awd_gi_used', array( 'month' => gmdate( 'Y-m' ), 'n' => awd_gi_used() + (int) $n ), false );
}

/* ---------- schedule ---------- */

function awd_gi_reschedule( $freq ) {
	wp_clear_scheduled_hook( AWD_GI_HOOK );
	if ( in_array( $freq, array( 'daily', 'twicedaily', 'weekly', 'awd_3days' ), true ) ) {
		wp_schedule_event( time() + ( in_array( $freq, array( 'weekly', 'awd_3days' ), true ) ? DAY_IN_SECONDS : HOUR_IN_SECONDS ), $freq, AWD_GI_HOOK );
	}
}
add_action( AWD_GI_HOOK, function () {
	awd_gi_run( false );
} );

/* ---------- SerpApi ---------- */

function awd_gi_search( $key, $q, $place, &$debug = null ) {
	return awd_gi_search_once( $key, $q, $place, $debug );
}

function awd_gi_search_once( $key, $q, $place, &$debug = null ) {
	$args = array( 'engine' => 'google_events', 'q' => $q, 'api_key' => $key, 'output' => 'json' );
	if ( $place ) {
		$args['location'] = $place;
	}
	$r = wp_remote_get( add_query_arg( array_map( 'rawurlencode', $args ), 'https://serpapi.com/search.json' ), array( 'timeout' => 45 ) );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$body = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( ! is_array( $body ) ) {
		return new WP_Error( 'bad', 'SerpApi returned HTTP ' . wp_remote_retrieve_response_code( $r ) );
	}
	$debug[] = ( $place ? 'location=' . $place : 'no location' ) . ' → ' . ( ! empty( $body['error'] ) ? $body['error'] : count( (array) ( $body['events_results'] ?? array() ) ) . ' results' )
		. ( ! empty( $body['search_metadata']['google_events_url'] ) ? ' · ' . $body['search_metadata']['google_events_url'] : '' );
	if ( ! empty( $body['error'] ) ) {
		// "Google hasn't returned any results" is not a failure, just an empty search.
		return false !== stripos( $body['error'], "hasn't returned any results" ) ? array() : new WP_Error( 'api', $body['error'] );
	}
	return isset( $body['events_results'] ) && is_array( $body['events_results'] ) ? $body['events_results'] : array();
}

/* ---------- date parsing ---------- */

/** Parse Google's "when" text into start/end timestamps (site time). Returns null if no date. */
function awd_gi_parse_when( $when, $start_date = '' ) {
	$when = str_replace( array( "\u{2013}", "\u{2014}", "\u{202f}", "\u{a0}" ), array( '-', '-', ' ', ' ' ), (string) $when );
	$mon  = '(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Sept|Oct|Nov|Dec)[a-z]*\.?';
	if ( ! preg_match_all( '/' . $mon . '\s+(\d{1,2})(?:,?\s+(\d{4}))?/i', $when, $dm, PREG_SET_ORDER ) ) {
		if ( ! preg_match_all( '/' . $mon . '\s+(\d{1,2})/i', (string) $start_date, $dm, PREG_SET_ORDER ) ) {
			return null;
		}
	}
	$tz    = wp_timezone();
	$now   = new DateTimeImmutable( 'now', $tz );
	$mk    = function ( $m ) use ( $tz, $now ) {
		$y = ! empty( $m[3] ) ? (int) $m[3] : (int) $now->format( 'Y' );
		$d = DateTimeImmutable::createFromFormat( '!M j Y', substr( ucfirst( strtolower( $m[1] ) ), 0, 3 ) . ' ' . (int) $m[2] . ' ' . $y, $tz );
		if ( $d && empty( $m[3] ) && $d < $now->modify( '-45 days' ) ) {
			$d = $d->modify( '+1 year' ); // "Jan 10" seen in December means next year.
		}
		return $d;
	};
	$sd = $mk( $dm[0] );
	if ( ! $sd ) {
		return null;
	}
	$ed = isset( $dm[1] ) ? $mk( $dm[1] ) : $sd;
	if ( ! $ed || $ed < $sd ) {
		$ed = $sd;
	}
	// Times: "7 - 9 PM", "10:00 AM - 1:30 PM", "8:30 PM".
	preg_match_all( '/\b(\d{1,2})(?::(\d{2}))?\s*(am|pm)?\b(?=\s*(?:-|am|pm|$|[A-Z]{2,4}\b|,))/i', preg_replace( '/' . $mon . '\s+\d{1,2}(,?\s+\d{4})?/i', ' ', $when ), $tm, PREG_SET_ORDER );
	$times = array();
	foreach ( $tm as $t ) {
		if ( (int) $t[1] > 23 || ( empty( $t[3] ) && empty( $t[2] ) ) && ! preg_match( '/\d\s*-\s*\d/', $when ) ) {
			continue;
		}
		$times[] = array( (int) $t[1], isset( $t[2] ) && '' !== $t[2] ? (int) $t[2] : 0, strtolower( $t[3] ?? '' ) );
	}
	$times = array_slice( $times, 0, 2 );
	if ( isset( $times[1] ) && ! $times[0][2] ) {
		$times[0][2] = $times[1][2];
	}
	$h24 = function ( $t ) {
		$h = $t[0];
		if ( 'pm' === $t[2] && $h < 12 ) {
			$h += 12;
		} elseif ( 'am' === $t[2] && 12 === $h ) {
			$h = 0;
		}
		return array( $h, $t[1] );
	};
	if ( ! $times || ! array_filter( $times, function ( $t ) {
		return '' !== $t[2] || $t[1];
	} ) ) {
		return array( 'start' => $sd, 'end' => $ed, 'allday' => true );
	}
	list( $h, $m ) = $h24( $times[0] );
	$start         = $sd->setTime( $h, $m );
	if ( isset( $times[1] ) ) {
		list( $h, $m ) = $h24( $times[1] );
		$end           = $ed->setTime( $h, $m );
		if ( $end <= $start ) {
			$end = $start->modify( '+2 hours' );
		}
	} else {
		$end = $ed > $sd ? $ed->setTime( 17, 0 ) : $start->modify( '+2 hours' );
	}
	return array( 'start' => $start, 'end' => $end, 'allday' => false );
}

/* ---------- time zones ---------- */

/** Best-guess IANA time zone for an event from the searched place and its address. */
function awd_gi_tz( $place, $addr ) {
	$t = ' ' . $addr . ' ' . $place . ' ';
	$us = array(
		'America/Los_Angeles' => array( 'CA', 'WA', 'OR', 'NV' ),
		'America/Denver'      => array( 'CO', 'UT', 'NM', 'MT', 'WY', 'ID' ),
		'America/Phoenix'     => array( 'AZ' ),
		'America/Chicago'     => array( 'TX', 'IL', 'MN', 'WI', 'MO', 'IA', 'LA', 'OK', 'KS', 'NE', 'AL', 'MS', 'AR', 'TN', 'SD', 'ND' ),
		'America/Anchorage'   => array( 'AK' ),
		'Pacific/Honolulu'    => array( 'HI' ),
	);
	if ( preg_match( '/,\s*([A-Z]{2})(?:\s+\d{5})?\s*(?:,|$|\s)/', $addr, $m ) ) {
		foreach ( $us as $tz => $states ) {
			if ( in_array( $m[1], $states, true ) ) {
				return $tz;
			}
		}
		if ( preg_match( '/united states|usa/i', $place ) ) {
			return 'America/New_York';
		}
	}
	$map = array(
		'united kingdom|england|scotland|wales|london|northern ireland|belfast' => 'Europe/London',
		'ireland|dublin|cork|galway|limerick'                                    => 'Europe/Dublin',
		'united states|usa'                                                      => 'America/New_York',
		'canada'                                                                 => 'America/Toronto',
		'australia'                                                              => 'Australia/Sydney',
		'new zealand'                                                            => 'Pacific/Auckland',
		'poland'                                                                 => 'Europe/Warsaw',
		'germany'                                                                => 'Europe/Berlin',
		'netherlands'                                                            => 'Europe/Amsterdam',
		'spain'                                                                  => 'Europe/Madrid',
		'portugal'                                                               => 'Europe/Lisbon',
		'france'                                                                 => 'Europe/Paris',
		'italy'                                                                  => 'Europe/Rome',
		'sweden'                                                                 => 'Europe/Stockholm',
		'denmark'                                                                => 'Europe/Copenhagen',
		'norway'                                                                 => 'Europe/Oslo',
	);
	foreach ( $map as $re => $tz ) {
		if ( preg_match( '/' . $re . '/i', $t ) ) {
			return $tz;
		}
	}
	return wp_timezone_string();
}

/* ---------- import ---------- */

/** Words that make an event relevant to a wellbeing directory (stems). */
function awd_gi_topic_words( $keywords ) {
	$base = array( 'yoga', 'meditat', 'breath', 'sound bath', 'sound heal', 'sound journey', 'gong', 'reiki', 'heal', 'holistic', 'mindful', 'wellness', 'wellbeing', 'well-being', 'retreat', 'pilates', 'qigong', 'qi gong', 'tai chi', 'cacao', 'kirtan', 'chakra', 'spiritual', 'ecstatic dance', 'sauna', 'reflexolog', 'massage', 'ayurved', 'nidra', 'somatic', 'kundalini', 'crystal', 'energy', 'self-care', 'self care', 'stress', 'relax', 'womb', 'moon circle', 'women\'s circle', 'mens circle', 'men\'s circle', 'shaman', 'hypno', 'nutrition', 'forest bathing', 'cold water', 'wim hof' );
	foreach ( awd_gi_lines( $keywords ) as $k ) {
		$base[] = strtolower( rtrim( $k, 's' ) );
	}
	return array_unique( $base );
}

function awd_gi_relevant( $text, $words ) {
	$text = strtolower( $text );
	foreach ( $words as $w ) {
		if ( strlen( $w ) > 2 && false !== strpos( $text, $w ) ) {
			return true;
		}
	}
	return false;
}

function awd_gi_key( $title, $date ) {
	return md5( strtolower( preg_replace( '/[^a-z0-9]+/i', '', $title ) ) . '|' . $date );
}

function awd_gi_exists( $key, $title, $date ) {
	$q = get_posts( array( 'post_type' => 'tribe_events', 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => 1, 'meta_key' => '_awd_import_key', 'meta_value' => $key ) );
	if ( $q ) {
		return true;
	}
	// Same title on the same day from any source (member-submitted, manual, Eventbrite…).
	global $wpdb;
	return (bool) $wpdb->get_var( $wpdb->prepare(
		"SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_EventStartDate'
		 WHERE p.post_type = 'tribe_events' AND p.post_status NOT IN ('trash','auto-draft') AND p.post_title = %s AND m.meta_value LIKE %s LIMIT 1",
		$title,
		$wpdb->esc_like( $date ) . '%'
	) );
}

function awd_gi_category( $kw, $title, $default ) {
	if ( ! taxonomy_exists( 'tribe_events_cat' ) ) {
		return 0;
	}
	$hay   = strtolower( $kw . ' ' . $title );
	$best  = 0;
	$blen  = 0;
	$terms = get_terms( array( 'taxonomy' => 'tribe_events_cat', 'hide_empty' => false ) );
	foreach ( is_array( $terms ) ? $terms : array() as $t ) {
		foreach ( array_filter( array_map( 'trim', preg_split( '/[&,\/]| and /i', strtolower( $t->name ) ) ) ) as $w ) {
			$stem = rtrim( $w, 's' );
			if ( strlen( $stem ) > 3 && false !== strpos( $hay, $stem ) && strlen( $stem ) > $blen ) {
				$best = $t->term_id;
				$blen = strlen( $stem );
			}
		}
	}
	return $best ? $best : (int) $default;
}

function awd_gi_summary( $e, $when, $where, $kw ) {
	$type  = ! empty( $e['type'] ) ? $e['type'] : '';
	$date  = $when['start']->format( 'l j F Y' ) . ( $when['allday'] ? '' : ', ' . $when['start']->format( 'g:i a' ) );
	if ( ! $when['allday'] && ! empty( $when['end'] ) && $when['end'] > $when['start'] ) {
		$date .= $when['end']->format( 'Ymd' ) === $when['start']->format( 'Ymd' ) ? ' – ' . $when['end']->format( 'g:i a' ) : ' – ' . $when['end']->format( 'l j F Y, g:i a' );
	}
	$venue = ! empty( $e['venue']['name'] ) ? $e['venue']['name'] : $where;
	$p1    = sprintf(
		'<strong>%s</strong> is %s%s on %s.',
		esc_html( $e['title'] ),
		$type ? 'a ' . esc_html( strtolower( $type ) ) : 'a ' . esc_html( $kw ) . ' event',
		$venue ? ' at ' . esc_html( $venue ) : '',
		esc_html( $date )
	);
	$out = '<p>' . $p1 . '</p>';

	// The organiser's own description, as Google shows it.
	$desc = trim( html_entity_decode( wp_strip_all_tags( (string) ( $e['description'] ?? '' ) ), ENT_QUOTES, 'UTF-8' ) );
	$desc = preg_replace( '/\s*(\.\.\.|…)$/u', '…', $desc );
	if ( mb_strlen( $desc ) >= 40 && false === stripos( $desc, $e['title'] . ' is a' ) ) {
		$out .= '<p><strong>About this event:</strong> ' . esc_html( $desc ) . '</p>';
	}

	// Where: the full address Google gives (venue, street, town).
	$addr = array_filter( array_map( 'trim', (array) ( $e['address'] ?? array() ) ) );
	if ( $addr ) {
		$out .= '<p><strong>Where:</strong> ' . esc_html( implode( ', ', array_unique( $addr ) ) ) . '</p>';
	}

	// Tickets and information: the organiser's or ticket sites, not a Google search.
	$srcs = array();
	foreach ( (array) ( $e['ticket_info'] ?? array() ) as $t ) {
		if ( ! empty( $t['source'] ) && ! empty( $t['link'] ) && false === strpos( $t['link'], 'google.' ) ) {
			$srcs[ $t['source'] ] = $t['source'];
		}
	}
	if ( ! empty( $e['price'] ) ) {
		$out .= '<p><strong>Price:</strong> ' . esc_html( $e['price'] ) . '</p>';
	}
	if ( $srcs ) {
		$out .= '<p><strong>Tickets and details:</strong> ' . esc_html( implode( ', ', array_slice( $srcs, 0, 4 ) ) ) . ' (use the Book / more info button).</p>';
	}

	// What to expect: a short, general note about this kind of event.
	$topic = awd_gi_topic_text( strtolower( $type . ' ' . $e['title'] . ' ' . $kw ) );
	if ( $topic ) {
		$out .= '<p><strong>What to expect:</strong> ' . esc_html( $topic ) . '</p>';
	}

	$p2      = 'The event is run by an independent organiser. Use the <em>Book / more info</em> button to see the full programme, price and booking on the organiser\'s own page — and check the details there before you travel.';
	$p3      = 'Are you the organiser? <a href="/add-events/">Add your events to Awenly Circle</a> or <a href="/contact/">contact us</a> to update or remove this listing.';
	return $out . '<p>' . $p2 . '</p><p>' . $p3 . '</p>';
}

/** A short, neutral description of the kind of event, chosen from the type, title and search keyword. */
function awd_gi_topic_text( $text ) {
	$topics = array(
		'/sound bath|sound healing|sound journey|gong|singing bowl|harp|crystal bowl|sonic/' => 'Sound baths and sound journeys are usually done lying down or seated, eyes closed, while the facilitator plays instruments such as gongs, singing bowls or harp. Many people find the sound helps the body relax and the mind settle. Bring something comfortable to lie on, a blanket and a pillow unless the organiser provides them, and wear warm, loose clothing.',
		'/breathwork|breath work|holotropic|pranayama/' => 'A breathwork session guides you through breathing patterns, often with music, followed by a period of rest. People come for relaxation, stress relief and emotional release. Sessions suit most people, but anyone who is pregnant or has heart, blood pressure or mental health conditions should check with the organiser first.',
		'/reiki|energy healing|pranic|healing circle|healing share/' => 'Reiki and energy healing sessions are gentle and hands-off or light-touch: you rest fully clothed while the practitioner works with the body\'s energy. Group events often include a short talk, a meditation and time for questions. No experience is needed.',
		'/retreat/' => 'A retreat gives you time away from daily routine, usually combining practices such as yoga, meditation or walks in nature with rest, good food and quiet time. Check with the organiser what is included — accommodation, meals, what to bring — and the level of experience expected.',
		'/yoga|vinyasa|hatha|yin\b|kundalini|asana/' => 'Yoga classes combine movement, breathing and relaxation, and most are open to beginners unless stated otherwise. Wear comfortable clothing and bring a mat and water if you have them; tell the teacher about any injuries before the class starts.',
		'/tai chi|qigong|qi gong/' => 'Tai chi and qigong use slow, flowing movements with relaxed breathing. They are gentle on the joints and suitable for most ages and fitness levels. Wear loose clothing and flat, comfortable shoes.',
		'/meditation|mindful|mindfulness|buddhist|dharma|heartfulness/' => 'Meditation and mindfulness sessions usually include guided practice, some silent sitting and often a short talk. You can sit on a chair or a cushion, and no previous experience is needed. Arrive a few minutes early so the session can start quietly.',
		'/cacao|ceremony|shaman|drum|moon|solstice|equinox/' => 'Ceremonies and circles bring a group together for ritual, intention setting, music or meditation, often marking a full or new moon or a seasonal festival. Expect a welcoming, informal atmosphere; the organiser will explain each part as you go.',
		'/dance|ecstatic|5rhythms|movement/' => 'Conscious and ecstatic dance events are free-form: you move to music in your own way, without steps to learn and usually without alcohol or talking on the dance floor. Wear comfortable clothes and bring water.',
		'/workshop|course|training|class/' => 'This is a guided, practical session where you learn and practise with the facilitator and a small group. Check the organiser\'s page for the full programme, what to bring and whether any experience is needed.',
	);
	foreach ( $topics as $re => $t ) {
		if ( preg_match( $re, $text ) ) {
			return $t;
		}
	}
	return '';
}

function awd_gi_link( $e ) {
	foreach ( (array) ( $e['ticket_info'] ?? array() ) as $t ) {
		if ( ! empty( $t['link'] ) && 'tickets' === ( $t['link_type'] ?? '' ) ) {
			return $t['link'];
		}
	}
	foreach ( (array) ( $e['ticket_info'] ?? array() ) as $t ) {
		if ( ! empty( $t['link'] ) ) {
			return $t['link'];
		}
	}
	if ( ! empty( $e['link'] ) ) {
		return $e['link'];
	}
	if ( ! empty( $e['event_location_map']['link'] ) && empty( $e['venue']['link'] ) ) {
		return $e['event_location_map']['link'];
	}
	// Last resort: a Google search for the event, which shows Google's own event card with the organiser's links.
	return 'https://www.google.com/search?q=' . rawurlencode( trim( ( $e['title'] ?? '' ) . ' ' . ( $e['venue']['name'] ?? ( $e['address'][0] ?? '' ) ) ) ) . '&ibp=htl;events';
}

/**
 * Run the import. $dry = true returns what would be imported without saving (uses the first query only).
 */
function awd_gi_run( $dry = false ) {
	$o   = awd_gi_get();
	$log = array( 'time' => time(), 'dry' => $dry, 'searches' => 0, 'found' => 0, 'new' => 0, 'skipped' => 0, 'errors' => array(), 'items' => array() );
	if ( ! $o['key'] ) {
		$log['errors'][] = 'No SerpApi key saved.';
		return $log;
	}
	if ( ! function_exists( 'tribe_create_event' ) ) {
		$log['errors'][] = 'The Events Calendar is not active.';
		return $log;
	}
	if ( ! $dry && get_transient( 'awd_gi_lock' ) ) {
		$log['errors'][] = 'An import is already running.';
		return $log;
	}
	if ( ! $dry ) {
		set_transient( 'awd_gi_lock', 1, 15 * MINUTE_IN_SECONDS );
	}
	$queries = awd_gi_queries( $o );
	if ( $dry ) {
		$queries = array_slice( $queries, 0, 1 );
	}
	$seen  = array();
	$words = awd_gi_topic_words( $o['keywords'] );
	$today = new DateTimeImmutable( 'today', wp_timezone() );
	foreach ( $queries as $qq ) {
		if ( ! $dry && $log['new'] >= (int) $o['max_new'] ) {
			break;
		}
		if ( awd_gi_used() >= (int) $o['limit'] ) {
			$log['errors'][] = 'Monthly search limit (' . (int) $o['limit'] . ') reached — the import continues next month.';
			break;
		}
		$dbg = array();
		$res = awd_gi_search( $o['key'], $qq['q'], $qq['place'], $dbg );
		$log['searches'] += count( $dbg );
		awd_gi_count( count( $dbg ) );
		if ( $dry ) {
			$log['debug'] = array_merge( $log['debug'] ?? array(), array_map( function ( $d ) use ( $qq ) {
				return '"' . $qq['q'] . '" ' . $d;
			}, $dbg ) );
		}
		if ( is_wp_error( $res ) ) {
			$log['errors'][] = $qq['q'] . ': ' . $res->get_error_message();
			if ( preg_match( '/run out|invalid api key|limit/i', $res->get_error_message() ) ) {
				break;
			}
			continue;
		}
		foreach ( $res as $e ) {
			if ( empty( $e['title'] ) ) {
				continue;
			}
			$log['found']++;
			$title = trim( wp_strip_all_tags( $e['title'] ) );
			$when  = awd_gi_parse_when( $e['date']['when'] ?? '', $e['date']['start_date'] ?? '' );
			$addr  = implode( ', ', array_filter( array_map( 'trim', (array) ( $e['address'] ?? array() ) ) ) );
			$is_ol = (bool) preg_match( '/\b(online|virtual|zoom)\b/i', $title . ' ' . $addr );
			$why   = '';
			if ( ! $when ) {
				$why = 'no date';
			} elseif ( $when['start'] < $today ) {
				$why = 'in the past';
			} elseif ( ! empty( $qq['online_only'] ) && ! $is_ol ) {
				$why = 'in person (online only for this country)';
			} elseif ( $is_ol && ! $o['online'] && empty( $qq['online_only'] ) ) {
				$why = 'online event';
			} elseif ( ! awd_gi_relevant( $title . ' ' . ( $e['type'] ?? '' ) . ' ' . ( $e['description'] ?? '' ), $words ) ) {
				$why = 'not a wellbeing event';
			}
			$date = $when ? $when['start']->format( 'Y-m-d' ) : '';
			$key  = awd_gi_key( $title, $date );
			if ( ! $why && ( isset( $seen[ $key ] ) || awd_gi_exists( $key, $title, $date ) ) ) {
				$why = 'already on the site';
			}
			$seen[ $key ] = 1;
			$item         = array( 'title' => $title, 'when' => $e['date']['when'] ?? '', 'where' => $addr, 'link' => awd_gi_link( $e ), 'query' => $qq['q'] );
			if ( $why || $dry || $log['new'] >= (int) $o['max_new'] ) {
				$item['status'] = $why ? $why : ( $dry ? 'would import' : 'limit reached' );
				$log['skipped'] += $why ? 1 : 0;
				$log['items'][]  = $item;
				if ( $dry && ! $why ) {
					$log['new']++;
				}
				continue;
			}
			$args = array(
				'post_title'       => mb_substr( $title, 0, 140 ),
				'post_content'     => awd_gi_summary( $e, $when, $addr, $qq['kw'] ),
				'post_status'      => 'publish' === $o['status'] ? 'publish' : 'draft',
				'post_author'      => get_current_user_id() ? get_current_user_id() : (int) ( get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] ?? 1 ),
				'EventStartDate'   => $when['start']->format( 'Y-m-d' ),
				'EventEndDate'     => $when['end']->format( 'Y-m-d' ),
				'EventURL'         => esc_url_raw( $item['link'] ),
				'EventCost'        => $e['price'] ?? '',
				'EventTimezone'    => awd_gi_tz( $qq['place'], $addr ),
			);
			if ( $when['allday'] ) {
				$args['EventAllDay'] = 'yes';
			} else {
				$args += array(
					'EventStartHour'   => $when['start']->format( 'H' ),
					'EventStartMinute' => $when['start']->format( 'i' ),
					'EventEndHour'     => $when['end']->format( 'H' ),
					'EventEndMinute'   => $when['end']->format( 'i' ),
				);
			}
			$id = tribe_create_event( $args );
			if ( ! $id || is_wp_error( $id ) ) {
				$log['errors'][] = 'Could not save "' . $title . '"';
				continue;
			}
			update_post_meta( $id, '_awenly_event_location', $is_ol ? 'Online' . ( $addr ? ' · ' . $addr : '' ) : $addr );
			update_post_meta( $id, '_EventURL', esc_url_raw( $item['link'] ) );
			update_post_meta( $id, '_awd_import_raw', wp_slash( wp_json_encode( array_intersect_key( $e, array_flip( array( 'title', 'date', 'address', 'link', 'ticket_info', 'venue', 'type', 'description', 'price' ) ) ) ) ) );
			update_post_meta( $id, '_awd_imported', 'google' );
			update_post_meta( $id, '_awd_import_key', $key );
			update_post_meta( $id, '_awd_import_query', $qq['q'] );
			update_post_meta( $id, 'rank_math_description', mb_substr( wp_strip_all_tags( sprintf( '%s — %s%s. Find details and tickets on Awenly Circle, the wellbeing events directory.', $title, $when['start']->format( 'j M Y' ), $addr ? ', ' . $addr : '' ) ), 0, 158 ) );
			$cat = awd_gi_category( $qq['kw'], $title, $o['cat'] );
			if ( $cat ) {
				wp_set_object_terms( $id, array( $cat ), 'tribe_events_cat' );
			}
			if ( $o['images'] && ! empty( $e['thumbnail'] ) ) {
				require_once ABSPATH . 'wp-admin/includes/media.php';
				require_once ABSPATH . 'wp-admin/includes/file.php';
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$att = media_sideload_image( $e['thumbnail'], $id, $title, 'id' );
				if ( ! is_wp_error( $att ) ) {
					set_post_thumbnail( $id, $att );
				}
			}
			$item['status'] = 'imported';
			$item['id']     = $id;
			$log['items'][] = $item;
			$log['new']++;
		}
	}
	if ( ! $dry ) {
		delete_transient( 'awd_gi_lock' );
		$hist = get_option( AWD_GI_LOG, array() );
		$keep = $log;
		$keep['items'] = array_slice( array_values( array_filter( $log['items'], function ( $i ) {
			return 'imported' === $i['status'];
		} ) ), 0, 50 );
		array_unshift( $hist, $keep );
		update_option( AWD_GI_LOG, array_slice( $hist, 0, 15 ), false );
		awd_gi_cleanup();
	}
	return $log;
}

/** Bin imported events that have ended (published ones only when auto-remove is on). */
function awd_gi_cleanup() {
	$o   = awd_gi_get();
	$old = get_posts( array(
		'post_type'      => 'tribe_events',
		'post_status'    => $o['autodel'] ? array( 'publish', 'draft', 'pending' ) : array( 'draft' ),
		'fields'         => 'ids',
		'posts_per_page' => 100,
		'meta_query'     => array(
			array( 'key' => '_awd_imported', 'value' => 'google' ),
			array( 'key' => '_EventEndDate', 'value' => current_time( 'mysql' ), 'compare' => '<', 'type' => 'DATETIME' ),
		),
	) );
	foreach ( $old as $id ) {
		wp_trash_post( $id );
	}
}

/* ---------- admin page ---------- */

add_action( 'admin_menu', function () {
	if ( ! post_type_exists( 'tribe_events' ) ) {
		return;
	}
	add_submenu_page( 'edit.php?post_type=tribe_events', 'Import from Google', 'Import from Google', 'manage_options', 'awd-gimport', 'awd_gi_page' );
}, 30 );

add_action( 'admin_post_awd_gimport', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'awd_gimport' );
	$o   = awd_gi_get();
	$in  = wp_unslash( $_POST );
	$key = trim( sanitize_text_field( $in['key'] ?? '' ) );
	if ( $key && false === strpos( $key, '•' ) ) {
		$o['key'] = $key;
	}
	if ( ! empty( $in['forget_key'] ) ) {
		$o['key'] = '';
	}
	$o['keywords'] = implode( "\n", array_slice( awd_gi_lines( sanitize_textarea_field( $in['keywords'] ?? '' ) ), 0, 40 ) );
	$o['country']  = implode( "\n", array_slice( awd_gi_lines( sanitize_textarea_field( $in['country'] ?? '' ) ), 0, 10 ) );
	$o['cities']   = implode( "\n", array_slice( awd_gi_lines( sanitize_textarea_field( $in['cities'] ?? '' ) ), 0, 20 ) );
	$o['status']   = 'publish' === ( $in['status'] ?? '' ) ? 'publish' : 'draft';
	$o['freq']     = in_array( $in['freq'] ?? '', array( 'off', 'daily', 'twicedaily', 'weekly', 'awd_3days' ), true ) ? $in['freq'] : 'off';
	$o['limit']    = max( 1, min( 100000, (int) ( $in['limit'] ?? 200 ) ) );
	$o['max_new']  = max( 1, min( 100, (int) ( $in['max_new'] ?? 20 ) ) );
	$o['cat']      = (int) ( $in['cat'] ?? 0 );
	$o['online']   = empty( $in['online'] ) ? 0 : 1;
	$o['images']   = empty( $in['images'] ) ? 0 : 1;
	$o['autodel']  = empty( $in['autodel'] ) ? 0 : 1;
	$prev_freq = awd_gi_get()['freq'];
	update_option( AWD_GI_OPT, $o, false );
	if ( $prev_freq !== $o['freq'] || ( 'off' !== $o['freq'] && ! wp_next_scheduled( AWD_GI_HOOK ) ) ) {
		awd_gi_reschedule( $o['freq'] );
	}
	$msg = 'saved';
	if ( ! empty( $in['do'] ) && in_array( $in['do'], array( 'test', 'run' ), true ) ) {
		set_transient( 'awd_gi_result_' . get_current_user_id(), awd_gi_run( 'test' === $in['do'] ), 10 * MINUTE_IN_SECONDS );
		$msg = $in['do'];
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=tribe_events&page=awd-gimport&msg=' . $msg ) );
	exit;
} );

function awd_gi_page() {
	$o       = awd_gi_get();
	$queries = awd_gi_queries( $o );
	$per_run = count( $queries );
	$month   = $per_run * awd_gi_runs_per_month( $o['freq'] );
	$result  = get_transient( 'awd_gi_result_' . get_current_user_id() );
	delete_transient( 'awd_gi_result_' . get_current_user_id() );
	$waiting = (int) ( new WP_Query( array( 'post_type' => 'tribe_events', 'post_status' => 'draft', 'meta_key' => '_awd_imported', 'meta_value' => 'google', 'fields' => 'ids', 'posts_per_page' => 1 ) ) )->found_posts;
	$cats    = taxonomy_exists( 'tribe_events_cat' ) ? get_terms( array( 'taxonomy' => 'tribe_events_cat', 'hide_empty' => false ) ) : array();
	$next    = wp_next_scheduled( AWD_GI_HOOK );
	$hist    = get_option( AWD_GI_LOG, array() );
	$msg     = sanitize_key( $_GET['msg'] ?? '' );
	?>
	<div class="wrap">
		<h1>Import events from Google</h1>
		<p style="max-width:780px">Searches Google's events listings for each <strong>keyword</strong> in each <strong>country</strong> (or each city), and adds new upcoming events to the calendar with a short summary and a <em>Book / more info</em> link to the organiser. Events already on the site, past events and duplicates are skipped. Uses <a href="https://serpapi.com/google-events-api" target="_blank" rel="noopener">SerpApi</a> — check your plan's monthly searches and set the limit below.</p>
		<?php if ( 'saved' === $msg ) : ?><div class="notice notice-success is-dismissible"><p>Settings saved.</p></div><?php endif; ?>
		<?php if ( $waiting ) : ?>
			<div class="notice notice-info"><p><strong><?php echo (int) $waiting; ?></strong> imported events are waiting as drafts. <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=tribe_events&post_status=draft' ) ); ?>">Review and publish them</a>.</p></div>
		<?php endif; ?>
		<?php if ( $result ) : ?>
			<div class="notice <?php echo $result['errors'] ? 'notice-warning' : 'notice-success'; ?>">
				<p><strong><?php echo $result['dry'] ? 'Test search (nothing saved)' : 'Import finished'; ?>:</strong>
				<?php printf( '%d searches, %d events found, %d %s, %d skipped.', (int) $result['searches'], (int) $result['found'], (int) $result['new'], $result['dry'] ? 'would be imported' : 'imported', (int) $result['skipped'] ); ?></p>
				<?php foreach ( (array) ( $result['debug'] ?? array() ) as $dl ) : ?><p style="font-family:monospace;font-size:12px;color:#50575e;word-break:break-all"><?php echo esc_html( $dl ); ?></p><?php endforeach; ?>
				<?php foreach ( $result['errors'] as $er ) : ?><p style="color:#b32d2e"><?php echo esc_html( $er ); ?></p><?php endforeach; ?>
				<?php if ( $result['items'] ) : ?>
					<table class="widefat striped" style="margin:8px 0 12px"><thead><tr><th>Event</th><th>When</th><th>Where</th><th>Result</th></tr></thead><tbody>
					<?php foreach ( array_slice( $result['items'], 0, 60 ) as $it ) : ?>
						<tr><td><?php echo ! empty( $it['id'] ) ? '<a href="' . esc_url( get_edit_post_link( $it['id'] ) ) . '">' . esc_html( $it['title'] ) . '</a>' : ( $it['link'] ? '<a href="' . esc_url( $it['link'] ) . '" target="_blank" rel="noopener">' . esc_html( $it['title'] ) . '</a>' : esc_html( $it['title'] ) ); ?></td>
						<td><?php echo esc_html( $it['when'] ); ?></td><td><?php echo esc_html( $it['where'] ); ?></td><td><?php echo esc_html( $it['status'] ); ?></td></tr>
					<?php endforeach; ?>
					</tbody></table>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="awd_gimport">
			<?php wp_nonce_field( 'awd_gimport' ); ?>
			<table class="form-table" role="presentation">
				<tr><th><label for="gi-key">SerpApi key</label></th><td>
					<input id="gi-key" name="key" type="password" class="regular-text" autocomplete="off" value="<?php echo $o['key'] ? esc_attr( str_repeat( '•', 12 ) . substr( $o['key'], -4 ) ) : ''; ?>" placeholder="Paste your private API key">
					<?php if ( $o['key'] ) : ?><label style="margin-left:10px"><input type="checkbox" name="forget_key" value="1"> remove key</label><?php endif; ?>
					<p class="description">Free account at <a href="https://serpapi.com/users/sign_up" target="_blank" rel="noopener">serpapi.com</a> → Dashboard → <em>Your Private API Key</em>.</p>
				</td></tr>
				<tr><th><label for="gi-kw">Keywords</label></th><td>
					<textarea id="gi-kw" name="keywords" rows="7" class="large-text" style="max-width:420px"><?php echo esc_textarea( $o['keywords'] ); ?></textarea>
					<p class="description">One per line, e.g. <code>sound bath</code>, <code>reiki</code>, <code>breathwork</code>. The matching event category is chosen automatically.</p>
				</td></tr>
				<tr><th><label for="gi-country">Countries</label></th><td>
					<textarea id="gi-country" name="country" rows="3" class="large-text" style="max-width:420px"><?php echo esc_textarea( $o['country'] ); ?></textarea>
					<p class="description">One per line, in English, e.g. <code>Ireland</code>, <code>United Kingdom</code>, <code>United States</code>. Add <code>(online only)</code> to import only online events from a country, e.g. <code>United States (online only)</code>. Each keyword is searched in each country. Event times use the event's local time zone.</p>
				</td></tr>
				<tr><th><label for="gi-cities">Cities <span style="font-weight:400">(optional)</span></label></th><td>
					<textarea id="gi-cities" name="cities" rows="4" class="large-text" style="max-width:420px" placeholder="Dublin&#10;Cork&#10;Galway"><?php echo esc_textarea( $o['cities'] ); ?></textarea>
					<p class="description">Leave empty to search the whole country. With cities, each keyword is searched in each city — more events, but more searches.</p>
				</td></tr>
				<tr><th>New events</th><td>
					<label><input type="radio" name="status" value="publish" <?php checked( 'publish', $o['status'] ); ?>> Publish automatically <em>(only events that match a wellbeing word)</em></label><br>
					<label><input type="radio" name="status" value="draft" <?php checked( 'draft', $o['status'] ); ?>> Save as drafts for me to approve</label><br>
					<label><input type="checkbox" name="autodel" value="1" <?php checked( 1, (int) $o['autodel'] ); ?>> Remove imported events automatically once they have ended <em>(their address redirects to the calendar)</em></label><br>
					<label style="display:inline-block;margin-top:6px">At most <input name="max_new" type="number" min="1" max="100" value="<?php echo (int) $o['max_new']; ?>" style="width:70px"> new events per run</label>
				</td></tr>
				<tr><th><label for="gi-cat">Fallback category</label></th><td>
					<select id="gi-cat" name="cat"><option value="0">— none —</option><?php foreach ( is_array( $cats ) ? $cats : array() as $c ) : ?><option value="<?php echo (int) $c->term_id; ?>" <?php selected( (int) $o['cat'], (int) $c->term_id ); ?>><?php echo esc_html( $c->name ); ?></option><?php endforeach; ?></select>
				</td></tr>
				<tr><th>Options</th><td>
					<label><input type="checkbox" name="online" value="1" <?php checked( 1, (int) $o['online'] ); ?>> Include online events</label><br>
					<label><input type="checkbox" name="images" value="1" <?php checked( 1, (int) $o['images'] ); ?>> Download the event thumbnail as the featured image</label>
					<p class="description">Off by default: thumbnails belong to the organisers and are small. Without one, the event shows the category artwork.</p>
				</td></tr>
				<tr><th><label for="gi-freq">Run automatically</label></th><td>
					<select id="gi-freq" name="freq">
						<?php foreach ( array( 'off' => 'Off — only when I click Import now', 'weekly' => 'Weekly', 'awd_3days' => 'Every 3 days', 'daily' => 'Daily', 'twicedaily' => 'Twice a day' ) as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $o['freq'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
					</select>
					<?php if ( $next ) : ?><span class="description" style="margin-left:8px">Next run: <?php echo esc_html( wp_date( 'D j M, H:i', $next ) ); ?></span><?php endif; ?>
					<p class="description" style="<?php echo $month > (int) $o['limit'] ? 'color:#b32d2e;font-weight:600' : ''; ?>">
						Each run uses <strong><?php echo (int) $per_run; ?></strong> searches<?php echo $month ? ' — about <strong>' . (int) $month . '</strong> a month' : ''; ?>.
						<?php echo $month > (int) $o['limit'] ? 'That is more than your monthly limit — the import will stop when the limit is reached.' : ''; ?>
					</p>
				</td></tr>
				<tr><th><label for="gi-limit">Monthly search limit</label></th><td>
					<input id="gi-limit" name="limit" type="number" min="1" value="<?php echo (int) $o['limit']; ?>" style="width:90px"> searches
					<span class="description" style="margin-left:8px">Used this month: <strong><?php echo (int) awd_gi_used(); ?></strong> (counted from 1.7.5). Imports pause when the limit is reached.</span>
				</td></tr>
			</table>
			<p>
				<button class="button button-primary" name="do" value="">Save settings</button>
				<button class="button" name="do" value="test" <?php disabled( ! $o['key'] ); ?> title="Runs the first search only and shows what would be imported. Uses 1 search.">Test (1 search, saves nothing)</button>
				<button class="button" name="do" value="run" <?php disabled( ! $o['key'] ); ?> onclick="return confirm('Run all <?php echo (int) $per_run; ?> searches now?')">Import now</button>
			</p>
		</form>

		<?php if ( $hist ) : ?>
			<h2>Recent imports</h2>
			<table class="widefat striped" style="max-width:780px"><thead><tr><th>When</th><th>Searches</th><th>Found</th><th>Imported</th><th>Problems</th></tr></thead><tbody>
			<?php foreach ( $hist as $h ) : ?>
				<tr><td><?php echo esc_html( wp_date( 'D j M, H:i', $h['time'] ) ); ?></td><td><?php echo (int) $h['searches']; ?></td><td><?php echo (int) $h['found']; ?></td><td><?php echo (int) $h['new']; ?></td><td><?php echo esc_html( implode( '; ', array_slice( $h['errors'], 0, 2 ) ) ); ?></td></tr>
			<?php endforeach; ?>
			</tbody></table>
		<?php endif; ?>
	</div>
	<?php
}

/* Show the source on the edit screen of imported events. */
add_action( 'post_submitbox_misc_actions', function ( $post ) {
	if ( 'tribe_events' === $post->post_type && 'google' === get_post_meta( $post->ID, '_awd_imported', true ) ) {
		echo '<div class="misc-pub-section">Imported from Google · <em>' . esc_html( get_post_meta( $post->ID, '_awd_import_query', true ) ) . '</em></div>';
	}
} );

/* One-time: tidy events imported before the relevance filter and link fix (1.7.3). */
add_action( 'init', function () {
	if ( (int) get_option( 'awd_gi_fix_v' ) >= 1 || get_transient( 'awd_gi_fix_lock' ) || ! post_type_exists( 'tribe_events' ) ) {
		return;
	}
	set_transient( 'awd_gi_fix_lock', 1, 5 * MINUTE_IN_SECONDS );
	update_option( 'awd_gi_fix_v', 1, false );
	$words = awd_gi_topic_words( awd_gi_get()['keywords'] );
	$ids   = get_posts( array( 'post_type' => 'tribe_events', 'post_status' => array( 'publish', 'draft' ), 'fields' => 'ids', 'posts_per_page' => 200, 'meta_key' => '_awd_imported', 'meta_value' => 'google' ) );
	foreach ( $ids as $id ) {
		$p = get_post( $id );
		if ( 'publish' === $p->post_status && ! awd_gi_relevant( $p->post_title, $words ) ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
		}
		if ( ! get_post_meta( $id, '_EventURL', true ) ) {
			$venue = '';
			if ( preg_match( '/ at (.+?) on [A-Z][a-z]+day /', wp_strip_all_tags( $p->post_content ), $m ) ) {
				$venue = $m[1];
			}
			update_post_meta( $id, '_EventURL', esc_url_raw( 'https://www.google.com/search?q=' . rawurlencode( trim( $p->post_title . ' ' . $venue ) ) . '&ibp=htl;events' ) );
		}
	}
	delete_transient( 'awd_gi_fix_lock' );
}, 30 );

/* Daily housekeeping, independent of the import schedule. */
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'awd_gi_cleanup_cron' ) ) {
		wp_schedule_event( strtotime( 'tomorrow 03:17' ), 'daily', 'awd_gi_cleanup_cron' );
	}
} );
add_action( 'awd_gi_cleanup_cron', 'awd_gi_cleanup' );

/* A removed event's address sends visitors (and Google) to the calendar instead of a 404. */
add_action( 'template_redirect', function () {
	if ( is_404() && preg_match( '#^/event/[^/]+/?$#', (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ) ) ) {
		wp_safe_redirect( home_url( '/events/' ), 301 );
		exit;
	}
}, 2 );

/* One-time (1.7.4): switch to fully automatic mode and bin the off-topic drafts. */
add_action( 'init', function () {
	if ( (int) get_option( 'awd_gi_fix_v' ) >= 2 || get_transient( 'awd_gi_fix_lock' ) || ! post_type_exists( 'tribe_events' ) || (int) get_option( 'awd_gi_fix_v' ) < 1 ) {
		return;
	}
	set_transient( 'awd_gi_fix_lock', 1, 5 * MINUTE_IN_SECONDS );
	update_option( 'awd_gi_fix_v', 2, false );
	$o            = awd_gi_get();
	$o['status']  = 'publish';
	$o['autodel'] = 1;
	update_option( AWD_GI_OPT, $o, false );
	$words = awd_gi_topic_words( $o['keywords'] );
	foreach ( get_posts( array( 'post_type' => 'tribe_events', 'post_status' => 'draft', 'fields' => 'ids', 'posts_per_page' => 200, 'meta_key' => '_awd_imported', 'meta_value' => 'google' ) ) as $id ) {
		if ( ! awd_gi_relevant( get_the_title( $id ), $words ) ) {
			wp_trash_post( $id );
		}
	}
	awd_gi_cleanup();
	delete_transient( 'awd_gi_fix_lock' );
}, 31 );

/* One-time (1.7.5): 200-search plan — every 3 days, a few more keywords. */
add_action( 'init', function () {
	if ( (int) get_option( 'awd_gi_fix_v' ) !== 2 || get_transient( 'awd_gi_fix_lock' ) ) {
		return;
	}
	update_option( 'awd_gi_fix_v', 3, false );
	$o          = awd_gi_get();
	$o['limit'] = 200;
	$kw         = awd_gi_lines( $o['keywords'] );
	foreach ( array( 'sound bath', 'reiki', 'retreat', 'pilates', 'qigong' ) as $k ) {
		if ( ! in_array( $k, $kw, true ) ) {
			$kw[] = $k;
		}
	}
	$o['keywords'] = implode( "\n", $kw );
	$o['freq']     = 'awd_3days';
	update_option( AWD_GI_OPT, $o, false );
	wp_clear_scheduled_hook( AWD_GI_HOOK );
	wp_schedule_event( time() + DAY_IN_SECONDS, 'awd_3days', AWD_GI_HOOK );
}, 32 );

/* One-time (1.7.6): Ireland + United Kingdom + United States, weekly. */
add_action( 'init', function () {
	if ( (int) get_option( 'awd_gi_fix_v' ) !== 3 || get_transient( 'awd_gi_fix_lock' ) ) {
		return;
	}
	update_option( 'awd_gi_fix_v', 4, false );
	$o            = awd_gi_get();
	$o['country'] = "Ireland\nUnited Kingdom\nUnited States";
	$o['cities']  = '';
	$o['freq']    = 'weekly';
	$o['max_new'] = max( 40, (int) $o['max_new'] );
	update_option( AWD_GI_OPT, $o, false );
	wp_clear_scheduled_hook( AWD_GI_HOOK );
	wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', AWD_GI_HOOK );
}, 33 );

/* One-time (1.7.7): United States online only. */
add_action( 'init', function () {
	if ( (int) get_option( 'awd_gi_fix_v' ) !== 4 || get_transient( 'awd_gi_fix_lock' ) ) {
		return;
	}
	update_option( 'awd_gi_fix_v', 5, false );
	$o            = awd_gi_get();
	$o['country'] = preg_replace( '/^United States\s*$/m', 'United States (online only)', $o['country'] );
	update_option( AWD_GI_OPT, $o, false );
}, 34 );

/* One-time (1.8.3): Google's events listings work per city, not per country — search cities. */
add_action( 'init', function () {
	if ( (int) get_option( 'awd_gi_fix_v' ) !== 5 || get_transient( 'awd_gi_fix_lock' ) ) {
		return;
	}
	update_option( 'awd_gi_fix_v', 6, false );
	$o             = awd_gi_get();
	$o['country']  = "Dublin, Ireland\nCork, Ireland\nGalway, Ireland\nLondon, United Kingdom\nUnited States (online only)";
	$o['cities']   = '';
	$o['keywords'] = "yoga\nmeditation\nsound bath\nbreathwork\nreiki\nretreat\nmindfulness\nholistic";
	$o['max_new']  = 80;
	$o['freq']     = 'weekly';
	update_option( AWD_GI_OPT, $o, false );
	wp_clear_scheduled_hook( AWD_GI_HOOK );
	wp_schedule_single_event( time() + 60, 'awd_gimport_once' );
	wp_schedule_event( time() + WEEK_IN_SECONDS, 'weekly', AWD_GI_HOOK );
}, 35 );
add_action( 'awd_gimport_once', function () {
	awd_gi_run( false );
} );

/* One-time (1.8.6): rebuild the text of imported events with the organiser's description, address and a "what to expect" note. */
add_action( 'init', function () {
	if ( ! post_type_exists( 'tribe_events' ) || (int) get_option( 'awd_gi_text_v' ) >= 1 || get_transient( 'awd_gi_text_lock' ) ) {
		return;
	}
	set_transient( 'awd_gi_text_lock', 1, 10 * MINUTE_IN_SECONDS );
	update_option( 'awd_gi_text_v', 1, false );
	$tz   = wp_timezone();
	$ids  = get_posts( array( 'post_type' => 'tribe_events', 'post_status' => array( 'publish', 'draft', 'future' ), 'fields' => 'ids', 'posts_per_page' => 500, 'meta_key' => '_awd_imported', 'meta_value' => 'google' ) );
	$done = 0;
	foreach ( $ids as $id ) {
		$c = (string) get_post_field( 'post_content', $id );
		if ( false === strpos( $c, 'run by an independent organiser' ) || false !== strpos( $c, 'What to expect:' ) || false !== strpos( $c, 'About this event:' ) ) {
			continue; // Edited by hand or already rebuilt.
		}
		$raw = json_decode( (string) get_post_meta( $id, '_awd_import_raw', true ), true );
		$sd  = get_post_meta( $id, '_EventStartDate', true );
		if ( ! is_array( $raw ) || ! $sd ) {
			continue;
		}
		try {
			$start = new DateTimeImmutable( $sd, $tz );
			$ed    = get_post_meta( $id, '_EventEndDate', true );
			$end   = $ed ? new DateTimeImmutable( $ed, $tz ) : $start;
		} catch ( Exception $ex ) {
			continue;
		}
		$when         = array( 'start' => $start, 'end' => $end, 'allday' => 'yes' === get_post_meta( $id, '_EventAllDay', true ) );
		$raw['title'] = $raw['title'] ?? get_the_title( $id );
		$kw           = preg_replace( '/\s+in\s+.*$/i', '', (string) get_post_meta( $id, '_awd_import_query', true ) );
		$text         = awd_gi_summary( $raw, $when, (string) get_post_meta( $id, '_awenly_event_location', true ), $kw );
		if ( $text && $text !== $c ) {
			wp_update_post( array( 'ID' => $id, 'post_content' => $text ) );
			$done++;
		}
	}
	update_option( 'awd_gi_text_done', $done, false );
	delete_transient( 'awd_gi_text_lock' );
}, 45 );

/*
 * Focus keyword for events, so Rank Math can score them: the main part of the title ("Sound Bath" from
 * "Sound Bath – A Moment of Calm"). Set when an event is saved or imported, only if it has none, and once
 * for the events already on the site.
 */
function awd_event_keyword( $title ) {
	$t = trim( html_entity_decode( wp_strip_all_tags( (string) $title ), ENT_QUOTES, 'UTF-8' ) );
	$t = preg_split( '/\s[|–—-]\s|\s*[|:(]\s*/u', $t )[0];
	$c = preg_split( '/\s*,\s*/u', $t )[0];
	if ( count( preg_split( '/\s+/u', trim( $c ) ) ) >= 2 ) {
		$t = $c;
	}
	$t = trim( preg_replace( '/\s+/u', ' ', $t ), " \t-–—.!" );
	$w = preg_split( '/\s+/u', $t );
	if ( count( $w ) > 6 ) {
		$w = array_slice( $w, 0, 6 );
	}
	while ( count( $w ) > 2 && preg_match( '/^(with|and|for|the|at|in|of|on|to|by|a|an|&|&amp;)$/i', end( $w ) ) ) {
		array_pop( $w );
	}
	$t = implode( ' ', $w );
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $t ) : strtolower( $t );
}

add_action( 'save_post_tribe_events', 'awd_event_set_keyword', 20, 2 );
function awd_event_set_keyword( $post_id, $post ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! in_array( $post->post_status, array( 'publish', 'future', 'pending', 'draft' ), true ) ) {
		return;
	}
	if ( get_post_meta( $post_id, 'rank_math_focus_keyword', true ) ) {
		return;
	}
	$kw = awd_event_keyword( $post->post_title );
	if ( strlen( $kw ) >= 3 ) {
		update_post_meta( $post_id, 'rank_math_focus_keyword', $kw );
	}
}

add_action( 'init', function () {
	if ( get_option( 'awd_event_kw_v1' ) || ! post_type_exists( 'tribe_events' ) ) {
		return;
	}
	update_option( 'awd_event_kw_v1', time(), false );
	foreach ( get_posts( array( 'post_type' => 'tribe_events', 'post_status' => array( 'publish', 'future' ), 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
		awd_event_set_keyword( $id, get_post( $id ) );
	}
}, 50 );
