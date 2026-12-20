<?php
/**
 * Pannello Necrologi › Impostazioni: schede, anteprima dal vivo, esporta/importa.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=' . MEMORIA_CPT, 'Impostazioni dei necrologi', 'Impostazioni', 'manage_options', 'memoria', 'memoria_settings_page' );
} );

add_filter( 'plugin_action_links_' . plugin_basename( MEMORIA_FILE ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'edit.php?post_type=' . MEMORIA_CPT . '&page=memoria' ) ) . '">Impostazioni</a>' );
	return $links;
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false === strpos( (string) $hook, 'memoria' ) ) {
		return;
	}
	wp_enqueue_style( 'memoria-admin', MEMORIA_URL . 'assets/admin.css', array(), MEMORIA_VERSION );
	wp_enqueue_media();
	wp_enqueue_script( 'memoria-qr', MEMORIA_URL . 'assets/qrcode.js', array(), '2.0.4', true );
	wp_enqueue_script( 'memoria-qr-style', MEMORIA_URL . 'assets/qr-style.js', array( 'memoria-qr' ), MEMORIA_VERSION, true );
	wp_enqueue_script( 'memoria-admin', MEMORIA_URL . 'assets/admin.js', array( 'memoria-qr-style' ), MEMORIA_VERSION, true );
	$pal = array();
	foreach ( memoria_palettes() as $k => $p ) {
		$pal[ $k ] = $p['c'];
	}
	wp_localize_script( 'memoria-admin', 'memoriaAdmin', array(
		'ajax'     => admin_url( 'admin-ajax.php' ),
		'nonce'    => wp_create_nonce( 'memoria_preview' ),
		'palettes' => $pal,
		'siteIcon' => (string) get_site_icon_url( 512 ),
		'qrDemo'   => home_url( '/?nq=1234q' ),
	) );
} );

// Salvataggio.
add_action( 'admin_post_memoria_save', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permessi insufficienti.' );
	}
	check_admin_referer( 'memoria_save' );
	$tab = sanitize_key( $_POST['memoria_tab'] ?? 'aspetto' );
	$old = memoria_all();

	if ( ! empty( $_POST['memoria_do_import'] ) && ! empty( $_POST['memoria_import'] ) ) {
		$json = json_decode( wp_unslash( (string) $_POST['memoria_import'] ), true );
		if ( ! is_array( $json ) ) {
			wp_safe_redirect( add_query_arg( array( 'page' => 'memoria', 'post_type' => MEMORIA_CPT, 'memoria_msg' => 'import_err' ), admin_url( 'edit.php' ) ) . '#' . $tab );
			exit;
		}
		unset( $json['q_key'], $json['ts_secret'], $json['list_page'], $json['q_page'] );
		$in = array_merge( $old, $json );
	} elseif ( ! empty( $_POST['memoria_reset'] ) ) {
		$in = array_merge( memoria_defaults(), array_intersect_key( $old, array_flip( array( 'q_key', 'ts_site', 'ts_secret', 'list_page', 'q_page', 'phone_tel', 'phone_label', 'mod_email', 'q_notify' ) ) ) );
	} else {
		$in = wp_unslash( (array) ( $_POST['m'] ?? array() ) );
	}
	$new = memoria_sanitize( $in );
	update_option( 'memoria_settings', $new, true );
	if ( $new['slug'] !== $old['slug'] ) {
		update_option( 'memoria_flush', 1 );
	}
	// Le pagine in cache prendono subito il nuovo aspetto.
	if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
		sg_cachepress_purge_cache();
	} elseif ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	} else {
		do_action( 'litespeed_purge_all' );
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'memoria', 'post_type' => MEMORIA_CPT, 'memoria_msg' => 'ok' ), admin_url( 'edit.php' ) ) . '#' . $tab );
	exit;
} );

// Crea le pagine che servono.
add_action( 'admin_post_memoria_page', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permessi insufficienti.' );
	}
	check_admin_referer( 'memoria_page' );
	$which = sanitize_key( $_GET['which'] ?? '' );
	$s     = memoria_all();
	if ( 'list' === $which ) {
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Necrologi', 'post_name' => 'necrologi-elenco', 'post_content' => '[necrologi_testa][necrologi]' ) );
		if ( $id && ! is_wp_error( $id ) ) {
			$s['list_page'] = $id;
		}
	} elseif ( 'quick' === $which ) {
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Pubblica necrologio', 'post_name' => 'pubblica-necrologio', 'post_content' => '[necrologio_rapido]' ) );
		if ( $id && ! is_wp_error( $id ) ) {
			$s['q_page'] = $id;
			if ( strlen( (string) $s['q_key'] ) < 16 ) {
				$s['q_key'] = wp_generate_password( 24, false );
			}
		}
	}
	update_option( 'memoria_settings', $s, true );
	wp_safe_redirect( add_query_arg( array( 'page' => 'memoria', 'post_type' => MEMORIA_CPT, 'memoria_msg' => 'ok' ), admin_url( 'edit.php' ) ) . '#contatti' );
	exit;
} );

function memoria_field_html( $k, $def, $val ) {
	$name = 'm[' . $k . ']';
	$id   = 'm_' . $k;
	$dflt = is_scalar( $def['default'] ) ? (string) $def['default'] : '';
	$h    = '<div class="mf mf-' . esc_attr( $def['type'] ) . '" data-key="' . esc_attr( $k ) . '">';
	$lab  = '<label for="' . esc_attr( $id ) . '">' . esc_html( $def['label'] ) . '</label>';
	switch ( $def['type'] ) {
		case 'toggle':
			$h .= '<label class="mf-switch"><input type="hidden" name="' . esc_attr( $name ) . '" value="0"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" data-default="' . esc_attr( $dflt ) . '"' . checked( (int) $val, 1, false ) . '><span class="mf-track"></span><span class="mf-lab">' . esc_html( $def['label'] ) . '</span></label>';
			break;
		case 'color':
			$choices = memoria_color_choices( $k );
			$h      .= '<span class="mf-label">' . esc_html( $def['label'] ) . '</span><div class="mf-swatches" role="radiogroup" aria-label="' . esc_attr( $def['label'] ) . '">';
			foreach ( $choices as $cv => $cl ) {
				$h .= '<button type="button" class="mf-sw' . ( $cv === $val ? ' on' : '' ) . '" data-v="' . esc_attr( $cv ) . '" title="' . esc_attr( $cl ) . '" style="background:' . esc_attr( $cv ) . '" role="radio" aria-checked="' . ( $cv === $val ? 'true' : 'false' ) . '"></button>';
			}
			$custom = ! isset( $choices[ $val ] );
			$h     .= '<button type="button" class="mf-sw-more' . ( $custom ? ' on' : '' ) . '" aria-expanded="' . ( $custom ? 'true' : 'false' ) . '">Altro</button></div>';
			$h     .= '<div class="mf-colorrow"' . ( $custom ? '' : ' hidden' ) . '><input type="color" value="' . esc_attr( memoria_hex( $val ) ) . '" aria-label="Scegli il colore"><input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" data-default="' . esc_attr( $dflt ) . '" spellcheck="false"></div>';
			break;
		case 'palette':
			$h .= $lab . '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" data-default="' . esc_attr( $dflt ) . '" class="mf-palsel">';
			foreach ( $def['options'] as $ov => $ol ) {
				$h .= '<option value="' . esc_attr( $ov ) . '"' . selected( (string) $val, (string) $ov, false ) . '>' . esc_html( $ol ) . '</option>';
			}
			$h .= '</select>';
			break;
		case 'number':
			$h .= $lab . '<div class="mf-numrow"><input type="range" min="' . esc_attr( $def['min'] ?? 0 ) . '" max="' . esc_attr( $def['max'] ?? 100 ) . '" step="' . esc_attr( $def['step'] ?? 1 ) . '" value="' . esc_attr( $val ) . '" tabindex="-1" aria-hidden="true"><input type="number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" min="' . esc_attr( $def['min'] ?? '' ) . '" max="' . esc_attr( $def['max'] ?? '' ) . '" step="' . esc_attr( $def['step'] ?? 1 ) . '" value="' . esc_attr( $val ) . '" data-default="' . esc_attr( $dflt ) . '">' . ( ! empty( $def['unit'] ) ? '<span class="mf-unit">' . esc_html( $def['unit'] ) . '</span>' : '' ) . '</div>';
			break;
		case 'select':
			$h .= $lab . '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" data-default="' . esc_attr( $dflt ) . '">';
			foreach ( $def['options'] as $ov => $ol ) {
				$h .= '<option value="' . esc_attr( $ov ) . '"' . selected( (string) $val, (string) $ov, false ) . '>' . esc_html( $ol ) . '</option>';
			}
			$h .= '</select>';
			break;
		case 'page':
			$h .= $lab . wp_dropdown_pages( array(
				'name'              => $name,
				'id'                => $id,
				'selected'          => (int) $val,
				'echo'              => 0,
				'show_option_none'  => '— Nessuna —',
				'option_none_value' => '0',
				'post_status'       => array( 'publish', 'private' ),
			) );
			if ( (int) $val ) {
				$h .= ' <a href="' . esc_url( get_permalink( (int) $val ) ) . '" target="_blank" rel="noopener">Apri</a>';
			} else {
				$which = 'list_page' === $k ? 'list' : 'quick';
				$h    .= ' <a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=memoria_page&which=' . $which ), 'memoria_page' ) ) . '">Crea la pagina</a>';
			}
			break;
		case 'textarea':
			$h .= $lab . '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="4" data-default="' . esc_attr( $dflt ) . '">' . esc_textarea( $val ) . '</textarea>';
			break;
		case 'code':
			$h .= $lab . '<textarea class="mf-code" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="8" spellcheck="false" data-default="">' . esc_textarea( $val ) . '</textarea>';
			break;
		case 'secret':
			$h .= $lab . '<input type="password" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="" autocomplete="new-password" placeholder="' . ( $val ? 'Salvata (••••' . esc_attr( substr( $val, -4 ) ) . '). Scrivi per sostituirla' : 'Non impostata' ) . '">';
			break;
		case 'key':
			$url = memoria_q_url();
			$h  .= $lab . '<div class="mf-keyrow"><input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" readonly><button type="button" class="button mf-regen">Nuova chiave</button></div>';
			if ( $url ) {
				$h .= '<p class="mf-help">Link per il telefono: <code class="mf-copy" title="Clic per copiare">' . esc_html( $url ) . '</code></p><p class="mf-help">Con una nuova chiave il vecchio link smette di funzionare: va rimandato a chi lo usa.</p>';
			}
			break;
		case 'qrprev':
			$h .= '<span class="mf-label">' . esc_html( $def['label'] ) . '</span><div class="mf-qrprev" id="mf-qrprev" style="width:180px;height:180px;background:#fff;border:1px solid #ddd;border-radius:6px;padding:8px"></div><p class="mf-help" id="mf-qrwarn" style="color:#b32d2e" hidden>Colore troppo chiaro: alcuni telefoni potrebbero non leggere il QR.</p><p class="mf-help">Provalo con la fotocamera del telefono prima di stampare.</p>';
			break;
		case 'media':
			$h .= $lab . '<div class="mf-keyrow"><input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" data-default="' . esc_attr( $dflt ) . '" placeholder="Icona del sito"><button type="button" class="button mf-media-pick">Scegli</button></div>';
			break;
		default:
			$h .= $lab . '<input type="' . ( 'email' === $def['type'] ? 'email' : 'text' ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" data-default="' . esc_attr( $dflt ) . '">';
	}
	if ( ! empty( $def['help'] ) ) {
		$h .= '<p class="mf-help">' . esc_html( $def['help'] ) . '</p>';
	}
	return $h . '</div>';
}

function memoria_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$vals = memoria_all();
	$msg  = sanitize_key( $_GET['memoria_msg'] ?? '' );
	echo '<div class="wrap memoria-admin"><h1>Necrologi <span>Memoria ' . esc_html( MEMORIA_VERSION ) . '</span></h1>';
	if ( 'ok' === $msg ) {
		echo '<div class="notice notice-success is-dismissible"><p>Impostazioni salvate. La cache delle pagine è stata svuotata.</p></div>';
	} elseif ( 'import_err' === $msg ) {
		echo '<div class="notice notice-error"><p>Il testo da importare non è valido.</p></div>';
	}
	if ( ! memoria_opt( 'list_page' ) || ! memoria_opt( 'phone_tel' ) ) {
		echo '<div class="notice notice-warning"><p>Da completare in <a href="#contatti" class="mt-go">Contatti e pagine</a>: pagina elenco e numero di telefono.</p></div>';
	}

	if ( memoria_opt( 'on_msgs' ) && 'off' !== memoria_opt( 'ts_mode' ) && ! memoria_ts_keys() ) {
		echo '<div class="notice notice-error"><p>Turnstile non è configurato: ' . ( 'auto' === memoria_opt( 'ts_mode' ) ? 'i messaggi sono protetti solo dal campo trappola' : 'i messaggi vengono tutti rifiutati' ) . '. Inserisci le chiavi in <a href="#antispam" class="mt-go">Anti-spam</a>.</p></div>';
	}
	$tabs = memoria_schema();
	echo '<div class="mt-search"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" id="mt-q" placeholder="Cerca nelle impostazioni: QR, colore, telefono, Facebook…" aria-label="Cerca nelle impostazioni" autocomplete="off"><span class="mt-qn" id="mt-qn" aria-live="polite"></span></div>';
	echo '<nav class="mt-tabs">';
	foreach ( $tabs as $tk => $tab ) {
		echo '<a href="#' . esc_attr( $tk ) . '" data-tab="' . esc_attr( $tk ) . '">' . esc_html( $tab['label'] ) . '</a>';
	}
	echo '<a href="#strumenti" data-tab="strumenti">Esporta e importa</a></nav>';

	echo '<div class="mt-layout"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mt-form" id="memoria-form">';
	wp_nonce_field( 'memoria_save' );
	echo '<input type="hidden" name="action" value="memoria_save"><input type="hidden" name="memoria_tab" value="aspetto">';
	foreach ( $tabs as $tk => $tab ) {
		echo '<div class="mt-panel" data-panel="' . esc_attr( $tk ) . '" data-label="' . esc_attr( $tab['label'] ) . '">';
		foreach ( $tab['sections'] as $sec => $fields ) {
			echo '<details class="mt-sec"><summary>' . esc_html( $sec ) . '<button type="button" class="mt-reset" title="Rimetti i valori predefiniti di questa sezione">Valori predefiniti</button></summary><div class="mt-grid">';
			foreach ( $fields as $k => $def ) {
				echo memoria_field_html( $k, $def, $vals[ $k ] ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</div></details>';
		}
		echo '</div>';
	}
	echo '<div class="mt-panel" data-panel="strumenti" data-label="Esporta e importa">';
	$export = $vals;
	unset( $export['q_key'], $export['ts_secret'], $export['list_page'], $export['q_page'] );
	echo '<details class="mt-sec"><summary>Esporta</summary><p class="mf-help">Copia queste impostazioni per usarle su un altro sito. Chiave del modulo rapido, secret di Turnstile e pagine non sono incluse.</p><textarea class="mf-code" rows="10" readonly onclick="this.select()">' . esc_textarea( wp_json_encode( $export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) . '</textarea></details>';
	echo '<details class="mt-sec"><summary>Importa</summary><p class="mf-help">Incolla le impostazioni esportate da un altro sito e premi "Importa".</p><textarea class="mf-code" name="memoria_import" rows="6" placeholder="{ ... }"></textarea><p><button type="submit" class="button" name="memoria_do_import" value="1" onclick="return this.form.memoria_import.value.trim()!==\'\';">Importa</button></p></details>';
	echo '<details class="mt-sec"><summary>Ripristina tutto</summary><p class="mf-help">Rimette aspetto, testi e funzioni come all\'installazione. Contatti, pagine e chiavi restano.</p><p><button type="submit" class="button" name="memoria_reset" value="1" onclick="return confirm(\'Ripristinare tutte le impostazioni predefinite?\');">Ripristina</button></p></details>';
	echo '</div>';
	echo '<div class="mt-save"><button type="submit" class="button button-primary button-hero">Salva le impostazioni</button><span class="mt-dirty">Modifiche non salvate</span></div>';
	echo '</form>';

	echo '<aside class="mt-preview"><div class="mt-pv-bar"><div class="mt-seg" data-group="view"><button type="button" data-v="scheda" class="on">Scheda</button><button type="button" data-v="elenco">Elenco</button><button type="button" data-v="vuoto">Elenco vuoto</button></div>'
		. '<div class="mt-seg" data-group="dev"><button type="button" data-d="pc" class="on">Computer</button><button type="button" data-d="tel">Telefono</button></div>'
		. '<label class="mt-pv-photo"><input type="checkbox" checked> Con foto</label></div>'
		. '<div class="mt-pv-frame"><iframe title="Anteprima" id="memoria-pv"></iframe></div><p class="mf-help">Anteprima con dati di esempio. I caratteri del tema vengono caricati da Google solo qui, per l\'anteprima.</p></aside>';
	echo '</div></div>';
}

/** Anteprima: pagina completa con le impostazioni non ancora salvate. */
add_action( 'wp_ajax_memoria_preview', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'memoria_preview', 'nonce', false ) ) {
		wp_die( 'no', '', array( 'response' => 403 ) );
	}
	$GLOBALS['memoria_override'] = memoria_sanitize( wp_unslash( (array) ( $_POST['m'] ?? array() ) ) + memoria_all() );
	$view  = sanitize_key( $_POST['view'] ?? 'scheda' );
	$photo = ! empty( $_POST['photo'] );
	$img   = $photo ? MEMORIA_URL . 'assets/esempio.svg' : '';
	$a     = array( 'title' => 'Maria Teresa Rossi', 'img' => $img, 'nascita' => '3 marzo 1938', 'morte' => '15 dicembre 2026', 'luogo' => 'Torino', 'funerale' => 'Venerdì 19 dicembre, ore 10, Chiesa di San Secondo', 'fiori' => 12 );
	$b     = array( 'title' => 'Giovanni Bianchi', 'img' => '', 'nascita' => '21 luglio 1945', 'morte' => '12 dicembre 2026', 'luogo' => 'Moncalieri', 'funerale' => 'Martedì 16 dicembre, ore 15, Parrocchia di Santa Maria', 'fiori' => 1 );
	$c     = array( 'title' => 'Anna Ferrero', 'img' => $img, 'nascita' => '9 gennaio 1952', 'morte' => '10 dicembre 2026', 'luogo' => 'Torino', 'funerale' => '', 'fiori' => 0 );

	$fonts = memoria_google_fonts_url();
	header( 'Content-Type: text/html; charset=UTF-8' );
	echo '<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
	if ( $fonts ) {
		echo '<link rel="stylesheet" href="' . esc_url( $fonts ) . '">';
	}
	echo '<link rel="stylesheet" href="' . esc_url( MEMORIA_URL . 'assets/memoria.css?v=' . MEMORIA_VERSION ) . '">';
	echo '<style>' . memoria_css_vars() . 'html,body{margin:0;background:var(--m-paper)}body{padding:0 28px}@media(max-width:600px){body{padding:0 18px}}a{pointer-events:none}' . memoria_opt( 'custom_css' ) . '</style></head>'; // phpcs:ignore
	$msgs = '1' === (string) memoria_opt( 'msg_cols' ) ? '1' : '2';
	echo '<body class="single-necrologio memoria-scope memoria-msgs-' . esc_attr( $msgs ) . ( memoria_opt( 'on_msgs' ) ? '' : ' memoria-no-msgs' ) . '">';
	if ( 'scheda' === $view ) {
		echo '<div style="max-width:var(--m-max);margin:0 auto">' . memoria_render_single( 0, '<p>Ci ha lasciati serenamente, circondata dall\'affetto dei suoi cari. Ne danno il triste annuncio i figli Paolo e Lucia, con le rispettive famiglie, i nipoti e i parenti tutti.</p><p>Un ringraziamento particolare al personale dell\'ospedale per le cure prestate.</p>', $a ) . '</div>'; // phpcs:ignore
		if ( memoria_opt( 'on_msgs' ) ) {
			$com = function ( $who, $txt, $when ) {
				return '<li><article class="comment-body"><div class="comment_postinfo"><span class="fn">' . esc_html( $who ) . '</span><span class="comment_date">' . esc_html( $when ) . '</span></div><div class="comment_area"><div class="comment-content"><p>' . esc_html( $txt ) . '</p></div></div></article></li>';
			};
			echo '<section id="comment-wrap"><h1 id="comments">' . esc_html( memoria_t( 't_msg_many', array( 'n' => 2 ) ) ) . '</h1><ol class="commentlist">'
				. $com( 'Famiglia Gallo', 'Ricordiamo con affetto la sua gentilezza e il suo sorriso. Vi siamo vicini in questo momento.', '16 dicembre 2026' )
				. $com( 'Carla e Michele', 'Un abbraccio forte a tutta la famiglia.', '16 dicembre 2026' )
				. '</ol><div id="respond"><h3 class="comment-reply-title">' . esc_html( memoria_t( 't_form_title' ) ) . '</h3><form id="commentform"><p class="comment-notes">' . esc_html( memoria_t( 't_form_notes' ) ) . '</p><p><label>' . esc_html( memoria_t( 't_form_label' ) ) . '</label><textarea rows="4"></textarea></p><p><label>Nome</label><input type="text"></p><p><button type="button" class="submit">' . esc_html( memoria_t( 't_form_submit' ) ) . '</button></p></form></div></section>'; // phpcs:ignore
		}
	} else {
		echo '<div class="memoria-wrap ' . esc_attr( memoria_root_classes() ) . '">' . memoria_render_head() . '</div>'; // phpcs:ignore
		echo '<div class="memoria-wrap memoria-wrap-list ' . esc_attr( memoria_root_classes() ) . '">' . memoria_render_list( 'vuoto' === $view ? array() : array( $a, $b, $c ) ) . '</div>'; // phpcs:ignore
	}
	echo '</body></html>';
	exit;
} );
