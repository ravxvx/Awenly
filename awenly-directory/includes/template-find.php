<?php
/**
 * Landing page: specialty in town, or the /find/ hub.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$c     = awd_find_current();
$pairs = awd_find_pairs();
get_header();
awd_find_css();
?>
<div class="awd-directory awd-find">
	<section class="awd-container awd-find-hero">
		<?php if ( 'hub' === $c['mode'] ) : ?>
			<div class="awd-find-crumbs"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'awenly-directory' ); ?></a> › <a href="<?php echo esc_url( awd_directory_url() ); ?>"><?php esc_html_e( 'Practitioners', 'awenly-directory' ); ?></a> › <?php esc_html_e( 'By town', 'awenly-directory' ); ?></div>
			<h1><?php esc_html_e( 'Find holistic practitioners and centres by town', 'awenly-directory' ); ?></h1>
			<p><?php esc_html_e( 'Pick a town and a practice to see every listing on a map, with contact details, websites and opening times.', 'awenly-directory' ); ?></p>
		<?php else :
			$title = sprintf( __( '%1$s in %2$s', 'awenly-directory' ), $c['spec'], $c['city'] );
			?>
			<div class="awd-find-crumbs"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'awenly-directory' ); ?></a> › <a href="<?php echo esc_url( awd_find_url() ); ?>"><?php esc_html_e( 'By town', 'awenly-directory' ); ?></a> › <?php echo esc_html( $title ); ?></div>
			<h1><?php echo esc_html( $title ); ?></h1>
			<p><?php echo esc_html( sprintf( _n( 'There is %1$d place for %2$s in %3$s on %4$s.', 'There are %1$d places for %2$s in %3$s on %4$s.', count( $c['ids'] ), 'awenly-directory' ), count( $c['ids'] ), strtolower( $c['spec'] ), $c['city'], get_bloginfo( 'name' ) ) . ' ' . awd_category_guide( $c['spec'] ) ); ?></p>
		<?php endif; ?>
	</section>

	<section class="awd-container awd-results">
		<?php if ( 'hub' === $c['mode'] ) :
			$by_city = array();
			foreach ( $pairs as $s => $cities ) {
				foreach ( $cities as $cs => $p ) {
					$by_city[ $p['city'] ][] = array( 'url' => awd_find_url( $s, $cs ), 'label' => $p['spec'], 'n' => count( $p['ids'] ) );
				}
			}
			ksort( $by_city );
			foreach ( $by_city as $city => $links ) : ?>
				<div class="awd-find-group"><h2><?php echo esc_html( $city ); ?></h2><div class="awd-find-links">
					<?php foreach ( $links as $l ) : ?><a href="<?php echo esc_url( $l['url'] ); ?>"><?php echo esc_html( $l['label'] ); ?> <span><?php echo (int) $l['n']; ?></span></a><?php endforeach; ?>
				</div></div>
			<?php endforeach;
		else :
			update_meta_cache( 'post', $c['ids'] );
			awd_render_map( awd_map_points( $c['ids'] ), 'awd-map--directory' );
			$q = new WP_Query( array( 'post_type' => AWD_CPT, 'post__in' => $c['ids'], 'posts_per_page' => 60, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true ) );
			?>
			<p class="awd-count"><?php echo esc_html( sprintf( _n( '%d listing', '%d listings', count( $c['ids'] ), 'awenly-directory' ), count( $c['ids'] ) ) ); ?></p>
			<div class="awd-grid-cards">
				<?php while ( $q->have_posts() ) : $q->the_post(); awd_render_card( get_post() ); endwhile; wp_reset_postdata(); ?>
			</div>
			<?php
			$same_city = array();
			foreach ( $pairs as $s => $cities ) {
				if ( $s !== $c['spec_slug'] && isset( $cities[ $c['city_slug'] ] ) ) {
					$same_city[] = array( 'url' => awd_find_url( $s, $c['city_slug'] ), 'label' => $cities[ $c['city_slug'] ]['spec'], 'n' => count( $cities[ $c['city_slug'] ]['ids'] ) );
				}
			}
			$same_spec = array();
			foreach ( (array) ( $pairs[ $c['spec_slug'] ] ?? array() ) as $cs => $p ) {
				if ( $cs !== $c['city_slug'] ) {
					$same_spec[] = array( 'url' => awd_find_url( $c['spec_slug'], $cs ), 'label' => $p['city'], 'n' => count( $p['ids'] ) );
				}
			}
			if ( $same_city ) : ?>
				<div class="awd-find-group"><h2><?php echo esc_html( sprintf( __( 'More in %s', 'awenly-directory' ), $c['city'] ) ); ?></h2><div class="awd-find-links">
					<?php foreach ( $same_city as $l ) : ?><a href="<?php echo esc_url( $l['url'] ); ?>"><?php echo esc_html( $l['label'] ); ?> <span><?php echo (int) $l['n']; ?></span></a><?php endforeach; ?>
				</div></div>
			<?php endif;
			if ( $same_spec ) : ?>
				<div class="awd-find-group"><h2><?php echo esc_html( sprintf( __( '%s in other towns', 'awenly-directory' ), $c['spec'] ) ); ?></h2><div class="awd-find-links">
					<?php foreach ( $same_spec as $l ) : ?><a href="<?php echo esc_url( $l['url'] ); ?>"><?php echo esc_html( $l['label'] ); ?> <span><?php echo (int) $l['n']; ?></span></a><?php endforeach; ?>
				</div></div>
			<?php endif;
			$items = array();
			foreach ( array_values( $c['ids'] ) as $i => $lid ) {
				$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'url' => get_permalink( $lid ), 'name' => html_entity_decode( get_the_title( $lid ), ENT_QUOTES ) );
			}
			$ld = array(
				array( '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $title, 'numberOfItems' => count( $items ), 'itemListElement' => $items ),
				array( '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array(
					array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url( '/' ) ),
					array( '@type' => 'ListItem', 'position' => 2, 'name' => 'By town', 'item' => awd_find_url() ),
					array( '@type' => 'ListItem', 'position' => 3, 'name' => $title, 'item' => awd_find_url( $c['spec_slug'], $c['city_slug'] ) ),
				) ),
			);
			echo '<script type="application/ld+json">' . wp_json_encode( $ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>';
		endif; ?>
		<p style="margin-top:30px"><a class="awd-btn awd-btn--sm" href="<?php echo esc_url( awd_directory_url() ); ?>"><?php esc_html_e( 'Search the full directory', 'awenly-directory' ); ?></a></p>
	</section>
</div>
<?php
get_footer();
