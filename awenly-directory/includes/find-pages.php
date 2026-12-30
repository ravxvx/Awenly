<?php
/**
 * SEO landing pages: one page per specialty + town with at least
 * AWD_FIND_MIN listings, e.g. /find/yoga-movement/cork/ ("Yoga & Movement in Cork"),
 * plus a hub at /find/ and an XML sitemap at /find/sitemap.xml.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AWD_FIND_MIN', 3 );

/** All pairs: [spec_slug][city_slug] => array( spec, city, ids ). Cached until listings change. */
function awd_find_pairs() {
	$key   = 'awd_find_pairs_' . AWD_VERSION . '_' . get_option( 'awd_pts_ver', 1 );
	$pairs = get_transient( $key );
	if ( is_array( $pairs ) ) {
		return $pairs;
	}
	$ids = get_posts( array( 'post_type' => AWD_CPT, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'no_found_rows' => true ) );
	update_meta_cache( 'post', $ids );
	update_object_term_cache( $ids, AWD_CPT );
	$all = array();
	foreach ( $ids as $id ) {
		$place = awd_seo_place( $id );
		if ( empty( $place['town'] ) || 'Online' === awd_meta( $id, 'mode' ) ) {
			continue;
		}
		$cs    = sanitize_title( $place['town'] );
		$terms = get_the_terms( $id, AWD_TAX );
		foreach ( (array) $terms as $t ) {
			if ( ! $t || is_wp_error( $t ) ) {
				continue;
			}
			if ( ! isset( $all[ $t->slug ][ $cs ] ) ) {
				$all[ $t->slug ][ $cs ] = array( 'spec' => html_entity_decode( $t->name, ENT_QUOTES ), 'city' => $place['town'], 'ids' => array() );
			}
			$all[ $t->slug ][ $cs ]['ids'][] = $id;
		}
	}
	$pairs = array();
	foreach ( $all as $s => $cities ) {
		foreach ( $cities as $c => $p ) {
			if ( count( $p['ids'] ) >= AWD_FIND_MIN ) {
				$pairs[ $s ][ $c ] = $p;
			}
		}
	}
	set_transient( $key, $pairs, DAY_IN_SECONDS );
	return $pairs;
}

function awd_find_url( $spec = '', $city = '' ) {
	return home_url( '/find/' . ( $spec ? $spec . '/' . ( $city ? $city . '/' : '' ) : '' ) );
}

/** URL of the landing page for a listing's specialty + town, or ''. */
function awd_find_url_for( $spec_slug, $town ) {
	$pairs = awd_find_pairs();
	$c     = sanitize_title( $town );
	return isset( $pairs[ $spec_slug ][ $c ] ) ? awd_find_url( $spec_slug, $c ) : '';
}

add_action( 'init', function () {
	add_rewrite_rule( '^find/?$', 'index.php?awd_find=hub', 'top' );
	add_rewrite_rule( '^find/([^/]+)/([^/]+)/?$', 'index.php?awd_find=page&awd_find_spec=$matches[1]&awd_find_city=$matches[2]', 'top' );
	add_rewrite_rule( '^find/sitemap\.xml$', 'index.php?awd_find=sitemap', 'top' );
}, 5 );

add_filter( 'query_vars', function ( $v ) {
	return array_merge( $v, array( 'awd_find', 'awd_find_spec', 'awd_find_city' ) );
} );

/** Current page data or null. */
function awd_find_current() {
	static $cur = false;
	if ( false !== $cur ) {
		return $cur;
	}
	$cur  = null;
	$mode = get_query_var( 'awd_find' );
	if ( 'hub' === $mode ) {
		$cur = array( 'mode' => 'hub' );
	} elseif ( 'page' === $mode ) {
		$s     = sanitize_title( get_query_var( 'awd_find_spec' ) );
		$c     = sanitize_title( get_query_var( 'awd_find_city' ) );
		$pairs = awd_find_pairs();
		if ( isset( $pairs[ $s ][ $c ] ) ) {
			$cur = array_merge( array( 'mode' => 'page', 'spec_slug' => $s, 'city_slug' => $c ), $pairs[ $s ][ $c ] );
		}
	}
	return $cur;
}

add_action( 'template_redirect', function () {
	$mode = get_query_var( 'awd_find' );
	if ( ! $mode ) {
		return;
	}
	if ( 'sitemap' === $mode ) {
		header( 'Content-Type: application/xml; charset=UTF-8' );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
		echo '<url><loc>' . esc_url( awd_find_url() ) . '</loc></url>';
		foreach ( awd_find_pairs() as $s => $cities ) {
			foreach ( $cities as $c => $p ) {
				echo '<url><loc>' . esc_url( awd_find_url( $s, $c ) ) . '</loc></url>';
			}
		}
		echo '</urlset>';
		exit;
	}
	if ( ! awd_find_current() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		return;
	}
	global $wp_query;
	$wp_query->is_home     = false;
	$wp_query->is_front_page = false;
	$wp_query->is_404      = false;
	status_header( 200 );
}, 1 );

add_filter( 'template_include', function ( $t ) {
	return awd_find_current() ? AWD_DIR . 'includes/template-find.php' : $t;
}, 99 );

/* ---------- SEO text ---------- */
function awd_find_title() {
	$c = awd_find_current();
	if ( ! $c ) {
		return '';
	}
	if ( 'hub' === $c['mode'] ) {
		return __( 'Find holistic practitioners and centres near you', 'awenly-directory' ) . ' | ' . get_bloginfo( 'name' );
	}
	$t = sprintf( __( '%1$s in %2$s', 'awenly-directory' ), $c['spec'], $c['city'] );
	$n = count( $c['ids'] );
	$full = sprintf( __( '%1$s – %2$d places to try', 'awenly-directory' ), $t, $n );
	return mb_strlen( $full . ' | ' . get_bloginfo( 'name' ) ) <= 65 ? $full . ' | ' . get_bloginfo( 'name' ) : ( mb_strlen( $full ) <= 62 ? $full : $t . ' | ' . get_bloginfo( 'name' ) );
}

function awd_find_description() {
	$c = awd_find_current();
	if ( ! $c ) {
		return '';
	}
	if ( 'hub' === $c['mode'] ) {
		return __( 'Browse holistic practitioners, yoga studios, therapists and wellbeing centres by town: maps, contact details, websites and opening times.', 'awenly-directory' );
	}
	$d = sprintf( __( '%1$d %2$s options in %3$s: compare studios, centres and practitioners on a map, with contact details, websites and opening times.', 'awenly-directory' ), count( $c['ids'] ), strtolower( $c['spec'] ), $c['city'] );
	return mb_strlen( $d ) > 158 ? rtrim( mb_substr( $d, 0, 155 ), ' ,.;:' ) . '…' : $d;
}

add_filter( 'rank_math/frontend/title', function ( $t ) {
	return awd_find_current() ? awd_find_title() : $t;
}, 30 );
add_filter( 'pre_get_document_title', function ( $t ) {
	return awd_find_current() ? awd_find_title() : $t;
}, 30 );
add_filter( 'rank_math/frontend/description', function ( $d ) {
	return awd_find_current() ? awd_find_description() : $d;
}, 30 );
add_filter( 'rank_math/frontend/canonical', function ( $u ) {
	$c = awd_find_current();
	return $c ? ( 'hub' === $c['mode'] ? awd_find_url() : awd_find_url( $c['spec_slug'], $c['city_slug'] ) ) : $u;
}, 30 );
add_filter( 'rank_math/frontend/robots', function ( $r ) {
	return awd_find_current() ? array( 'index' => 'index', 'follow' => 'follow', 'max-snippet' => 'max-snippet:-1', 'max-image-preview' => 'max-image-preview:large' ) : $r;
}, 30 );
foreach ( array( 'rank_math/opengraph/facebook/og_title', 'rank_math/opengraph/twitter/twitter_title' ) as $awd_h ) {
	add_filter( $awd_h, function ( $t ) {
		return awd_find_current() ? awd_find_title() : $t;
	}, 30 );
}
foreach ( array( 'rank_math/opengraph/facebook/og_description', 'rank_math/opengraph/twitter/twitter_description' ) as $awd_h ) {
	add_filter( $awd_h, function ( $d ) {
		return awd_find_current() ? awd_find_description() : $d;
	}, 30 );
}
add_filter( 'rank_math/opengraph/facebook/og_url', function ( $u ) {
	$c = awd_find_current();
	return $c ? ( 'hub' === $c['mode'] ? awd_find_url() : awd_find_url( $c['spec_slug'], $c['city_slug'] ) ) : $u;
}, 30 );
// Rank Math would otherwise print the home page's schema here.
add_filter( 'rank_math/json_ld', function ( $data ) {
	return awd_find_current() ? array() : $data;
}, 999 );

// Add our sitemap to Rank Math's sitemap index.
add_filter( 'rank_math/sitemap/index', function ( $xml ) {
	return $xml . '<sitemap><loc>' . esc_url( home_url( '/find/sitemap.xml' ) ) . '</loc><lastmod>' . esc_html( gmdate( 'c' ) ) . '</lastmod></sitemap>';
} );

/* ---------- Links into the pages ---------- */
function awd_find_popular( $limit = 40 ) {
	$list = array();
	foreach ( awd_find_pairs() as $s => $cities ) {
		foreach ( $cities as $c => $p ) {
			$list[] = array( 'url' => awd_find_url( $s, $c ), 'label' => sprintf( __( '%1$s in %2$s', 'awenly-directory' ), $p['spec'], $p['city'] ), 'n' => count( $p['ids'] ) );
		}
	}
	usort( $list, function ( $a, $b ) {
		return $b['n'] <=> $a['n'];
	} );
	return array_slice( $list, 0, $limit );
}

add_action( 'awd_after_directory_results', function () {
	$pop = awd_find_popular( 30 );
	if ( ! $pop ) {
		return;
	}
	echo '<div class="awd-find-popular"><h2>' . esc_html__( 'Popular searches', 'awenly-directory' ) . '</h2><div class="awd-find-links">';
	foreach ( $pop as $p ) {
		echo '<a href="' . esc_url( $p['url'] ) . '">' . esc_html( $p['label'] ) . ' <span>' . (int) $p['n'] . '</span></a>';
	}
	echo '</div><p><a href="' . esc_url( awd_find_url() ) . '">' . esc_html__( 'Browse all towns and categories →', 'awenly-directory' ) . '</a></p></div>';
	awd_find_css();
} );

function awd_find_css() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	echo '<style>.awd-find-popular{margin:36px 0 10px}.awd-find-popular h2{font-size:22px;color:#1d1537;margin:0 0 14px}.awd-find-links{display:flex;flex-wrap:wrap;gap:8px}.awd-find-links a{display:inline-flex;gap:6px;align-items:center;padding:7px 13px;border:1px solid #e4dcf5;border-radius:999px;background:#fff;color:#3b2a6b;text-decoration:none;font-size:14px}.awd-find-links a:hover{border-color:#7a4fe0;color:#5b2bb5}.awd-find-links a span{font-size:12px;color:#8a84a3}.awd-find-hero{padding:40px 0 18px}.awd-find-hero h1{font-size:clamp(28px,4vw,42px);color:#1d1537;margin:6px 0 10px}.awd-find-hero p{max-width:760px;color:#4a4560;font-size:17px;line-height:1.6}.awd-find-crumbs{font-size:13px;color:#8a84a3}.awd-find-crumbs a{color:#5b2bb5;text-decoration:none}.awd-find-group{margin:30px 0}.awd-find-group h2{font-size:20px;color:#1d1537}</style>';
}
