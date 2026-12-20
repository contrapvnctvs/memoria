<?php
defined( 'ABSPATH' ) || exit;

/**
 * Scheda del necrologio. $data (facoltativo) sostituisce il post: serve all'anteprima.
 */
function memoria_render_single( $id, $content, $data = null ) {
	$o     = memoria_all();
	$get   = function ( $k ) use ( $id, $data ) {
		return null !== $data ? (string) ( $data[ $k ] ?? '' ) : memoria_meta( $id, $k );
	};
	$title = null !== $data ? $data['title'] : get_the_title( $id );
	$fiori = null !== $data ? (int) $data['fiori'] : memoria_fiori( $id );
	$photo = memoria_photo( $id, 'large', null !== $data ? array( 'title' => $title, 'img' => $data['img'] ?? '' ) : array() );

	$rows = '';
	if ( $o['on_rows'] ) {
		foreach ( array( 't_birth' => 'nascita', 't_death' => 'morte', 't_place' => 'luogo', 't_wake' => 'camera', 't_rosary' => 'rosario', 't_funeral' => 'funerale', 't_after' => 'dopo' ) as $lab => $k ) {
			$v = $get( $k );
			if ( '' !== $v ) {
				$rows .= '<div class="nb-row"><dt>' . esc_html( 't_rosary' === $lab && $id ? memoria_ros_label( $id ) : memoria_t( $lab ) ) . '</dt><dd>' . esc_html( $v ) . '</dd></div>';
			}
		}
	}

	$plate = $photo;
	if ( $o['on_fiori'] ) {
		$plate .= '<button type="button" class="nb-give">' . memoria_mini_flower() . '<span>' . esc_html( memoria_t( 't_fl_btn' ) ) . '</span></button>';
		$plate .= '<p class="nb-count">' . esc_html( memoria_fl_label( $fiori ) ) . '</p>';
	}
	if ( $o['on_share'] ) {
		$plate .= '<p class="nb-share-p"><button type="button" class="nb-share" data-text="' . esc_attr( memoria_t( 't_share_msg', array( 'nome' => $title ) ) ) . '" data-url="' . esc_url( null === $data ? get_permalink( $id ) : home_url( '/' ) ) . '"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M14 13.2c-.7 0-1.3.3-1.8.7l-5-2.9c.1-.3.1-.7 0-1l5-2.9c.5.4 1.1.7 1.8.7a2.7 2.7 0 1 0-2.6-2l-5 2.9a2.7 2.7 0 1 0 0 3.8l5 2.9A2.7 2.7 0 1 0 14 13.2z" fill="currentColor"/></svg><span>' . esc_html( memoria_t( 't_share' ) ) . '</span></button></p>';
	}

	$kicker = '' !== trim( $o['t_kicker'] ) ? '<p class="nb-kicker">' . esc_html( memoria_t( 't_kicker' ) ) . '</p>' : '';
	$out    = '<div class="nb ' . esc_attr( memoria_root_classes() ) . '" data-necro="' . (int) $id . '">';
	if ( $o['mhead'] ) {
		$out .= '<div class="nb-mhead">' . $kicker . '<p class="nb-name">' . esc_html( $title ) . '</p></div>';
	}
	$out .= '<div class="nb-sheet' . ( $plate ? '' : ' nb-noplate' ) . '">';
	if ( $plate ) {
		$out .= '<div class="nb-plate" data-necro="' . (int) $id . '">' . $plate . '</div>';
	}
	$out .= '<div class="nb-label">' . $kicker . '<h1 class="nb-name">' . esc_html( $title ) . '</h1>';
	if ( $rows ) {
		$out .= '<dl class="nb-rows">' . $rows . '</dl>';
	}
	$out .= '<div class="nb-text">' . $content . '</div>';
	if ( null === $data ) {
		$out .= memoria_online_box( $id );
		$out .= memoria_legami_box( $id );
	}
	if ( $o['on_note'] ) {
		$note = trim( memoria_t( 't_note_text' ) );
		$out .= '<div class="nb-note"><h3>' . esc_html( memoria_t( 't_note_title' ) ) . '</h3>' . ( $note ? memoria_paras( $note ) : '' ) . memoria_tel_html( 'memoria-btn nb-call' ) . '</div>';
	}
	if ( $o['on_back'] ) {
		$out .= '<p class="nb-back"><a href="' . esc_url( memoria_list_url() ) . '">' . esc_html( memoria_t( 't_back' ) ) . '</a></p>';
	}
	if ( null === $data && $o['on_qr'] && current_user_can( 'edit_post', $id ) ) {
		$out .= '<div class="nb-staff"><p>Solo per lo staff: <button type="button" class="nb-qr-toggle" data-url="' . esc_url( memoria_qr_target( $id, 'qr' ) ) . '" data-name="' . esc_attr( sanitize_title( $title ) ) . '">QR code di questa pagina</button> · ' . memoria_print_links( $id ) . '</p><div class="nb-qr" hidden></div></div>';
	}
	$out .= '</div></div></div>';
	return $out;
}

add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( MEMORIA_CPT ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	return memoria_render_single( get_the_ID(), $content );
}, 20 );

/** Una scheda dell'elenco. */
function memoria_card( $id, $data = null ) {
	$o     = memoria_all();
	$get   = function ( $k ) use ( $id, $data ) {
		return null !== $data ? (string) ( $data[ $k ] ?? '' ) : memoria_meta( $id, $k );
	};
	$title = null !== $data ? $data['title'] : get_the_title( $id );
	$fiori = null !== $data ? (int) $data['fiori'] : memoria_fiori( $id );
	$photo = memoria_photo( $id, 'medium_large', null !== $data ? array( 'title' => $title, 'img' => $data['img'] ?? '' ) : array() );
	$y1    = memoria_year( $get( 'nascita' ) );
	$y2    = memoria_year( $get( 'morte' ) );
	$years = ( $y1 && $y2 ) ? $y1 . ' – ' . $y2 : ( $y2 ? $y2 : $y1 );
	$luogo = $get( 'luogo' );
	$meta  = trim( $years . ( $luogo ? ( $years ? ' · ' : '' ) . $luogo : '' ) );
	$fun   = $get( 'funerale' );
	$url   = null !== $data ? '#' : get_permalink( $id );

	$out = '<a class="nb-card" href="' . esc_url( $url ) . '">';
	if ( $photo ) {
		$out .= '<div class="nb-card-plate">' . $photo . '</div>';
	}
	$out .= '<div class="nb-cn">' . esc_html( $title ) . '</div>';
	if ( $meta ) {
		$out .= '<div class="nb-cy">' . esc_html( $meta ) . '</div>';
	}
	if ( $fun && $o['card_fun'] ) {
		$out .= '<div class="nb-cf">' . esc_html( trim( memoria_t( 't_card_fun' ) . ' ' . $fun ) ) . '</div>';
	}
	if ( $o['card_fiori'] && $o['on_fiori'] ) {
		$out .= '<div class="nb-cfl">' . memoria_mini_flower() . '<span>' . esc_html( memoria_fl_label( $fiori, 't_card' ) ) . '</span></div>';
	}
	return $out . '</a>';
}

function memoria_render_list( $items = null ) {
	$o = memoria_all();
	if ( null === $items ) {
		$order = array(
			'recenti'    => array( 'orderby' => 'date', 'order' => 'DESC' ),
			'vecchi'     => array( 'orderby' => 'date', 'order' => 'ASC' ),
			'alfabetico' => array( 'orderby' => 'title', 'order' => 'ASC' ),
		);
		$q     = new WP_Query( array(
			'post_type'      => MEMORIA_CPT,
			'post_status'    => 'publish',
			'posts_per_page' => (int) $o['list_n'],
			'no_found_rows'  => true,
		) + ( $order[ $o['list_order'] ] ?? $order['recenti'] ) );
		$items = wp_list_pluck( $q->posts, 'ID' );
	}
	if ( ! $items ) {
		return '<div class="memoria-empty">' . ( $o['head_orn'] ? memoria_sprig( true ) : '' ) . '<div>' . memoria_paras( memoria_t( 't_empty' ) ) . memoria_tel_html( 'memoria-btn nb-call' ) . '</div></div>';
	}
	$out = '<div class="memoria-grid">';
	foreach ( $items as $it ) {
		$out .= is_array( $it ) ? memoria_card( 0, $it ) : memoria_card( (int) $it );
	}
	return $out . '</div>';
}

function memoria_render_head() {
	$o = memoria_all();
	return '<div class="nb-head' . ( $o['head_orn'] ? '' : ' nb-head-plain' ) . '"><div><h1>' . esc_html( memoria_t( 't_list_title' ) ) . '</h1>' . memoria_paras( memoria_t( 't_list_intro' ) ) . '</div>' . ( $o['head_orn'] ? memoria_sprig( true ) : '' ) . '</div>';
}

/*
 * Shortcode. [necrologi_testa] e [necrologi] si usano insieme nella pagina elenco
 * (dentro un unico contenitore se messi uno dopo l'altro: ognuno apre il suo).
 */
add_shortcode( 'necrologi_testa', function () {
	return '<div class="memoria-wrap ' . esc_attr( memoria_root_classes() ) . '">' . memoria_render_head() . '</div>';
} );
add_shortcode( 'necrologi', function () {
	return '<div class="memoria-wrap memoria-wrap-list ' . esc_attr( memoria_root_classes() ) . '">' . memoria_render_list() . '</div>';
} );
add_shortcode( 'necrologi_orn', '__return_empty_string' );
