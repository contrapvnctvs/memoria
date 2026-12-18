<?php
/**
 * Editor del manifesto: tipi (necrologio, partecipazione, ringraziamento, trigesimo, anniversario),
 * formati da A4 a 70x100, simbolo, testi modificabili sul foglio e salvati nel necrologio,
 * adattamento automatico dei testi alla pagina. Stampa o PDF dal browser.
 */
defined( 'ABSPATH' ) || exit;

function memoria_manifesto_formats() {
	return array(
		'a4o'   => array( 'A4 orizzontale (tavolo firme, WhatsApp)', 297, 210 ),
		'a4'  => array( 'A4 verticale', 210, 297 ),
		'a3'  => array( 'A3 (29,7×42)', 297, 420 ),
		'50'  => array( '50×70', 500, 700 ),
		'70'  => array( '70×100', 700, 1000 ),
		'story' => array( 'Storia 9:16 (social)', 108, 192 ),
	);
}

function memoria_manifesto_types() {
	return array(
		'necrologio'     => 'Necrologio',
		'partecipazione' => 'Partecipazione',
		'ringraziamento' => 'Ringraziamento',
		'trigesimo'      => 'Trigesimo',
		'anniversario'   => 'Anniversario',
	);
}

/** "Chiesa di San Secondo" → "nella chiesa di San Secondo"; "Cimitero…" → "nel cimitero…"; altrimenti "presso …". */
function memoria_manifesto_place( $l ) {
	$l = trim( $l );
	if ( preg_match( '/^(chiesa|parrocchia|basilica|cappella|cattedrale|sala)\b/iu', $l ) ) {
		return 'nella ' . mb_strtolower( mb_substr( $l, 0, 1 ) ) . mb_substr( $l, 1 );
	}
	if ( preg_match( '/^(cimitero|tempio|santuario|duomo|crematorio)\b/iu', $l ) ) {
		return 'nel ' . mb_strtolower( mb_substr( $l, 0, 1 ) ) . mb_substr( $l, 1 );
	}
	return 'presso ' . $l;
}

/** Frase del funerale, dai campi del modulo rapido se ci sono. */
function memoria_manifesto_funeral( $id ) {
	$d = (string) get_post_meta( $id, MEMORIA_META . 'raw_fdata', true );
	$o = (string) get_post_meta( $id, MEMORIA_META . 'raw_fora', true );
	$l = (string) get_post_meta( $id, MEMORIA_META . 'raw_fluogo', true );
	if ( $d || $o || $l ) {
		$s = 'I funerali avranno luogo';
		if ( $d ) {
			$s .= ' ' . memoria_it_date( $d, 'l j F' );
		}
		if ( $o ) {
			$s .= ' alle ore ' . $o;
		}
		if ( $l ) {
			$s .= ' ' . memoria_manifesto_place( $l );
		}
		return $s . '.';
	}
	$f = memoria_meta( $id, 'funerale' );
	return $f ? 'I funerali avranno luogo ' . mb_strtolower( mb_substr( $f, 0, 1 ) ) . mb_substr( $f, 1 ) . '.' : '';
}

/** Divide "Anna De Luca" in [ "Anna", "De Luca" ]: serve solo per i necrologi scritti prima dei campi separati. */
function memoria_split_name( $t ) {
	$w = preg_split( '/\s+/u', trim( $t ) );
	if ( count( $w ) < 2 ) {
		return array( trim( $t ), '' );
	}
	$part = array( 'de', 'di', 'da', 'del', 'della', 'dei', 'delle', 'degli', 'dal', 'dalla', 'lo', 'la', 'li', 'le', 'van', 'von', 'mc', 'san' );
	$i    = count( $w ) - 1;
	while ( $i > 1 && in_array( mb_strtolower( rtrim( $w[ $i - 1 ], "'" ) ), $part, true ) ) {
		$i--;
	}
	return array( implode( ' ', array_slice( $w, 0, $i ) ), implode( ' ', array_slice( $w, $i ) ) );
}

/** "Giovanni Bertolino" → "Bertolino Giovanni" (come si usa sui manifesti). */
function memoria_surname_first( $t ) {
	list( $n, $c ) = memoria_split_name( $t );
	return trim( $c . ' ' . $n );
}

/** Nome per il manifesto: cognome e nome dai campi separati, se ci sono. */
function memoria_manifesto_name( $id ) {
	$c = (string) get_post_meta( $id, MEMORIA_META . 'raw_cognome', true );
	return $c ? trim( $c . ' ' . get_post_meta( $id, MEMORIA_META . 'raw_nomep', true ) ) : memoria_surname_first( get_the_title( $id ) );
}

/** "Tempio Crematorio Socrem" → "al Tempio Crematorio Socrem"; "Cappella…" → "alla cappella…"; altrimenti "presso …". */
function memoria_manifesto_to( $l ) {
	$l = trim( $l );
	if ( preg_match( '/^(tempio|cimitero|crematorio|santuario|camposanto)\b/iu', $l ) ) {
		return 'al ' . $l;
	}
	if ( preg_match( '/^(cappella|chiesa)\b/iu', $l ) ) {
		return 'alla ' . $l;
	}
	return 'presso ' . $l;
}

/** Riga del funerale: "venerdì 18 dicembre, ore 10:00" a capo "Chiesa di San Secondo, via San Secondo 8". */
function memoria_manifesto_fun_row( $id ) {
	$d = (string) get_post_meta( $id, MEMORIA_META . 'raw_fdata', true );
	$o = (string) get_post_meta( $id, MEMORIA_META . 'raw_fora', true );
	$l = (string) get_post_meta( $id, MEMORIA_META . 'raw_fluogo', true );
	if ( $d || $o || $l ) {
		$a = trim( ( $d ? memoria_it_date( $d, 'l j F' ) : '' ) . ( $o ? ( $d ? ', ' : '' ) . 'ore ' . $o : '' ) );
		$l = $l ? mb_strtoupper( mb_substr( $l, 0, 1 ) ) . mb_substr( $l, 1 ) : '';
		return trim( $a . ( $a && $l ? "\n" : '' ) . $l );
	}
	return memoria_meta( $id, 'funerale' );
}

/** Righe di camera ardente e rosario dai campi separati del modulo (o dal testo libero dei necrologi più vecchi). */
function memoria_manifesto_cam_row( $id ) {
	$g = function ( $k ) use ( $id ) {
		return (string) get_post_meta( $id, MEMORIA_META . $k, true );
	};
	if ( $g( 'raw_cluogo' ) || $g( 'raw_cdata' ) || $g( 'raw_corari' ) ) {
		return memoria_cam_text( array( 'luogo' => $g( 'raw_cluogo' ), 'data' => $g( 'raw_cdata' ), 'orari' => $g( 'raw_corari' ) ) );
	}
	return memoria_meta( $id, 'camera' );
}

function memoria_manifesto_ros_row( $id ) {
	$g = function ( $k ) use ( $id ) {
		return (string) get_post_meta( $id, MEMORIA_META . $k, true );
	};
	if ( $g( 'raw_rdata' ) || $g( 'raw_rora' ) || $g( 'raw_rluogo' ) || $g( 'raw_rstesso' ) ) {
		return memoria_ros_text( array( 'data' => $g( 'raw_rdata' ), 'ora' => $g( 'raw_rora' ), 'luogo' => $g( 'raw_rluogo' ), 'stesso' => (int) $g( 'raw_rstesso' ) ), $g( 'raw_fluogo' ) );
	}
	return memoria_meta( $id, 'rosario' );
}

/** Frase su cremazione o sepoltura, secondo il genere. */
function memoria_manifesto_after( $id, $g ) {
	$tipo = (string) get_post_meta( $id, MEMORIA_META . 'raw_dopo', true );
	$dove = (string) get_post_meta( $id, MEMORIA_META . 'raw_dopol', true );
	if ( ! $tipo ) {
		$free = memoria_meta( $id, 'dopo' );
		return $free ? $free . '.' : '';
	}
	$w     = preg_split( '/\s+/u', trim( get_the_title( $id ) ) );
	$first = $w[0] ?? '';
	$who   = 'm' === $g ? 'Il caro ' . $first : ( 'f' === $g ? 'La cara ' . $first : 'Il feretro' );
	$what  = array( 'cremazione' => 'per la cremazione', 'tumulazione' => 'per la tumulazione', 'inumazione' => 'per la sepoltura' );
	return $who . ' proseguirà ' . ( $what[ $tipo ] ?? '' ) . ( $dove ? ' ' . memoria_manifesto_to( $dove ) : '' ) . '.';
}

/** Blocchi di testo del manifesto, nell'ordine in cui compaiono. */
function memoria_manifesto_blocks() {
	return array( 'kick', 'name', 'sub', 'age', 'body', 'l_cam', 'cam', 'l_ros', 'ros', 'l_fun', 'fun', 'dest', 'close' );
}

/** Testi predefiniti per ogni tipo e genere (m, f, n). */
function memoria_manifesto_defaults( $id ) {
	$name  = memoria_manifesto_name( $id );
	$sub   = memoria_spouse_line( $id );
	$age   = memoria_age( $id );
	$years = memoria_print_years( $id );
	if ( $age > 112 ) { // data di nascita sbagliata: meglio niente che "di anni 139"
		$age   = 0;
		$years = '';
	}

	$text  = trim( wp_strip_all_tags( str_replace( array( '</p>', '<br />', '<br>' ), array( "\n\n", "\n", "\n" ), (string) get_post_field( 'post_content', $id ) ) ) );
	$text  = preg_replace( "/\n{3,}/", "\n\n", $text );
	// Il nome sul manifesto c'è già in grande: togli il paragrafo che lo ripete ("… ci ha lasciati Nome.").
	$paras = array_values( array_filter( array_map( 'trim', preg_split( "/\n\s*\n/", $text ) ) ) );
	if ( $paras && false !== mb_stripos( $paras[0], preg_replace( '/\s+(in|ved\.)\s+\S.*$/u', '', get_the_title( $id ) ) ) && preg_match( '/ci ha lasciat|è mancat|si è spent/iu', $paras[0] ) ) {
		array_shift( $paras );
	}
	$text  = implode( "\n\n", $paras );
	$rows  = array(
		'l_cam' => memoria_t( 't_wake' ),
		'cam'   => memoria_manifesto_cam_row( $id ),
		'l_ros' => memoria_ros_label( $id ),
		'ros'   => memoria_manifesto_ros_row( $id ),
		'l_fun' => memoria_t( 't_funeral' ),
		'fun'   => memoria_manifesto_fun_row( $id ),
	);
	$none  = array( 'l_cam' => memoria_t( 't_wake' ), 'cam' => '', 'l_ros' => memoria_ros_label( $id ), 'ros' => '', 'l_fun' => memoria_t( 't_funeral' ), 'fun' => '' );
	$out   = array();
	foreach ( array( 'm', 'f', 'n' ) as $g ) {
		$o   = 'f' === $g ? 'a' : 'o';
		$lo  = 'f' === $g ? 'la' : 'lo';
		$suo = 'm' === $g ? 'al suo caro' : ( 'f' === $g ? 'alla sua cara' : 'al loro caro' );
		$out[ $g ] = array(
			'necrologio'     => array(
				'kick'  => 'n' === $g ? 'Ci ha lasciati' : "È mancat{$o} all'affetto dei suoi cari",
				'name'  => $name,
				'sub'   => $sub,
				'age'   => $age ? 'di anni ' . $age : $years,
				'body'  => '' !== $text ? $text : 'Ne danno il triste annuncio i familiari.',
				'dest'  => memoria_manifesto_after( $id, $g ),
				'close' => 'I familiari ringraziano quanti parteciperanno al loro dolore.',
			) + $rows,
			'partecipazione' => array(
				'kick'  => 'Partecipano al lutto per la scomparsa di',
				'name'  => $name,
				'sub'   => $sub,
				'age'   => '',
				'body'  => '[Chi partecipa: es. I condomini di via Roma 10] si stringono con affetto alla famiglia.',
				'dest'  => '',
				'close' => '',
			) + $none,
			'ringraziamento' => array(
				'kick'  => 'Ringraziamento',
				'name'  => $name,
				'sub'   => $sub,
				'age'   => $years,
				'body'  => "La famiglia, commossa per la grande dimostrazione di affetto e di stima tributata {$suo}, ringrazia di cuore quanti hanno preso parte al suo dolore.",
				'dest'  => '',
				'close' => '',
			) + $none,
			'trigesimo'      => array(
				'kick'  => 'Nel trigesimo della scomparsa di',
				'name'  => $name,
				'sub'   => $sub,
				'age'   => $years,
				'body'  => "Con immutato affetto {$lo} ricordano i familiari.",
				'dest'  => '',
				'close' => '',
			) + array( 'l_fun' => 'Funzione in ricordo' ) + $none,
			'anniversario'   => array(
				'kick'  => 'Nel primo anniversario della scomparsa di',
				'name'  => $name,
				'sub'   => $sub,
				'age'   => $years,
				'body'  => "Il tuo ricordo vive ogni giorno in chi ti ha voluto bene.\n\nI tuoi cari",
				'dest'  => '',
				'close' => '',
			) + $none,
		);
	}
	return $out;
}

function memoria_manifesto_saved( $id ) {
	$s = json_decode( (string) get_post_meta( $id, MEMORIA_META . 'stampa', true ), true );
	return is_array( $s ) ? $s : array();
}

// Salvataggio delle scelte e dei testi modificati.
function memoria_ajax_manifesto_save() {
	$id = absint( $_POST['id'] ?? 0 );
	if ( ! $id || MEMORIA_CPT !== get_post_type( $id ) ) {
		wp_send_json_error( null, 404 );
	}
	$ok = ( is_user_logged_in() && current_user_can( 'edit_post', $id ) && check_ajax_referer( 'memoria_stampa_' . $id, 'nonce', false ) ) || memoria_q_ok();
	if ( ! $ok ) {
		wp_send_json_error( null, 403 );
	}
	$in = json_decode( wp_unslash( (string) ( $_POST['data'] ?? '' ) ), true );
	if ( ! is_array( $in ) || strlen( (string) $_POST['data'] ) > 40000 ) {
		wp_send_json_error( null, 400 );
	}
	$types = array_keys( memoria_manifesto_types() );
	$o     = (array) ( $in['opts'] ?? array() );
	$opts  = array(
		'tipo' => in_array( $o['tipo'] ?? '', $types, true ) ? $o['tipo'] : 'necrologio',
		'fmt'  => isset( memoria_manifesto_formats()[ $o['fmt'] ?? '' ] ) ? $o['fmt'] : 'a4o',
		'stile'=> in_array( $o['stile'] ?? '', array( 'lilla', 'classico' ), true ) ? $o['stile'] : 'lilla',
		'g'    => in_array( $o['g'] ?? '', array( 'm', 'f', 'n' ), true ) ? $o['g'] : 'n',
		'sym'  => in_array( $o['sym'] ?? '', array( 'nessuno', 'croce', 'rametto' ), true ) ? $o['sym'] : 'nessuno',
		'foto' => ! empty( $o['foto'] ) ? 1 : 0,
		'bw'   => ! empty( $o['bw'] ) ? 1 : 0,
		'qr'   => ! empty( $o['qr'] ) ? 1 : 0,
	);
	$texts = array();
	foreach ( (array) ( $in['texts'] ?? array() ) as $t => $blocks ) {
		if ( ! in_array( $t, $types, true ) || ! is_array( $blocks ) ) {
			continue;
		}
		foreach ( memoria_manifesto_blocks() as $k ) {
			if ( isset( $blocks[ $k ] ) ) {
				$texts[ $t ][ $k ] = mb_substr( sanitize_textarea_field( (string) $blocks[ $k ] ), 0, 4000 );
			}
		}
	}
	update_post_meta( $id, MEMORIA_META . 'stampa', wp_slash( wp_json_encode( array( 'opts' => $opts, 'texts' => (object) $texts ), JSON_UNESCAPED_UNICODE ) ) );
	wp_send_json_success();
}
add_action( 'wp_ajax_memoria_manifesto_save', 'memoria_ajax_manifesto_save' );

// Volto nella foto, trovato nel browser o spostato a mano nel manifesto.
function memoria_ajax_foto_focus() {
	$id = absint( $_POST['id'] ?? 0 );
	if ( ! $id || MEMORIA_CPT !== get_post_type( $id ) ) {
		wp_send_json_error( null, 404 );
	}
	$ok = ( is_user_logged_in() && current_user_can( 'edit_post', $id ) && check_ajax_referer( 'memoria_stampa_' . $id, 'nonce', false ) ) || memoria_q_ok();
	if ( ! $ok ) {
		wp_send_json_error( null, 403 );
	}
	$f = memoria_focus_sanitize( wp_unslash( $_POST['focus'] ?? '' ) );
	if ( ! $f ) {
		wp_send_json_error( null, 400 );
	}
	update_post_meta( $id, MEMORIA_META . 'foto_focus', $f );
	memoria_purge_post( $id );
	wp_send_json_success();
}
add_action( 'wp_ajax_memoria_foto_focus', 'memoria_ajax_foto_focus' );
add_action( 'wp_ajax_nopriv_memoria_foto_focus', 'memoria_ajax_foto_focus' );
add_action( 'wp_ajax_nopriv_memoria_manifesto_save', 'memoria_ajax_manifesto_save' );

function memoria_manifesto_page( $id ) {
	$saved = memoria_manifesto_saved( $id );
	$photo = has_post_thumbnail( $id ) ? wp_get_attachment_image_url( get_post_thumbnail_id( $id ), 'full' ) : '';
	$info  = (string) memoria_opt( 'agency_info' );
	$addr  = trim( (string) preg_split( '/\s+[·|]\s+/u', $info )[0] );
	$cfg   = array(
		'id'       => (int) $id,
		'ajax'     => admin_url( 'admin-ajax.php' ),
		'nonce'    => is_user_logged_in() ? wp_create_nonce( 'memoria_stampa_' . $id ) : '',
		'k'        => is_user_logged_in() ? '' : memoria_q_key(),
		'defaults' => memoria_manifesto_defaults( $id ),
		'blocks'   => memoria_manifesto_blocks(),
		'saved'    => $saved,
		'formats'  => memoria_manifesto_formats(),
		'stile'    => (string) memoria_opt( 'man_style' ),
		'fmt'      => (string) memoria_opt( 'man_fmt' ),
		'photo'    => $photo,
		'qr'       => memoria_qr_target( $id, 'manifesto' ),
		'url'      => preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( get_permalink( $id ) ) ),
		'qrtxt'    => memoria_t( 't_man_qr' ),
		'agency'   => memoria_agency(),
		'info'     => $info,
		'addr'     => $addr,
		'tel'      => memoria_t( 'man_tel' ),
		'telsub'   => memoria_t( 'man_tel_sub' ),
		'file'     => sanitize_title( get_the_title( $id ) ),
		'base'     => MEMORIA_URL,
		'fdate'    => (string) get_post_meta( $id, MEMORIA_META . 'raw_fdata', true ),
		'mdate'    => (string) get_post_meta( $id, MEMORIA_META . 'raw_morte', true ),
		'focus'    => memoria_focus( $id ),
	);
	$brand = trim( (string) memoria_opt( 'man_brand' ) );
	$brand = '' !== $brand ? $brand : memoria_agency();
	$bsub  = (string) memoria_opt( 'man_brand_sub' );
	$logo  = get_site_icon_url( 256 );
	$fonts = memoria_google_fonts_url();
	$name  = get_the_title( $id );
	$sel   = function ( $id_attr, $label, $opts ) {
		$h = '<label>' . esc_html( $label ) . ' <select id="' . esc_attr( $id_attr ) . '">';
		foreach ( $opts as $v => $l ) {
			$h .= '<option value="' . esc_attr( $v ) . '">' . esc_html( is_array( $l ) ? $l[0] : $l ) . '</option>';
		}
		return $h . '</select></label>';
	};
	$ce  = function ( $k, $ph, $cls = '' ) {
		return '<div class="' . esc_attr( trim( 'b-' . $k . ' ' . $cls ) ) . '" data-k="' . esc_attr( $k ) . '" contenteditable="plaintext-only" data-ph="' . esc_attr( $ph ) . '"></div>';
	};
	$row = function ( $r, $ph ) use ( $ce ) {
		return '<div class="row" data-row="' . esc_attr( $r ) . '">' . $ce( 'l_' . $r, 'Etichetta', 'lab' ) . $ce( $r, $ph, 'txt' ) . '</div>';
	};
	$petal = '<ellipse cx="0" cy="-10" rx="6.5" ry="7.5"/>';
	$flower = '<g>' . $petal . '<g transform="rotate(72)">' . $petal . '</g><g transform="rotate(144)">' . $petal . '</g><g transform="rotate(216)">' . $petal . '</g><g transform="rotate(288)">' . $petal . '</g></g>';
	$css = memoria_css_vars() . memoria_manifesto_css();
	$cross = '<svg viewBox="0 0 40 60" aria-hidden="true"><rect x="16.5" y="0" width="7" height="60" fill="currentColor"/><rect x="2" y="14" width="36" height="7" fill="currentColor"/></svg>';

	ob_start();
	?>
<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title><?php echo esc_html( 'Manifesto - ' . $name ); ?></title>
<?php if ( $fonts ) : ?><link rel="stylesheet" href="<?php echo esc_url( $fonts ); ?>" crossorigin="anonymous"><?php endif; ?>
<style id="pg">@page{size:297mm 210mm;margin:0}</style>
<style><?php echo $css; // phpcs:ignore ?></style></head>
<body class="memoria-scope">
<div class="bar">
<?php
echo $sel( 'o-tipo', 'Tipo', memoria_manifesto_types() ); // phpcs:ignore
echo $sel( 'o-fmt', 'Formato', memoria_manifesto_formats() ); // phpcs:ignore
echo $sel( 'o-stile', 'Stile', array( 'lilla' => 'lilla', 'classico' => 'classico' ) ); // phpcs:ignore
echo $sel( 'o-g', 'Per', array( 'f' => 'lei', 'm' => 'lui', 'n' => 'neutro' ) ); // phpcs:ignore
echo $sel( 'o-sym', 'Simbolo', array( 'nessuno' => 'nessuno', 'croce' => 'croce', 'rametto' => 'rametto' ) ); // phpcs:ignore
?>
<label><input type="checkbox" id="o-foto"> Foto</label>
<label><input type="checkbox" id="o-bw"> B/N</label>
<label><input type="checkbox" id="o-qr"> QR</label>
<button type="button" id="reset" title="Rimette i testi proposti per questo tipo">Testi originali</button>
<button type="button" id="save">Salva</button>
<button type="button" class="pri" id="img">Immagine per WhatsApp</button>
<button type="button" class="pri" id="print">PDF da stampare</button>
<span class="st" id="st"></span>
</div>
<p class="hint" id="hint">Clicca su un testo per modificarlo: le dimensioni si adattano da sole. Le righe vuote non vengono stampate. "PDF da stampare" crea il file alla misura giusta: si stampa al 100%, senza adattare.</p>
<div class="stage" id="stage"><div class="sheet" id="sheet"><div class="paper" id="paper">
<div class="frame"></div>
<svg class="wm" viewBox="-60 -60 120 120" aria-hidden="true"><g style="fill:oklch(62% 0.09 285)" opacity=".08" transform="scale(2.6)"><?php echo $flower; // phpcs:ignore ?></g></svg>
<div class="inner" id="inner">
<div class="cola">
<?php if ( $photo ) : ?><div class="phw" id="phw"><div class="phc" id="phc" title="Trascina per spostare la foto"><img class="ph" id="ph" src="<?php echo esc_url( $photo ); ?>" alt="" crossorigin="anonymous"></div></div><?php endif; ?>
<div class="brand"><?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt="" crossorigin="anonymous"><?php endif; ?><div><b><?php echo esc_html( $brand ); ?></b><?php if ( $bsub ) : ?><small><?php echo esc_html( $bsub ); ?></small><?php endif; ?></div></div>
</div>
<div class="colb" id="colb">
<div class="head" id="head">
<div class="sym" id="sym"></div>
<?php
echo $ce( 'kick', 'Frase in alto' ); // phpcs:ignore
echo $ce( 'name', 'Nome' ); // phpcs:ignore
echo $ce( 'sub', 'in … / ved. … (facoltativo)' ); // phpcs:ignore
echo $ce( 'age', 'Età o anni' ); // phpcs:ignore
?>
</div>
<div class="orn"><i></i><svg viewBox="-20 -20 40 40"><g fill="oklch(74% 0.075 283)"><?php echo $flower; // phpcs:ignore ?></g><circle r="3.4" fill="oklch(80% 0.12 85)"/></svg><i></i></div>
<?php echo $ce( 'body', 'Chi dà l\'annuncio' ); // phpcs:ignore ?>
<div class="evs" id="evs" aria-hidden="true"></div>
<div class="rows" id="rows">
<?php
echo $row( 'cam', 'Dove e orari' ); // phpcs:ignore
echo $row( 'ros', 'Giorno, ora e luogo' ); // phpcs:ignore
echo $row( 'fun', 'Giorno, ora e luogo' ); // phpcs:ignore
?>
</div>
<?php
echo $ce( 'dest', 'Cremazione o sepoltura (facoltativo)' ); // phpcs:ignore
echo $ce( 'close', 'Frase finale' ); // phpcs:ignore
?>
</div>
</div>
<div class="foot"><div class="ag" id="ag"></div><div class="tel" id="tel"></div><div class="qrbox" id="qrbox"><p id="qrt"></p><img id="qrimg" alt="QR code"><span class="url" id="qru"></span></div></div>
</div></div></div>
<script src="<?php echo esc_url( MEMORIA_URL . 'assets/qrcode.js?v=2.0.4' ); ?>"></script>
<script src="<?php echo esc_url( MEMORIA_URL . 'assets/html-to-image.js?v=1.11.13' ); ?>"></script>
<script src="<?php echo esc_url( MEMORIA_URL . 'assets/volto.js?v=' . MEMORIA_VERSION ); ?>"></script>
<script>window.memoriaMan=<?php echo wp_json_encode( $cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?>;window.memoriaCross=<?php echo wp_json_encode( $cross ); ?>;window.memoriaSprig=<?php echo wp_json_encode( memoria_sprig( true ) ); ?>;</script>
<script src="<?php echo esc_url( MEMORIA_URL . 'assets/manifesto.js?v=' . MEMORIA_VERSION ); ?>"></script>
</body></html>
	<?php
	return ob_get_clean();
}

function memoria_manifesto_css() {
	return '
*{box-sizing:border-box}
html,body{margin:0;background:oklch(90% 0.005 60);color:var(--m-ink);font-family:var(--m-fb)}
.bar{position:sticky;top:0;z-index:5;display:flex;gap:8px 14px;align-items:center;justify-content:center;flex-wrap:wrap;padding:10px 12px;background:oklch(24% 0.01 60);color:oklch(96% 0 0);font:14px/1.3 system-ui,sans-serif}
.bar select{font:14px system-ui,sans-serif;padding:5px 6px;border-radius:6px;border:0;max-width:220px}
.bar label{display:flex;gap:6px;align-items:center;white-space:nowrap}
.bar button{font:600 14px system-ui,sans-serif;padding:9px 14px;border:0;border-radius:8px;cursor:pointer;background:oklch(40% 0.01 60);color:oklch(98% 0 0)}
.bar button.pri{background:var(--m-acc);color:var(--m-btn-text)}
.bar button[disabled]{opacity:.6;cursor:wait}
.bar .st{font-size:12px;opacity:.75;min-width:90px}
.hint{text-align:center;font:13px system-ui,sans-serif;color:oklch(40% 0.01 60);margin:10px 12px 0}
html,body{overflow-x:hidden}
.stage{transform-origin:0 0;margin:14px 0 40px;width:max-content}
.sheet{--k:1;--u:1px;--fs:1;--ns:1;position:relative;background:oklch(100% 0 0);box-shadow:0 4px 24px oklch(0% 0 0 / .15);overflow:hidden}
.paper{position:absolute;inset:0;overflow:hidden}
.hide{display:none!important}
[contenteditable]{outline:none;border-radius:2px;cursor:text;min-width:1em}
[contenteditable]:empty::before{content:attr(data-ph);color:oklch(65% 0.02 290);font-style:italic}
@media screen{body:not(.exp) [contenteditable]:hover{box-shadow:0 0 0 1px oklch(70% 0.1 250 / .6)}body:not(.exp) [contenteditable]:focus{box-shadow:0 0 0 2px oklch(60% 0.15 250)}}
.row.off{opacity:.45}
.exp [contenteditable]:empty,.exp .row.off,.exp .rows.none{display:none!important}
.s-lilla .agn,.s-lilla .agi,.s-classico .aga{display:none}
.s-classico .agi{display:block}
@media print{.s-lilla .paper{background:var(--carta)!important}.s-lilla .foot{background:none!important;color:var(--viola)!important}.s-lilla .tile{background:var(--viola)!important}html,body{background:none;overflow:visible}.bar,.hint{display:none}.stage{transform:none!important;margin:0!important;height:auto!important}.sheet{box-shadow:none}[contenteditable]:empty,.row.off,.rows.none{display:none!important}}

/* ===== Stile classico: bianco, doppia cornice ===== */
.s-classico .wm,.s-classico .orn,.s-classico .brand,.s-classico .tel{display:none}
.s-classico .frame{position:absolute;inset:calc(9mm * var(--k));border:calc(.6mm * var(--k)) solid var(--m-ink);pointer-events:none}
.s-classico .frame::after{content:"";position:absolute;inset:calc(1.6mm * var(--k));border:calc(.2mm * var(--k)) solid var(--m-ink)}
.s-classico .inner{position:absolute;inset:calc(16mm * var(--k)) calc(20mm * var(--k)) calc(44mm * var(--k));display:flex;flex-direction:column;align-items:center;text-align:center}
.s-classico .cola,.s-classico .colb{display:contents}
.s-classico .sym{order:1;width:calc(12mm * var(--k));margin:calc(2mm * var(--k)) 0 calc(4mm * var(--k));color:var(--m-ink)}
.s-classico .sym svg{display:block;width:100%;height:auto}
.s-classico .sym.rametto{width:calc(16mm * var(--k))}
.s-classico .b-kick{order:2;font-size:calc(13pt * var(--k) * var(--fs));letter-spacing:.06em;color:var(--m-muted);margin:calc(2mm * var(--k)) 0 calc(5mm * var(--k))}
.s-classico .phw{order:3;flex:none;margin-bottom:calc(5mm * var(--k))}
.s-classico .phw{border:calc(.3mm * var(--k)) solid var(--m-rule);padding:calc(2mm * var(--k));background:oklch(100% 0 0)}
.s-classico .phc{width:calc(44mm * var(--k));height:calc(55mm * var(--k))}
.s-classico .b-name{order:4;font-family:var(--m-fh);font-weight:var(--m-fh-w);font-size:calc(40pt * var(--k) * var(--ns));line-height:1.05;margin:0 0 calc(1.5mm * var(--k));white-space:nowrap;max-width:100%}
.s-classico .b-sub{order:5;font-family:var(--m-fh);font-size:calc(17pt * var(--k) * var(--fs));margin:0 0 calc(1.5mm * var(--k))}
.s-classico .b-age{order:6;font-size:calc(13pt * var(--k));color:var(--m-muted);margin:0 0 calc(7mm * var(--k))}
.s-classico .b-body{order:7;font-family:var(--m-fh);font-size:calc(14pt * var(--k) * var(--fs));line-height:1.5;max-width:calc(160mm * var(--k));white-space:pre-line}
.s-classico .rows{order:8;margin-top:calc(6mm * var(--k));padding-top:calc(4mm * var(--k));border-top:calc(.3mm * var(--k)) solid var(--m-ink);max-width:calc(160mm * var(--k));width:100%}
.s-classico .row{margin-top:calc(2.5mm * var(--k))}
.s-classico .lab{font-size:calc(9.5pt * var(--k) * var(--fs));letter-spacing:.18em;text-transform:uppercase;color:var(--m-muted)}
.s-classico .txt{font-family:var(--m-fh);font-size:calc(14pt * var(--k) * var(--fs));line-height:1.4;white-space:pre-line}
.s-classico .b-dest{order:9;font-family:var(--m-fh);font-size:calc(13pt * var(--k) * var(--fs));margin-top:calc(5mm * var(--k));white-space:pre-line;max-width:calc(160mm * var(--k))}
.s-classico .b-close{order:10;font-size:calc(11pt * var(--k) * var(--fs));color:var(--m-muted);margin-top:calc(4mm * var(--k));white-space:pre-line}
.s-classico .foot{position:absolute;left:calc(20mm * var(--k));right:calc(20mm * var(--k));bottom:calc(15mm * var(--k));display:flex;align-items:flex-end;justify-content:space-between;gap:calc(8mm * var(--k))}
.s-classico .ag{font-size:calc(10.5pt * var(--k));line-height:1.4;white-space:pre-line}.s-classico .ag b{display:block;font-family:var(--m-fh);font-size:calc(13pt * var(--k));font-weight:500}
.s-classico .qrbox{display:flex;flex-direction:row-reverse;align-items:center;gap:calc(4mm * var(--k));max-width:calc(95mm * var(--k))}
.s-classico .qrbox img{width:calc(26mm * var(--k));height:calc(26mm * var(--k));image-rendering:pixelated;flex:none}
.s-classico .qrbox p{margin:0;font-size:calc(9.5pt * var(--k));line-height:1.35;color:var(--m-muted)}
.s-classico .qrbox .url{display:none}
.s-classico.bw .ph{filter:grayscale(1)}

/* ===== Stile lilla ===== */
.s-lilla{--carta:oklch(96.2% 0.016 292);--carta2:oklch(92.5% 0.032 288);--lav:oklch(74% 0.075 283);--viola:oklch(35% 0.105 288);--viola2:oklch(48% 0.085 288);--testo:oklch(29% 0.045 288);--filo:oklch(70% 0.05 288);--oro:oklch(80% 0.12 85)}
.s-lilla .frame{display:none}
.s-lilla .paper{background:radial-gradient(120% 90% at 88% 6%,oklch(99% 0.006 292) 0%,transparent 55%),linear-gradient(160deg,var(--carta) 0%,var(--carta2) 100%);color:var(--testo);font-family:var(--m-fh);display:grid;grid-template-rows:1fr calc(76 * var(--u))}
.s-lilla.mrg .paper{inset:6mm;box-shadow:0 0 0 .25mm var(--filo)}
.s-lilla .wm{position:absolute;right:calc(-120 * var(--u));top:calc(-110 * var(--u));width:calc(420 * var(--u));pointer-events:none}
.s-lilla .inner{position:relative;min-height:0;display:grid}
.s-lilla .sym{color:var(--viola2);margin-bottom:calc(10 * var(--u))}
.s-lilla .sym svg{display:block;width:calc(26 * var(--u));height:auto}
.s-lilla .sym.rametto svg{width:calc(44 * var(--u))}
.s-lilla .phw{width:calc(296 * var(--u));height:calc(380 * var(--u));padding:calc(11 * var(--u));background:oklch(99% 0.004 292);position:relative;flex:none;box-shadow:0 calc(18 * var(--u)) calc(40 * var(--u)) calc(-18 * var(--u)) oklch(30% 0.08 288 / .55),0 calc(2 * var(--u)) calc(6 * var(--u)) oklch(30% 0.06 288 / .18)}
.s-lilla .phw::after{content:"";position:absolute;inset:calc(5 * var(--u));border:1px solid var(--filo);pointer-events:none}
.phc{position:relative;overflow:hidden;width:100%;height:100%;touch-action:none;cursor:grab}
.phc .ph{position:absolute;display:block}
body.exp .phc{cursor:default}
.s-lilla.bw .ph{filter:grayscale(1)}
.s-lilla .brand{display:flex;align-items:center;gap:calc(14 * var(--u));margin-top:calc(30 * var(--u))}
.s-lilla .brand img{width:calc(58 * var(--u));height:calc(58 * var(--u));border-radius:calc(12 * var(--u));display:block;box-shadow:0 calc(4 * var(--u)) calc(10 * var(--u)) calc(-4 * var(--u)) oklch(30% 0.08 288 / .45)}
.s-lilla .brand b{display:block;font-style:italic;font-weight:500;font-size:calc(25 * var(--u));line-height:1;color:var(--viola)}
.s-lilla .brand small{display:block;margin-top:calc(6 * var(--u));font:500 calc(10.5 * var(--u))/1 var(--m-fb);letter-spacing:.22em;text-transform:uppercase;color:var(--viola2)}
.s-lilla .colb{display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;min-height:0;overflow:hidden}
.s-lilla .b-kick{font-style:italic;font-size:calc(21 * var(--u) * var(--fs));line-height:1.2;color:var(--viola2)}
.s-lilla .b-name{margin-top:calc(12 * var(--u));font-weight:600;font-size:calc(62 * var(--u) * var(--ns));line-height:1.02;color:var(--viola);letter-spacing:-.012em;white-space:nowrap;max-width:100%}
.s-lilla .b-sub{margin-top:calc(6 * var(--u));font-weight:500;font-size:calc(26 * var(--u) * var(--fs));color:var(--viola)}
.s-lilla .b-age{margin-top:calc(12 * var(--u));font:500 calc(12 * var(--u))/1 var(--m-fb);letter-spacing:.3em;text-transform:uppercase;color:var(--viola2)}
.s-lilla .orn{display:flex;align-items:center;gap:calc(14 * var(--u));margin:calc(20 * var(--u) * var(--fs)) 0 calc(16 * var(--u) * var(--fs));width:calc(320 * var(--u));color:var(--lav)}
.s-lilla .orn i{flex:1;height:1px;background:linear-gradient(90deg,transparent,var(--filo),transparent)}
.s-lilla .orn svg{width:calc(22 * var(--u));height:calc(22 * var(--u))}
.s-lilla .b-body{font-style:italic;font-size:calc(18.5 * var(--u) * var(--fs));line-height:1.45;max-width:calc(560 * var(--u));white-space:pre-line;text-wrap:balance}
.s-lilla .rows{margin-top:calc(20 * var(--u) * var(--fs));width:100%;max-width:calc(590 * var(--u));display:grid;grid-template-columns:calc(150 * var(--u)) 1fr;row-gap:calc(12 * var(--u) * var(--fs));column-gap:calc(22 * var(--u));text-align:left;border-top:1px solid oklch(70% 0.05 288 / .5);border-bottom:1px solid oklch(70% 0.05 288 / .5);padding:calc(16 * var(--u) * var(--fs)) calc(4 * var(--u))}
.s-lilla .row{display:contents}
.s-lilla .row.off>*{opacity:.45}
.s-lilla .lab{font:600 calc(10.5 * var(--u) * var(--fs))/1.9 var(--m-fb);letter-spacing:.2em;text-transform:uppercase;color:var(--viola2);text-align:right}
.s-lilla .txt{font-size:calc(18 * var(--u) * var(--fs));line-height:1.32;white-space:pre-line;text-wrap:pretty}
.s-lilla .b-dest{margin-top:calc(14 * var(--u) * var(--fs));font-size:calc(17.5 * var(--u) * var(--fs));line-height:1.4;max-width:calc(560 * var(--u));white-space:pre-line;text-wrap:balance}
.s-lilla .b-close{margin-top:calc(8 * var(--u) * var(--fs));font-style:italic;font-size:calc(17.5 * var(--u) * var(--fs));line-height:1.4;color:var(--viola2);white-space:pre-line}
.s-lilla .foot{display:flex;align-items:center;justify-content:space-between;gap:calc(20 * var(--u));padding:0 calc(40 * var(--u)) 0 calc(64 * var(--u));background:linear-gradient(90deg,oklch(42% 0.1 288),oklch(36% 0.105 290));color:oklch(96% 0.015 292)}
.s-lilla .ag{font:500 calc(13 * var(--u))/1.3 var(--m-fb);letter-spacing:.06em}
.s-lilla .tel{font:600 calc(15 * var(--u))/1 var(--m-fb);letter-spacing:.08em;text-align:center;white-space:nowrap}
.s-lilla.L-v .ag{font-size:calc(12 * var(--u));max-width:calc(200 * var(--u))}
.s-lilla .tel small{display:block;margin-top:calc(5 * var(--u));font-weight:400;font-size:calc(10.5 * var(--u));letter-spacing:.22em;text-transform:uppercase;opacity:.75}
.s-lilla .qrbox{display:flex;align-items:center;gap:calc(12 * var(--u));text-align:right}
.s-lilla .qrbox p{margin:0;max-width:calc(170 * var(--u));font:italic 400 calc(14 * var(--u))/1.25 var(--m-fh);color:oklch(90% 0.05 292)}
.s-lilla .qrbox img{width:calc(62 * var(--u));height:calc(62 * var(--u));background:oklch(99% 0 0);padding:calc(4 * var(--u));border-radius:calc(4 * var(--u));image-rendering:pixelated;display:block}
.s-lilla .qrbox .url{display:none}
/* esportazione: niente ombre (Safari le disegna come bande scure), solo un filo netto */
body.exp .s-lilla .phw{box-shadow:none;outline:1px solid oklch(70% 0.05 288 / .7)}
body.exp .s-lilla .brand img{box-shadow:none}
/* in stampa: piede chiaro, meno inchiostro */
.s-lilla.mrg .foot{background:none;color:var(--viola);border-top:1px solid oklch(70% 0.05 288 / .6);margin:0 calc(40 * var(--u))}
.s-lilla.mrg .foot{padding:0 calc(10 * var(--u)) 0 calc(24 * var(--u))}
.s-lilla.mrg .qrbox p{color:var(--viola2)}
.s-lilla.mrg .qrbox img{padding:0;background:none}
/* orizzontale */
.s-lilla.L-o .inner{grid-template-columns:calc(392 * var(--u)) 1fr}
.s-lilla.L-o .phw{width:calc(312 * var(--u));height:calc(410 * var(--u))}
.s-lilla.L-o .cola{display:flex;flex-direction:column;align-items:center;justify-content:center;padding-left:calc(64 * var(--u));position:relative}
.s-lilla.L-o .cola::after{content:"";position:absolute;right:0;top:calc(70 * var(--u));bottom:calc(70 * var(--u));width:1px;background:linear-gradient(transparent,oklch(70% 0.05 288 / .6),transparent)}
.s-lilla.L-o .colb{padding:calc(30 * var(--u)) calc(70 * var(--u)) calc(30 * var(--u)) calc(30 * var(--u))}
/* verticale e storia */
.s-lilla.L-v .inner{grid-template-columns:1fr;grid-template-rows:auto 1fr}
.s-lilla.L-v .cola{display:flex;flex-direction:column-reverse;align-items:center;padding-top:calc(46 * var(--u))}
.s-lilla.L-v .brand{margin:0 0 calc(30 * var(--u))}
.s-lilla.L-v .phw{width:calc(250 * var(--u));height:calc(320 * var(--u))}
.s-lilla.L-v .colb{padding:calc(26 * var(--u)) calc(60 * var(--u)) calc(30 * var(--u))}
.s-lilla.L-v .foot{padding:0 calc(40 * var(--u))}
.s-lilla.L-v .wm{right:calc(-150 * var(--u));top:calc(-140 * var(--u))}
/* storia 9:16: niente QR (si guarda sullo stesso telefono), c\'è l\'indirizzo della pagina */
.head{display:contents}
.sheet.n2 .b-name{white-space:normal!important;text-wrap:balance;line-height:1.02}
.s-lilla .evs{display:none}
/* ===== Storia 9:16: date e orari in grande ===== */
.s-lilla.f-story .paper{grid-template-rows:1fr calc(104 * var(--u))}
.s-lilla.f-story .wm,.s-lilla.f-story .orn,.s-lilla.f-story .rows{display:none}
.s-lilla.f-story .inner{display:grid;grid-template-rows:none;grid-template-columns:calc(118 * var(--u)) 1fr;column-gap:calc(18 * var(--u));align-content:center;padding:calc(20 * var(--u)) calc(24 * var(--u));overflow:hidden}
.s-lilla.f-story .cola,.s-lilla.f-story .colb{display:contents}
.s-lilla.f-story .brand{grid-column:1/-1;grid-row:1;justify-self:center;margin:0 0 calc(18 * var(--u) * var(--fs));gap:calc(10 * var(--u))}
.s-lilla.f-story .brand img{width:calc(34 * var(--u));height:calc(34 * var(--u));border-radius:calc(8 * var(--u))}
.s-lilla.f-story .brand b{font-size:calc(18 * var(--u))}
.s-lilla.f-story .brand small{font-size:calc(8.5 * var(--u));margin-top:calc(4 * var(--u))}
.s-lilla.f-story .phw{grid-column:1;grid-row:2/4;align-self:center;width:calc(118 * var(--u));height:calc(150 * var(--u));padding:calc(6 * var(--u))}
.s-lilla.f-story .phw::after{inset:calc(3 * var(--u))}
.s-lilla.f-story .head{display:flex;flex-direction:column;justify-content:flex-end;grid-column:2;grid-row:2;align-self:end;min-width:0}
.s-lilla.f-story .sym{margin-bottom:calc(4 * var(--u))}
.s-lilla.f-story .b-kick{text-align:left;font-size:calc(15 * var(--u) * var(--fs))}
.s-lilla.f-story .b-name{text-align:left;white-space:normal;margin-top:calc(6 * var(--u));font-size:calc(38 * var(--u) * var(--ns) * var(--fs));line-height:1}
.s-lilla.f-story .b-sub{text-align:left;font-size:calc(18 * var(--u) * var(--fs));margin-top:calc(4 * var(--u))}
.s-lilla.f-story .b-age{text-align:left;margin-top:calc(8 * var(--u));font-size:calc(11 * var(--u))}
.s-lilla.f-story.nofoto .head{grid-column:1/-1;align-items:center}
.s-lilla.f-story.nofoto .head>*{text-align:center}
.s-lilla.f-story .b-body{grid-column:2;grid-row:3;align-self:start;text-align:left;margin-top:calc(10 * var(--u) * var(--fs));font-size:calc(15 * var(--u) * var(--fs));line-height:1.35;max-width:none;text-wrap:pretty}
.s-lilla.f-story.nofoto .b-body{grid-column:1/-1;text-align:center;justify-self:center}
.s-lilla.f-story .evs{grid-column:1/-1;grid-row:4;display:flex;flex-direction:column;gap:calc(10 * var(--u) * var(--fs));margin-top:calc(16 * var(--u) * var(--fs))}
.s-lilla.f-story .ev{display:grid;grid-template-columns:calc(76 * var(--u) * var(--fs)) 1fr;column-gap:calc(14 * var(--u));align-items:center;background:oklch(99% 0.006 292 / .75);border:1px solid oklch(85% 0.03 290);border-radius:calc(14 * var(--u));padding:calc(9 * var(--u) * var(--fs));text-align:left}
.s-lilla.f-story .ev.nt{grid-template-columns:1fr;padding-left:calc(16 * var(--u))}
.s-lilla.f-story .tile{background:linear-gradient(160deg,oklch(44% 0.1 288),oklch(34% 0.105 290));color:oklch(98% 0.01 292);border-radius:calc(10 * var(--u));text-align:center;padding:calc(8 * var(--u) * var(--fs)) 0 calc(9 * var(--u) * var(--fs));font-family:var(--m-fb)}
.s-lilla.f-story .tile .wd{display:block;font-weight:600;font-size:calc(13 * var(--u) * var(--fs));letter-spacing:.14em}
.s-lilla.f-story .tile .dd{display:block;font-family:var(--m-fh);font-weight:600;font-size:calc(36 * var(--u) * var(--fs));line-height:1;margin:calc(2 * var(--u)) 0}
.s-lilla.f-story .tile .mm{display:block;font-weight:600;font-size:calc(13 * var(--u) * var(--fs));letter-spacing:.14em}
.s-lilla.f-story .tile.solo .wd{font-size:calc(22 * var(--u) * var(--fs));padding:calc(14 * var(--u) * var(--fs)) 0}
.s-lilla.f-story .ev .l{display:block;font:600 calc(11 * var(--u) * var(--fs))/1.3 var(--m-fb);letter-spacing:.18em;text-transform:uppercase;color:var(--viola2)}
.s-lilla.f-story .ev .t{display:block;font-weight:600;font-size:calc(27 * var(--u) * var(--fs));line-height:1.1;color:var(--viola);margin-top:calc(2 * var(--u));font-variant-numeric:lining-nums tabular-nums}
.s-lilla.f-story .ev .t small{font-size:.5em;font-weight:500;color:var(--viola2);margin-right:.15em}
.s-lilla.f-story .ev .p{display:block;font-size:calc(16 * var(--u) * var(--fs));line-height:1.3;margin-top:calc(4 * var(--u));text-wrap:pretty}
.s-lilla.f-story .b-dest{grid-column:1/-1;grid-row:5;justify-self:center;text-align:center;margin-top:calc(14 * var(--u) * var(--fs));font-size:calc(16 * var(--u) * var(--fs))}
.s-lilla.f-story .b-close{grid-column:1/-1;grid-row:6;justify-self:center;text-align:center;margin-top:calc(6 * var(--u) * var(--fs));font-size:calc(15 * var(--u) * var(--fs))}
.s-lilla.f-story .foot{flex-direction:column;justify-content:center;gap:calc(8 * var(--u));padding:0 calc(24 * var(--u))}
.s-lilla.f-story .ag{display:none}
.s-lilla.f-story .qrbox img,.s-lilla.f-story .qrbox p{display:none}
.s-lilla.f-story .qrbox .url{display:block;font:500 calc(12 * var(--u))/1 var(--m-fb);letter-spacing:.04em;opacity:.85}
.s-lilla.f-story .tel{font-size:calc(21 * var(--u))}
.s-lilla.f-story .tel small{font-size:calc(9.5 * var(--u))}
';
}
