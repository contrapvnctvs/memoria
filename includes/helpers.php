<?php
defined( 'ABSPATH' ) || exit;

function memoria_fields_meta() {
	return array(
		'nascita'  => 'Data di nascita (es. 12 marzo 1940)',
		'morte'    => 'Data di morte (es. 15 dicembre 2026)',
		'luogo'    => 'Comune (es. Torino)',
		'camera'   => 'Camera ardente: dove e orari (facoltativo)',
		'rosario'  => 'Rosario o veglia: giorno, ora e luogo (facoltativo)',
		'funerale' => 'Funerale: giorno, ora e luogo (es. Venerdì 19 dicembre, ore 10:30, Chiesa di San Secondo)',
		'dopo'     => 'Dopo il funerale (es. Cremazione, Tempio Crematorio Socrem di Torino)',
	);
}

function memoria_meta( $id, $k ) {
	return trim( (string) get_post_meta( $id, MEMORIA_META . $k, true ) );
}

function memoria_fiori( $id ) {
	return (int) get_post_meta( $id, MEMORIA_META . 'fiori', true );
}

function memoria_year( $s ) {
	return preg_match( '/(\d{4})\s*$/', (string) $s, $m ) ? $m[1] : '';
}

function memoria_has_necrologi() {
	$c = wp_count_posts( MEMORIA_CPT );
	return $c && ! empty( $c->publish );
}

function memoria_initials( $name ) {
	$w = array_values( array_filter( preg_split( '/\s+/u', trim( wp_strip_all_tags( (string) $name ) ) ) ) );
	if ( ! $w ) {
		return '';
	}
	$f = function ( $s ) {
		return mb_strtoupper( mb_substr( $s, 0, 1 ) );
	};
	return $f( $w[0] ) . ( count( $w ) > 1 ? $f( end( $w ) ) : '' );
}

function memoria_fl_label( $n, $prefix = 't_fl' ) {
	if ( $n <= 0 ) {
		return memoria_t( 't_card' === $prefix ? 't_card_zero' : 't_fl_zero' );
	}
	return 1 === (int) $n ? memoria_t( $prefix . '_one' ) : memoria_t( $prefix . '_many', array( 'n' => (int) $n ) );
}

/**
 * Foto del defunto con la cornice scelta, oppure il sostituto (iniziali o rametto).
 * $data: array( 'img' => url per l'anteprima ) se non è un post vero.
 */
/** Volto nella foto: "x,y,h" in % (centro e altezza), salvato quando la foto viene caricata o sistemata. */
function memoria_focus( $id ) {
	$f = (string) get_post_meta( $id, MEMORIA_META . 'foto_focus', true );
	return preg_match( '/^\d{1,3}(\.\d+)?,\d{1,3}(\.\d+)?(,\d{1,3}(\.\d+)?)?$/', $f ) ? $f : '';
}

function memoria_focus_sanitize( $f ) {
	$f = trim( (string) $f );
	if ( ! preg_match( '/^(\d{1,3}(?:\.\d+)?),(\d{1,3}(?:\.\d+)?)(?:,(\d{1,3}(?:\.\d+)?))?$/', $f, $m ) ) {
		return '';
	}
	$c = function ( $v ) {
		return round( min( 100, max( 0, (float) $v ) ), 1 );
	};
	return $c( $m[1] ) . ',' . $c( $m[2] ) . ( isset( $m[3] ) && '' !== $m[3] ? ',' . $c( $m[3] ) : '' );
}

/** object-position che porta il volto verso il centro (per le foto ritagliate con object-fit:cover). */
function memoria_focus_style( $id ) {
	$f = memoria_focus( $id );
	if ( ! $f ) {
		return '';
	}
	$p = explode( ',', $f );
	$y = max( 0, min( 100, (float) $p[1] - 6 ) );
	return 'object-position:' . (float) $p[0] . '% ' . $y . '%';
}

function memoria_photo( $id, $size = 'large', $data = array() ) {
	$title = $data['title'] ?? get_the_title( $id );
	if ( ! empty( $data['img'] ) ) {
		$img = '<img src="' . esc_url( $data['img'] ) . '" alt="' . esc_attr( $title ) . '">';
	} elseif ( $id && has_post_thumbnail( $id ) ) {
		$attr = array( 'loading' => 'lazy', 'alt' => esc_attr( $title ) );
		if ( memoria_focus_style( $id ) ) {
			$attr['style'] = memoria_focus_style( $id );
		}
		$img = get_the_post_thumbnail( $id, $size, $attr );
	} else {
		$fb = memoria_opt( 'fallback' );
		if ( 'iniziali' === $fb ) {
			return '<span class="nb-photo nb-ph-empty"><span class="nb-photo-in"><span class="nb-ini" aria-hidden="true">' . esc_html( memoria_initials( $title ) ) . '</span></span></span>';
		}
		if ( 'fiore' === $fb ) {
			return '<span class="nb-ph-sprig">' . memoria_sprig() . '</span>';
		}
		return '';
	}
	return '<span class="nb-photo"><span class="nb-photo-in">' . $img . '</span></span>';
}

/** Rametto di non ti scordar di me al tratto, con 7 fiori. */
function memoria_sprig( $small = false ) {
	$p   = array( array( 96, 34, 5.2 ), array( 108, 44, 5 ), array( 84, 45, 5 ), array( 99, 56, 4.8 ), array( 89, 24, 4.4 ), array( 111, 29, 4.4 ), array( 50, 90, 4.8 ) );
	$fl  = '';
	foreach ( $p as $f ) {
		list( $x, $y, $r ) = $f;
		$fl .= '<g class="nb-fl">';
		for ( $i = 0; $i < 5; $i++ ) {
			$a   = deg2rad( $i * 72 - 90 );
			$fl .= sprintf( '<circle class="p" cx="%.2f" cy="%.2f" r="%.2f"/>', $x + cos( $a ) * $r * .82, $y + sin( $a ) * $r * .82, $r * .62 );
		}
		$fl .= sprintf( '<circle class="e" cx="%s" cy="%s" r="%.2f"/></g>', $x, $y, $r * .32 );
	}
	return '<svg class="nb-sprig' . ( $small ? ' nb-sprig-s' : '' ) . '" viewBox="0 0 200 260" aria-hidden="true">'
		. '<g class="nb-stem" fill="none" stroke-linecap="round">'
		. '<path d="M100 256 C102 210 94 170 99 130 C103 98 95 70 96 38"/><path d="M99 150 C86 132 66 116 50 94"/><path d="M100 122 C116 104 134 90 150 68"/><path d="M98 196 C84 188 74 176 66 162"/><path d="M100 176 C112 168 122 156 128 142"/>'
		. '<path class="nb-leaf" d="M99 214 C84 206 76 194 78 182 C90 188 98 200 99 214Z"/><path class="nb-leaf" d="M101 236 C116 230 124 218 122 206 C110 212 102 224 101 236Z"/><path class="nb-leaf" d="M74 128 C62 126 54 118 52 110 C62 110 70 118 74 128Z"/></g>'
		. '<g class="nb-buds"><ellipse cx="47" cy="88" rx="2.6" ry="4.4" transform="rotate(-30 47 88)"/><ellipse cx="153" cy="62" rx="2.6" ry="4.4" transform="rotate(30 153 62)"/><ellipse cx="64" cy="157" rx="2.4" ry="4" transform="rotate(-35 64 157)"/><ellipse cx="129" cy="137" rx="2.4" ry="4" transform="rotate(25 129 137)"/></g>'
		. $fl . '</svg>';
}

function memoria_mini_flower() {
	return '<svg class="nb-mini" viewBox="0 0 20 20" aria-hidden="true"><g class="p"><circle cx="10" cy="5.6" r="3.4"/><circle cx="14.2" cy="8.6" r="3.4"/><circle cx="12.6" cy="13.6" r="3.4"/><circle cx="7.4" cy="13.6" r="3.4"/><circle cx="5.8" cy="8.6" r="3.4"/></g><circle class="e" cx="10" cy="10" r="2"/></svg>';
}

function memoria_list_url() {
	$p = (int) memoria_opt( 'list_page' );
	return $p && 'publish' === get_post_status( $p ) ? get_permalink( $p ) : home_url( '/' . memoria_opt( 'slug' ) . '/' );
}

function memoria_privacy_url() {
	$u = (string) memoria_opt( 'privacy_url' );
	if ( '' === $u && function_exists( 'get_privacy_policy_url' ) ) {
		$u = get_privacy_policy_url();
	}
	return $u;
}

function memoria_mod_email() {
	$e = (string) memoria_opt( 'mod_email' );
	return is_email( $e ) ? $e : get_option( 'admin_email' );
}

function memoria_tel_html( $class = 'memoria-btn' ) {
	$tel = preg_replace( '/[^0-9+]/', '', (string) memoria_opt( 'phone_tel' ) );
	if ( '' === $tel ) {
		return '';
	}
	return '<a class="' . esc_attr( $class ) . '" href="tel:' . esc_attr( $tel ) . '">' . esc_html( memoria_t( 't_call' ) ) . '</a>';
}

/** Paragrafi da un testo con righe vuote. */
function memoria_paras( $text ) {
	$out = '';
	foreach ( preg_split( "/\n\s*\n/", trim( (string) $text ) ) as $p ) {
		if ( '' !== trim( $p ) ) {
			$out .= '<p>' . nl2br( esc_html( trim( $p ) ) ) . '</p>';
		}
	}
	return $out;
}

/** Svuota la cache delle pagine indicate con i plugin di cache più diffusi. */
function memoria_purge( $urls ) {
	foreach ( (array) $urls as $u ) {
		if ( ! $u ) {
			continue;
		}
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache( $u );
		}
		if ( function_exists( 'rocket_clean_files' ) ) {
			rocket_clean_files( array( $u ) );
		}
		do_action( 'litespeed_purge_url', $u );
	}
	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
	}
}

function memoria_purge_post( $post_id ) {
	memoria_purge( array( get_permalink( $post_id ), memoria_list_url() ) );
	if ( function_exists( 'wp_cache_post_change' ) ) {
		wp_cache_post_change( $post_id );
	}
}

function memoria_agency() {
	$a = trim( (string) memoria_opt( 'agency' ) );
	return '' !== $a ? $a : get_bloginfo( 'name' );
}

/** Indirizzo della scheda con utm per le condivisioni (whatsapp, condivisione del telefono). */
function memoria_share_url( $id, $source, $content = '' ) {
	return add_query_arg( array_filter( array( 'utm_source' => $source, 'utm_medium' => 'social', 'utm_campaign' => 'necrologi', 'utm_content' => $content ) ), get_permalink( $id ) );
}

/** Indirizzo completo con utm, per misurare le visite da QR stampati. */
function memoria_qr_long( $id, $source = 'qr' ) {
	return add_query_arg( array( 'utm_source' => $source, 'utm_medium' => 'qr', 'utm_campaign' => 'necrologi' ), get_permalink( $id ) );
}

function memoria_qr_sources() {
	return array( 'q' => 'qr', 'm' => 'manifesto', 's' => 'santino' );
}

/**
 * Indirizzo corto dentro il QR (/?nq=123m): meno moduli, quindi puntini più grandi e lettura più facile,
 * anche con il logo al centro. Rimanda all'indirizzo completo con gli utm.
 */
function memoria_qr_target( $id, $source = 'qr' ) {
	$c = array_search( $source, memoria_qr_sources(), true );
	return home_url( '/?nq=' . (int) $id . ( $c ? $c : 'q' ) );
}

add_action( 'template_redirect', function () {
	if ( empty( $_GET['nq'] ) || ! preg_match( '/^(\d+)([a-z]?)$/', (string) wp_unslash( $_GET['nq'] ), $m ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$id = (int) $m[1];
	if ( MEMORIA_CPT !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		return;
	}
	$src = memoria_qr_sources();
	wp_safe_redirect( memoria_qr_long( $id, $src[ $m[2] ] ?? 'qr' ), 302 );
	exit;
}, 1 );

/** Logo del QR come data URL (dentro un SVG in <img> le immagini esterne non si caricano). */
function memoria_qr_logo() {
	if ( ! memoria_opt( 'qr_logo' ) ) {
		return '';
	}
	$url  = (string) memoria_opt( 'qr_logo_url' );
	$aid  = $url ? attachment_url_to_postid( $url ) : (int) get_option( 'site_icon' );
	$path = $aid ? get_attached_file( $aid ) : '';
	if ( ! $path && $url ) {
		$up = wp_get_upload_dir();
		if ( 0 === strpos( $url, $up['baseurl'] ) ) {
			$path = $up['basedir'] . substr( $url, strlen( $up['baseurl'] ) );
		}
	}
	if ( ! $path || ! is_readable( $path ) || filesize( $path ) > 400 * 1024 ) {
		return '';
	}
	$key = 'memoria_qrlogo_' . md5( $path . filemtime( $path ) );
	$d   = get_transient( $key );
	if ( false === $d ) {
		$t = wp_check_filetype( $path );
		$d = in_array( $t['type'], array( 'image/png', 'image/jpeg', 'image/svg+xml', 'image/webp', 'image/gif' ), true )
			? 'data:' . $t['type'] . ';base64,' . base64_encode( (string) file_get_contents( $path ) ) // phpcs:ignore
			: '';
		set_transient( $key, $d, DAY_IN_SECONDS );
	}
	return $d;
}

/** Configurazione del disegno del QR per assets/qr-style.js (colori in esadecimale: più sicuri dentro l'SVG). */
function memoria_qr_cfg() {
	return array(
		'style' => (string) memoria_opt( 'qr_style' ),
		'neg'   => (bool) memoria_opt( 'qr_neg' ),
		'color' => memoria_hex( (string) memoria_opt( 'qr_color' ), '#2e2350' ),
		'eye'   => memoria_hex( (string) memoria_opt( 'qr_eye_color' ), '#2e2350' ),
		'logo'  => memoria_qr_logo(),
	);
}

/** Tag script per le pagine di stampa (fuori dal tema). */
function memoria_qr_scripts() {
	return '<script>window.memoriaQRcfg=' . wp_json_encode( memoria_qr_cfg() ) . ';</script>'
		. '<script src="' . esc_url( MEMORIA_URL . 'assets/qrcode.js?v=2.0.4' ) . '"></script>'
		. '<script src="' . esc_url( MEMORIA_URL . 'assets/qr-style.js?v=' . MEMORIA_VERSION ) . '"></script>';
}

/** Per le pagine del tema. */
function memoria_qr_enqueue() {
	wp_enqueue_script( 'memoria-qr', MEMORIA_URL . 'assets/qrcode.js', array(), '2.0.4', true );
	wp_enqueue_script( 'memoria-qr-style', MEMORIA_URL . 'assets/qr-style.js', array( 'memoria-qr' ), MEMORIA_VERSION, true );
	wp_add_inline_script( 'memoria-qr-style', 'window.memoriaQRcfg=' . wp_json_encode( memoria_qr_cfg() ) . ';', 'before' );
}

/** Chi può aprire stampe e libro: lo staff collegato o chi ha il link del modulo rapido. */
function memoria_can_print( $id ) {
	return ( $id && current_user_can( 'edit_post', $id ) ) || ( function_exists( 'memoria_q_ok' ) && memoria_q_ok() );
}

function memoria_print_url( $id, $type ) {
	$args = array( 'memoria_stampa' => $type, 'id' => (int) $id );
	if ( ! is_user_logged_in() && function_exists( 'memoria_q_key' ) && memoria_q_key() ) {
		$args['k'] = memoria_q_key();
	}
	return add_query_arg( $args, home_url( '/' ) );
}

function memoria_print_links( $id, $sep = ' · ' ) {
	$l = array(
		'manifesto' => 'Manifesto A4',
		'santino'   => 'Santini',
		'libro'     => 'Libro delle condoglianze',
	);
	$out = array();
	foreach ( $l as $t => $lab ) {
		$out[] = '<a href="' . esc_url( memoria_print_url( $id, $t ) ) . '" target="_blank" rel="noopener">' . esc_html( $lab ) . '</a>';
	}
	return implode( $sep, $out );
}

/**
 * Logo dell'intestazione del sito come SVG in linea, per il manifesto.
 * Fonte: Impostazioni → Manifesto: logo; se vuoto, il logo di Divi (Theme Options) o il logo del tema.
 * Gli id vengono prefissati (non si scontrano con gli altri SVG della pagina);
 * il gruppo "wordmark" prende il colore del manifesto via CSS.
 */
function memoria_brand_svg() {
	$url = trim( (string) memoria_opt( 'man_logo' ) );
	if ( ! $url && function_exists( 'et_get_option' ) ) {
		$url = (string) et_get_option( 'divi_logo' );
	}
	if ( ! $url && get_theme_mod( 'custom_logo' ) ) {
		$url = (string) wp_get_attachment_url( (int) get_theme_mod( 'custom_logo' ) );
	}
	if ( ! $url || ! preg_match( '/\.svg(\?|$)/i', $url ) ) {
		return '';
	}
	$url  = preg_replace( '/\?.*$/', '', $url );
	$aid  = attachment_url_to_postid( $url );
	$path = $aid ? get_attached_file( $aid ) : '';
	if ( ! $path ) {
		$rel  = wp_make_link_relative( $url );
		$home = wp_make_link_relative( home_url( '/' ) );
		if ( 0 === strpos( $rel, $home ) ) {
			$path = ABSPATH . substr( $rel, strlen( $home ) );
		}
	}
	if ( ! $path || ! is_readable( $path ) || filesize( $path ) > 600 * 1024 ) {
		return '';
	}
	$svg = (string) file_get_contents( $path ); // phpcs:ignore
	if ( ! preg_match( '/<svg\b.*<\/svg>/is', $svg, $m ) ) {
		return '';
	}
	$svg = $m[0];
	// Niente script, eventi o riferimenti esterni.
	$svg = preg_replace( '/<script\b.*?<\/script>/is', '', $svg );
	$svg = preg_replace( '/\son\w+\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $svg );
	$svg = preg_replace( '/<title\b.*?<\/title>/is', '', $svg );
	$svg = preg_replace_callback( '/<svg\b[^>]*>/', function ( $t ) {
		return '<svg aria-hidden="true" focusable="false"' . preg_replace( '/^<svg|\s(aria-labelledby|role|width|height)="[^"]*"/', '', $t[0] );
	}, $svg, 1 );
	$svg = preg_replace( '/\bid="([^"]+)"/', 'id="mlg-$1"', $svg );
	$svg = preg_replace( '/url\(#([^)]+)\)/', 'url(#mlg-$1)', $svg );
	$svg = preg_replace( '/href="#([^"]+)"/', 'href="#mlg-$1"', $svg );
	// La scritta (bianca nell'intestazione) prende il colore del manifesto: attributi, non solo CSS, perché l'esportazione in immagine li legge così.
	$svg = preg_replace_callback( '/<g\b[^>]*\bid="mlg-wordmark"[^>]*>/', function ( $t ) {
		return preg_replace( '/\s(fill|stroke)="(?!none)[^"]*"/', ' $1="currentColor"', $t[0] );
	}, $svg );
	return $svg;
}

/* ===== Collegamento online (Zoom, YouTube, Meet, Teams…) ===== */

function memoria_online_platform( $url ) {
	$h = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$map = array( 'zoom.' => 'Zoom', 'meet.google' => 'Google Meet', 'teams.' => 'Microsoft Teams', 'youtube.' => 'YouTube', 'youtu.be' => 'YouTube', 'facebook.' => 'Facebook', 'fb.watch' => 'Facebook', 'jit.si' => 'Jitsi', 'whereby.' => 'Whereby', 'webex.' => 'Webex' );
	foreach ( $map as $k => $v ) {
		if ( false !== strpos( $h, $k ) ) {
			return $v;
		}
	}
	return '';
}

/** "81234567890" → "812 3456 7890" (come lo mostra Zoom). */
function memoria_online_fmt_id( $s ) {
	$d = preg_replace( '/\D/', '', (string) $s );
	if ( strlen( $d ) === 11 ) {
		return substr( $d, 0, 3 ) . ' ' . substr( $d, 3, 4 ) . ' ' . substr( $d, 7 );
	}
	if ( strlen( $d ) === 10 || strlen( $d ) === 9 ) {
		return substr( $d, 0, 3 ) . ' ' . substr( $d, 3, 3 ) . ' ' . substr( $d, 6 );
	}
	return trim( (string) $s );
}

function memoria_online( $id ) {
	$g   = function ( $k ) use ( $id ) {
		return (string) get_post_meta( $id, MEMORIA_META . $k, true );
	};
	$url = $g( 'raw_ourl' );
	$mid = $g( 'raw_oid' );
	if ( ! $url && ! $mid ) {
		return array();
	}
	// ID di Zoom ricavato dal link, se non è stato scritto a parte.
	if ( ! $mid && preg_match( '#zoom\.[a-z.]+/(?:j|w|s)/(\d{9,11})#i', $url, $m ) ) {
		$mid = $m[1];
	}
	return array(
		'url'      => $url,
		'id'       => $mid ? memoria_online_fmt_id( $mid ) : '',
		'pass'     => $g( 'raw_opass' ),
		'note'     => $g( 'raw_onote' ),
		'platform' => memoria_online_platform( $url ),
	);
}

/** Il collegamento resta visibile fino al giorno dopo il funerale (poi non serve e invita intrusi). */
function memoria_online_active( $id ) {
	$f = (string) get_post_meta( $id, MEMORIA_META . 'raw_fdata', true );
	return ! $f || current_time( 'Y-m-d' ) <= gmdate( 'Y-m-d', strtotime( $f . ' +1 day' ) );
}

/** Link pubblico: senza il passcode incorporato (?pwd=), altrimenti chiunque trovi la pagina entra con un clic. */
function memoria_online_public_url( $url ) {
	return $url ? remove_query_arg( array( 'pwd', 'passcode', 'password' ), $url ) : '';
}

/**
 * Riga breve per manifesto e storia: "Zoom · ID 812 3456 7890".
 * Il passcode non va mai sulle cose pubbliche (pagina, storia, Facebook): solo su richiesta, per il manifesto stampato e l'email allo staff.
 */
function memoria_online_line( $id, $with_pass = false ) {
	$o = memoria_online( $id );
	if ( ! $o ) {
		return '';
	}
	$a = array_filter( array( $o['platform'] ? $o['platform'] : 'Online', $o['id'] ? 'ID ' . $o['id'] : '', $with_pass && $o['pass'] ? 'passcode ' . $o['pass'] : '' ) );
	return trim( implode( ' · ', $a ) . ( $o['note'] ? "\n" . $o['note'] : '' ) );
}

/** Riquadro "Partecipa online" sulla pagina del necrologio. */
function memoria_online_box( $id ) {
	$o = memoria_online( $id );
	if ( ! $o || ! memoria_online_active( $id ) ) {
		return '';
	}
	$p   = $o['platform'] ? $o['platform'] : 'il collegamento';
	$h   = '<div class="nb-online"><h3>' . esc_html( memoria_t( 't_online' ) ) . '</h3>';
	if ( $o['note'] ) {
		$h .= '<p class="nb-on-note">' . esc_html( $o['note'] ) . '</p>';
	}
	if ( $o['url'] ) {
		$h .= '<a class="memoria-btn nb-on-go" href="' . esc_url( memoria_online_public_url( $o['url'] ) ) . '" target="_blank" rel="noopener nofollow">Apri ' . esc_html( $p ) . '</a>';
	}
	if ( $o['id'] ) {
		$h .= '<dl class="nb-on-data">';
		foreach ( array( 'ID riunione' => $o['id'] ) as $l => $v ) {
			if ( $v ) {
				$h .= '<div><dt>' . esc_html( $l ) . '</dt><dd><span>' . esc_html( $v ) . '</span><button type="button" class="nb-copy" data-copy="' . esc_attr( preg_replace( '/\s+/', '', $v ) ) . '">Copia</button></dd></div>';
			}
		}
		$h .= '</dl>';
	}
	if ( $o['pass'] || ( $o['url'] && false !== strpos( $o['url'], 'pwd=' ) ) ) {
		$tel = trim( (string) memoria_opt( 'tel' ) );
		$h  .= '<p class="nb-on-pass">Il passcode per entrare lo comunica la famiglia' . ( $tel ? ', oppure chiama il <a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $tel ) ) . '">' . esc_html( $tel ) . '</a>' : '' ) . '.</p>';
	}
	return $h . '</div>';
}

/* ===== Facebook (fase 1: pubblicazione a mano, solo con il consenso della famiglia) ===== */

function memoria_fb_ok( $id ) {
	return (bool) get_post_meta( $id, MEMORIA_META . 'raw_social', true );
}

/** Testo del post: sobrio, niente link (Facebook penalizza i post con link: il link va nel primo commento). */
function memoria_fb_caption( $id ) {
	$name  = get_the_title( $id );
	$morte = (string) get_post_meta( $id, MEMORIA_META . 'morte', true );
	$fun   = (string) get_post_meta( $id, MEMORIA_META . 'funerale', true );
	$t     = $morte ? "Ci ha lasciati {$name}, il {$morte}." : "Ci ha lasciati {$name}.";
	if ( $fun ) {
		$fun = mb_strtolower( mb_substr( $fun, 0, 1 ) ) . mb_substr( $fun, 1 ); // "martedì 22 dicembre", non "Martedì"
		$t  .= "\n\nFunerale: {$fun}.";
	}
	$onl = memoria_online( $id );
	if ( $onl && memoria_online_active( $id ) ) {
		$t .= "\nSi potrà seguire anche online" . ( $onl['platform'] ? ' su ' . $onl['platform'] : '' ) . ': i dati sono sulla pagina del necrologio.';
	}
	$t .= "\n\nSulla pagina del necrologio si può lasciare un messaggio alla famiglia o un fiore: il link è nel primo commento.";
	$t .= "\n\nCi stringiamo ai familiari.";
	return $t;
}

function memoria_fb_comment( $id ) {
	return 'Pagina del necrologio: ' . memoria_share_url( $id, 'facebook', 'post' );
}

/** ", all'età di 86 anni," per il testo standard (vuoto se mancano le date o l'età è impossibile). */
function memoria_eta_frase( $nascita, $morte ) {
	if ( ! $nascita || ! $morte ) {
		return '';
	}
	try {
		$y = ( new DateTime( $nascita ) )->diff( new DateTime( $morte ) )->y;
	} catch ( Exception $e ) {
		return '';
	}
	if ( $y < 0 || $y > 112 || $nascita > $morte ) {
		return '';
	}
	return $y < 1 ? '' : ', all\'età di ' . $y . ( 1 === $y ? ' anno,' : ' anni,' );
}

/** Testo standard del necrologio, con l'età accanto alla data della scomparsa. */
function memoria_default_text( $nome, $raw_nascita, $raw_morte ) {
	$morte = memoria_it_date( $raw_morte );
	if ( ! $morte ) {
		return memoria_t( 'q_text_nodate', array( 'nome' => $nome ) );
	}
	$tpl = (string) memoria_opt( 'q_text_date' );
	if ( false === strpos( $tpl, '{eta}' ) ) {
		// Testi salvati prima del segnaposto: l'età va subito dopo la data.
		$tpl = str_replace( '{data}', '{data}{eta}', $tpl );
	}
	$vars = array( 'nome' => $nome, 'data' => $morte, 'eta' => memoria_eta_frase( $raw_nascita, $raw_morte ), 'telefono' => (string) memoria_opt( 'phone_label' ) );
	foreach ( $vars as $n => $v ) {
		$tpl = str_replace( '{' . $n . '}', (string) $v, $tpl );
	}
	return $tpl;
}
