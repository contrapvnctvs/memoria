<?php
/**
 * Modulo rapido da telefono: pagina con [necrologio_rapido], aperta solo con ?k=CHIAVE.
 */
defined( 'ABSPATH' ) || exit;

function memoria_q_key() {
	return (string) memoria_opt( 'q_key' );
}

function memoria_q_ok() {
	$k = memoria_q_key();
	return memoria_opt( 'q_on' ) && strlen( $k ) >= 16 && isset( $_REQUEST['k'] ) && hash_equals( $k, (string) wp_unslash( $_REQUEST['k'] ) );
}

function memoria_q_url() {
	$p = (int) memoria_opt( 'q_page' );
	return $p ? add_query_arg( 'k', memoria_q_key(), get_permalink( $p ) ) : '';
}

/** Data AAAA-MM-GG in italiano ("3 marzo 1938"); stringa vuota se assente o non valida. */
function memoria_it_date( $ymd, $format = 'j F Y' ) {
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $ymd ) ) {
		return '';
	}
	$ts = strtotime( $ymd . ' 12:00' );
	return $ts ? mb_strtolower( date_i18n( $format, $ts ) ) : '';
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

// Salvataggio.
add_action( 'init', function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['memoria_quick'] ) ) {
		return;
	}
	if ( ! memoria_q_ok() || ! empty( $_POST['memoria_hp'] ) ) {
		wp_die( 'Accesso non valido.', '', array( 'response' => 403 ) );
	}
	$back = memoria_q_url();
	if ( ! $back ) {
		$back = remove_query_arg( array( 'ok', 'err' ), wp_get_referer() ? wp_get_referer() : home_url( '/' ) );
	}

	$n = (int) get_transient( 'memoria_quick_count' );
	if ( $n >= (int) memoria_opt( 'q_rate' ) ) {
		wp_safe_redirect( add_query_arg( 'err', 'limite', $back ) );
		exit;
	}
	$nome = sanitize_text_field( wp_unslash( $_POST['nome'] ?? '' ) );
	if ( '' === $nome || empty( $_POST['consenso'] ) ) {
		wp_safe_redirect( add_query_arg( 'err', 'dati', $back ) );
		exit;
	}
	$nascita = memoria_it_date( sanitize_text_field( wp_unslash( $_POST['nascita'] ?? '' ) ) );
	$morte   = memoria_it_date( sanitize_text_field( wp_unslash( $_POST['morte'] ?? '' ) ) );
	$luogo   = sanitize_text_field( wp_unslash( $_POST['luogo'] ?? '' ) );
	$f_data  = memoria_it_date( sanitize_text_field( wp_unslash( $_POST['f_data'] ?? '' ) ), 'l j F' );
	$f_ora   = sanitize_text_field( wp_unslash( $_POST['f_ora'] ?? '' ) );
	$f_luogo = sanitize_text_field( wp_unslash( $_POST['f_luogo'] ?? '' ) );
	$testo   = sanitize_textarea_field( wp_unslash( $_POST['testo'] ?? '' ) );

	$funerale = $f_data ? mb_strtoupper( mb_substr( $f_data, 0, 1 ) ) . mb_substr( $f_data, 1 ) : '';
	if ( preg_match( '/^\d{1,2}:\d{2}$/', $f_ora ) ) {
		$funerale .= ( $funerale ? ', ' : '' ) . 'ore ' . $f_ora;
	}
	if ( $f_luogo ) {
		$funerale .= ( $funerale ? ', ' : '' ) . $f_luogo;
	}
	if ( '' === $testo ) {
		$testo = $morte ? memoria_t( 'q_text_date', array( 'nome' => $nome, 'data' => $morte ) ) : memoria_t( 'q_text_nodate', array( 'nome' => $nome ) );
	}

	$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
	$id     = wp_insert_post( array(
		'post_type'      => MEMORIA_CPT,
		'post_status'    => 'publish',
		'post_title'     => $nome,
		'post_content'   => wpautop( esc_html( $testo ) ),
		'post_author'    => $admins ? (int) $admins[0] : 1,
		'comment_status' => 'open',
	), true );
	if ( is_wp_error( $id ) ) {
		wp_safe_redirect( add_query_arg( 'err', 'salvataggio', $back ) );
		exit;
	}
	update_post_meta( $id, MEMORIA_META . 'nascita', $nascita );
	update_post_meta( $id, MEMORIA_META . 'morte', $morte );
	update_post_meta( $id, MEMORIA_META . 'luogo', $luogo );
	update_post_meta( $id, MEMORIA_META . 'funerale', $funerale );
	update_post_meta( $id, MEMORIA_META . 'consenso', current_time( 'mysql' ) );

	if ( ! empty( $_FILES['foto']['name'] ) && empty( $_FILES['foto']['error'] ) && $_FILES['foto']['size'] < 12 * 1024 * 1024 ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$check = wp_check_filetype_and_ext( $_FILES['foto']['tmp_name'], $_FILES['foto']['name'] );
		if ( ! empty( $check['type'] ) && 0 === strpos( $check['type'], 'image/' ) ) {
			$att = media_handle_upload( 'foto', $id, array( 'post_title' => $nome ), array( 'test_form' => false ) );
			if ( ! is_wp_error( $att ) ) {
				set_post_thumbnail( $id, $att );
			}
		}
	}

	set_transient( 'memoria_quick_count', $n + 1, HOUR_IN_SECONDS );
	memoria_purge_post( $id );

	$to = is_email( memoria_opt( 'q_notify' ) ) ? memoria_opt( 'q_notify' ) : get_option( 'admin_email' );
	wp_mail(
		$to,
		'Nuovo necrologio pubblicato: ' . $nome,
		"È stato pubblicato un necrologio dal modulo rapido.\n\nPagina: " . get_permalink( $id ) . "\nModifica o togli: " . admin_url( 'post.php?post=' . $id . '&action=edit' )
	);

	wp_safe_redirect( add_query_arg( 'ok', $id, $back ) );
	exit;
} );

// Modulo.
add_shortcode( 'necrologio_rapido', function () {
	if ( ! memoria_q_ok() ) {
		return '<div class="memoria-q"><p>Pagina non disponibile.</p></div>';
	}
	$k   = esc_attr( memoria_q_key() );
	$acc = esc_attr( memoria_opt( 'c_accent' ) );
	$css = '<style>
.memoria-q{--qa:' . $acc . ';max-width:560px;margin:0 auto;padding:28px 18px 56px;font-size:17px;box-sizing:border-box}
.memoria-q *{box-sizing:border-box}
.memoria-q h1{font-size:28px;line-height:1.2;padding-bottom:6px;color:var(--qa)}
.memoria-q label{display:block;font-weight:600;margin:16px 0 6px;color:oklch(25% 0.02 60)}
.memoria-q small{display:block;font-weight:400;color:oklch(50% 0.02 60)}
.memoria-q input[type=text],.memoria-q input[type=date],.memoria-q input[type=time],.memoria-q textarea{width:100%;font-size:18px;padding:12px 14px;border:1px solid oklch(85% 0.015 60);border-radius:10px;background:oklch(99% 0.003 60)}
.memoria-q .row{display:flex;gap:12px}.memoria-q .row>div{flex:1;min-width:0}
.memoria-q fieldset{border:1px solid oklch(90% 0.012 60);border-radius:12px;padding:6px 14px 16px;margin:20px 0 0;min-width:0}
.memoria-q legend{font-weight:700;padding:0 6px;color:var(--qa)}
.memoria-q .foto{padding:14px;border:2px dashed oklch(80% 0.02 60);border-radius:12px;text-align:center;background:oklch(97% 0.008 60)}
.memoria-q .foto input{max-width:100%}
.memoria-q .cons{display:flex;gap:10px;align-items:flex-start;font-weight:400;margin-top:20px}
.memoria-q .cons input{width:24px;height:24px;flex:none;margin-top:2px}
.memoria-q button,.memoria-q .btn{display:flex!important;align-items:center;justify-content:center;width:100%;min-height:56px;margin-top:18px;padding:12px 16px!important;font-size:19px;font-weight:700;border:0;border-radius:12px;background:var(--qa)!important;background-image:none!important;color:oklch(100% 0 0)!important;text-align:center;text-decoration:none!important;cursor:pointer;line-height:1.3!important}
.memoria-q .btn.wa{background:oklch(52% 0.15 150)!important}
.memoria-q .btn.sec{background:oklch(94% 0.01 60)!important;color:oklch(30% 0.03 60)!important}
.memoria-q .msg{padding:16px;border-radius:12px;margin:14px 0;background:oklch(95% 0.05 150);color:oklch(30% 0.08 150)}
.memoria-q .msg.err{background:oklch(95% 0.04 25);color:oklch(40% 0.12 25)}
.memoria-q .qr{display:block;width:220px;height:220px;margin:16px auto 0;image-rendering:pixelated}
.memoria-hp{position:absolute!important;left:-9999px!important;height:1px;overflow:hidden}
</style>';
	$out = $css . '<div class="memoria-q">';
	$help = memoria_t( 'q_help' );

	if ( isset( $_GET['ok'] ) ) {
		$id = absint( $_GET['ok'] );
		if ( $id && MEMORIA_CPT === get_post_type( $id ) ) {
			wp_enqueue_script( 'memoria-qr', MEMORIA_URL . 'assets/qrcode.js', array(), '2.0.4', true );
			$url  = get_permalink( $id );
			$name = get_the_title( $id );
			$wa   = 'https://wa.me/?text=' . rawurlencode( memoria_t( 'q_wa', array( 'nome' => $name, 'link' => $url ) ) );
			$out .= '<h1>Pubblicato</h1><div class="msg">Il necrologio di <strong>' . esc_html( $name ) . '</strong> è online.</div>';
			$out .= '<a class="btn wa" href="' . esc_url( $wa ) . '">Invia su WhatsApp</a>';
			$out .= '<a class="btn sec" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">Apri il necrologio</a>';
			$out .= '<img class="qr" alt="QR code del necrologio" data-qr="' . esc_url( $url ) . '"><a class="btn sec" data-qr-dl="' . esc_attr( sanitize_title( $name ) ) . '" href="#">Scarica il QR code per i manifesti</a>';
			$out .= '<a class="btn sec" href="' . esc_url( remove_query_arg( 'ok' ) ) . '">Nuovo necrologio</a>';
			$out .= '<script>window.addEventListener("load",function(){if(!window.qrcode)return;var i=document.querySelector(".memoria-q [data-qr]"),q=qrcode(0,"M");q.addData(i.getAttribute("data-qr"));q.make();i.src=q.createDataURL(8,4);var d=document.querySelector(".memoria-q [data-qr-dl]");d.href=q.createDataURL(24,4);d.download="qr-"+d.getAttribute("data-qr-dl")+".gif";});</script>';
			return $out . '</div>';
		}
	}
	if ( isset( $_GET['err'] ) ) {
		$map  = array(
			'dati'        => 'Manca il nome oppure la conferma del consenso della famiglia.',
			'limite'      => 'Troppe pubblicazioni in poco tempo. Riprova tra un\'ora o ' . $help . '.',
			'salvataggio' => 'Non è stato possibile salvare. Riprova o ' . $help . '.',
		);
		$out .= '<div class="msg err">' . esc_html( $map[ sanitize_key( $_GET['err'] ) ] ?? 'Errore. Riprova.' ) . '</div>';
	}

	$today = current_time( 'Y-m-d' );
	$out  .= '<h1>Nuovo necrologio</h1><p>Compila e premi Pubblica: va online subito.</p>
<form method="post" enctype="multipart/form-data" action="' . esc_url( add_query_arg( 'k', $k, get_permalink() ) ) . '">
<input type="hidden" name="memoria_quick" value="1"><input type="hidden" name="k" value="' . $k . '">
<p class="memoria-hp" aria-hidden="true"><input type="text" name="memoria_hp" tabindex="-1" autocomplete="off"></p>
<label for="nq_nome">Nome e cognome *</label><input type="text" id="nq_nome" name="nome" required autocomplete="off" autocapitalize="words">
<div class="foto"><label for="nq_foto" style="margin-top:0">Foto</label><small>Scatta o scegli dalla galleria (facoltativa)</small><input type="file" id="nq_foto" name="foto" accept="image/*" style="margin-top:10px"></div>
<div class="row"><div><label for="nq_nascita">Nato/a il</label><input type="date" id="nq_nascita" name="nascita"></div><div><label for="nq_morte">Mancato/a il</label><input type="date" id="nq_morte" name="morte" value="' . esc_attr( $today ) . '"></div></div>
<label for="nq_luogo">Comune</label><input type="text" id="nq_luogo" name="luogo" value="' . esc_attr( memoria_opt( 'q_place' ) ) . '">
<fieldset><legend>Funerale</legend>
<div class="row"><div><label for="nq_fdata">Giorno</label><input type="date" id="nq_fdata" name="f_data"></div><div><label for="nq_fora">Ora</label><input type="time" id="nq_fora" name="f_ora"></div></div>
<label for="nq_fluogo">Luogo<small>Es. Chiesa di Santa Teresa, via Santa Teresa 5</small></label><input type="text" id="nq_fluogo" name="f_luogo">
</fieldset>
<label for="nq_testo">Testo<small>Facoltativo. Se lo lasci vuoto viene usato un testo standard.</small></label><textarea id="nq_testo" name="testo" rows="4"></textarea>
<label class="cons"><input type="checkbox" name="consenso" value="1" required><span>' . esc_html( memoria_t( 'q_consent' ) ) . '</span></label>
<button type="submit">Pubblica</button>
</form>';
	return $out . '</div>';
} );
