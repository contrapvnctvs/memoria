<?php
/**
 * Indicizzazione: pagina elenco fuori da Google finché è vuota,
 * modulo rapido sempre fuori da Google e dalle sitemap.
 */
defined( 'ABSPATH' ) || exit;

function memoria_is_list_page() {
	$p = (int) memoria_opt( 'list_page' );
	return $p && is_page( $p );
}

function memoria_robots_block() {
	if ( memoria_is_q_page() ) {
		return 'nofollow';
	}
	if ( memoria_opt( 'noindex_empty' ) && memoria_is_list_page() && ! memoria_has_necrologi() ) {
		return 'follow';
	}
	return '';
}

add_filter( 'rank_math/frontend/robots', function ( $r ) {
	$b = memoria_robots_block();
	if ( $b ) {
		$r['index']  = 'noindex';
		$r['follow'] = $b;
	}
	return $r;
}, 20 );
add_filter( 'wpseo_robots', function ( $r ) {
	$b = memoria_robots_block();
	return $b ? 'noindex, ' . $b : $r;
} );
add_filter( 'wp_robots', function ( $r ) {
	$b = memoria_robots_block();
	if ( $b ) {
		$r['noindex'] = true;
		if ( 'nofollow' === $b ) {
			$r['nofollow'] = true;
		}
	}
	return $r;
} );

// Sitemap: niente pagina del modulo rapido.
add_filter( 'rank_math/sitemap/entry', function ( $url, $type, $object ) {
	if ( 'post' === $type && $object && (int) memoria_opt( 'q_page' ) === (int) $object->ID ) {
		return false;
	}
	return $url;
}, 10, 3 );
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', function ( $ids ) {
	$q = (int) memoria_opt( 'q_page' );
	return $q ? array_merge( (array) $ids, array( $q ) ) : $ids;
} );
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	$q = (int) memoria_opt( 'q_page' );
	if ( 'page' === $post_type && $q ) {
		$args['post__not_in'] = array_merge( $args['post__not_in'] ?? array(), array( $q ) );
	}
	return $args;
}, 10, 2 );
