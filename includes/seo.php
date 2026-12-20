<?php
/**
 * Indicizzazione: la pagina elenco e i necrologi restano indicizzabili;
 * solo il modulo rapido sta sempre fuori da Google e dalle sitemap.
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

/*
 * Variabili per Rank Math (Titoli e meta). L'anteprima in bacheca mostra l'esempio;
 * sul sito il valore vero. Senza comune non resta una virgola appesa.
 *   %necrologio_titolo%      "Mario Rossi (1946–2026) · Necrologio, Torino", entro 60 caratteri
 *   %necrologio%             "Necrologio, Torino" oppure "Necrologio"
 *   %necrologio_descrizione% anni, funerale (giorno, ora, luogo) e invito a lasciare un fiore
 */
function memoria_seo_id() {
	$id = get_queried_object_id();
	if ( ! $id || MEMORIA_CPT !== get_post_type( $id ) ) {
		$id = get_the_ID();
	}
	return ( $id && MEMORIA_CPT === get_post_type( $id ) ) ? (int) $id : 0;
}

function memoria_seo_titolo( $id = 0 ) {
	$id    = $id ? $id : memoria_seo_id();
	$luogo = $id ? memoria_meta( $id, 'luogo' ) : '';
	return 'Necrologio' . ( $luogo ? ', ' . $luogo : '' );
}

function memoria_seo_descrizione( $id = 0 ) {
	$id = $id ? $id : memoria_seo_id();
	if ( ! $id ) {
		return '';
	}
	$nome  = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	$y1    = memoria_year( memoria_meta( $id, 'nascita' ) );
	$y2    = memoria_year( memoria_meta( $id, 'morte' ) );
	$anni  = ( $y1 && $y2 ) ? ' (' . $y1 . '–' . $y2 . ')' : '';
	$fine  = ' Lascia un pensiero o un fiore.';
	$testa = 'Necrologio di ' . $nome . $anni . '.';
	$fun   = memoria_meta( $id, 'funerale' );
	if ( ! $fun ) {
		return $testa . ' Informazioni sul funerale e sulla camera ardente.' . $fine;
	}
	$fun = 'Funerale: ' . mb_strtolower( mb_substr( $fun, 0, 1 ) ) . mb_substr( $fun, 1 ) . '.';
	$out = $testa . ' ' . $fun . $fine;
	if ( mb_strlen( $out ) > 160 ) {
		$out = $testa . ' ' . $fun; // l'indirizzo del funerale conta più dell'invito
	}
	if ( mb_strlen( $out ) > 160 ) {
		$out = mb_substr( $out, 0, 157 );
		$out = mb_substr( $out, 0, (int) mb_strrpos( $out, ' ' ) ) . '…';
	}
	return $out;
}

/** Titolo completo: "Mario Rossi (1946–2026) · Necrologio, Torino", accorciato se supera 60 caratteri. */
function memoria_seo_titolo_completo( $id = 0, $sep = '·' ) {
	$id = $id ? $id : memoria_seo_id();
	if ( ! $id ) {
		return '';
	}
	$nome  = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	$y1    = memoria_year( memoria_meta( $id, 'nascita' ) );
	$y2    = memoria_year( memoria_meta( $id, 'morte' ) );
	$anni  = ( $y1 && $y2 ) ? ' (' . $y1 . '–' . $y2 . ')' : ( $y2 ? ' (' . $y2 . ')' : '' );
	$luogo = memoria_meta( $id, 'luogo' );
	$prove = array(
		$nome . $anni . ' ' . $sep . ' Necrologio' . ( $luogo ? ', ' . $luogo : '' ),
		$nome . $anni . ' ' . $sep . ' Necrologio',
		$nome . ' ' . $sep . ' Necrologio',
	);
	foreach ( $prove as $t ) {
		if ( mb_strlen( $t ) <= 60 ) {
			return $t;
		}
	}
	return $nome;
}

add_action( 'rank_math/vars/register_extra_replacements', function () {
	if ( ! function_exists( 'rank_math_register_var_replacement' ) ) {
		return;
	}
	rank_math_register_var_replacement( 'necrologio', array(
		'name'        => 'Necrologio e comune',
		'description' => 'Memoria: "Necrologio, Torino", oppure solo "Necrologio" se il comune manca.',
		'variable'    => 'necrologio',
		'example'     => 'Necrologio, Torino',
	), function () {
		return memoria_seo_titolo();
	} );
	rank_math_register_var_replacement( 'necrologio_titolo', array(
		'name'        => 'Necrologio: titolo completo',
		'description' => 'Memoria: "Mario Rossi (1946–2026) · Necrologio, Torino". Sopra i 60 caratteri toglie prima il comune, poi gli anni.',
		'variable'    => 'necrologio_titolo',
		'example'     => 'Mario Rossi (1946–2026) · Necrologio, Torino',
	), function () {
		$sep = function_exists( 'rank_math_get_settings' ) ? html_entity_decode( (string) rank_math_get_settings( 'titles.title_separator', '·' ), ENT_QUOTES, 'UTF-8' ) : '·';
		return memoria_seo_titolo_completo( 0, $sep ? $sep : '·' );
	} );
	rank_math_register_var_replacement( 'necrologio_descrizione', array(
		'name'        => 'Necrologio: descrizione',
		'description' => 'Memoria: nome, anni, giorno, ora e luogo del funerale, entro 160 caratteri.',
		'variable'    => 'necrologio_descrizione',
		'example'     => 'Necrologio di Mario Rossi (1946–2026). Funerale: martedì 22 dicembre, ore 10:30, Chiesa di San Secondo. Lascia un pensiero o un fiore.',
	), function () {
		return memoria_seo_descrizione();
	} );
} );
