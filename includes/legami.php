<?php
/**
 * Famiglia: necrologi collegati tra parenti (solo defunti, solo a mano, solo
 * con il consenso della famiglia) e dati strutturati schema.org Person.
 */
defined( 'ABSPATH' ) || exit;

/** Parentele: chi è la persona collegata per questo defunto. */
function memoria_rel_types() {
	return array(
		'coniuge'  => 'Marito o moglie',
		'genitore' => 'Padre o madre',
		'figlio'   => 'Figlio o figlia',
		'fratello' => 'Fratello o sorella',
		'altro'    => 'Altro familiare',
	);
}

function memoria_rel_inverse( $rel ) {
	$i = array( 'genitore' => 'figlio', 'figlio' => 'genitore' );
	return $i[ $rel ] ?? $rel;
}

/** 'u', 'd' oppure '' se non si sa (coniugata o vedova vale come donna). */
function memoria_genere( $id ) {
	$g = (string) get_post_meta( $id, MEMORIA_META . 'genere', true );
	if ( 'u' === $g || 'd' === $g ) {
		return $g;
	}
	return get_post_meta( $id, MEMORIA_META . 'raw_contipo', true ) ? 'd' : '';
}

function memoria_rel_label( $rel, $g ) {
	$l = array(
		'coniuge'  => array( 'u' => 'Marito', 'd' => 'Moglie', '' => 'Coniuge' ),
		'genitore' => array( 'u' => 'Padre', 'd' => 'Madre', '' => 'Genitore' ),
		'figlio'   => array( 'u' => 'Figlio', 'd' => 'Figlia', '' => 'Figlio o figlia' ),
		'fratello' => array( 'u' => 'Fratello', 'd' => 'Sorella', '' => 'Fratello o sorella' ),
	);
	return $l[ $rel ][ $g ] ?? 'Familiare';
}

/** Collegamenti salvati: array di [ 'id' => int, 'rel' => string ]. */
function memoria_legami( $id ) {
	$out = array();
	foreach ( (array) get_post_meta( $id, MEMORIA_META . 'legami', true ) as $l ) {
		$t = (int) ( $l['id'] ?? 0 );
		$r = (string) ( $l['rel'] ?? '' );
		if ( $t && $t !== (int) $id && isset( memoria_rel_types()[ $r ] ) && MEMORIA_CPT === get_post_type( $t ) ) {
			$out[ $t ] = array( 'id' => $t, 'rel' => $r );
		}
	}
	return array_values( $out );
}

function memoria_legami_store( $id, $list ) {
	$list ? update_post_meta( $id, MEMORIA_META . 'legami', array_values( $list ) ) : delete_post_meta( $id, MEMORIA_META . 'legami' );
	memoria_purge_post( $id );
}

/** Salva i collegamenti di $id e tiene allineato il lato opposto. */
function memoria_legami_set( $id, $new ) {
	$id  = (int) $id;
	$old = array();
	foreach ( memoria_legami( $id ) as $l ) {
		$old[ $l['id'] ] = $l['rel'];
	}
	$clean = array();
	foreach ( $new as $l ) {
		$t = (int) ( $l['id'] ?? 0 );
		$r = (string) ( $l['rel'] ?? '' );
		if ( $t && $t !== $id && isset( memoria_rel_types()[ $r ] ) && MEMORIA_CPT === get_post_type( $t ) ) {
			$clean[ $t ] = $r;
		}
	}
	$list = array();
	foreach ( $clean as $t => $r ) {
		$list[] = array( 'id' => $t, 'rel' => $r );
	}
	memoria_legami_store( $id, $list );
	foreach ( array_keys( $old + $clean ) as $t ) {
		$other = array();
		foreach ( memoria_legami( $t ) as $l ) {
			if ( $l['id'] !== $id ) {
				$other[] = $l;
			}
		}
		if ( isset( $clean[ $t ] ) ) {
			$other[] = array( 'id' => $id, 'rel' => memoria_rel_inverse( $clean[ $t ] ) );
		}
		memoria_legami_store( $t, $other );
	}
}

/** Aggiunge un collegamento senza toccare gli altri. */
function memoria_legami_add( $id, $target, $rel ) {
	$list   = memoria_legami( $id );
	$list[] = array( 'id' => (int) $target, 'rel' => $rel );
	memoria_legami_set( $id, $list );
}

/** Necrologi tra cui scegliere (più recenti prima). */
function memoria_legami_choices( $exclude = 0 ) {
	$q   = get_posts( array(
		'post_type'      => MEMORIA_CPT,
		'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
		'posts_per_page' => 400,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'exclude'        => $exclude ? array( (int) $exclude ) : array(),
		'fields'         => 'ids',
	) );
	$out = array();
	foreach ( $q as $p ) {
		$y         = memoria_year( memoria_meta( $p, 'morte' ) );
		$out[ $p ] = get_the_title( $p ) . ( $y ? ' (' . $y . ')' : '' ) . ( 'publish' === get_post_status( $p ) ? '' : ' · bozza' );
	}
	return $out;
}

function memoria_legami_options( $choices, $cur = 0 ) {
	$h = '<option value="">Scegli il necrologio…</option>';
	foreach ( $choices as $k => $l ) {
		$h .= '<option value="' . (int) $k . '"' . selected( (int) $cur, (int) $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	return $h;
}

function memoria_rel_options( $cur = '' ) {
	$h = '';
	foreach ( memoria_rel_types() as $k => $l ) {
		$h .= '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	return $h;
}

function memoria_genere_options( $cur = '' ) {
	$h = '';
	foreach ( array( '' => 'Non indicato', 'u' => 'Uomo', 'd' => 'Donna' ) as $k => $l ) {
		$h .= '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	return $h;
}

/* Riquadro in bacheca. */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'memoria_legami', 'Famiglia: necrologi collegati', function ( $post ) {
		wp_nonce_field( 'memoria_legami', 'memoria_legami_nonce' );
		$choices = memoria_legami_choices( $post->ID );
		$rows    = memoria_legami( $post->ID );
		$rows[]  = array( 'id' => 0, 'rel' => 'coniuge' );
		$rows[]  = array( 'id' => 0, 'rel' => 'coniuge' );
		echo '<p><label for="memoria_genere"><strong>Questa persona è</strong></label><br><select id="memoria_genere" name="memoria_genere">' . memoria_genere_options( memoria_genere( $post->ID ) ) . '</select><br><span class="description">Serve solo a scrivere "Madre" o "Padre" sui necrologi collegati.</span></p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<table class="widefat striped" style="margin-top:8px"><thead><tr><th>Necrologio collegato</th><th>Chi è per questa persona</th></tr></thead><tbody>';
		foreach ( $rows as $i => $r ) {
			echo '<tr><td><select name="memoria_lg[' . (int) $i . '][id]" style="width:100%">' . memoria_legami_options( $choices, $r['id'] ) . '</select></td><td><select name="memoria_lg[' . (int) $i . '][rel]">' . memoria_rel_options( $r['rel'] ) . '</select></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table><p class="description">Collega solo persone scomparse e solo se la famiglia è d\'accordo. Il collegamento compare su entrambi i necrologi; per toglierlo scegli "Scegli il necrologio…" e aggiorna. Sul sito si vedono solo i necrologi pubblicati.</p>';
	}, MEMORIA_CPT, 'normal', 'default' );
} );

add_action( 'save_post_' . MEMORIA_CPT, function ( $id ) {
	if ( ! isset( $_POST['memoria_legami_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['memoria_legami_nonce'] ) ), 'memoria_legami' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$g = sanitize_key( wp_unslash( $_POST['memoria_genere'] ?? '' ) );
	update_post_meta( $id, MEMORIA_META . 'genere', in_array( $g, array( 'u', 'd' ), true ) ? $g : '' );
	$new = array();
	foreach ( (array) wp_unslash( $_POST['memoria_lg'] ?? array() ) as $r ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$new[] = array( 'id' => absint( $r['id'] ?? 0 ), 'rel' => sanitize_key( $r['rel'] ?? '' ) );
	}
	memoria_legami_set( $id, $new );
}, 20 );

// Un necrologio cestinato o eliminato sparisce anche dai parenti.
add_action( 'before_delete_post', function ( $id ) {
	if ( MEMORIA_CPT === get_post_type( $id ) && memoria_legami( $id ) ) {
		memoria_legami_set( $id, array() );
	}
} );
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( MEMORIA_CPT === $post->post_type && $new !== $old ) {
		foreach ( memoria_legami( $post->ID ) as $l ) {
			memoria_purge_post( $l['id'] );
		}
	}
}, 10, 3 );

/** Collegati pubblicati, con l'etichetta giusta per il sito. */
function memoria_legami_public( $id ) {
	$out = array();
	foreach ( memoria_legami( $id ) as $l ) {
		if ( 'publish' !== get_post_status( $l['id'] ) ) {
			continue;
		}
		$y1    = memoria_year( memoria_meta( $l['id'], 'nascita' ) );
		$y2    = memoria_year( memoria_meta( $l['id'], 'morte' ) );
		$out[] = array(
			'id'    => $l['id'],
			'rel'   => $l['rel'],
			'label' => memoria_rel_label( $l['rel'], memoria_genere( $l['id'] ) ),
			'name'  => get_the_title( $l['id'] ),
			'years' => ( $y1 && $y2 ) ? $y1 . ' – ' . $y2 : $y2,
			'url'   => get_permalink( $l['id'] ),
		);
	}
	$order = array_flip( array_keys( memoria_rel_types() ) );
	usort( $out, function ( $a, $b ) use ( $order ) {
		return $order[ $a['rel'] ] <=> $order[ $b['rel'] ];
	} );
	return $out;
}

function memoria_legami_box( $id ) {
	if ( ! memoria_opt( 'on_legami' ) ) {
		return '';
	}
	$items = memoria_legami_public( $id );
	if ( ! $items ) {
		return '';
	}
	$h = '<div class="nb-family"><h3>' . esc_html( memoria_t( 't_legami' ) ) . '</h3><ul>';
	foreach ( $items as $it ) {
		$h .= '<li><a href="' . esc_url( $it['url'] ) . '"><span class="nb-fam-rel">' . esc_html( $it['label'] ) . '</span><span class="nb-fam-name">' . esc_html( $it['name'] ) . '</span>' . ( $it['years'] ? '<span class="nb-fam-y">' . esc_html( $it['years'] ) . '</span>' : '' ) . '</a></li>';
	}
	return $h . '</ul></div>';
}

/* Dati strutturati: la persona ricordata, con nascita, morte e parenti collegati. */
function memoria_person_ld( $id ) {
	$url = get_permalink( $id );
	$g   = function ( $k ) use ( $id ) {
		return (string) get_post_meta( $id, MEMORIA_META . $k, true );
	};
	$p   = array(
		'@context'         => 'https://schema.org',
		'@type'            => 'Person',
		'@id'              => $url . '#persona',
		'name'             => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
		'url'              => $url,
		'mainEntityOfPage' => $url,
	);
	if ( $g( 'raw_cognome' ) ) {
		$p['givenName']  = $g( 'raw_nomep' );
		$p['familyName'] = $g( 'raw_cognome' );
	}
	$n = $g( 'raw_nascita' ) ?: memoria_parse_it_date( memoria_meta( $id, 'nascita' ) );
	$m = $g( 'raw_morte' ) ?: memoria_parse_it_date( memoria_meta( $id, 'morte' ) );
	if ( $n ) {
		$p['birthDate'] = $n;
	}
	if ( $m ) {
		$p['deathDate'] = $m;
	}
	$img = get_the_post_thumbnail_url( $id, 'large' );
	if ( $img ) {
		$p['image'] = $img;
	}
	$prop = array( 'coniuge' => 'spouse', 'genitore' => 'parent', 'figlio' => 'children', 'fratello' => 'sibling', 'altro' => 'relatedTo' );
	foreach ( memoria_legami_public( $id ) as $l ) {
		$p[ $prop[ $l['rel'] ] ][] = array(
			'@type' => 'Person',
			'@id'   => $l['url'] . '#persona',
			'name'  => html_entity_decode( $l['name'], ENT_QUOTES, 'UTF-8' ),
			'url'   => $l['url'],
		);
	}
	return $p;
}

add_action( 'wp_head', function () {
	if ( ! is_singular( MEMORIA_CPT ) || ! memoria_opt( 'on_schema' ) ) {
		return;
	}
	echo '<script type="application/ld+json">' . wp_json_encode( memoria_person_ld( get_queried_object_id() ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}, 30 );
