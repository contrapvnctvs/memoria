<?php
/**
 * Editor del manifesto: tipi (necrologio, partecipazione, ringraziamento, trigesimo, anniversario),
 * formati da A4 a 70x100, simbolo, testi modificabili sul foglio e salvati nel necrologio,
 * adattamento automatico dei testi alla pagina. Stampa o PDF dal browser.
 */
defined( 'ABSPATH' ) || exit;

function memoria_manifesto_formats() {
	return array(
		'a4'  => array( 'A4 (21×29,7)', 210, 297 ),
		'a3'  => array( 'A3 (29,7×42)', 297, 420 ),
		'50'  => array( '50×70', 500, 700 ),
		'70'  => array( '70×100', 700, 1000 ),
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

/** Testi predefiniti per ogni tipo e genere (m, f, n). */
function memoria_manifesto_defaults( $id ) {
	$name  = get_the_title( $id );
	$age   = memoria_age( $id );
	$years = memoria_print_years( $id );
	$text  = trim( wp_strip_all_tags( str_replace( array( '</p>', '<br />', '<br>' ), array( "\n\n", "\n", "\n" ), (string) get_post_field( 'post_content', $id ) ) ) );
	$text  = preg_replace( "/\n{3,}/", "\n\n", $text );
	// Il nome sul manifesto c'è già in grande: togli il paragrafo che lo ripete ("… ci ha lasciati Nome.").
	$paras = array_values( array_filter( array_map( 'trim', preg_split( "/\n\s*\n/", $text ) ) ) );
	if ( count( $paras ) > 1 && false !== mb_stripos( $paras[0], get_the_title( $id ) ) && preg_match( '/ci ha lasciat|è mancat|si è spent/iu', $paras[0] ) ) {
		array_shift( $paras );
		$text = implode( "\n\n", $paras );
	}
	$fun   = memoria_manifesto_funeral( $id );
	$out   = array();
	foreach ( array( 'm', 'f', 'n' ) as $g ) {
		$o   = 'm' === $g ? 'o' : ( 'f' === $g ? 'a' : 'o' );
		$lo  = 'm' === $g ? 'lo' : ( 'f' === $g ? 'la' : 'lo' );
		$suo = 'm' === $g ? 'al suo caro' : ( 'f' === $g ? 'alla sua cara' : 'al loro caro' );
		$out[ $g ] = array(
			'necrologio'     => array(
				'kick'  => 'n' === $g ? 'Ci ha lasciati' : "È mancat{$o} all'affetto dei suoi cari",
				'name'  => $name,
				'age'   => $age ? 'di anni ' . $age : $years,
				'body'  => $text ? $text : 'Ne danno il triste annuncio i familiari.',
				'fun'   => $fun,
				'close' => 'Si ringrazia anticipatamente quanti parteciperanno.',
			),
			'partecipazione' => array(
				'kick'  => 'Partecipano al lutto per la scomparsa di',
				'name'  => $name,
				'age'   => '',
				'body'  => '[Chi partecipa: es. I condomini di via Roma 10] si stringono con affetto alla famiglia.',
				'fun'   => '',
				'close' => '',
			),
			'ringraziamento' => array(
				'kick'  => 'Ringraziamento',
				'name'  => $name,
				'age'   => $years,
				'body'  => "La famiglia, commossa per la grande dimostrazione di affetto e di stima tributata {$suo}, ringrazia di cuore quanti hanno preso parte al suo dolore.",
				'fun'   => '',
				'close' => '',
			),
			'trigesimo'      => array(
				'kick'  => 'Nel trigesimo della scomparsa di',
				'name'  => $name,
				'age'   => $years,
				'body'  => "Con immutato affetto {$lo} ricordano i familiari.",
				'fun'   => '[Facoltativo: giorno, ora e luogo della funzione in ricordo]',
				'close' => '',
			),
			'anniversario'   => array(
				'kick'  => 'Nel primo anniversario della scomparsa di',
				'name'  => $name,
				'age'   => $years,
				'body'  => "Il tuo ricordo vive ogni giorno in chi ti ha voluto bene.\n\nI tuoi cari",
				'fun'   => '',
				'close' => '',
			),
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
		'fmt'  => isset( memoria_manifesto_formats()[ $o['fmt'] ?? '' ] ) ? $o['fmt'] : 'a4',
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
		foreach ( array( 'kick', 'name', 'age', 'body', 'fun', 'close' ) as $k ) {
			if ( isset( $blocks[ $k ] ) ) {
				$texts[ $t ][ $k ] = mb_substr( sanitize_textarea_field( (string) $blocks[ $k ] ), 0, 4000 );
			}
		}
	}
	update_post_meta( $id, MEMORIA_META . 'stampa', wp_slash( wp_json_encode( array( 'opts' => $opts, 'texts' => (object) $texts ), JSON_UNESCAPED_UNICODE ) ) );
	wp_send_json_success();
}
add_action( 'wp_ajax_memoria_manifesto_save', 'memoria_ajax_manifesto_save' );
add_action( 'wp_ajax_nopriv_memoria_manifesto_save', 'memoria_ajax_manifesto_save' );

function memoria_manifesto_page( $id ) {
	$saved = memoria_manifesto_saved( $id );
	$photo = has_post_thumbnail( $id ) ? wp_get_attachment_image_url( get_post_thumbnail_id( $id ), 'full' ) : '';
	$cfg   = array(
		'id'       => (int) $id,
		'ajax'     => admin_url( 'admin-ajax.php' ),
		'nonce'    => is_user_logged_in() ? wp_create_nonce( 'memoria_stampa_' . $id ) : '',
		'k'        => is_user_logged_in() ? '' : memoria_q_key(),
		'defaults' => memoria_manifesto_defaults( $id ),
		'saved'    => $saved,
		'formats'  => memoria_manifesto_formats(),
		'photo'    => $photo,
		'qr'       => memoria_qr_target( $id, 'manifesto' ),
		'url'      => preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( get_permalink( $id ) ) ),
		'qrtxt'    => memoria_t( 't_man_qr' ),
		'agency'   => memoria_agency(),
		'info'     => (string) memoria_opt( 'agency_info' ),
	);
	$fonts = memoria_google_fonts_url();
	$name  = get_the_title( $id );
	$sel   = function ( $id_attr, $label, $opts ) {
		$h = '<label>' . esc_html( $label ) . ' <select id="' . esc_attr( $id_attr ) . '">';
		foreach ( $opts as $v => $l ) {
			$h .= '<option value="' . esc_attr( $v ) . '">' . esc_html( is_array( $l ) ? $l[0] : $l ) . '</option>';
		}
		return $h . '</select></label>';
	};
	$css = memoria_css_vars() . '
*{box-sizing:border-box}
html,body{margin:0;background:oklch(90% 0.005 60);color:var(--m-ink);font-family:var(--m-fb)}
.bar{position:sticky;top:0;z-index:5;display:flex;gap:8px 14px;align-items:center;justify-content:center;flex-wrap:wrap;padding:10px 12px;background:oklch(24% 0.01 60);color:oklch(96% 0 0);font:14px/1.3 system-ui,sans-serif}
.bar select{font:14px system-ui,sans-serif;padding:5px 6px;border-radius:6px;border:0}
.bar label{display:flex;gap:6px;align-items:center;white-space:nowrap}
.bar button{font:600 14px system-ui,sans-serif;padding:9px 14px;border:0;border-radius:8px;cursor:pointer;background:oklch(40% 0.01 60);color:oklch(98% 0 0)}
.bar button.pri{background:var(--m-acc);color:var(--m-btn-text)}
.bar .st{font-size:12px;opacity:.75;min-width:90px}
.hint{text-align:center;font:13px system-ui,sans-serif;color:oklch(40% 0.01 60);margin:10px 0 0}
.stage{transform-origin:0 0;margin:14px 0 40px;width:max-content}
html,body{overflow-x:hidden}
.sheet{--k:1;position:relative;width:calc(210mm * var(--k));height:calc(297mm * var(--k));background:oklch(100% 0 0);box-shadow:0 4px 24px oklch(0% 0 0 / .15);overflow:hidden}
.frame{position:absolute;inset:calc(9mm * var(--k));border:calc(.6mm * var(--k)) solid var(--m-ink);pointer-events:none}
.frame::after{content:"";position:absolute;inset:calc(1.6mm * var(--k));border:calc(.2mm * var(--k)) solid var(--m-ink)}
.inner{position:absolute;inset:calc(16mm * var(--k)) calc(20mm * var(--k)) calc(15mm * var(--k));display:flex;flex-direction:column;align-items:center;text-align:center}
.sym{width:calc(12mm * var(--k));margin:calc(2mm * var(--k)) 0 calc(4mm * var(--k));color:var(--m-ink)}
.sym svg{display:block;width:100%;height:auto}
.sym.rametto{width:calc(16mm * var(--k))}
.kick{font-size:calc(13pt * var(--k) * var(--fs,1));letter-spacing:.06em;color:var(--m-muted);margin:calc(2mm * var(--k)) 0 calc(5mm * var(--k))}
.ph{width:calc(44mm * var(--k));height:calc(55mm * var(--k));object-fit:cover;border:calc(.3mm * var(--k)) solid var(--m-rule);padding:calc(2mm * var(--k));background:oklch(100% 0 0);margin-bottom:calc(5mm * var(--k));flex:none}
.bw .ph{filter:grayscale(1)}
.name{font-family:var(--m-fh);font-weight:var(--m-fh-w);font-size:calc(40pt * var(--k) * var(--ns,1));line-height:1.05;margin:0 0 calc(2.5mm * var(--k));white-space:nowrap;max-width:100%}
.age{font-size:calc(13pt * var(--k));color:var(--m-muted);margin:0 0 calc(7mm * var(--k))}
.body{font-family:var(--m-fh);font-size:calc(14pt * var(--k) * var(--fs,1));line-height:1.5;max-width:calc(160mm * var(--k));white-space:pre-line}
.fun{font-family:var(--m-fh);font-size:calc(14pt * var(--k) * var(--fs,1));line-height:1.45;max-width:calc(160mm * var(--k));margin-top:calc(6mm * var(--k));padding-top:calc(5mm * var(--k));border-top:calc(.3mm * var(--k)) solid var(--m-ink);white-space:pre-line}
.close{font-size:calc(11pt * var(--k) * var(--fs,1));color:var(--m-muted);margin-top:calc(5mm * var(--k));white-space:pre-line}
.foot{margin-top:auto;width:100%;display:flex;align-items:flex-end;justify-content:space-between;gap:calc(8mm * var(--k));padding-top:calc(6mm * var(--k));text-align:left}
.ag{font-size:calc(10.5pt * var(--k));line-height:1.4;white-space:pre-line}.ag b{display:block;font-family:var(--m-fh);font-size:calc(13pt * var(--k));font-weight:500}
.qrbox{display:flex;align-items:center;gap:calc(4mm * var(--k));max-width:calc(95mm * var(--k))}
.qrbox img{width:calc(26mm * var(--k));height:calc(26mm * var(--k));image-rendering:pixelated;flex:none}
.qrbox p{margin:0;font-size:calc(9.5pt * var(--k));line-height:1.35;color:var(--m-muted)}
.qrbox p b{display:block;color:var(--m-ink);font-weight:600;font-size:calc(10pt * var(--k))}
[contenteditable]{outline:none;border-radius:2px;cursor:text}
[contenteditable]:empty::before{content:attr(data-ph);color:oklch(70% 0 0)}
@media screen{[contenteditable]:hover{box-shadow:0 0 0 1px oklch(70% 0.1 250 / .6)}[contenteditable]:focus{box-shadow:0 0 0 2px oklch(60% 0.15 250)}}
.hide{display:none!important}
@media print{html,body{background:none;overflow:visible}.bar,.hint{display:none}.stage{transform:none!important;margin:0!important;height:auto!important}.sheet{box-shadow:none}[contenteditable]:empty{display:none}}
';
	$cross = '<svg viewBox="0 0 40 60" aria-hidden="true"><rect x="16.5" y="0" width="7" height="60" fill="currentColor"/><rect x="2" y="14" width="36" height="7" fill="currentColor"/></svg>';

	ob_start();
	?>
<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title><?php echo esc_html( 'Manifesto - ' . $name ); ?></title>
<?php if ( $fonts ) : ?><link rel="stylesheet" href="<?php echo esc_url( $fonts ); ?>"><?php endif; ?>
<link rel="stylesheet" href="<?php echo esc_url( MEMORIA_URL . 'assets/memoria.css?v=' . MEMORIA_VERSION ); ?>">
<style id="pg">@page{size:210mm 297mm;margin:0}</style>
<style><?php echo $css; // phpcs:ignore ?></style></head>
<body class="memoria-scope">
<div class="bar">
<?php
echo $sel( 'o-tipo', 'Tipo', memoria_manifesto_types() ); // phpcs:ignore
echo $sel( 'o-fmt', 'Formato', memoria_manifesto_formats() ); // phpcs:ignore
echo $sel( 'o-g', 'Per', array( 'f' => 'lei', 'm' => 'lui', 'n' => 'neutro' ) ); // phpcs:ignore
echo $sel( 'o-sym', 'Simbolo', array( 'nessuno' => 'nessuno', 'croce' => 'croce', 'rametto' => 'rametto' ) ); // phpcs:ignore
?>
<label><input type="checkbox" id="o-foto"> Foto</label>
<label><input type="checkbox" id="o-bw"> B/N</label>
<label><input type="checkbox" id="o-qr"> QR</label>
<button type="button" id="reset" title="Rimette i testi proposti per questo tipo">Testi originali</button>
<button type="button" id="save">Salva</button>
<button type="button" class="pri" id="print">Stampa o salva PDF</button>
<span class="st" id="st"></span>
</div>
<p class="hint">Clicca su un testo per modificarlo. Le dimensioni si adattano da sole al foglio. Per la tipografia: "Salva come PDF", formato "Predefinito", margini "Nessuno".</p>
<div class="stage" id="stage"><div class="sheet" id="sheet"><div class="frame"></div><div class="inner" id="inner">
<div class="sym" id="sym"></div>
<div class="kick" data-k="kick" contenteditable="plaintext-only" data-ph="Frase in alto"></div>
<?php if ( $photo ) : ?><img class="ph" id="ph" src="<?php echo esc_url( $photo ); ?>" alt=""><?php endif; ?>
<div class="name" data-k="name" contenteditable="plaintext-only" data-ph="Nome"></div>
<div class="age" data-k="age" contenteditable="plaintext-only" data-ph="Età o anni"></div>
<div class="body" data-k="body" contenteditable="plaintext-only" data-ph="Testo"></div>
<div class="fun" data-k="fun" contenteditable="plaintext-only" data-ph="Funerale o funzione"></div>
<div class="close" data-k="close" contenteditable="plaintext-only" data-ph="Frase finale"></div>
<div class="foot"><div class="ag" id="ag"></div><div class="qrbox" id="qrbox"><img id="qrimg" alt="QR code"><p><b id="qrt"></b><span id="qru"></span></p></div></div>
</div></div></div>
<script src="<?php echo esc_url( MEMORIA_URL . 'assets/qrcode.js?v=2.0.4' ); ?>"></script>
<script>window.memoriaMan=<?php echo wp_json_encode( $cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?>;window.memoriaCross=<?php echo wp_json_encode( $cross ); ?>;window.memoriaSprig=<?php echo wp_json_encode( memoria_sprig( true ) ); ?>;</script>
<script src="<?php echo esc_url( MEMORIA_URL . 'assets/manifesto.js?v=' . MEMORIA_VERSION ); ?>"></script>
</body></html>
	<?php
	return ob_get_clean();
}
