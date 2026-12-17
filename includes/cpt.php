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
	add_meta_box( 'memoria_dati', 'Dati del necrologio', function ( $post ) {
		wp_nonce_field( 'memoria_dati', 'memoria_dati_nonce' );
		foreach ( memoria_fields_meta() as $k => $l ) {
			printf(
				'<p><label for="memoria_%1$s"><strong>%2$s</strong></label><br><input type="text" class="widefat" id="memoria_%1$s" name="memoria_%1$s" value="%3$s"></p>',
				esc_attr( $k ), esc_html( $l ), esc_attr( memoria_meta( $post->ID, $k ) )
			);
		}
		echo '<p>Nome e cognome: titolo. Foto: "Immagine in evidenza". Testo del necrologio: editor qui sopra. Pubblicare solo con il consenso della famiglia.</p>';
		echo '<p><label for="memoria_fiori_n"><strong>Fiori lasciati</strong></label><br><input type="number" min="0" id="memoria_fiori_n" name="memoria_fiori_n" value="' . (int) memoria_fiori( $post->ID ) . '" style="width:110px"></p>';
	}, MEMORIA_CPT, 'normal', 'high' );
} );

add_action( 'save_post_' . MEMORIA_CPT, function ( $id ) {
	if ( ! isset( $_POST['memoria_dati_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['memoria_dati_nonce'] ) ), 'memoria_dati' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	foreach ( array_keys( memoria_fields_meta() ) as $k ) {
		if ( isset( $_POST[ 'memoria_' . $k ] ) ) {
			update_post_meta( $id, MEMORIA_META . $k, sanitize_text_field( wp_unslash( $_POST[ 'memoria_' . $k ] ) ) );
		}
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
