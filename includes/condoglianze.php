<?php
/**
 * Messaggi di condoglianze: sempre moderati, Turnstile obbligatorio,
 * email con Approva / Elimina e pagina di conferma.
 */
defined( 'ABSPATH' ) || exit;

function memoria_is_necro_post( $post_id ) {
	return MEMORIA_CPT === get_post_type( $post_id );
}

// 1. Aperti o chiusi secondo le impostazioni, sempre moderati.
add_filter( 'wp_insert_post_data', function ( $data ) {
	if ( MEMORIA_CPT === $data['post_type'] ) {
		$data['comment_status'] = 'open';
		$data['ping_status']    = 'closed';
	}
	return $data;
} );
add_filter( 'comments_open', function ( $open, $post_id ) {
	return memoria_is_necro_post( $post_id ) ? (bool) memoria_opt( 'on_msgs' ) : $open;
}, 99, 2 );
add_filter( 'comments_array', function ( $c, $post_id ) {
	return ( memoria_is_necro_post( $post_id ) && ! memoria_opt( 'on_msgs' ) ) ? array() : $c;
}, 10, 2 );
add_filter( 'get_comments_number', function ( $n, $post_id ) {
	return ( memoria_is_necro_post( $post_id ) && ! memoria_opt( 'on_msgs' ) ) ? 0 : $n;
}, 10, 2 );
add_filter( 'pre_comment_approved', function ( $approved, $c ) {
	if ( memoria_is_necro_post( $c['comment_post_ID'] ) && 'spam' !== $approved && ! current_user_can( 'moderate_comments' ) ) {
		return 0;
	}
	return $approved;
}, 99, 2 );

// 2. Modulo: niente sito web, testi dal pannello.
add_filter( 'comment_form_default_fields', function ( $f ) {
	if ( is_singular( MEMORIA_CPT ) ) {
		unset( $f['url'] );
		if ( isset( $f['cookies'] ) ) {
			$f['cookies'] = str_replace( array( 'nome, email e sito web', 'name, email, and website' ), array( 'nome ed email', 'name and email' ), $f['cookies'] );
		}
	}
	return $f;
} );
add_filter( 'comment_form_defaults', function ( $d ) {
	if ( is_singular( MEMORIA_CPT ) ) {
		$priv                      = memoria_privacy_url();
		$d['title_reply']          = esc_html( memoria_t( 't_form_title' ) );
		$d['label_submit']         = memoria_t( 't_form_submit' );
		$d['comment_notes_before'] = '<p class="comment-notes">' . esc_html( memoria_t( 't_form_notes' ) ) . ( $priv ? ' <a href="' . esc_url( $priv ) . '">Informativa privacy</a>.' : '' ) . '</p>';
		$d['comment_field']        = '<p class="comment-form-comment"><label for="comment">' . esc_html( memoria_t( 't_form_label' ) ) . '</label><textarea id="comment" name="comment" cols="45" rows="6" maxlength="' . (int) memoria_opt( 'msg_max' ) . '" required></textarea></p>';
	}
	return $d;
} );
add_filter( 'gettext', function ( $t, $s ) {
	if ( did_action( 'wp' ) && is_singular( MEMORIA_CPT ) ) {
		if ( 'Submit a Comment' === $s ) {
			return memoria_t( 't_form_title' );
		}
		if ( 'Submit Comment' === $s ) {
			return memoria_t( 't_form_submit' );
		}
		if ( 'on %1$s at %2$s' === $s ) {
			return '%1$s';
		}
	}
	return $t;
}, 10, 2 );
add_filter( 'comments_number', function ( $out, $n ) {
	if ( ! is_singular( MEMORIA_CPT ) ) {
		return $out;
	}
	return 1 === (int) $n ? memoria_t( 't_msg_one' ) : memoria_t( 't_msg_many', array( 'n' => (int) $n ) );
}, 10, 2 );
add_filter( 'comment_reply_link', function ( $l ) {
	return is_singular( MEMORIA_CPT ) ? '' : $l;
} );
add_filter( 'get_comment_date', function ( $d, $format, $c ) {
	return ( $c && memoria_is_necro_post( $c->comment_post_ID ) ) ? mb_strtolower( $d ) : $d;
}, 10, 3 );

// 3. Turnstile e campo trappola.
function memoria_ts_keys() {
	$mode = memoria_opt( 'ts_mode' );
	if ( 'off' === $mode ) {
		return null;
	}
	$site   = trim( (string) memoria_opt( 'ts_site' ) );
	$secret = trim( (string) memoria_opt( 'ts_secret' ) );
	if ( in_array( $mode, array( 'auto', 'proprie' ), true ) && $site && $secret ) {
		return array( $site, $secret );
	}
	if ( in_array( $mode, array( 'auto', 'cf7' ), true ) && class_exists( 'WPCF7_Turnstile' ) ) {
		$t = WPCF7_Turnstile::get_instance();
		if ( $t && $t->is_active() ) {
			$sk = $t->get_sitekey();
			return array( $sk, $t->get_secret( $sk ) );
		}
	}
	return null;
}

function memoria_ts_verify( $token ) {
	$k = memoria_ts_keys();
	if ( ! $k || '' === $token ) {
		return false;
	}
	$r = wp_remote_post( 'https://challenges.cloudflare.com/turnstile/v0/siteverify', array(
		'timeout' => 10,
		'body'    => array(
			'secret'   => $k[1],
			'response' => $token,
			'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
		),
	) );
	if ( is_wp_error( $r ) ) {
		return false;
	}
	$j = json_decode( wp_remote_retrieve_body( $r ), true );
	return ! empty( $j['success'] );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( is_singular( MEMORIA_CPT ) && memoria_opt( 'on_msgs' ) && memoria_ts_keys() ) {
		wp_enqueue_script( 'memoria-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, array( 'strategy' => 'defer' ) );
	}
} );
function memoria_form_extra() {
	if ( ! is_singular( MEMORIA_CPT ) ) {
		return;
	}
	if ( ! is_user_logged_in() ) {
		echo '<p class="memoria-hp" aria-hidden="true"><label>Lascia vuoto<input type="text" name="memoria_hp" tabindex="-1" autocomplete="off"></label></p>';
	}
	$k = memoria_ts_keys();
	if ( $k ) {
		echo '<div class="cf-turnstile" data-sitekey="' . esc_attr( $k[0] ) . '" data-theme="' . esc_attr( memoria_opt( 'ts_theme' ) ) . '" data-language="it" data-action="condoglianze" style="margin:16px 0"></div>';
	}
}
add_action( 'comment_form_after_fields', 'memoria_form_extra' );
add_action( 'comment_form_logged_in_after', 'memoria_form_extra' );

add_filter( 'preprocess_comment', function ( $c ) {
	if ( ! memoria_is_necro_post( $c['comment_post_ID'] ) ) {
		return $c;
	}
	if ( ! memoria_opt( 'on_msgs' ) ) {
		wp_die( 'Messaggi non attivi.', '', array( 'response' => 403 ) );
	}
	if ( current_user_can( 'moderate_comments' ) ) {
		return $c;
	}
	if ( ! empty( $_POST['memoria_hp'] ) || ! empty( $_POST['ntsdm_hp'] ) ) {
		wp_die( 'Messaggio non inviato.', '', array( 'response' => 403 ) );
	}
	// In "auto" senza chiavi disponibili resta solo il campo trappola (il pannello lo segnala).
	if ( 'off' !== memoria_opt( 'ts_mode' ) && ( memoria_ts_keys() || 'auto' !== memoria_opt( 'ts_mode' ) ) ) {
		$token = sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ?? '' ) );
		if ( ! memoria_ts_verify( $token ) ) {
			wp_die( esc_html( memoria_t( 't_spam' ) ), 'Messaggio non inviato', array( 'response' => 403, 'back_link' => true ) );
		}
	}
	if ( mb_strlen( (string) $c['comment_content'] ) > (int) memoria_opt( 'msg_max' ) ) {
		$c['comment_content'] = mb_substr( (string) $c['comment_content'], 0, (int) memoria_opt( 'msg_max' ) );
	}
	return $c;
}, 5 );

// 4. Email con Approva / Elimina.
function memoria_mod_token( $cid, $act ) {
	return substr( hash_hmac( 'sha256', $cid . '|' . $act, wp_salt( 'auth' ) ), 0, 32 );
}

add_action( 'comment_post', function ( $cid, $approved ) {
	if ( ! memoria_opt( 'mod_mail' ) || ( 0 !== $approved && '0' !== $approved ) ) {
		return;
	}
	$c = get_comment( $cid );
	if ( ! $c || ! memoria_is_necro_post( $c->comment_post_ID ) ) {
		return;
	}
	$acc   = memoria_hex( memoria_opt( 'c_accent' ), '#48347b' );
	$ink   = memoria_hex( memoria_opt( 'c_ink' ), '#2e2838' );
	$base  = home_url( '/' );
	$ok    = add_query_arg( array( 'memoria_mod' => 'approve', 'c' => $cid, 't' => memoria_mod_token( $cid, 'approve' ) ), $base );
	$no    = add_query_arg( array( 'memoria_mod' => 'trash', 'c' => $cid, 't' => memoria_mod_token( $cid, 'trash' ) ), $base );
	$name  = get_the_title( $c->comment_post_ID );
	$html  = '<div>';
	$html .= '<p>Nuovo messaggio di condoglianze per <strong>' . esc_html( $name ) . '</strong>.</p>';
	$html .= '<p style="margin:0"><strong>' . esc_html( $c->comment_author ) . '</strong> scrive:</p>';
	$html .= '<blockquote style="margin:10px 0 20px;padding:12px 14px;background:#f4f2ef;border-left:4px solid ' . $acc . '">' . nl2br( esc_html( $c->comment_content ) ) . '</blockquote>';
	$html .= '<p><a href="' . esc_url( $ok ) . '" style="display:inline-block;padding:14px 26px;background:' . $acc . ';color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold">Approva e pubblica</a>&nbsp;&nbsp;';
	$html .= '<a href="' . esc_url( $no ) . '" style="display:inline-block;padding:14px 26px;background:#efecea;color:#a23b2a;text-decoration:none;border-radius:8px;font-weight:bold">Elimina</a></p>';
	$html .= '<p style="font-size:13px;color:#777">Il messaggio resta nascosto finché non lo approvi.</p></div>';
	$text  = 'Nuovo messaggio di condoglianze per ' . $name . "\n\n" . $c->comment_author . ' scrive:' . "\n" . $c->comment_content . "\n\nApprova: " . $ok . "\nElimina: " . $no . "\n";
	memoria_mail_send( memoria_mod_recipients( $c->comment_post_ID ), 'Condoglianze da approvare: ' . $name, memoria_mail_wrap( 'Messaggio da ' . $c->comment_author . ' per ' . $name, $html ), $text );
}, 10, 2 );

/** Chi approva: l'agenzia, la famiglia o entrambi, secondo le impostazioni. */
function memoria_mod_recipients( $post_id ) {
	$fam  = sanitize_email( (string) get_post_meta( $post_id, MEMORIA_META . 'famiglia', true ) );
	$mode = memoria_opt( 'mod_to' );
	if ( ! is_email( $fam ) || 'agenzia' === $mode ) {
		return array( memoria_mod_email() );
	}
	return 'famiglia' === $mode ? array( $fam ) : array_unique( array( memoria_mod_email(), $fam ) );
}

// La pagina si aggiorna appena un messaggio viene approvato o tolto.
add_action( 'transition_comment_status', function ( $new, $old, $c ) {
	if ( $c && memoria_is_necro_post( $c->comment_post_ID ) ) {
		memoria_purge( array( get_permalink( $c->comment_post_ID ) ) );
	}
}, 10, 3 );

function memoria_simple_page( $title, $body ) {
	nocache_headers();
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	header( 'Content-Type: text/html; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex, nofollow', true );
	$acc = esc_attr( memoria_opt( 'c_accent' ) );
	echo '<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . esc_html( $title ) . '</title><style>
body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;background:oklch(96% 0.008 80);color:oklch(25% 0.02 60)}
.b{max-width:520px;margin:40px auto;padding:28px 22px;background:oklch(100% 0 0);border-radius:16px;box-shadow:0 6px 24px oklch(25% 0.02 60 / .1)}
h1{font-size:24px;margin:0 0 12px;color:' . $acc . '}
blockquote{margin:16px 0;padding:14px 16px;background:oklch(97% 0.008 80);border-left:4px solid ' . $acc . ';border-radius:8px;font-size:17px;line-height:1.5}
button,a.btn{display:block;width:100%;box-sizing:border-box;margin-top:12px;padding:16px;font-size:18px;font-weight:700;border:0;border-radius:12px;background:' . $acc . ';color:oklch(100% 0 0);text-align:center;text-decoration:none;cursor:pointer}
button.no{background:oklch(94% 0.01 60);color:oklch(40% 0.12 25)}
a.btn.sec{background:oklch(94% 0.01 60);color:oklch(30% 0.03 60)}
</style></head><body><div class="b"><h1>' . esc_html( $title ) . '</h1>' . $body . '</div></body></html>';
	exit;
}

// 5. Il link nell'email apre una conferma; solo il pulsante (POST) esegue.
add_action( 'init', function () {
	$key = ! empty( $_REQUEST['memoria_mod'] ) ? 'memoria_mod' : ( ! empty( $_REQUEST['ntsdm_mod'] ) ? 'ntsdm_mod' : '' );
	if ( ! $key ) {
		return;
	}
	$act = sanitize_key( $_REQUEST[ $key ] );
	$cid = absint( $_REQUEST['c'] ?? 0 );
	$tok = sanitize_text_field( wp_unslash( $_REQUEST['t'] ?? '' ) );
	if ( ! in_array( $act, array( 'approve', 'trash' ), true ) || ! $cid || ! hash_equals( memoria_mod_token( $cid, $act ), $tok ) ) {
		memoria_simple_page( 'Link non valido', '<p>Questo link non è valido o è scaduto.</p>' );
	}
	$c = get_comment( $cid );
	if ( ! $c || 'trash' === $c->comment_approved ) {
		memoria_simple_page( 'Messaggio già eliminato', '<p>Questo messaggio non esiste più.</p>' );
	}
	$url   = get_permalink( $c->comment_post_ID );
	$name  = get_the_title( $c->comment_post_ID );
	$quote = '<p><strong>' . esc_html( $c->comment_author ) . '</strong> per ' . esc_html( $name ) . ':</p><blockquote>' . nl2br( esc_html( $c->comment_content ) ) . '</blockquote>';

	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		if ( 'approve' === $act ) {
			wp_set_comment_status( $cid, 'approve' );
			memoria_simple_page( 'Messaggio pubblicato', $quote . '<a class="btn" href="' . esc_url( $url ) . '">Apri il necrologio</a>' );
		}
		wp_set_comment_status( $cid, 'trash' );
		memoria_simple_page( 'Messaggio eliminato', $quote . '<a class="btn sec" href="' . esc_url( $url ) . '">Apri il necrologio</a>' );
	}
	if ( 'approve' === $act && 'approved' === wp_get_comment_status( $cid ) ) {
		memoria_simple_page( 'Già pubblicato', $quote . '<a class="btn" href="' . esc_url( $url ) . '">Apri il necrologio</a>' );
	}
	$form  = '<form method="post"><input type="hidden" name="memoria_mod" value="' . esc_attr( $act ) . '"><input type="hidden" name="c" value="' . esc_attr( $cid ) . '"><input type="hidden" name="t" value="' . esc_attr( $tok ) . '">';
	$form .= 'approve' === $act ? '<button type="submit">Approva e pubblica</button>' : '<button type="submit" class="no">Elimina il messaggio</button>';
	$form .= '</form>';
	memoria_simple_page( 'approve' === $act ? 'Pubblicare questo messaggio?' : 'Eliminare questo messaggio?', $quote . $form );
}, 1 );
