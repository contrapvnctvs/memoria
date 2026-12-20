<?php
defined( 'ABSPATH' ) || exit;

function memoria_register_cpt() {
	register_post_type( MEMORIA_CPT, array(
		'labels'        => array(
			'name'          => 'Necrologi',
			'singular_name' => 'Necrologio',
			'add_new'       => 'Aggiungi necrologio',
			'add_new_item'  => 'Nuovo necrologio',
			'edit_item'     => 'Modifica necrologio',
			'all_items'     => 'Tutti i necrologi',
			'menu_name'     => 'Necrologi',
			'search_items'  => 'Cerca necrologi',
			'not_found'     => 'Nessun necrologio',
		),
		'public'        => true,
		'has_archive'   => false,
		'show_in_rest'  => false,
		'rewrite'       => array( 'slug' => memoria_opt( 'slug' ), 'with_front' => false ),
		'menu_icon'     => 'dashicons-heart',
		'menu_position' => 21,
		'supports'      => array( 'title', 'editor', 'thumbnail', 'comments' ),
	) );
}
add_action( 'init', 'memoria_register_cpt' );

// Dopo un cambio di indirizzo delle schede, rigenera i permalink una volta.
add_action( 'init', function () {
	if ( get_option( 'memoria_flush' ) ) {
		delete_option( 'memoria_flush' );
		flush_rewrite_rules( false );
	}
}, 99 );

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'memoria_dati', 'Dati del necrologio', 'memoria_dati_box', MEMORIA_CPT, 'normal', 'high' );
} );

/** Riquadro in bacheca: stessi campi separati del modulo rapido (giorno, ora e luogo distinti). */
function memoria_dati_box( $post ) {
	wp_nonce_field( 'memoria_dati', 'memoria_dati_nonce' );
	$v   = memoria_q_values( $post->ID );
	$e   = function ( $k ) use ( $v ) {
		return esc_attr( (string) ( $v[ $k ] ?? '' ) );
	};
	$in  = function ( $k, $label, $type = 'text', $extra = '' ) use ( $e ) {
		return '<p class="mdx-f"><label for="mq_' . $k . '">' . esc_html( $label ) . '</label><input type="' . $type . '" id="mq_' . $k . '" name="mq[' . $k . ']" value="' . $e( $k ) . '"' . $extra . '></p>';
	};
	$pl  = ' list="memoria-luoghi-adm" autocomplete="off"';
	$old = function ( $k, $raw ) use ( $post, $v ) {
		$t = memoria_meta( $post->ID, $k );
		return ( $t && ! $v[ $raw ] ) ? '<p class="description mdx-old">Scritto prima: ' . esc_html( $t ) . '</p>' : '';
	};
	$ros = '<select id="mq_ros_tipo" name="mq[ros_tipo]">';
	foreach ( memoria_ros_types() as $k => $l ) {
		$ros .= '<option value="' . esc_attr( $k ) . '"' . selected( $v['ros_tipo'], $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	$ros .= '</select>';
	echo '<style>
#memoria_dati .mdx{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:4px 28px}
#memoria_dati fieldset{margin:0 0 14px;padding:0;min-width:0}
#memoria_dati legend{font-weight:600;font-size:14px;padding:0;margin:10px 0 2px}
#memoria_dati .mdx-row{display:grid;grid-template-columns:1fr 1fr;gap:10px}
#memoria_dati .mdx-f{margin:6px 0}
#memoria_dati .mdx-f label{display:block;color:#50575e;margin-bottom:2px}
#memoria_dati .mdx-f input:not([type=checkbox]),#memoria_dati .mdx-f select{width:100%;max-width:none;box-sizing:border-box}
#memoria_dati .mdx-f label:has(input[type=checkbox]){color:inherit}
#memoria_dati .mdx-old{margin:-2px 0 6px;font-style:italic}
</style><div class="mdx">'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<fieldset><legend>Defunto</legend><div class="mdx-row">' . $in( 'nascita', 'Nato/a il', 'date' ) . $in( 'morte', 'Mancato/a il', 'date' ) . '</div>' . $old( 'nascita', 'nascita' ) . $old( 'morte', 'morte' ) . $in( 'luogo', 'Comune' ) . '</fieldset>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<fieldset><legend>Funerale</legend><div class="mdx-row">' . $in( 'f_data', 'Giorno', 'date' ) . $in( 'f_ora', 'Ora', 'time' ) . '</div>' . $in( 'f_luogo', 'Luogo', 'text', $pl ) . '</fieldset>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<fieldset><legend>Camera ardente</legend><div class="mdx-row">' . $in( 'cam_data', 'Giorno', 'date' ) . $in( 'cam_orari', 'Orari', 'text', ' placeholder="9-12 e 15-18"' ) . '</div>' . $in( 'cam_luogo', 'Luogo', 'text', $pl ) . '</fieldset>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<fieldset><legend>Rosario, veglia o saluto</legend><p class="mdx-f"><label for="mq_ros_tipo">Cosa si scrive</label>' . $ros . '</p><div class="mdx-row">' . $in( 'ros_data', 'Giorno', 'date' ) . $in( 'ros_ora', 'Ora', 'time' ) . '</div><p class="mdx-f"><label><input type="checkbox" name="mq[ros_stesso]" value="1"' . checked( (bool) $v['ros_stesso'], true, false ) . '> Nello stesso luogo del funerale</label></p>' . $in( 'ros_luogo', 'Luogo (se diverso)', 'text', $pl ) . '</fieldset>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<fieldset><legend>Collegamento online</legend>' . $in( 'on_url', 'Link', 'url', ' placeholder="https:// Zoom, YouTube, Meet…"' ) . '<div class="mdx-row">' . $in( 'on_id', 'ID riunione' ) . $in( 'on_note', 'Nota' ) . '</div><p class="description">Il passcode non va scritto: lo comunica la famiglia.</p></fieldset>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<fieldset><legend>Dopo il funerale</legend><div class="mdx-row"><p class="mdx-f"><label for="mq_dopo">Cosa</label><select id="mq_dopo" name="mq[dopo]">' . memoria_after_options( $v['dopo'] ) . '</select></p>' . $in( 'dopo_l', 'Dove', 'text', $pl ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<p class="mdx-f"><label for="memoria_famiglia">Email della famiglia (facoltativa)</label><input type="email" id="memoria_famiglia" name="memoria_famiglia" value="' . esc_attr( get_post_meta( $post->ID, MEMORIA_META . 'famiglia', true ) ) . '"></p>';
	echo '<p class="mdx-f"><label for="memoria_fiori_n">Fiori lasciati</label><input type="number" min="0" id="memoria_fiori_n" name="memoria_fiori_n" value="' . (int) memoria_fiori( $post->ID ) . '" style="width:110px"></p></fieldset></div>';
	echo '<script>(function(){var c=document.querySelector(\'[name="mq[ros_stesso]"]\'),l=document.getElementById("mq_ros_luogo");if(!c||!l)return;var w=l.closest("p");function t(){w.hidden=c.checked;}c.addEventListener("change",t);t();})();</script>';
	echo '<datalist id="memoria-luoghi-adm">';
	foreach ( memoria_places() as $p ) {
		echo '<option value="' . esc_attr( $p ) . '">';
	}
	echo '</datalist><p class="description">Nome e cognome: titolo. Foto: "Immagine in evidenza". Testo: editor qui sopra. Le righe della scheda e il manifesto si compongono da questi campi. Pubblicare solo con il consenso della famiglia.</p>';
	if ( 'publish' === $post->post_status ) {
		echo '<p><strong>Da stampare:</strong> ' . memoria_print_links( $post->ID ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

add_action( 'save_post_' . MEMORIA_CPT, function ( $id ) {
	if ( ! isset( $_POST['memoria_dati_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['memoria_dati_nonce'] ) ), 'memoria_dati' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	if ( isset( $_POST['mq'] ) && is_array( $_POST['mq'] ) ) {
		$src = wp_unslash( $_POST['mq'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$src['dopo_luogo'] = $src['dopo_l'] ?? '';
		$x = memoria_details_parse( $src );
		// Date scritte a mano in passato e non leggibili: restano finché non si sceglie una data.
		$prev = array( 'nascita' => memoria_meta( $id, 'nascita' ), 'morte' => memoria_meta( $id, 'morte' ) );
		memoria_details_save( $id, $x );
		foreach ( $prev as $k => $t ) {
			if ( ! $x[ $k ] && $t && ! memoria_parse_it_date( $t ) ) {
				update_post_meta( $id, MEMORIA_META . $k, $t );
			}
		}
	}
	if ( isset( $_POST['memoria_famiglia'] ) ) {
		update_post_meta( $id, MEMORIA_META . 'famiglia', sanitize_email( wp_unslash( $_POST['memoria_famiglia'] ) ) );
	}
	if ( isset( $_POST['memoria_fiori_n'] ) ) {
		update_post_meta( $id, MEMORIA_META . 'fiori', absint( $_POST['memoria_fiori_n'] ) );
	}
} );

// Ogni pubblicazione, modifica o rimozione aggiorna subito scheda ed elenco in cache.
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( MEMORIA_CPT === $post->post_type && ( 'publish' === $new || 'publish' === $old ) ) {
		memoria_purge_post( $post->ID );
	}
}, 10, 3 );

// Colonne nell'elenco dei necrologi in bacheca.
add_filter( 'manage_' . MEMORIA_CPT . '_posts_columns', function ( $c ) {
	$new = array();
	foreach ( $c as $k => $v ) {
		$new[ $k ] = $v;
		if ( 'title' === $k ) {
			$new['memoria_funerale'] = 'Funerale';
			$new['memoria_fiori']    = 'Fiori';
		}
	}
	return $new;
} );
add_action( 'manage_' . MEMORIA_CPT . '_posts_custom_column', function ( $col, $id ) {
	if ( 'memoria_funerale' === $col ) {
		echo esc_html( memoria_meta( $id, 'funerale' ) );
	} elseif ( 'memoria_fiori' === $col ) {
		echo (int) memoria_fiori( $id );
	}
}, 10, 2 );
