<?php
/**
 * Stampe: manifesto A4, foglio di santini (4 per A4), libro delle condoglianze.
 * Pagine HTML pronte per Stampa / Salva come PDF del browser. QR generato sul posto.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'template_redirect', function () {
	if ( empty( $_GET['memoria_stampa'] ) ) {
		return;
	}
	$type = sanitize_key( $_GET['memoria_stampa'] );
	$id   = absint( $_GET['id'] ?? 0 );
	if ( ! in_array( $type, array( 'manifesto', 'santino', 'libro' ), true ) || ! $id || MEMORIA_CPT !== get_post_type( $id ) ) {
		wp_die( 'Stampa non trovata.', '', array( 'response' => 404 ) );
	}
	if ( ! memoria_can_print( $id ) ) {
		wp_die( 'Accesso non valido.', '', array( 'response' => 403 ) );
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow', true );
	header( 'Content-Type: text/html; charset=UTF-8' );
	echo 'manifesto' === $type ? memoria_manifesto_page( $id ) : memoria_print_page( $id, $type ); // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
} );

function memoria_print_photo( $id, $size = 'large' ) {
	if ( ! has_post_thumbnail( $id ) ) {
		return '';
	}
	$src = wp_get_attachment_image_url( get_post_thumbnail_id( $id ), $size );
	$st  = memoria_focus_style( $id );
	return $src ? '<img class="ph" src="' . esc_url( $src ) . '" alt=""' . ( $st ? ' style="' . esc_attr( $st ) . '"' : '' ) . '>' : '';
}

function memoria_print_years( $id ) {
	$y1 = memoria_year( memoria_meta( $id, 'nascita' ) );
	$y2 = memoria_year( memoria_meta( $id, 'morte' ) );
	return ( $y1 && $y2 ) ? $y1 . ' – ' . $y2 : ( $y2 ? $y2 : $y1 );
}

function memoria_print_page( $id, $type ) {
	$name   = get_the_title( $id );
	$fonts  = memoria_google_fonts_url();
	$agency = memoria_agency();
	$info   = (string) memoria_opt( 'agency_info' );
	$titles = array( 'manifesto' => 'Manifesto', 'santino' => 'Santini', 'libro' => memoria_t( 't_book_title' ) );

	$css = memoria_css_vars() . '
*{box-sizing:border-box}
html,body{margin:0;background:oklch(92% 0.005 60);color:var(--m-ink);font-family:var(--m-fb)}
.bar{position:sticky;top:0;z-index:5;display:flex;gap:10px;align-items:center;justify-content:center;flex-wrap:wrap;padding:12px;background:oklch(25% 0.01 60);color:oklch(96% 0 0);font:15px/1.3 system-ui,sans-serif}
.bar button{font:600 15px system-ui,sans-serif;padding:10px 18px;border:0;border-radius:8px;background:var(--m-acc);color:var(--m-btn-text);cursor:pointer}
.bar label{display:flex;gap:6px;align-items:center}
.sheet{width:210mm;min-height:297mm;margin:16px auto;background:oklch(100% 0 0);box-shadow:0 4px 24px oklch(0% 0 0 / .12);position:relative}
h1,h2,.serif{font-family:var(--m-fh);font-weight:var(--m-fh-w)}
.qrbox{display:flex;align-items:center;gap:5mm}
.qrbox img{width:28mm;height:28mm;image-rendering:pixelated;flex:none}
.qrbox p{margin:0;font-size:10pt;line-height:1.35;color:var(--m-muted)}
.qrbox p b{display:block;color:var(--m-ink);font-weight:600;font-size:10.5pt}
.bw .ph{filter:grayscale(1)}
@page{size:A4;margin:0}
@media print{html,body{background:none}.bar{display:none}.sheet{margin:0;box-shadow:none;page-break-after:always}}
/* Manifesto */
.man{padding:20mm 22mm 16mm;display:flex;flex-direction:column;align-items:center;text-align:center;border:0}
.man .frame{position:absolute;inset:9mm;border:.6mm solid var(--m-ink);pointer-events:none}
.man .frame::after{content:"";position:absolute;inset:1.6mm;border:.2mm solid var(--m-ink)}
.man .kick{font-size:13pt;letter-spacing:.2em;text-transform:uppercase;color:var(--m-muted);margin:6mm 0 6mm}
.man .ph{width:44mm;height:55mm;object-fit:cover;border:.3mm solid var(--m-rule);padding:2mm;background:oklch(100% 0 0);margin-bottom:6mm}
.man h1{font-size:40pt;line-height:1.05;margin:0 0 3mm;letter-spacing:-.01em}
.man .age{font-size:13pt;color:var(--m-muted);margin:0 0 8mm}
.man .txt{font-family:var(--m-fh);font-size:14pt;line-height:1.55;max-width:150mm;margin:0 auto}
.man .txt p{margin:0 0 4mm}
.man .fun{margin:8mm auto 0;padding:5mm 0;border-top:.3mm solid var(--m-ink);border-bottom:.3mm solid var(--m-ink);max-width:150mm;width:100%}
.man .fun small{display:block;font-size:10pt;letter-spacing:.16em;text-transform:uppercase;color:var(--m-muted);margin-bottom:2mm}
.man .fun div{font-family:var(--m-fh);font-size:15pt;line-height:1.4}
.man .foot{margin-top:auto;width:100%;display:flex;align-items:flex-end;justify-content:space-between;gap:8mm;padding-top:8mm;text-align:left}
.man .ag{font-size:10.5pt;line-height:1.4}.man .ag b{display:block;font-family:var(--m-fh);font-size:13pt;font-weight:500}
/* Santini: 4 per foglio */
.san{display:grid;grid-template-columns:1fr 1fr;grid-template-rows:1fr 1fr;height:297mm}
.card{position:relative;padding:9mm 8mm 7mm;display:flex;flex-direction:column;align-items:center;text-align:center;border-right:.2mm dashed oklch(80% 0 0);border-bottom:.2mm dashed oklch(80% 0 0)}
.card:nth-child(2n){border-right:0}.card:nth-child(n+3){border-bottom:0}
.card .ph{width:34mm;height:42mm;object-fit:cover;border:.25mm solid var(--m-rule);padding:1.5mm;margin:2mm 0 5mm}
.card .kick{font-size:8.5pt;letter-spacing:.18em;text-transform:uppercase;color:var(--m-muted)}
.card h2{font-size:20pt;line-height:1.1;margin:3mm 0 1.5mm}
.card .yrs{font-size:10.5pt;color:var(--m-muted)}
.card .sprig{width:16mm;margin:5mm 0 0}
.card .qrbox{margin-top:auto;text-align:left;gap:3mm}.card .qrbox img{width:20mm;height:20mm}.card .qrbox p{font-size:8pt}
.card .ag{font-size:7.5pt;color:var(--m-muted);margin-top:3mm}
.card .phrase{font-family:var(--m-fh);font-style:italic;font-size:10.5pt;line-height:1.4;margin-top:4mm;max-width:80mm;white-space:pre-line}
[contenteditable]{outline:none;cursor:text}[contenteditable]:empty::before{content:attr(data-ph);color:oklch(72% 0 0)}
@media screen{[contenteditable]:hover{box-shadow:0 0 0 1px oklch(70% 0.1 250 / .6)}[contenteditable]:focus{box-shadow:0 0 0 2px oklch(60% 0.15 250)}}
@media print{[contenteditable]:empty{display:none}}
/* Libro */
.book{padding:22mm 22mm 18mm}
.book header{text-align:center;border-bottom:.3mm solid var(--m-ink);padding-bottom:8mm;margin-bottom:8mm}
.book header small{font-size:11pt;letter-spacing:.18em;text-transform:uppercase;color:var(--m-muted)}
.book header h1{font-size:30pt;margin:4mm 0 2mm}
.book header .yrs{color:var(--m-muted)}
.book .stat{text-align:center;font-size:11pt;color:var(--m-muted);margin:0 0 8mm}
.book .m{break-inside:avoid;page-break-inside:avoid;padding:5mm 0;border-bottom:.2mm dashed var(--m-rule)}
.book .m p{font-family:var(--m-fh);font-size:13pt;line-height:1.55;margin:0 0 2mm}
.book .m footer{font-size:10pt;color:var(--m-muted)}.book .m footer b{color:var(--m-ink);font-weight:600}
.book .none{text-align:center;color:var(--m-muted);font-style:italic}
.book .end{text-align:center;font-size:10pt;color:var(--m-muted);margin-top:10mm}
';

	$qr_src = array( 'manifesto' => 'manifesto', 'santino' => 'santino', 'libro' => 'qr' );
	$qr_url = memoria_qr_target( $id, $qr_src[ $type ] );
	$qrbox  = '<div class="qrbox"><img data-qr="' . esc_url( $qr_url ) . '" alt="QR code"><p><b>' . esc_html( memoria_t( 't_man_qr' ) ) . '</b>' . esc_html( preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( get_permalink( $id ) ) ) ) . '</p></div>';

	if ( 'manifesto' === $type ) {
		$age  = memoria_age( $id );
		$fun  = memoria_meta( $id, 'funerale' );
		$body = '<div class="sheet man"><div class="frame"></div>'
			. '<div class="kick">' . esc_html( memoria_t( 't_man_head' ) ) . '</div>'
			. memoria_print_photo( $id )
			. '<h1>' . esc_html( $name ) . '</h1>'
			. ( $age ? '<p class="age">di anni ' . (int) $age . '</p>' : '<p class="age">' . esc_html( memoria_print_years( $id ) ) . '</p>' )
			. '<div class="txt">' . wp_kses_post( wpautop( get_post_field( 'post_content', $id ) ) ) . '</div>'
			. ( $fun ? '<div class="fun"><small>Funerale</small><div>' . esc_html( $fun ) . '</div></div>' : '' )
			. '<div class="foot"><div class="ag"><b>' . esc_html( $agency ) . '</b>' . esc_html( $info ) . '</div>' . $qrbox . '</div></div>';
	} elseif ( 'santino' === $type ) {
		$card = '<div class="card"><div class="kick" contenteditable="plaintext-only" data-sync="kick">' . esc_html( memoria_t( 't_kicker' ) ) . '</div>'
			. ( has_post_thumbnail( $id ) ? memoria_print_photo( $id, 'medium_large' ) : '<div class="sprig">' . memoria_sprig( true ) . '</div>' )
			. '<h2 contenteditable="plaintext-only" data-sync="name">' . esc_html( $name ) . '</h2><div class="yrs" contenteditable="plaintext-only" data-sync="yrs">' . esc_html( memoria_print_years( $id ) ) . '</div>'
			. '<div class="phrase" contenteditable="plaintext-only" data-sync="phrase" data-ph="Frase (facoltativa)"></div>'
			. $qrbox . '<div class="ag" contenteditable="plaintext-only" data-sync="ag">' . esc_html( $agency ) . '</div></div>';
		$body = '<div class="sheet san">' . str_repeat( $card, 4 ) . '</div>';
	} else {
		$comments = get_comments( array( 'post_id' => $id, 'status' => 'approve', 'order' => 'ASC' ) );
		$fiori    = memoria_fiori( $id );
		$list     = '';
		foreach ( $comments as $c ) {
			$list .= '<article class="m"><p>' . nl2br( esc_html( $c->comment_content ) ) . '</p><footer><b>' . esc_html( $c->comment_author ) . '</b> · ' . esc_html( mb_strtolower( get_comment_date( 'j F Y', $c ) ) ) . '</footer></article>';
		}
		$stat = array();
		if ( $comments ) {
			$stat[] = 1 === count( $comments ) ? '1 messaggio' : count( $comments ) . ' messaggi';
		}
		if ( $fiori ) {
			$stat[] = 1 === $fiori ? '1 fiore lasciato' : $fiori . ' fiori lasciati';
		}
		$body = '<div class="sheet book"><header><small>' . esc_html( memoria_t( 't_book_title' ) ) . '</small><h1>' . esc_html( $name ) . '</h1><div class="yrs">' . esc_html( memoria_print_years( $id ) ) . '</div></header>'
			. ( $stat ? '<p class="stat">' . esc_html( implode( ' · ', $stat ) ) . '</p>' : '' )
			. ( $list ? $list : '<p class="none">Non ci sono ancora messaggi approvati.</p>' )
			. '<p class="end">' . esc_html( $agency ) . '</p></div>';
	}

	$bar = '<div class="bar"><span>' . esc_html( $titles[ $type ] . ': ' . $name ) . '</span>'
		. ( 'santino' === $type ? '<span>Clicca sui testi per modificarli</span>' : '' )
		. ( 'libro' !== $type ? '<label><input type="checkbox" id="bw"> Foto in bianco e nero</label>' : '' )
		. '<button type="button" onclick="window.print()">Stampa o salva PDF</button></div>';

	return '<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . esc_html( $titles[ $type ] . ' - ' . $name ) . '</title>'
		. ( $fonts ? '<link rel="stylesheet" href="' . esc_url( $fonts ) . '">' : '' )
		. '<link rel="stylesheet" href="' . esc_url( MEMORIA_URL . 'assets/memoria.css?v=' . MEMORIA_VERSION ) . '">'
		. '<style>' . $css . '</style></head><body class="memoria-scope">' . $bar . $body
		. '<script src="' . esc_url( MEMORIA_URL . 'assets/qrcode.js?v=2.0.4' ) . '"></script>'
		. '<script>document.querySelectorAll("[data-qr]").forEach(function(i){var q=qrcode(0,"M");q.addData(i.getAttribute("data-qr"));q.make();i.src=q.createDataURL(10,2);});document.querySelectorAll("[data-sync]").forEach(function(el){el.addEventListener("input",function(){var k=el.getAttribute("data-sync");document.querySelectorAll("[data-sync=\""+k+"\"]").forEach(function(o){if(o!==el)o.textContent=el.innerText;});});});var bw=document.getElementById("bw");if(bw)bw.addEventListener("change",function(){document.body.classList.toggle("bw",bw.checked);});</script>'
		. '</body></html>';
}
