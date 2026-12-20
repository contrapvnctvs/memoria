<?php
/**
 * Importazione in massa dei necrologi passati (CSV da Excel o incollati) e widget della bacheca.
 */
defined( 'ABSPATH' ) || exit;

/* ===================== Importa ===================== */

function memoria_import_cols() {
	return array(
		'nome'           => 'Nome (anche il secondo nome)',
		'cognome'        => 'Cognome',
		'nascita'        => 'Data di nascita (gg/mm/aaaa)',
		'morte'          => 'Data della scomparsa (gg/mm/aaaa)',
		'comune'         => 'Comune',
		'funerale_data'  => 'Giorno del funerale (gg/mm/aaaa)',
		'funerale_ora'   => 'Ora del funerale (10:30)',
		'funerale_luogo' => 'Luogo del funerale',
		'testo'          => 'Testo dell\'annuncio (vuoto: frase standard)',
		'foto'           => 'Foto: nome del file già caricato in Media, oppure indirizzo https',
	);
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=' . MEMORIA_CPT, 'Importa necrologi', 'Importa', 'edit_others_posts', 'memoria-importa', 'memoria_import_page' );
} );

/** gg/mm/aaaa, gg-mm-aa, gg.mm.aaaa, aaaa-mm-gg → aaaa-mm-gg (vuoto se non valida). */
function memoria_import_date( $s ) {
	$s = trim( (string) $s );
	if ( '' === $s ) {
		return '';
	}
	if ( preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})/', $s, $m ) ) {
		list( , $y, $mo, $d ) = $m;
	} elseif ( preg_match( '/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{2,4})$/', $s, $m ) ) {
		list( , $d, $mo, $y ) = $m;
		if ( strlen( $y ) === 2 ) {
			$y = ( (int) $y > (int) gmdate( 'y' ) ? '19' : '20' ) . $y;
		}
	} else {
		return false;
	}
	return checkdate( (int) $mo, (int) $d, (int) $y ) ? sprintf( '%04d-%02d-%02d', $y, $mo, $d ) : false;
}

/** Righe dal testo CSV: separatore riconosciuto da solo (; di Excel italiano, virgola o tabulazione). */
function memoria_import_parse( $txt ) {
	$txt = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $txt );
	if ( ! mb_check_encoding( $txt, 'UTF-8' ) ) {
		$txt = mb_convert_encoding( $txt, 'UTF-8', 'Windows-1252' );
	}
	$txt   = str_replace( array( "\r\n", "\r" ), "\n", trim( $txt ) );
	$first = strtok( $txt, "\n" );
	$cnt   = array( ';' => substr_count( $first, ';' ), "\t" => substr_count( $first, "\t" ), ',' => substr_count( $first, ',' ) );
	arsort( $cnt );
	$sep  = key( $cnt );
	$rows = array();
	$fh   = fopen( 'php://memory', 'r+' );
	fwrite( $fh, $txt );
	rewind( $fh );
	while ( ( $r = fgetcsv( $fh, 0, $sep, '"', '' ) ) !== false ) {
		if ( array_filter( $r, 'strlen' ) ) {
			$rows[] = array_map( 'trim', $r );
		}
	}
	fclose( $fh );
	if ( ! $rows ) {
		return array();
	}
	// Intestazione: riconosce le colonne per nome; senza intestazione usa l'ordine del modello.
	$keys = array_keys( memoria_import_cols() );
	$head = array_map( function ( $h ) {
		return str_replace( array( ' ', 'à', 'è' ), array( '_', 'a', 'e' ), mb_strtolower( trim( $h ) ) );
	}, $rows[0] );
	if ( array_intersect( $head, array( 'nome', 'cognome' ) ) ) {
		array_shift( $rows );
		$map = $head;
	} else {
		$map = $keys;
	}
	$out = array();
	foreach ( $rows as $r ) {
		$o = array_fill_keys( $keys, '' );
		foreach ( $map as $i => $k ) {
			if ( isset( $o[ $k ] ) && isset( $r[ $i ] ) ) {
				$o[ $k ] = sanitize_text_field( $r[ $i ] );
			}
		}
		$ti = array_search( 'testo', $map, true );
		if ( false !== $ti && isset( $r[ $ti ] ) ) {
			$o['testo'] = sanitize_textarea_field( $r[ $ti ] );
		}
		$out[] = $o;
	}
	return array_slice( $out, 0, 500 );
}

/** Controlla una riga: restituisce [dati puliti, errori, avvisi]. */
function memoria_import_check( $r ) {
	$err = array();
	$war = array();
	if ( '' === $r['nome'] || '' === $r['cognome'] ) {
		$err[] = 'manca nome o cognome';
	}
	foreach ( array( 'nascita', 'morte', 'funerale_data' ) as $k ) {
		$d = memoria_import_date( $r[ $k ] );
		if ( false === $d ) {
			$err[] = $k . ': data non valida';
			$d     = '';
		}
		$r[ $k ] = $d;
	}
	if ( ! $r['morte'] ) {
		$war[] = 'senza data della scomparsa';
	}
	if ( $r['nascita'] && $r['morte'] && $r['nascita'] > $r['morte'] ) {
		$err[] = 'nascita dopo la scomparsa';
	}
	if ( $r['funerale_ora'] && ! preg_match( '/^(\d{1,2})[:.](\d{2})$/', $r['funerale_ora'] ) ) {
		$war[] = 'ora del funerale non letta';
		$r['funerale_ora'] = '';
	} else {
		$r['funerale_ora'] = str_replace( '.', ':', $r['funerale_ora'] );
	}
	if ( $r['nome'] && $r['cognome'] && $r['morte'] ) {
		$dup = get_posts( array(
			'post_type'   => MEMORIA_CPT,
			'post_status' => 'any',
			'numberposts' => 1,
			'fields'      => 'ids',
			'meta_query'  => array( // phpcs:ignore
				array( 'key' => MEMORIA_META . 'raw_morte', 'value' => $r['morte'] ),
				array( 'key' => MEMORIA_META . 'raw_cognome', 'value' => $r['cognome'] ),
			),
		) );
		if ( $dup || get_page_by_path( sanitize_title( $r['nome'] . ' ' . $r['cognome'] . ' ' . gmdate( 'd-m-Y', strtotime( $r['morte'] . ' 12:00' ) ) ), OBJECT, MEMORIA_CPT ) ) {
			$err[] = 'già presente';
		}
	}
	if ( $r['foto'] && ! memoria_import_find_photo( $r['foto'] ) && ! preg_match( '#^https://#i', $r['foto'] ) ) {
		$war[] = 'foto non trovata in Media';
	}
	return array( $r, $err, $war );
}

/** Foto già caricata in Media, cercata per nome del file. */
function memoria_import_find_photo( $name ) {
	global $wpdb;
	$base = sanitize_file_name( wp_basename( $name ) );
	if ( '' === $base || preg_match( '#^https?://#i', $name ) ) {
		return 0;
	}
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND ( meta_value = %s OR meta_value LIKE %s ) ORDER BY post_id DESC LIMIT 1", $base, '%/' . $wpdb->esc_like( $base ) ) ); // phpcs:ignore
}

function memoria_import_one( $r, $status ) {
	$nome  = trim( $r['nome'] . ' ' . $r['cognome'] );
	$morte = memoria_it_date( $r['morte'] );
	$testo = '' !== $r['testo'] ? $r['testo'] : ( $morte ? memoria_t( 'q_text_date', array( 'nome' => $nome, 'data' => $morte ) ) : memoria_t( 'q_text_nodate', array( 'nome' => $nome ) ) );
	$post  = array(
		'post_type'      => MEMORIA_CPT,
		'post_title'     => $nome,
		'post_content'   => wpautop( esc_html( $testo ) ),
		'post_status'    => $status,
		'comment_status' => 'open',
	);
	if ( $r['morte'] ) {
		// Data del necrologio = giorno della scomparsa: in elenco i vecchi restano in fondo, al loro posto.
		$post['post_name']     = sanitize_title( $nome . ' ' . gmdate( 'd-m-Y', strtotime( $r['morte'] . ' 12:00' ) ) );
		$post['post_date']     = $r['morte'] . ' 12:00:00';
		$post['post_date_gmt'] = get_gmt_from_date( $post['post_date'] );
	}
	$id = wp_insert_post( $post, true );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$meta = array(
		'nascita'     => memoria_it_date( $r['nascita'] ),
		'morte'       => $morte,
		'luogo'       => $r['comune'],
		'funerale'    => memoria_funeral_text( $r['funerale_data'], $r['funerale_ora'], $r['funerale_luogo'] ),
		'raw_nascita' => $r['nascita'],
		'raw_morte'   => $r['morte'],
		'raw_fdata'   => $r['funerale_data'],
		'raw_fora'    => $r['funerale_ora'],
		'raw_fluogo'  => $r['funerale_luogo'],
		'raw_nomep'   => $r['nome'],
		'raw_cognome' => $r['cognome'],
		'importato'   => current_time( 'mysql' ),
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, MEMORIA_META . $k, $v );
	}
	$att = memoria_import_find_photo( $r['foto'] );
	if ( ! $att && preg_match( '#^https://#i', $r['foto'] ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$att = media_sideload_image( esc_url_raw( $r['foto'] ), $id, $nome, 'id' );
		$att = is_wp_error( $att ) ? 0 : (int) $att;
	}
	if ( $att ) {
		set_post_thumbnail( $id, $att );
	}
	return $id;
}

function memoria_import_page() {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	$cols = memoria_import_cols();
	$tkey = 'memoria_import_' . get_current_user_id();
	$step = sanitize_key( $_POST['memoria_import_step'] ?? '' ); // phpcs:ignore
	echo '<div class="wrap"><h1>Importa necrologi</h1>';

	if ( 'esegui' === $step && check_admin_referer( 'memoria_import' ) ) {
		$data   = get_transient( $tkey );
		$status = 'publish' === ( $_POST['stato'] ?? '' ) ? 'publish' : 'draft';
		delete_transient( $tkey );
		if ( ! is_array( $data ) ) {
			echo '<div class="notice notice-error"><p>Controllo scaduto: ricarica il file.</p></div>';
		} else {
			if ( function_exists( 'set_time_limit' ) ) {
				@set_time_limit( 300 ); // phpcs:ignore
			}
			$ok = 0;
			$ko = array();
			foreach ( $data as $r ) {
				$res = memoria_import_one( $r, $status );
				if ( is_wp_error( $res ) ) {
					$ko[] = esc_html( $r['nome'] . ' ' . $r['cognome'] . ': ' . $res->get_error_message() );
				} else {
					$ok++;
				}
			}
			echo '<div class="notice notice-success"><p><strong>' . (int) $ok . ' necrologi importati</strong> come ' . ( 'publish' === $status ? 'pubblicati' : 'bozze' ) . '.</p>' . ( $ko ? '<p>Non importati: ' . implode( '; ', $ko ) . '</p>' : '' ) . '</div>';
			echo '<p><a class="button button-primary" href="' . esc_url( admin_url( 'edit.php?post_type=' . MEMORIA_CPT . ( 'draft' === $status ? '&post_status=draft' : '' ) ) ) . '">Vedi i necrologi</a></p></div>';
			return;
		}
	}

	if ( 'controlla' === $step && check_admin_referer( 'memoria_import' ) ) {
		$txt = '';
		if ( ! empty( $_FILES['csv']['tmp_name'] ) && is_uploaded_file( $_FILES['csv']['tmp_name'] ) && $_FILES['csv']['size'] < 2 * 1024 * 1024 ) {
			$txt = (string) file_get_contents( $_FILES['csv']['tmp_name'] ); // phpcs:ignore
		} elseif ( ! empty( $_POST['incolla'] ) ) {
			$txt = wp_unslash( (string) $_POST['incolla'] ); // phpcs:ignore
		}
		$rows = memoria_import_parse( $txt );
		$good = array();
		$html = '';
		foreach ( $rows as $i => $r ) {
			list( $c, $err, $war ) = memoria_import_check( $r );
			if ( ! $err ) {
				$good[] = $c;
			}
			$html .= '<tr' . ( $err ? ' style="background:#fcf0f1"' : '' ) . '><td>' . ( $i + 1 ) . '</td><td><strong>' . esc_html( trim( $c['cognome'] . ' ' . $c['nome'] ) ) . '</strong></td><td>' . esc_html( $c['nascita'] ? memoria_it_date( $c['nascita'] ) : '' ) . '</td><td>' . esc_html( $c['morte'] ? memoria_it_date( $c['morte'] ) : '' ) . '</td><td>' . esc_html( $c['comune'] ) . '</td><td>' . esc_html( $c['foto'] ? 'sì' : '' ) . '</td><td>'
				. ( $err ? '<span style="color:#b32d2e">Saltato: ' . esc_html( implode( ', ', $err ) ) . '</span>' : '<span style="color:#00a32a">Pronto</span>' ) . ( $war ? '<br><small>' . esc_html( implode( ', ', $war ) ) . '</small>' : '' ) . '</td></tr>';
		}
		if ( ! $rows ) {
			echo '<div class="notice notice-error"><p>Non ho trovato righe da importare.</p></div>';
		} else {
			set_transient( $tkey, $good, HOUR_IN_SECONDS );
			echo '<h2>Controllo: ' . count( $good ) . ' pronti su ' . count( $rows ) . '</h2>';
			echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>#</th><th>Defunto</th><th>Nascita</th><th>Scomparsa</th><th>Comune</th><th>Foto</th><th>Esito</th></tr></thead><tbody>' . $html . '</tbody></table>'; // phpcs:ignore
			if ( $good ) {
				echo '<form method="post" style="margin-top:16px">';
				wp_nonce_field( 'memoria_import' );
				echo '<input type="hidden" name="memoria_import_step" value="esegui">';
				echo '<p><label><input type="radio" name="stato" value="draft" checked> Come <strong>bozze</strong>: li controlli e li pubblichi uno per uno (consigliato)</label><br><label><input type="radio" name="stato" value="publish"> <strong>Pubblicati</strong> subito</label></p>';
				echo '<p class="description">Ogni necrologio prende come data quella della scomparsa, così in elenco i vecchi restano in fondo. Nessuna email parte e non vengono contati come nuovi in Analytics.</p>';
				submit_button( 'Importa ' . count( $good ) . ' necrologi', 'primary', 'submit', false );
				echo ' <a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=' . MEMORIA_CPT . '&page=memoria-importa' ) ) . '">Annulla</a></form>';
			}
			echo '</div>';
			return;
		}
	}

	$tpl = "\xEF\xBB\xBF" . implode( ';', array_keys( $cols ) ) . "\nMaria Grazia;Rossi;03/03/1938;15/12/2016;Torino;19/12/2016;10:30;Parrocchia Santa Giulia, Torino;;rossi-maria.jpg\n";
	echo '<p style="max-width:760px">Per caricare i necrologi degli anni passati in una volta sola. Prepara un foglio Excel con una riga per defunto e salvalo come <em>CSV</em>, oppure copia le righe da Excel e incollale qui sotto. Le foto: caricale prima tutte insieme in <a href="' . esc_url( admin_url( 'upload.php' ) ) . '">Media</a> e scrivi nella colonna <code>foto</code> il nome del file.</p>';
	echo '<p><a class="button" download="modello-necrologi.csv" href="data:text/csv;charset=utf-8,' . rawurlencode( $tpl ) . '">Scarica il modello (Excel/CSV)</a></p>';
	echo '<table class="widefat" style="max-width:760px"><thead><tr><th>Colonna</th><th>Cosa contiene</th></tr></thead><tbody>';
	foreach ( $cols as $k => $l ) {
		echo '<tr><td><code>' . esc_html( $k ) . '</code></td><td>' . esc_html( $l ) . ( in_array( $k, array( 'nome', 'cognome' ), true ) ? ' <strong>(obbligatoria)</strong>' : '' ) . '</td></tr>';
	}
	echo '</tbody></table>';
	echo '<form method="post" enctype="multipart/form-data" style="margin-top:18px;max-width:760px">';
	wp_nonce_field( 'memoria_import' );
	echo '<input type="hidden" name="memoria_import_step" value="controlla">';
	echo '<p><label><strong>File CSV</strong><br><input type="file" name="csv" accept=".csv,.txt,text/csv"></label></p>';
	echo '<p><label><strong>Oppure incolla le righe</strong> (da Excel, con la riga dei titoli)<br><textarea name="incolla" rows="8" style="width:100%;font-family:monospace"></textarea></label></p>';
	echo '<p class="description">Prima vedi un controllo riga per riga (date sbagliate, doppioni già presenti): non viene creato niente finché non confermi. Massimo 500 righe per volta.</p>';
	submit_button( 'Controlla' );
	echo '</form>';
	echo '<p style="max-width:760px;color:#646970">Pubblica solo i necrologi per cui la famiglia è d\'accordo: per questo l\'importazione propone le bozze.</p></div>';
}

/* ===================== Widget della bacheca ===================== */

add_action( 'wp_dashboard_setup', function () {
	if ( current_user_can( 'edit_posts' ) ) {
		wp_add_dashboard_widget( 'memoria_dash', 'Necrologi', 'memoria_dashboard_widget' );
	}
} );

function memoria_dashboard_widget() {
	$today = current_time( 'Y-m-d' );
	$week  = gmdate( 'Y-m-d', strtotime( $today . ' +7 days' ) );
	$cpt   = MEMORIA_CPT;
	$quick = function_exists( 'memoria_q_url' ) ? memoria_q_url() : '';
	$new   = $quick ? $quick : admin_url( 'post-new.php?post_type=' . $cpt );

	$pending = (int) get_comments( array( 'post_type' => $cpt, 'status' => 'hold', 'count' => true ) );
	$month   = get_posts( array( 'post_type' => $cpt, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'date_query' => array( array( 'after' => gmdate( 'Y-m-01', strtotime( $today ) ), 'inclusive' => true ) ) ) );
	$fiori   = 0;
	$msgs    = 0;
	foreach ( $month as $id ) {
		$fiori += (int) memoria_fiori( $id );
		$msgs  += (int) get_comments( array( 'post_id' => $id, 'status' => 'approve', 'count' => true ) );
	}
	$next = get_posts( array(
		'post_type'   => $cpt,
		'post_status' => 'publish',
		'numberposts' => 8,
		'meta_key'    => MEMORIA_META . 'raw_fdata', // phpcs:ignore
		'orderby'     => array( 'meta_value' => 'ASC' ),
		'meta_query'  => array( array( 'key' => MEMORIA_META . 'raw_fdata', 'value' => array( $today, $week ), 'compare' => 'BETWEEN', 'type' => 'DATE' ) ), // phpcs:ignore
	) );
	$last = get_posts( array( 'post_type' => $cpt, 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 5 ) );

	echo '<style>#memoria_dash .md-k{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:4px 0 14px}#memoria_dash .md-k a,#memoria_dash .md-k div{display:block;background:#f6f7f7;border-radius:6px;padding:10px;text-align:center;text-decoration:none;color:#1d2327}#memoria_dash .md-k b{display:block;font-size:22px;line-height:1.2}#memoria_dash .md-k .warn{background:#fcf9e8;box-shadow:inset 0 0 0 1px #dba617}#memoria_dash h3{margin:14px 0 6px;font-size:13px}#memoria_dash ul{margin:0}#memoria_dash li{display:flex;justify-content:space-between;gap:8px;padding:5px 0;border-bottom:1px solid #f0f0f1;margin:0}#memoria_dash li small{color:#646970;white-space:nowrap}#memoria_dash .md-b{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}</style>';
	echo '<div class="md-k">'
		. '<a href="' . esc_url( admin_url( 'edit-comments.php?comment_status=moderated&post_type=' . $cpt ) ) . '"' . ( $pending ? ' class="warn"' : '' ) . '><b>' . $pending . '</b>messaggi da approvare</a>'
		. '<div><b>' . count( $month ) . '</b>necrologi questo mese</div>'
		. '<div><b>' . $fiori . '</b>fiori · ' . $msgs . ' messaggi</div>'
		. '</div>';

	echo '<h3>Prossimi 7 giorni</h3>';
	if ( $next ) {
		echo '<ul>';
		foreach ( $next as $p ) {
			$d = (string) get_post_meta( $p->ID, MEMORIA_META . 'raw_fdata', true );
			$o = (string) get_post_meta( $p->ID, MEMORIA_META . 'raw_fora', true );
			echo '<li><span><a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a> · <a href="' . esc_url( memoria_print_url( $p->ID, 'manifesto' ) ) . '">manifesto</a>' . ( memoria_fb_ok( $p->ID ) ? ' · <a href="' . esc_url( add_query_arg( 'fb', 1, memoria_print_url( $p->ID, 'manifesto' ) ) ) . '">Facebook</a>' : '' ) . '</span><small>' . esc_html( memoria_it_date( $d, 'D j M' ) . ( $o ? ', ' . $o : '' ) ) . '</small></li>';
		}
		echo '</ul>';
	} else {
		echo '<p style="color:#646970;margin:0">Nessun funerale in programma.</p>';
	}

	echo '<h3>Ultimi necrologi</h3><ul>';
	foreach ( $last as $p ) {
		$c = (int) get_comments( array( 'post_id' => $p->ID, 'count' => true, 'status' => 'approve' ) );
		echo '<li><span><a href="' . esc_url( 'publish' === $p->post_status ? get_permalink( $p ) : get_edit_post_link( $p->ID ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a>' . ( 'draft' === $p->post_status ? ' <em>(bozza)</em>' : '' ) . '</span><small>' . (int) memoria_fiori( $p->ID ) . ' fiori · ' . $c . ' messaggi</small></li>';
	}
	echo '</ul>';

	echo '<div class="md-b"><a class="button button-primary" href="' . esc_url( $new ) . '">Nuovo necrologio</a><a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=' . $cpt ) ) . '">Tutti</a><a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=' . $cpt . '&page=memoria-importa' ) ) . '">Importa</a>' . ( current_user_can( 'manage_options' ) ? '<a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=' . $cpt . '&page=memoria' ) ) . '">Impostazioni</a>' : '' ) . '</div>';
}
