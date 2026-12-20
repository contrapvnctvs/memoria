<?php
/**
 * Email HTML (tabelle e stili in linea: i programmi di posta non leggono CSS moderno né oklch).
 */
defined( 'ABSPATH' ) || exit;

function memoria_mail_colors() {
	return array(
		'acc' => memoria_hex( (string) memoria_opt( 'c_accent' ), '#48347b' ),
		'ink' => memoria_hex( (string) memoria_opt( 'c_ink' ), '#2e2838' ),
		'mut' => '#6f6a78',
		'bg'  => '#f4f2f7',
		'rul' => '#e4e0ea',
	);
}

function memoria_mail_btn( $url, $label, $kind = 'pri' ) {
	$c  = memoria_mail_colors();
	$bg = 'pri' === $kind ? $c['acc'] : ( 'wa' === $kind ? '#1f8a4c' : ( 'fb' === $kind ? '#2f5bd3' : '#ffffff' ) );
	$fg = 'sec' === $kind ? $c['acc'] : '#ffffff';
	$bd = 'sec' === $kind ? $c['acc'] : $bg;
	return '<a href="' . esc_url( $url ) . '" style="display:block;margin:0 0 10px;padding:14px 18px;background:' . $bg . ';border:2px solid ' . $bd . ';border-radius:8px;color:' . $fg . ';font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;text-align:center;text-decoration:none">' . esc_html( $label ) . '</a>';
}

/** Cornice comune: intestazione con logo, contenuto, piede. */
function memoria_mail_wrap( $pre, $inner ) {
	$c    = memoria_mail_colors();
	$logo = get_site_icon_url( 128 );
	$name = memoria_agency();
	$h    = '<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html( $name ) . '</title></head>';
	$h   .= '<body style="margin:0;padding:0;background:' . $c['bg'] . '">';
	$h   .= '<div style="display:none;max-height:0;overflow:hidden;opacity:0">' . esc_html( $pre ) . '</div>';
	$h   .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . $c['bg'] . '"><tr><td align="center" style="padding:24px 12px">';
	$h   .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;border:1px solid ' . $c['rul'] . '">';
	$h   .= '<tr><td style="padding:18px 24px;border-bottom:1px solid ' . $c['rul'] . '"><table role="presentation" cellpadding="0" cellspacing="0"><tr>'
		. ( $logo ? '<td style="padding-right:12px"><img src="' . esc_url( $logo ) . '" width="40" height="40" alt="" style="display:block;border-radius:8px"></td>' : '' )
		. '<td style="font-family:Georgia,serif;font-style:italic;font-size:20px;color:' . $c['acc'] . '">' . esc_html( $name ) . '</td></tr></table></td></tr>';
	$h   .= '<tr><td style="padding:24px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.5;color:' . $c['ink'] . '">' . $inner . '</td></tr>';
	$h   .= '</table><p style="font-family:Arial,Helvetica,sans-serif;font-size:12px;color:' . $c['mut'] . ';margin:14px 0 0">Email automatica dal sito ' . esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</p>';
	return $h . '</td></tr></table></body></html>';
}

/** Invio HTML con versione solo testo (alcuni programmi e filtri antispam la vogliono). */
function memoria_mail_send( $to, $subject, $html, $text ) {
	$alt = function ( $m ) use ( $text ) {
		$m->AltBody = $text;
	};
	add_action( 'phpmailer_init', $alt );
	$ok = wp_mail( $to, $subject, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
	remove_action( 'phpmailer_init', $alt );
	return $ok;
}

/** Link di stampa con la chiave del modulo rapido: chi legge l'email spesso non è collegato al sito. */
function memoria_mail_print_url( $id, $type, $extra = array() ) {
	$a = array( 'memoria_stampa' => $type, 'id' => (int) $id );
	if ( function_exists( 'memoria_q_key' ) && memoria_q_key() ) {
		$a['k'] = memoria_q_key();
	}
	return add_query_arg( $a + $extra, home_url( '/' ) );
}

/** Notifica allo staff: necrologio pubblicato o modificato dal modulo rapido. */
function memoria_mail_published( $id, $edit = false ) {
	$c     = memoria_mail_colors();
	$name  = get_the_title( $id );
	$url   = get_permalink( $id );
	$quick = function_exists( 'memoria_q_url' ) ? memoria_q_url() : '';
	$what  = $edit ? 'modificato' : 'pubblicato';

	$rows = array();
	foreach ( array( 't_birth' => 'nascita', 't_death' => 'morte', 't_place' => 'luogo', 't_wake' => 'camera', 't_rosary' => 'rosario', 't_funeral' => 'funerale', 't_after' => 'dopo' ) as $lab => $k ) {
		$v = memoria_meta( $id, $k );
		if ( '' !== $v ) {
			$rows[ 't_rosary' === $lab ? memoria_ros_label( $id ) : memoria_t( $lab ) ] = $v;
		}
	}
	$onl = memoria_online_line( $id, true );
	if ( $onl ) {
		$o_full         = memoria_online( $id );
		$rows['Online'] = str_replace( "\n", ' · ', $onl ) . ( $o_full['url'] ? ' · ' . $o_full['url'] : '' );
	}
	$photo = get_the_post_thumbnail_url( $id, 'medium' );
	$body  = wp_kses( (string) get_post_field( 'post_content', $id ), array( 'p' => array(), 'br' => array(), 'strong' => array(), 'em' => array() ) );
	$body  = str_replace( '<p>', '<p style="margin:0 0 12px;font-family:Georgia,serif;font-size:17px;line-height:1.6">', $body );

	$in  = '<p style="margin:0 0 4px;font-size:13px;letter-spacing:.08em;text-transform:uppercase;color:' . $c['mut'] . '">Necrologio ' . $what . '</p>';
	$in .= '<h1 style="margin:0 0 18px;font-family:Georgia,serif;font-weight:normal;font-size:28px;line-height:1.2;color:' . $c['ink'] . '">' . esc_html( $name ) . '</h1>';
	$in .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>';
	if ( $photo ) {
		$in .= '<td width="96" valign="top" style="padding:0 14px 16px 0"><img src="' . esc_url( $photo ) . '" width="96" alt="" style="display:block;width:96px;height:auto;border-radius:6px;border:1px solid ' . $c['rul'] . '"></td>';
	}
	$in .= '<td valign="top"><table role="presentation" width="100%" cellpadding="0" cellspacing="0">';
	foreach ( $rows as $l => $v ) {
		$in .= '<tr><td valign="top" style="padding:6px 10px 6px 0;font-size:13px;color:' . $c['mut'] . ';white-space:nowrap;border-bottom:1px solid ' . $c['rul'] . '">' . esc_html( $l ) . '</td><td style="padding:6px 0;font-size:15px;border-bottom:1px solid ' . $c['rul'] . '">' . esc_html( $v ) . '</td></tr>';
	}
	$in .= '</table></td></tr></table>';
	$in .= '<div style="margin:18px 0 22px;padding:16px 18px;background:' . $c['bg'] . ';border-radius:8px">' . $body . '</div>';

	// Azioni: prima quelle di ogni volta, poi le correzioni.
	$in .= memoria_mail_btn( $url, 'Apri il necrologio' );
	$in .= memoria_mail_btn( 'https://wa.me/?text=' . rawurlencode( memoria_t( 'q_wa', array( 'nome' => $name, 'link' => memoria_share_url( $id, 'whatsapp', 'agenzia' ) ) ) ), 'Invia su WhatsApp', 'wa' );
	$in .= memoria_mail_btn( memoria_mail_print_url( $id, 'manifesto' ), 'Manifesto, immagine e PDF', 'sec' );
	if ( memoria_fb_ok( $id ) ) {
		$in .= memoria_mail_btn( memoria_mail_print_url( $id, 'manifesto', array( 'fb' => 1 ) ), 'Prepara il post Facebook', 'fb' );
	}
	if ( $quick ) {
		$in .= memoria_mail_btn( add_query_arg( 'edit', $id, $quick ), 'Correggi o togli dal sito', 'sec' );
	}
	$in .= '<p style="margin:16px 0 0;font-size:13px;color:' . $c['mut'] . '">Dalla bacheca di WordPress: <a href="' . esc_url( admin_url( 'post.php?post=' . $id . '&action=edit' ) ) . '" style="color:' . $c['acc'] . '">modifica completa</a>.</p>';

	$text  = 'Necrologio ' . $what . ': ' . $name . "\n\n";
	foreach ( $rows as $l => $v ) {
		$text .= $l . ': ' . $v . "\n";
	}
	$text .= "\n" . trim( wp_strip_all_tags( str_replace( '</p>', "\n\n", (string) get_post_field( 'post_content', $id ) ) ) ) . "\n\n";
	$text .= 'Apri: ' . $url . "\nManifesto: " . memoria_mail_print_url( $id, 'manifesto' ) . ( $quick ? "\nCorreggi o togli: " . add_query_arg( 'edit', $id, $quick ) : '' ) . "\n";

	$to = is_email( memoria_opt( 'q_notify' ) ) ? memoria_opt( 'q_notify' ) : get_option( 'admin_email' );
	return memoria_mail_send( $to, ( $edit ? 'Necrologio modificato: ' : 'Necrologio pubblicato: ' ) . $name, memoria_mail_wrap( 'Necrologio ' . $what . ': ' . $name, $in ), $text );
}
