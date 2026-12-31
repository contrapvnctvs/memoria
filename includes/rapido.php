<?php
/**
 * Modulo rapido da telefono: pagina con [necrologio_rapido], aperta solo con ?k=CHIAVE.
 * Pubblica, modifica, toglie dal sito e porta alle stampe.
 */
defined( 'ABSPATH' ) || exit;

function memoria_q_key() {
	return (string) memoria_opt( 'q_key' );
}

function memoria_q_ok() {
	$k = memoria_q_key();
	return memoria_opt( 'q_on' ) && strlen( $k ) >= 16 && isset( $_REQUEST['k'] ) && hash_equals( $k, (string) wp_unslash( $_REQUEST['k'] ) );
}

function memoria_q_url( $args = array() ) {
	$p = (int) memoria_opt( 'q_page' );
	return $p ? add_query_arg( array_merge( array( 'k' => memoria_q_key() ), $args ), get_permalink( $p ) ) : '';
}

/** Data AAAA-MM-GG in italiano ("3 marzo 1938"); stringa vuota se assente o non valida. */
function memoria_it_date( $ymd, $format = 'j F Y' ) {
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $ymd ) ) {
		return '';
	}
	$ts = strtotime( $ymd . ' 12:00' );
	return $ts ? mb_strtolower( date_i18n( $format, $ts ) ) : '';
}

/** "3 marzo 1938" → "1938-03-03" (anche per i necrologi scritti a mano). */
function memoria_parse_it_date( $s ) {
	$m = array( 'gennaio' => 1, 'febbraio' => 2, 'marzo' => 3, 'aprile' => 4, 'maggio' => 5, 'giugno' => 6, 'luglio' => 7, 'agosto' => 8, 'settembre' => 9, 'ottobre' => 10, 'novembre' => 11, 'dicembre' => 12,
		'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4, 'may' => 5, 'june' => 6, 'july' => 7, 'august' => 8, 'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12 );
	if ( preg_match( '/(\d{1,2})\s+([a-zà-ù]+)\s+(\d{4})/iu', (string) $s, $x ) && isset( $m[ mb_strtolower( $x[2] ) ] ) ) {
		return sprintf( '%04d-%02d-%02d', $x[3], $m[ mb_strtolower( $x[2] ) ], $x[1] );
	}
	if ( preg_match( '/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})$/', trim( (string) $s ), $x ) ) {
		return sprintf( '%04d-%02d-%02d', $x[3], $x[2], $x[1] );
	}
	return '';
}

/** Età in anni compiuti, se entrambe le date sono leggibili. */
function memoria_age( $id ) {
	$n = get_post_meta( $id, MEMORIA_META . 'raw_nascita', true ) ?: memoria_parse_it_date( memoria_meta( $id, 'nascita' ) );
	$m = get_post_meta( $id, MEMORIA_META . 'raw_morte', true ) ?: memoria_parse_it_date( memoria_meta( $id, 'morte' ) );
	if ( ! $n || ! $m ) {
		return 0;
	}
	$a = date_diff( date_create( $n ), date_create( $m ) );
	return ( $a && ! $a->invert ) ? (int) $a->y : 0;
}

function memoria_is_q_page() {
	if ( ! is_page() ) {
		return false;
	}
	$id = get_queried_object_id();
	return ( (int) memoria_opt( 'q_page' ) === (int) $id ) || has_shortcode( (string) get_post_field( 'post_content', $id ), 'necrologio_rapido' );
}

// Pagina fuori da Google e dalla cache.
add_action( 'template_redirect', function () {
	if ( memoria_is_q_page() ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
	}
}, 1 );

/** Funerale in testo, dai campi separati. */
function memoria_funeral_text( $f_data, $f_ora, $f_luogo ) {
	$d   = memoria_it_date( $f_data, 'l j F' );
	$out = $d ? mb_strtoupper( mb_substr( $d, 0, 1 ) ) . mb_substr( $d, 1 ) : '';
	if ( preg_match( '/^\d{1,2}:\d{2}$/', $f_ora ) ) {
		$out .= ( $out ? ', ' : '' ) . 'ore ' . $f_ora;
	}
	if ( $f_luogo ) {
		$out .= ( $out ? ', ' : '' ) . $f_luogo;
	}
	return $out;
}

// Salvataggio: nuovo, modifica, togli dal sito.
add_action( 'init', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['memoria_quick'] ) ) {
		return;
	}
	if ( ! memoria_q_ok() || ! empty( $_POST['memoria_hp'] ) ) {
		wp_die( 'Accesso non valido.', '', array( 'response' => 403 ) );
	}
	$back = memoria_q_url();
	if ( ! $back ) {
		$back = remove_query_arg( array( 'ok', 'err', 'edit', 'tolto' ), wp_get_referer() ? wp_get_referer() : home_url( '/' ) );
	}
	$edit = absint( $_POST['memoria_edit'] ?? 0 );
	if ( $edit && ( MEMORIA_CPT !== get_post_type( $edit ) ) ) {
		wp_die( 'Necrologio non trovato.', '', array( 'response' => 404 ) );
	}

	// Togli dal sito: torna in bozza, recuperabile dalla bacheca.
	if ( $edit && ! empty( $_POST['memoria_unpublish'] ) ) {
		wp_update_post( array( 'ID' => $edit, 'post_status' => 'draft' ) );
		memoria_purge_post( $edit );
		wp_safe_redirect( add_query_arg( 'tolto', $edit, $back ) );
		exit;
	}

	$n = (int) get_transient( 'memoria_quick_count' );
	if ( $n >= (int) memoria_opt( 'q_rate' ) ) {
		wp_safe_redirect( add_query_arg( 'err', 'limite', $back ) );
		exit;
	}
	$nomep   = trim( sanitize_text_field( wp_unslash( $_POST['nome'] ?? '' ) ) );
	$cognome = trim( sanitize_text_field( wp_unslash( $_POST['cognome'] ?? '' ) ) );
	$con_t   = sanitize_key( wp_unslash( $_POST['coniuge_tipo'] ?? '' ) );
	$con_t   = isset( memoria_spouse_types()[ $con_t ] ) ? $con_t : '';
	$coniuge = $con_t ? trim( sanitize_text_field( wp_unslash( $_POST['coniuge'] ?? '' ) ) ) : '';
	$con_t   = $coniuge ? $con_t : '';
	$nome    = trim( $nomep . ' ' . $cognome . ( $coniuge ? ' ' . ( 'ved' === $con_t ? 'ved.' : $con_t ) . ' ' . $coniuge : '' ) );
	if ( '' === $nomep || '' === $cognome || ( ! $edit && empty( $_POST['consenso'] ) ) ) {
		wp_safe_redirect( add_query_arg( array_filter( array( 'err' => 'dati', 'edit' => $edit ?: null ) ), $back ) );
		exit;
	}
	$x      = memoria_details_parse( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$raw    = array( 'nascita' => $x['nascita'], 'morte' => $x['morte'] );
	$testo   = sanitize_textarea_field( wp_unslash( $_POST['testo'] ?? '' ) );
	$fam     = sanitize_email( wp_unslash( $_POST['famiglia'] ?? '' ) );
	$morte   = memoria_it_date( $raw['morte'] );
	if ( '' === $testo ) {
		$testo = memoria_default_text( $nome, $raw['nascita'] ?? '', $raw['morte'] );
	}

	$post = array(
		'post_type'    => MEMORIA_CPT,
		'post_title'   => $nome,
		'post_content' => wpautop( esc_html( $testo ) ),
	);
	if ( $edit ) {
		$post['ID'] = $edit;
		$id         = wp_update_post( $post, true );
	} else {
		$admins                 = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
		$post['post_status']    = 'publish';
		$post['post_author']    = $admins ? (int) $admins[0] : 1;
		$post['comment_status'] = 'open';
		// Indirizzo con la data della scomparsa: niente "-2" per gli omonimi e niente ambiguità (giovanni-bertolino-16-12-2026).
		if ( $raw['morte'] ) {
			$post['post_name'] = sanitize_title( $nomep . ' ' . $cognome . ' ' . gmdate( 'd-m-Y', strtotime( $raw['morte'] . ' 12:00' ) ) );
		}
		$id                     = wp_insert_post( $post, true );
	}
	if ( is_wp_error( $id ) || ! $id ) {
		wp_safe_redirect( add_query_arg( 'err', 'salvataggio', $back ) );
		exit;
	}
	memoria_details_save( $id, $x );
	update_post_meta( $id, MEMORIA_META . 'famiglia', $fam );
	update_post_meta( $id, MEMORIA_META . 'raw_nomep', $nomep );
	update_post_meta( $id, MEMORIA_META . 'raw_cognome', $cognome );
	update_post_meta( $id, MEMORIA_META . 'raw_contipo', $con_t );
	update_post_meta( $id, MEMORIA_META . 'raw_coniuge', $coniuge );
	$soc = (string) get_post_meta( $id, MEMORIA_META . 'raw_social', true );
	update_post_meta( $id, MEMORIA_META . 'raw_social', ! empty( $_POST['social_ok'] ) ? ( $soc ? $soc : current_time( 'mysql' ) ) : '' );
	$gen = sanitize_key( wp_unslash( $_POST['genere'] ?? '' ) );
	update_post_meta( $id, MEMORIA_META . 'genere', in_array( $gen, array( 'u', 'd' ), true ) ? $gen : '' );
	$lg = absint( $_POST['lg_id'] ?? 0 );
	if ( $lg && function_exists( 'memoria_legami_add' ) ) {
		memoria_legami_add( $id, $lg, sanitize_key( wp_unslash( $_POST['lg_rel'] ?? '' ) ) );
	}
	if ( ! $edit ) {
		update_post_meta( $id, MEMORIA_META . 'consenso', current_time( 'mysql' ) );
	}

	if ( $edit && ! empty( $_POST['togli_foto'] ) ) {
		delete_post_thumbnail( $id );
		delete_post_meta( $id, MEMORIA_META . 'foto_focus' );
	}
	$focus = memoria_focus_sanitize( wp_unslash( $_POST['foto_focus'] ?? '' ) );
	if ( ! empty( $_FILES['foto']['name'] ) && empty( $_FILES['foto']['error'] ) && $_FILES['foto']['size'] < 12 * 1024 * 1024 ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$check = wp_check_filetype_and_ext( $_FILES['foto']['tmp_name'], $_FILES['foto']['name'] );
		if ( ! empty( $check['type'] ) && 0 === strpos( $check['type'], 'image/' ) ) {
			$att = media_handle_upload( 'foto', $id, array( 'post_title' => $nome ), array( 'test_form' => false ) );
			if ( ! is_wp_error( $att ) ) {
				set_post_thumbnail( $id, $att );
				if ( $focus ) {
					update_post_meta( $id, MEMORIA_META . 'foto_focus', $focus );
				} else {
					delete_post_meta( $id, MEMORIA_META . 'foto_focus' );
				}
			}
		}
	}

	set_transient( 'memoria_quick_count', $n + 1, HOUR_IN_SECONDS );
	memoria_purge_post( $id );

	memoria_mail_published( $id, (bool) $edit );

	wp_safe_redirect( add_query_arg( $edit ? 'mod' : 'ok', $id, $back ) );
	exit;
} );

/** "9,30-12.30 e 14-18" → "9:30–12:30 e 14–18". */
function memoria_orari( $s ) {
	$s = preg_replace( '/\b(\d{1,2})[.,](\d{2})\b/', '$1:$2', trim( $s ) );
	$s = preg_replace( '/\s*-\s*/', '–', $s );
	return preg_replace( '/\s{2,}/', ' ', $s );
}

/** Camera ardente su due righe: "venerdì 18 dicembre, 9–12:30 e 14:30–18" / "Casa funeraria Memoria". */
function memoria_cam_text( $c ) {
	$a = trim( ( $c['data'] ? memoria_it_date( $c['data'], 'l j F' ) : '' ) . ( $c['orari'] ? ( $c['data'] ? ', ' : '' ) . $c['orari'] : '' ) );
	return trim( $a . ( $a && $c['luogo'] ? "\n" : '' ) . $c['luogo'] );
}

/** "Nella medesima parrocchia" quando il rosario è nello stesso luogo del funerale. */
function memoria_same_place( $f_luogo ) {
	if ( preg_match( '/^\s*(chiesa|parrocchia|basilica|cappella|cattedrale|sala)\b/iu', $f_luogo, $m ) ) {
		return 'Nella medesima ' . mb_strtolower( $m[1] );
	}
	if ( preg_match( '/^\s*(santuario|duomo|tempio)\b/iu', $f_luogo, $m ) ) {
		return 'Nel medesimo ' . mb_strtolower( $m[1] );
	}
	return 'Nel luogo del funerale';
}

function memoria_ros_text( $r, $f_luogo ) {
	$a = trim( ( $r['data'] ? memoria_it_date( $r['data'], 'l j F' ) : '' ) . ( $r['ora'] ? ( $r['data'] ? ', ' : '' ) . 'ore ' . $r['ora'] : '' ) );
	$l = $r['stesso'] ? memoria_same_place( $f_luogo ) : $r['luogo'];
	return trim( $a . ( $a && $l ? "\n" : '' ) . $l );
}

/** Luoghi da suggerire: quelli già usati (i più frequenti prima) e quelli verificati delle impostazioni. */
function memoria_places() {
	global $wpdb;
	$keys = array( 'raw_fluogo', 'raw_cluogo', 'raw_rluogo', 'raw_dopol' );
	$in   = implode( ',', array_map( function ( $k ) {
		return "'" . esc_sql( MEMORIA_META . $k ) . "'";
	}, $keys ) );
	$used = $wpdb->get_col( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key IN ($in) AND meta_value <> '' GROUP BY meta_value ORDER BY COUNT(*) DESC, MAX(meta_id) DESC LIMIT 120" ); // phpcs:ignore
	$seed = array_filter( array_map( 'trim', explode( "\n", (string) memoria_opt( 'q_places' ) ) ) );
	$all  = array();
	foreach ( array_merge( $used, $seed ) as $p ) {
		$k = mb_strtolower( $p );
		if ( ! isset( $all[ $k ] ) && mb_strlen( $p ) > 3 ) {
			$all[ $k ] = $p;
		}
	}
	return array_values( $all );
}

/** "in Bianchi" (marito in vita) o "ved. Bianchi" (vedova), sotto il nome sul manifesto. */
function memoria_spouse_types() {
	return array( 'in' => 'in … (coniugata)', 'ved' => 'ved. … (vedova)' );
}

function memoria_spouse_line( $id ) {
	$t = (string) get_post_meta( $id, MEMORIA_META . 'raw_contipo', true );
	$c = (string) get_post_meta( $id, MEMORIA_META . 'raw_coniuge', true );
	return $t && $c ? ( 'ved' === $t ? 'ved.' : $t ) . ' ' . $c : '';
}

/** Rosario (cattolico) o veglia di preghiera: cambia solo l'etichetta della riga. */
function memoria_ros_types() {
	return array( 'rosario' => memoria_t( 't_rosary' ), 'veglia' => 'Veglia di preghiera', 'saluto' => 'Ultimo saluto', 'commiato' => 'Cerimonia di commiato' );
}

function memoria_ros_label( $id ) {
	$t = memoria_ros_types();
	return $t[ (string) get_post_meta( $id, MEMORIA_META . 'raw_rtipo', true ) ] ?? $t['rosario'];
}

function memoria_after_types() {
	return array(
		'cremazione'  => 'Cremazione',
		'tumulazione' => 'Tumulazione',
		'inumazione'  => 'Sepoltura in terra',
	);
}

function memoria_after_options( $cur ) {
	$h = '<option value="">Non indicare</option>';
	foreach ( memoria_after_types() as $v => $l ) {
		$h .= '<option value="' . esc_attr( $v ) . '"' . selected( $cur, $v, false ) . '>' . esc_html( $l ) . '</option>';
	}
	return $h;
}

/** Testo per la scheda del sito: "Cremazione, Tempio Crematorio Socrem di Torino". */
function memoria_after_text( $tipo, $luogo ) {
	$t = memoria_after_types()[ $tipo ] ?? '';
	return trim( $t . ( $t && $luogo ? ', ' : '' ) . ( $t ? $luogo : '' ) );
}

/** Valori del modulo per un necrologio esistente (anche se scritto a mano in bacheca). */
function memoria_q_values( $id ) {
	$g   = function ( $k ) use ( $id ) {
		return (string) get_post_meta( $id, MEMORIA_META . $k, true );
	};
	$raw = $g( 'raw_fdata' ) || $g( 'raw_fora' ) || $g( 'raw_fluogo' );
	$txt = trim( wp_strip_all_tags( str_replace( array( '</p>', '<br />', '<br>' ), array( "\n\n", "\n", "\n" ), (string) get_post_field( 'post_content', $id ) ) ) );
	return array(
		'nome'     => $g( 'raw_cognome' ) ? $g( 'raw_nomep' ) : memoria_split_name( get_the_title( $id ) )[0],
		'cognome'  => $g( 'raw_cognome' ) ?: memoria_split_name( get_the_title( $id ) )[1],
		'coniuge_tipo' => $g( 'raw_contipo' ),
		'coniuge'  => $g( 'raw_coniuge' ),
		'nascita'  => $g( 'raw_nascita' ) ?: memoria_parse_it_date( memoria_meta( $id, 'nascita' ) ),
		'morte'    => $g( 'raw_morte' ) ?: memoria_parse_it_date( memoria_meta( $id, 'morte' ) ),
		'luogo'    => memoria_meta( $id, 'luogo' ),
		'f_data'   => $g( 'raw_fdata' ),
		'f_ora'    => $g( 'raw_fora' ),
		'f_luogo'  => $raw ? $g( 'raw_fluogo' ) : memoria_meta( $id, 'funerale' ),
		'testo'    => preg_replace( "/\n{3,}/", "\n\n", $txt ),
		'famiglia' => $g( 'famiglia' ),
		'cam_luogo'  => $g( 'raw_cluogo' ) ?: ( $g( 'raw_cdata' ) || $g( 'raw_corari' ) ? '' : $g( 'camera' ) ),
		'cam_data'   => $g( 'raw_cdata' ),
		'cam_orari'  => $g( 'raw_corari' ),
		'ros_data'   => $g( 'raw_rdata' ),
		'ros_ora'    => $g( 'raw_rora' ),
		'ros_luogo'  => $g( 'raw_rluogo' ) ?: ( $g( 'raw_rdata' ) || $g( 'raw_rora' ) || $g( 'raw_rstesso' ) ? '' : $g( 'rosario' ) ),
		'ros_stesso' => $g( 'raw_rstesso' ),
		'ros_tipo'   => $g( 'raw_rtipo' ) ?: 'rosario',
		'social_ok'  => $g( 'raw_social' ),
		'genere'     => $g( 'genere' ),
		'on_url'     => $g( 'raw_ourl' ),
		'on_id'      => $g( 'raw_oid' ),
		'on_note'    => $g( 'raw_onote' ),
		'dopo'     => $g( 'raw_dopo' ),
		'dopo_l'   => $g( 'raw_dopol' ),
		'foto'     => has_post_thumbnail( $id ),
	);
}

function memoria_q_css() {
	$acc = esc_attr( memoria_opt( 'c_accent' ) );
	return '<style>
.memoria-q{--qa:' . $acc . ';max-width:560px;margin:0 auto;padding:28px 18px 56px;font-size:17px;box-sizing:border-box}
.memoria-q *{box-sizing:border-box}
.memoria-q h1{font-size:28px;line-height:1.2;padding-bottom:6px;color:var(--qa)}
.memoria-q h2{font-size:20px;margin:36px 0 8px;padding:0;color:var(--qa)}
.memoria-q label{display:block;font-weight:600;margin:16px 0 6px;color:oklch(25% 0.02 60)}
.memoria-q small{display:block;font-weight:400;color:oklch(50% 0.02 60)}
.memoria-q input[type=text],.memoria-q input[type=email],.memoria-q input[type=date],.memoria-q input[type=time],.memoria-q textarea{width:100%;font-family:inherit;font-size:18px;padding:12px 14px;border:1px solid oklch(85% 0.015 60);border-radius:10px;background:oklch(99% 0.003 60)}
.memoria-q .row{display:grid;gap:12px}.memoria-q .row>*{min-width:0}
.memoria-q fieldset{border:1px solid oklch(90% 0.012 60);border-radius:12px;padding:6px 14px 16px;margin:20px 0 0;min-width:0}
.memoria-q legend{font-weight:700;padding:0 6px;color:var(--qa)}
.memoria-q select{width:100%;font-family:inherit;font-size:18px;padding:12px 10px;border:1px solid oklch(85% 0.015 60);border-radius:10px;background:oklch(99% 0.003 60);color:inherit}
.memoria-q details.more{margin-top:16px}
.memoria-q .vprev{display:flex;gap:14px;align-items:center;justify-content:center;margin-top:12px}
.memoria-q .vprev[hidden]{display:none}
.memoria-q .vbox{position:relative;width:96px;height:120px;overflow:hidden;border-radius:6px;background:oklch(92% 0.01 290);flex:none;box-shadow:0 2px 8px oklch(30% 0.05 290 / .2)}
.memoria-q .vmsg{font-size:15px;text-align:left;color:oklch(35% 0.03 290)}
.memoria-q fieldset.sub{margin-top:12px;padding:4px 12px 14px}
.memoria-q details.more summary{cursor:pointer;font-weight:600;color:var(--qa);padding:6px 0}
.memoria-q .foto{padding:14px;border:2px dashed oklch(80% 0.02 60);border-radius:12px;text-align:center;background:oklch(97% 0.008 60)}
.memoria-q .foto input{max-width:100%}
.memoria-q .cons{display:flex;gap:10px;align-items:flex-start;font-weight:400;margin-top:20px}
.memoria-q .cons input{width:24px;height:24px;flex:none;margin-top:2px}
.memoria-q button,.memoria-q .btn{display:flex!important;align-items:center;justify-content:center;width:100%;min-height:56px;margin-top:18px;padding:12px 16px!important;font-size:19px;font-weight:700;border:0;border-radius:12px;background:var(--qa)!important;background-image:none!important;color:oklch(100% 0 0)!important;text-align:center;text-decoration:none!important;cursor:pointer;line-height:1.3!important}
.memoria-q .btn.wa{background:oklch(52% 0.15 150)!important}
.memoria-q .btn.fb{background:oklch(52% 0.17 262)!important}
.memoria-q .btn.sec,.memoria-q button.sec{background:oklch(94% 0.01 60)!important;color:oklch(30% 0.03 60)!important}
.memoria-q button.danger{background:oklch(95% 0.03 25)!important;color:oklch(42% 0.13 25)!important;min-height:48px;font-size:16px}
.memoria-q .msg{padding:16px;border-radius:12px;margin:14px 0;background:oklch(95% 0.05 150);color:oklch(30% 0.08 150)}
.memoria-q .msg.err{background:oklch(95% 0.04 25);color:oklch(40% 0.12 25)}
.memoria-q .qr{display:block;width:220px;height:220px;margin:16px auto 0;image-rendering:pixelated}
.memoria-q .pr{display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px}.memoria-q .pr .btn{font-size:15px;min-height:48px;margin-top:10px}
.memoria-q .list{list-style:none;margin:8px 0 0;padding:0}
.memoria-q .list li{display:flex;align-items:center;gap:10px;padding:12px 0;border-bottom:1px solid oklch(92% 0.01 60)}
.memoria-q .list .nm{flex:1;min-width:0;font-weight:600}.memoria-q .list .nm small{font-weight:400}
.memoria-q .list a{flex:none;padding:10px 14px;border-radius:10px;background:oklch(94% 0.01 60);color:oklch(30% 0.03 60)!important;text-decoration:none!important;font-weight:600;font-size:15px;background-image:none!important}
.memoria-hp{position:absolute!important;left:-9999px!important;height:1px;overflow:hidden}
.memoria-q input[type=url],.memoria-q input[type=number],.memoria-q input[type=tel]{width:100%;font-family:inherit;font-size:18px;padding:12px 14px;border:1px solid oklch(85% 0.015 60);border-radius:10px;background:oklch(99% 0.003 60)}
.memoria-q input:focus,.memoria-q select:focus,.memoria-q textarea:focus{outline:none;border-color:var(--qa);box-shadow:0 0 0 3px color-mix(in oklch,var(--qa) 22%,transparent)}
.memoria-q details.more>summary,.memoria-q details.morelist>summary{list-style:none;display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:52px;padding:12px 14px;border-radius:10px;background:oklch(96% 0.012 290);outline:none;line-height:1.35}
.memoria-q details>summary::-webkit-details-marker{display:none}
.memoria-q details.more>summary::after,.memoria-q details.morelist>summary::after{content:"+";flex:none;font-size:24px;font-weight:400;line-height:1}
.memoria-q details[open].more>summary::after,.memoria-q details[open].morelist>summary::after{content:"–"}
.memoria-q details.morelist{margin-top:10px}
.memoria-q .foto{position:relative}
.memoria-q .foto input[type=file]{width:100%;font-size:16px}
.memoria-q .foto input[type=file]::file-selector-button{display:block;width:100%;margin:6px 0 8px;min-height:52px;padding:10px 16px;border:0;border-radius:10px;background:var(--qa);color:oklch(100% 0 0);font:700 17px/1.2 inherit;cursor:pointer}
.memoria-q form[enctype]>button[type=submit]{position:sticky;bottom:12px;z-index:5;box-shadow:0 6px 20px oklch(25% 0.05 290 / .28)}
@media (max-width:520px){
.memoria-q{padding:12px 2px 40px}
.memoria-q h1{font-size:25px}
.memoria-q .card{padding:12px 12px 14px;border-radius:12px}
.memoria-q details.more>summary{padding:12px}
.memoria-q details.more .sub{padding:2px 12px 14px}
.memoria-q .pr{grid-template-columns:1fr}
}
/* Schede: compatte dentro, ariose fra loro */
.memoria-q form{display:flex;flex-direction:column;gap:14px;margin-top:18px}
.memoria-q .card{margin:0;padding:14px 16px 16px;border:1px solid oklch(91% 0.01 290);border-radius:14px;background:oklch(100% 0 0)}
.memoria-q .card h3{margin:0 0 2px!important;padding:0!important;font-family:inherit!important;font-weight:700!important;font-size:12.5px!important;line-height:1.3!important;letter-spacing:.12em!important;text-transform:uppercase;color:var(--qa)!important}
.memoria-q .card>label:first-of-type,.memoria-q .card h3+.row label,.memoria-q .card h3+label{margin-top:8px}
.memoria-q label{font-size:15px;margin:12px 0 5px}
.memoria-q label small{display:inline;margin-left:6px;font-size:13px}
.memoria-q input[type=text],.memoria-q input[type=email],.memoria-q input[type=date],.memoria-q input[type=time],.memoria-q input[type=url],.memoria-q select,.memoria-q textarea{min-height:48px;font-size:17px;padding:10px 12px}
.memoria-q input::placeholder,.memoria-q textarea::placeholder{color:oklch(62% 0.015 290);opacity:1}
.memoria-q textarea{min-height:110px}
.memoria-q .cond[hidden]{display:none}
.memoria-q .foto{margin-top:14px;padding:0;border:0;background:none;text-align:left}
.memoria-q .foto input[type=file]{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}
.memoria-q .foto .fbtn{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;margin:0;min-height:64px;padding:10px 14px;border:2px dashed oklch(80% 0.03 290);border-radius:12px;background:oklch(98% 0.008 290);color:var(--qa);font-weight:700;font-size:17px;cursor:pointer;text-align:center;line-height:1.3}
.memoria-q .foto .fbtn small{display:block;margin:0;font-weight:400;font-size:13px;color:oklch(50% 0.02 290)}
.memoria-q .foto input:focus-visible+.x,.memoria-q .foto .fbtn:active{background:oklch(95% 0.02 290)}
.memoria-q .vprev{justify-content:flex-start}
.memoria-q details.more.card{padding:0;overflow:hidden}
.memoria-q details.more>summary{margin:0;border-radius:0;background:none;min-height:60px;padding:12px 16px}
.memoria-q details.more>summary span{font-weight:700;color:var(--qa)}
.memoria-q details.more>summary small{display:block;margin-top:2px;font-weight:400;font-size:13px;color:oklch(50% 0.02 290)}
.memoria-q details.more .sub{padding:4px 16px 16px;border-top:1px solid oklch(93% 0.008 290)}
.memoria-q details.more .sub h4{margin:12px 0 0!important;padding:0!important;font-family:inherit!important;font-weight:700!important;font-size:15px!important;line-height:1.3!important;letter-spacing:0!important;text-transform:none!important;color:oklch(30% 0.03 290)!important}
.memoria-q details.more .sub h4+select{margin-top:8px}
.memoria-q .cons{margin:0;font-size:16px;line-height:1.4}
.memoria-q .cons.sm{margin-top:12px;font-size:15px}
.memoria-q p.hint{margin:10px 0 0;font-size:13.5px;line-height:1.45;color:oklch(48% 0.02 290)}
.memoria-q ul.hint{list-style:none;padding:0;margin:4px 0 6px;font-size:13.5px;line-height:1.45;color:oklch(48% 0.02 290)}
.memoria-q .cbox{display:flex;flex-direction:column;gap:14px;background:oklch(98% 0.006 290)}
.memoria-q form[enctype]>button[type=submit]{margin-top:2px}
/* Tema: niente colonna laterale, titolo doppio e chat di WhatsApp su questa pagina di servizio */
body.memoria-q-page #sidebar,body.memoria-q-page .main_title,body.memoria-q-page #ht-ctc-chat,body.memoria-q-page .ht-ctc,body.memoria-q-page #main-content .container::before{display:none!important}
body.memoria-q-page #left-area{width:100%!important;padding:0!important;float:none!important}
@media (max-width:980px){body.memoria-q-page #main-content .container{padding-top:16px!important}}
/* Campi affiancati: due colonne solo se ognuno ha almeno 13rem, altrimenti uno sotto l\'altro (anche con i caratteri ingranditi). */
.memoria-q .row{grid-template-columns:repeat(auto-fit,minmax(min(100%,13rem),1fr));gap:0 14px;align-items:end}
.memoria-q .row>div:not(:has(>label))+div:not(:has(>label)){margin-top:8px}
.memoria-q .sub h4+.row{margin-top:8px}
/* Safari su iPhone dà a data e ora una larghezza propria e ignora width:100%: senza queste righe escono dallo schermo. */
.memoria-q :is(input,select,textarea){min-width:0;max-width:100%}
.memoria-q input:is([type=date],[type=time]){display:block;-webkit-appearance:none;appearance:none;line-height:1.4}
.memoria-q input::-webkit-date-and-time-value{text-align:left;min-height:1.4em;margin:0}
</style>';
}

function memoria_q_print_buttons( $id ) {
	return '<div class="pr"><a class="btn sec" target="_blank" rel="noopener" href="' . esc_url( memoria_print_url( $id, 'manifesto' ) ) . '">Manifesto e immagine</a><a class="btn sec" target="_blank" rel="noopener" href="' . esc_url( memoria_print_url( $id, 'santino' ) ) . '">Santini</a><a class="btn sec" target="_blank" rel="noopener" href="' . esc_url( memoria_print_url( $id, 'libro' ) ) . '">Libro</a></div>';
}

// Modulo.
add_shortcode( 'necrologio_rapido', function () {
	if ( ! memoria_q_ok() ) {
		return '<div class="memoria-q"><p>Pagina non disponibile.</p></div>';
	}
	$k    = esc_attr( memoria_q_key() );
	$out  = memoria_q_css() . '<div class="memoria-q">';
	$help = memoria_t( 'q_help' );
	$home = memoria_q_url();

	foreach ( array( 'ok' => 'Pubblicato', 'mod' => 'Modificato' ) as $param => $h1 ) {
		if ( ! isset( $_GET[ $param ] ) ) {
			continue;
		}
		$id = absint( $_GET[ $param ] );
		if ( $id && MEMORIA_CPT === get_post_type( $id ) ) {
			memoria_qr_enqueue();
			$url  = get_permalink( $id );
			$name = get_the_title( $id );
			$wa   = 'https://wa.me/?text=' . rawurlencode( memoria_t( 'q_wa', array( 'nome' => $name, 'link' => memoria_share_url( $id, 'whatsapp', 'agenzia' ) ) ) );
			$out .= '<h1>' . $h1 . '</h1><div class="msg">Il necrologio di <strong>' . esc_html( $name ) . '</strong> è online' . ( 'mod' === $param ? ' con le modifiche' : '' ) . '.</div>';
			$out .= '<a class="btn wa" href="' . esc_url( $wa ) . '">Invia su WhatsApp</a>';
			$out .= '<a class="btn sec" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">Apri il necrologio</a>';
			if ( memoria_fb_ok( $id ) ) {
				$out .= '<a class="btn fb" href="' . esc_url( add_query_arg( 'fb', 1, memoria_print_url( $id, 'manifesto' ) ) ) . '">Prepara il post Facebook</a>';
			}
			$out .= '<h2>Da stampare</h2>' . memoria_q_print_buttons( $id );
			$out .= '<img class="qr" alt="QR code del necrologio" data-qr="' . esc_attr( memoria_qr_target( $id, 'qr' ) ) . '"><a class="btn sec" data-qr-png="' . esc_attr( memoria_qr_target( $id, 'qr' ) ) . '" data-name="' . esc_attr( sanitize_title( $name ) ) . '" href="#">Scarica solo il QR code</a>';
			$out .= '<script>window.addEventListener("load",function(){if(window.memoriaQR)memoriaQR.fill(document.querySelector(".memoria-q"));});</script>';
			$out .= '<a class="btn sec" href="' . esc_url( add_query_arg( 'edit', $id, $home ) ) . '">Modifica</a>';
			$out .= '<a class="btn sec" href="' . esc_url( $home ) . '">Nuovo necrologio</a>';
			return $out . '</div>';
		}
	}
	if ( isset( $_GET['tolto'] ) ) {
		$out .= '<div class="msg">Il necrologio di <strong>' . esc_html( get_the_title( absint( $_GET['tolto'] ) ) ) . '</strong> non è più visibile sul sito. Si può rimettere dalla bacheca.</div>';
	}
	if ( isset( $_GET['err'] ) ) {
		$map  = array(
			'dati'        => 'Manca il nome oppure la conferma del consenso della famiglia.',
			'limite'      => 'Troppe pubblicazioni in poco tempo. Riprova tra un\'ora o ' . $help . '.',
			'salvataggio' => 'Non è stato possibile salvare. Riprova o ' . $help . '.',
		);
		$out .= '<div class="msg err">' . esc_html( $map[ sanitize_key( $_GET['err'] ) ] ?? 'Errore. Riprova.' ) . '</div>';
	}

	$edit = absint( $_GET['edit'] ?? 0 );
	if ( $edit && MEMORIA_CPT !== get_post_type( $edit ) ) {
		$edit = 0;
	}
	$v = $edit ? memoria_q_values( $edit ) : array( 'nome' => '', 'cognome' => '', 'coniuge_tipo' => '', 'coniuge' => '', 'nascita' => '', 'morte' => current_time( 'Y-m-d' ), 'luogo' => memoria_opt( 'q_place' ), 'f_data' => '', 'f_ora' => '', 'f_luogo' => '', 'testo' => '', 'famiglia' => '', 'cam_luogo' => '', 'cam_data' => '', 'cam_orari' => '', 'ros_data' => '', 'ros_ora' => '', 'ros_luogo' => '', 'ros_stesso' => '', 'ros_tipo' => 'rosario', 'social_ok' => '', 'on_url' => '', 'on_id' => '', 'on_note' => '', 'dopo' => '', 'dopo_l' => '', 'genere' => '', 'foto' => false );
	$e = function ( $k ) use ( $v ) {
		return esc_attr( $v[ $k ] );
	};

	$out .= $edit ? '<h1>Modifica necrologio</h1><p><a href="' . esc_url( $home ) . '">← Torna all\'elenco</a></p>' : '<h1>Nuovo necrologio</h1><p>Compila e premi Pubblica: va online subito.</p>';
	$out .= '<form method="post" enctype="multipart/form-data" action="' . esc_url( add_query_arg( 'k', $k, get_permalink() ) ) . '">
<input type="hidden" name="memoria_quick" value="1"><input type="hidden" name="k" value="' . $k . '"><input type="hidden" name="memoria_edit" value="' . (int) $edit . '">
<p class="memoria-hp" aria-hidden="true"><input type="text" name="memoria_hp" tabindex="-1" autocomplete="off"></p>
<section class="card"><h3>Defunto</h3>
<div class="row"><div><label for="nq_nome">Nome *</label><input type="text" id="nq_nome" name="nome" required autocomplete="off" autocapitalize="words" enterkeyhint="next" placeholder="Es. Maria Grazia" value="' . $e( 'nome' ) . '"></div><div><label for="nq_cognome">Cognome *</label><input type="text" id="nq_cognome" name="cognome" required autocomplete="off" autocapitalize="words" enterkeyhint="next" placeholder="Es. De Luca" value="' . $e( 'cognome' ) . '"></div></div>
<div class="row"><div><label for="nq_nascita">Nato/a il</label><input type="date" id="nq_nascita" name="nascita" value="' . $e( 'nascita' ) . '"></div><div><label for="nq_morte">Mancato/a il</label><input type="date" id="nq_morte" name="morte" value="' . $e( 'morte' ) . '"></div></div>
<div class="row"><div><label for="nq_luogo">Comune</label><input type="text" id="nq_luogo" name="luogo" autocapitalize="words" value="' . $e( 'luogo' ) . '"></div><div><label for="nq_contipo">Coniugata/vedova</label><select id="nq_contipo" name="coniuge_tipo"><option value="">No</option>' . ( function ( $cur ) {
	$h = '';
	foreach ( memoria_spouse_types() as $k => $l ) {
		$h .= '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( 'ved' === $k ? 'Vedova (ved.)' : 'Coniugata (in)' ) . '</option>';
	}
	return $h;
} )( $v['coniuge_tipo'] ) . '</select></div></div>
<div class="cond" id="nq_conw"' . ( $v['coniuge_tipo'] ? '' : ' hidden' ) . '><label for="nq_coniuge">Cognome del marito</label><input type="text" id="nq_coniuge" name="coniuge" autocomplete="off" autocapitalize="words" value="' . $e( 'coniuge' ) . '"></div>
<div class="foto"><label class="fbtn" for="nq_foto">' . ( $v['foto'] ? 'Sostituisci la foto' : 'Aggiungi la foto' ) . '<small>' . ( $v['foto'] ? 'C\'è già una foto' : 'Scatta o scegli dalla galleria' ) . '</small></label><input type="file" id="nq_foto" name="foto" accept="image/*"><input type="hidden" name="foto_focus" id="nq_focus" value=""><div class="vprev" id="nq_vprev" hidden><div class="vbox"><img alt=""></div><span class="vmsg"></span></div>' . ( $v['foto'] ? '<label class="cons sm"><input type="checkbox" name="togli_foto" value="1"><span>Togli la foto</span></label>' : '' ) . '</div>
</section>
<section class="card"><h3>Funerale</h3>
<div class="row"><div><label for="nq_fdata">Giorno</label><input type="date" id="nq_fdata" name="f_data" value="' . $e( 'f_data' ) . '"></div><div><label for="nq_fora">Ora</label><input type="time" id="nq_fora" name="f_ora" value="' . $e( 'f_ora' ) . '"></div></div>
<label for="nq_fluogo">Luogo</label><input type="text" id="nq_fluogo" name="f_luogo" list="memoria-luoghi" autocomplete="off" placeholder="Es. Chiesa di Santa Teresa" value="' . $e( 'f_luogo' ) . '">
</section>
<details class="more card"' . ( $v['cam_luogo'] || $v['cam_data'] || $v['ros_data'] || $v['ros_luogo'] || $v['dopo'] || $v['on_url'] || $v['on_id'] ? ' open' : '' ) . '><summary><span>Altro (facoltativo)<small>Camera ardente · Rosario o saluto · Online · Cremazione · Famiglia</small></span></summary>
<div class="sub"><h4>Camera ardente</h4>
<label for="nq_cluogo">Luogo</label><input type="text" id="nq_cluogo" name="cam_luogo" list="memoria-luoghi" autocomplete="off" value="' . $e( 'cam_luogo' ) . '">
<div class="row"><div><label for="nq_cdata">Giorno</label><input type="date" id="nq_cdata" name="cam_data" value="' . $e( 'cam_data' ) . '"></div><div><label for="nq_corari">Orari</label><input type="text" id="nq_corari" name="cam_orari" inputmode="text" placeholder="9-12 e 15-18" value="' . $e( 'cam_orari' ) . '"></div></div>
</div>
<div class="sub"><h4>Rosario, veglia o saluto</h4>
<select id="nq_rtipo" name="ros_tipo" aria-label="Cosa si scrive">' . ( function ( $cur ) {
	$h = '';
	foreach ( memoria_ros_types() as $k => $l ) {
		$h .= '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	return $h;
} )( $v['ros_tipo'] ) . '</select>
<div class="row"><div><label for="nq_rdata">Giorno</label><input type="date" id="nq_rdata" name="ros_data" value="' . $e( 'ros_data' ) . '"></div><div><label for="nq_rora">Ora</label><input type="time" id="nq_rora" name="ros_ora" value="' . $e( 'ros_ora' ) . '"></div></div>
<label class="cons sm"><input type="checkbox" name="ros_stesso" id="nq_rstesso" value="1"' . checked( (bool) $v['ros_stesso'], true, false ) . '><span>Nello stesso luogo del funerale</span></label>
<div class="cond" id="nq_rlw"' . ( $v['ros_stesso'] ? ' hidden' : '' ) . '><label for="nq_rluogo">Luogo</label><input type="text" id="nq_rluogo" name="ros_luogo" list="memoria-luoghi" autocomplete="off" value="' . $e( 'ros_luogo' ) . '"></div>
</div>
<div class="sub"><h4>Collegamento online</h4>
<label for="nq_ourl">Link</label><input type="url" id="nq_ourl" name="on_url" inputmode="url" autocomplete="off" placeholder="https:// Zoom, YouTube, Meet…" value="' . $e( 'on_url' ) . '">
<div class="row"><div><label for="nq_oid">ID riunione</label><input type="text" id="nq_oid" name="on_id" inputmode="numeric" autocomplete="off" value="' . $e( 'on_id' ) . '"></div><div><label for="nq_onote">Nota</label><input type="text" id="nq_onote" name="on_note" autocomplete="off" placeholder="Inizia alle 15:00" value="' . $e( 'on_note' ) . '"></div></div>
<p class="hint">Il passcode non va scritto qui: lo comunica la famiglia a chi partecipa. Su Zoom attiva la sala d\'attesa.</p>
</div>
<div class="sub"><h4>Dopo il funerale</h4>
<div class="row"><div><select id="nq_dopo" name="dopo" aria-label="Dopo il funerale">' . memoria_after_options( $v['dopo'] ) . '</select></div><div><input type="text" id="nq_dopol" name="dopo_luogo" list="memoria-luoghi" autocomplete="off" placeholder="Dove" aria-label="Dove" value="' . $e( 'dopo_l' ) . '"></div></div>
</div>' . memoria_q_family_sub( $edit, $v['genere'] ) . '
</details>' . ( function () {
	$h = '<datalist id="memoria-luoghi">';
	foreach ( memoria_places() as $p ) {
		$h .= '<option value="' . esc_attr( $p ) . '">';
	}
	return $h . '</datalist>';
} )() . '
<section class="card"><h3>Annuncio</h3>
<label for="nq_testo">Testo</label><textarea id="nq_testo" name="testo" rows="4" placeholder="Lascia vuoto per usare il testo standard">' . esc_textarea( $v['testo'] ) . '</textarea>
<label for="nq_fam">Email della famiglia<small>Solo se è la famiglia ad approvare i messaggi</small></label><input type="email" id="nq_fam" name="famiglia" value="' . $e( 'famiglia' ) . '" autocomplete="off" inputmode="email">
</section>
<section class="card cbox">';
	$out .= '<label class="cons"><input type="checkbox" name="social_ok" value="1"' . checked( (bool) $v['social_ok'], true, false ) . '><span>La famiglia acconsente anche alla pubblicazione sulla pagina Facebook</span></label>';
	if ( ! $edit ) {
		$out .= '<label class="cons"><input type="checkbox" name="consenso" value="1" required><span>' . esc_html( memoria_t( 'q_consent' ) ) . '</span></label>';
	}
	$out .= '</section><script>(function(){var f=document.currentScript.closest("form");if(!f)return;var t=function(sel,box,show){var s=f.querySelector(sel),b=f.querySelector(box);if(!s||!b)return;var u=function(){b.hidden=!show(s);};s.addEventListener("change",u);u();};t("#nq_contipo","#nq_conw",function(s){return !!s.value;});t("#nq_rstesso","#nq_rlw",function(s){return !s.checked;});})();</script>';
	$out .= '<button type="submit">' . ( $edit ? 'Salva le modifiche' : 'Pubblica' ) . '</button></form>';
	$out .= '<script src="' . esc_url( MEMORIA_URL . 'assets/rapido-check.js?v=' . MEMORIA_VERSION ) . '" defer></script>';
	$out .= '<script src="' . esc_url( MEMORIA_URL . 'assets/volto.js?v=' . MEMORIA_VERSION ) . '" defer></script><script src="' . esc_url( MEMORIA_URL . 'assets/rapido-volto.js?v=' . MEMORIA_VERSION ) . '" defer></script>';

	if ( $edit ) {
		$out .= '<h2>Da stampare</h2>' . memoria_q_print_buttons( $edit );
		$out .= '<form method="post" action="' . esc_url( add_query_arg( 'k', $k, get_permalink() ) ) . '" onsubmit="return confirm(\'Togliere questo necrologio dal sito? Si potrà rimettere dalla bacheca.\');"><input type="hidden" name="memoria_quick" value="1"><input type="hidden" name="k" value="' . $k . '"><input type="hidden" name="memoria_edit" value="' . (int) $edit . '"><input type="hidden" name="memoria_unpublish" value="1"><button type="submit" class="danger">Togli dal sito</button></form>';
		return $out . '</div>';
	}

	$recent = get_posts( array( 'post_type' => MEMORIA_CPT, 'post_status' => 'publish', 'numberposts' => 15 ) );
	if ( $recent ) {
		$out .= '<h2>Necrologi pubblicati</h2><ul class="list">';
		foreach ( $recent as $i => $p ) {
			if ( 6 === $i ) {
				$out .= '</ul><details class="morelist"><summary>Mostra gli altri</summary><ul class="list">';
			}
			$out .= '<li><span class="nm">' . esc_html( get_the_title( $p ) ) . '<small>' . esc_html( memoria_meta( $p->ID, 'funerale' ) ?: get_the_date( 'j F Y', $p ) ) . '</small></span><a href="' . esc_url( add_query_arg( 'edit', $p->ID, $home ) ) . '">Modifica</a></li>';
		}
		$out .= '</ul>' . ( count( $recent ) > 6 ? '</details>' : '' );
	}
	return $out . '</div>';
} );

/* Pagina del modulo rapido: classe sul body per togliere dal tema quello che sul telefono è d'intralcio. */
add_filter( 'body_class', function ( $c ) {
	$p = (int) memoria_opt( 'q_page' );
	if ( $p && is_page( $p ) ) {
		$c[] = 'memoria-q-page';
	}
	return $c;
} );

/** Sottosezione "Famiglia" del modulo rapido: collega un necrologio di un parente. */
function memoria_q_family_sub( $edit, $genere ) {
	if ( ! function_exists( 'memoria_legami_choices' ) ) {
		return '';
	}
	$have = '';
	if ( $edit ) {
		foreach ( memoria_legami( $edit ) as $l ) {
			$have .= '<li>' . esc_html( memoria_rel_label( $l['rel'], memoria_genere( $l['id'] ) ) . ': ' . get_the_title( $l['id'] ) ) . '</li>';
		}
	}
	if ( '' === $genere && $edit ) {
		$genere = memoria_genere( $edit );
	}
	return '<div class="sub"><h4>Famiglia</h4>'
		. ( $have ? '<p class="hint">Già collegati:</p><ul class="hint">' . $have . '</ul>' : '' )
		. '<label for="nq_lg">Collega il necrologio di un parente</label><select id="nq_lg" name="lg_id">' . memoria_legami_options( memoria_legami_choices( $edit ) ) . '</select>'
		. '<label for="nq_lgrel">Chi è per questa persona</label><select id="nq_lgrel" name="lg_rel">' . memoria_rel_options() . '</select>'
		. '<label for="nq_gen">Questa persona è</label><select id="nq_gen" name="genere">' . memoria_genere_options( $genere ) . '</select>'
		. '<p class="hint">Solo se la famiglia è d\'accordo. Il collegamento compare su entrambi i necrologi.</p></div>';
}

/** Dati del necrologio a campi separati, da un modulo (rapido o bacheca). $src: valori senza slash. */
function memoria_details_parse( $src ) {
	$s = function ( $k ) use ( $src ) {
		return sanitize_text_field( (string) ( $src[ $k ] ?? '' ) );
	};
	$d = function ( $k ) use ( $s ) {
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $s( $k ) ) ? $s( $k ) : '';
	};
	$t = function ( $k ) use ( $s ) {
		return preg_match( '/^\d{1,2}:\d{2}$/', $s( $k ) ) ? $s( $k ) : '';
	};
	$dopo  = sanitize_key( $s( 'dopo' ) );
	$rtipo = sanitize_key( $s( 'ros_tipo' ) );
	return array(
		'nascita' => $d( 'nascita' ),
		'morte'   => $d( 'morte' ),
		'luogo'   => $s( 'luogo' ),
		'f_data'  => $d( 'f_data' ),
		'f_ora'   => $t( 'f_ora' ),
		'f_luogo' => $s( 'f_luogo' ),
		'cam'     => array( 'luogo' => $s( 'cam_luogo' ), 'data' => $d( 'cam_data' ), 'orari' => memoria_orari( $s( 'cam_orari' ) ) ),
		'ros'     => array( 'data' => $d( 'ros_data' ), 'ora' => $t( 'ros_ora' ), 'luogo' => $s( 'ros_luogo' ), 'stesso' => empty( $src['ros_stesso'] ) ? 0 : 1 ),
		'rtipo'   => isset( memoria_ros_types()[ $rtipo ] ) ? $rtipo : 'rosario',
		'onl'     => array(
			'ourl'  => esc_url_raw( trim( (string) ( $src['on_url'] ?? '' ) ), array( 'https', 'http' ) ),
			'oid'   => $s( 'on_id' ),
			'opass' => '', // il passcode non si raccoglie: non deve finire sul sito
			'onote' => $s( 'on_note' ),
		),
		'dopo'    => isset( memoria_after_types()[ $dopo ] ) ? $dopo : '',
		'dopo_l'  => $s( 'dopo_luogo' ),
	);
}

/** Salva i dati separati e i testi che ne derivano (righe della scheda, manifesto). */
function memoria_details_save( $id, $x ) {
	$m = function ( $k, $v ) use ( $id ) {
		update_post_meta( $id, MEMORIA_META . $k, $v );
	};
	$m( 'nascita', memoria_it_date( $x['nascita'] ) );
	$m( 'morte', memoria_it_date( $x['morte'] ) );
	$m( 'luogo', $x['luogo'] );
	$m( 'funerale', memoria_funeral_text( $x['f_data'], $x['f_ora'], $x['f_luogo'] ) );
	$m( 'raw_nascita', $x['nascita'] );
	$m( 'raw_morte', $x['morte'] );
	$m( 'raw_fdata', $x['f_data'] );
	$m( 'raw_fora', $x['f_ora'] );
	$m( 'raw_fluogo', $x['f_luogo'] );
	foreach ( array( 'cluogo' => $x['cam']['luogo'], 'cdata' => $x['cam']['data'], 'corari' => $x['cam']['orari'], 'rdata' => $x['ros']['data'], 'rora' => $x['ros']['ora'], 'rluogo' => $x['ros']['luogo'], 'rstesso' => $x['ros']['stesso'], 'rtipo' => $x['rtipo'] ) as $k => $v ) {
		$m( 'raw_' . $k, $v );
	}
	$m( 'camera', str_replace( "\n", ', ', memoria_cam_text( $x['cam'] ) ) );
	$m( 'rosario', str_replace( "\n", ', ', memoria_ros_text( $x['ros'], $x['f_luogo'] ) ) );
	foreach ( $x['onl'] as $k => $v ) {
		$m( 'raw_' . $k, $v );
	}
	$m( 'raw_dopo', $x['dopo'] );
	$m( 'raw_dopol', $x['dopo_l'] );
	$m( 'dopo', memoria_after_text( $x['dopo'], $x['dopo_l'] ) );
}
