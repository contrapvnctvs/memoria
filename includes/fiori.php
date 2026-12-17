<?php
/**
 * Lascia un fiore: un fiore per persona al giorno per necrologio.
 * Passa da admin-ajax, quindi il conteggio è sempre aggiornato anche con la cache.
 */
defined( 'ABSPATH' ) || exit;

function memoria_fiori_valid( $id ) {
	return $id && MEMORIA_CPT === get_post_type( $id ) && 'publish' === get_post_status( $id ) && memoria_opt( 'on_fiori' );
}

function memoria_ajax_fiori() {
	$id = absint( $_REQUEST['id'] ?? 0 );
	if ( ! memoria_fiori_valid( $id ) ) {
		wp_send_json_error( null, 404 );
	}
	nocache_headers();
	wp_send_json_success( array( 'count' => memoria_fiori( $id ) ) );
}
add_action( 'wp_ajax_memoria_fiori', 'memoria_ajax_fiori' );
add_action( 'wp_ajax_nopriv_memoria_fiori', 'memoria_ajax_fiori' );

function memoria_ajax_fiore() {
	$id = absint( $_POST['id'] ?? 0 );
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! memoria_fiori_valid( $id ) ) {
		wp_send_json_error( null, 400 );
	}
	nocache_headers();
	$ip   = (string) ( $_SERVER['REMOTE_ADDR'] ?? '' );
	$ua   = substr( (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ), 0, 200 );
	$key  = 'memoria_f_' . md5( $ip . '|' . $ua . '|' . $id );
	$rate = 'memoria_fr_' . md5( $ip );
	$n    = (int) get_transient( $rate );
	if ( get_transient( $key ) || $n >= (int) memoria_opt( 'fl_hour' ) ) {
		wp_send_json_success( array( 'count' => memoria_fiori( $id ), 'already' => true ) );
	}
	$c = memoria_fiori( $id ) + 1;
	update_post_meta( $id, MEMORIA_META . 'fiori', $c );
	set_transient( $key, 1, DAY_IN_SECONDS );
	set_transient( $rate, $n + 1, HOUR_IN_SECONDS );
	wp_send_json_success( array( 'count' => $c ) );
}
add_action( 'wp_ajax_memoria_fiore', 'memoria_ajax_fiore' );
add_action( 'wp_ajax_nopriv_memoria_fiore', 'memoria_ajax_fiore' );
