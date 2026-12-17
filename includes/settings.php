<?php
/**
 * Impostazioni: un solo schema descrive tutte le opzioni (pannello, valori
 * predefiniti e validazione vengono da qui).
 */
defined( 'ABSPATH' ) || exit;

function memoria_schema() {
	static $s = null;
	if ( null !== $s ) {
		return $s;
	}
	$on  = array( 'type' => 'toggle', 'default' => 1 );
	$off = array( 'type' => 'toggle', 'default' => 0 );
	$s   = array(
		'aspetto'   => array(
			'label'    => 'Aspetto',
			'sections' => array(
				'Colori'          => array(
					'c_paper'      => array( 'type' => 'color', 'label' => 'Sfondo della pagina', 'default' => 'oklch(97.4% 0.012 85)' ),
					'c_card'       => array( 'type' => 'color', 'label' => 'Sfondo dei riquadri', 'default' => 'oklch(99.2% 0.006 85)' ),
					'c_ink'        => array( 'type' => 'color', 'label' => 'Testo principale', 'default' => 'oklch(27% 0.02 60)' ),
					'c_muted'      => array( 'type' => 'color', 'label' => 'Testo secondario', 'default' => 'oklch(50% 0.02 60)' ),
					'c_rule'       => array( 'type' => 'color', 'label' => 'Linee e bordi', 'default' => 'oklch(84% 0.02 75)' ),
					'c_accent'     => array( 'type' => 'color', 'label' => 'Colore di accento (pulsanti, al passaggio)', 'default' => 'oklch(38.6% 0.116 293.2)' ),
					'c_btn_text'   => array( 'type' => 'color', 'label' => 'Testo sui pulsanti pieni', 'default' => 'oklch(100% 0 0)' ),
					'c_photo_bg'   => array( 'type' => 'color', 'label' => 'Passe-partout della foto', 'default' => 'oklch(100% 0 0)' ),
					'c_mount'      => array( 'type' => 'color', 'label' => 'Angolini della foto', 'default' => 'oklch(36% 0.025 60)' ),
					'c_petal'      => array( 'type' => 'color', 'label' => 'Fiore: petali', 'default' => 'oklch(75% 0.1 245)' ),
					'c_petal_edge' => array( 'type' => 'color', 'label' => 'Fiore: contorno e pulsante "Lascia un fiore"', 'default' => 'oklch(56% 0.11 250)' ),
					'c_eye'        => array( 'type' => 'color', 'label' => 'Fiore: centro', 'default' => 'oklch(87% 0.13 92)' ),
					'c_stem'       => array( 'type' => 'color', 'label' => 'Fiore: stelo e foglie', 'default' => 'oklch(47% 0.045 140)' ),
				),
				'Caratteri'       => array(
					'f_head'       => array( 'type' => 'text', 'label' => 'Carattere dei titoli', 'default' => 'Newsreader, Georgia, serif', 'help' => 'Nome CSS del font, come nel tema. Es. "Cormorant Garamond, serif".' ),
					'f_body'       => array( 'type' => 'text', 'label' => 'Carattere del testo', 'default' => 'Commissioner, system-ui, sans-serif' ),
					'f_google'     => array( 'type' => 'toggle', 'label' => 'Carica i due caratteri da Google Fonts', 'default' => 0, 'help' => 'Solo se il tema non li carica già. Attenzione alla privacy: i visitatori si collegano a Google.' ),
					'f_head_w'     => array( 'type' => 'select', 'label' => 'Peso dei titoli', 'default' => '400', 'options' => array( '300' => 'Leggero', '400' => 'Normale', '500' => 'Medio', '600' => 'Semigrassetto' ) ),
					's_name'       => array( 'type' => 'number', 'label' => 'Nome del defunto, computer', 'default' => 54, 'min' => 28, 'max' => 96, 'unit' => 'px' ),
					's_name_m'     => array( 'type' => 'number', 'label' => 'Nome del defunto, telefono', 'default' => 40, 'min' => 22, 'max' => 64, 'unit' => 'px' ),
					's_text'       => array( 'type' => 'number', 'label' => 'Testo del necrologio', 'default' => 20, 'min' => 14, 'max' => 28, 'unit' => 'px' ),
					's_body'       => array( 'type' => 'number', 'label' => 'Testo dei dati e dei riquadri', 'default' => 16, 'min' => 13, 'max' => 22, 'unit' => 'px' ),
					's_list_title' => array( 'type' => 'number', 'label' => 'Titolo della pagina elenco', 'default' => 64, 'min' => 28, 'max' => 110, 'unit' => 'px' ),
					'kicker_case'  => array( 'type' => 'select', 'label' => 'Occhiello ("In ricordo di")', 'default' => 'normale', 'options' => array( 'normale' => 'Normale', 'maiuscolo' => 'Maiuscoletto spaziato', 'corsivo' => 'Corsivo' ) ),
				),
				'Impaginazione'   => array(
					'layout'       => array( 'type' => 'select', 'label' => 'Posizione della foto', 'default' => 'sinistra', 'options' => array( 'sinistra' => 'A sinistra del testo', 'destra' => 'A destra del testo', 'sopra' => 'Sopra, centrata' ) ),
					'cols'         => array( 'type' => 'select', 'label' => 'Proporzione foto / testo', 'default' => '5-7', 'options' => array( '4-8' => 'Foto stretta (1/3)', '5-7' => 'Equilibrata', '6-6' => 'Metà e metà' ) ),
					'max_w'        => array( 'type' => 'number', 'label' => 'Larghezza massima del contenuto', 'default' => 1040, 'min' => 720, 'max' => 1400, 'step' => 10, 'unit' => 'px' ),
					'gap'          => array( 'type' => 'number', 'label' => 'Spazio tra foto e testo', 'default' => 64, 'min' => 16, 'max' => 140, 'unit' => 'px' ),
					'pad_top'      => array( 'type' => 'number', 'label' => 'Margine sopra la scheda', 'default' => 64, 'min' => 0, 'max' => 160, 'unit' => 'px' ),
					'sticky'       => $on + array( 'label' => 'La foto resta ferma mentre si scorre il testo (computer)' ),
					'mhead'        => $on + array( 'label' => 'Su telefono il nome va sopra la foto' ),
					'radius'       => array( 'type' => 'number', 'label' => 'Arrotondamento dei riquadri', 'default' => 0, 'min' => 0, 'max' => 24, 'unit' => 'px' ),
				),
				'Foto'            => array(
					'frame'        => array( 'type' => 'select', 'label' => 'Cornice', 'default' => 'angoli', 'options' => array( 'angoli' => 'Passe-partout con angolini da album', 'passe' => 'Passe-partout semplice', 'filo' => 'Filo sottile', 'ombra' => 'Solo ombra leggera', 'tonda' => 'Ovale', 'nessuna' => 'Nessuna' ) ),
					'ratio'        => array( 'type' => 'select', 'label' => 'Formato', 'default' => '4/5', 'options' => array( '4/5' => '4:5 verticale', '3/4' => '3:4 verticale', '2/3' => '2:3 verticale', '1/1' => 'Quadrato' ) ),
					'photo_w'      => array( 'type' => 'number', 'label' => 'Larghezza massima nella scheda', 'default' => 300, 'min' => 160, 'max' => 520, 'unit' => 'px' ),
					'rotate'       => array( 'type' => 'number', 'label' => 'Inclinazione', 'default' => -1.2, 'min' => -4, 'max' => 4, 'step' => 0.1, 'unit' => '°', 'help' => '0 per una foto dritta.' ),
					'filter'       => array( 'type' => 'select', 'label' => 'Tono della foto', 'default' => 'morbido', 'options' => array( 'naturale' => 'Naturale', 'morbido' => 'Colori attenuati', 'bn' => 'Bianco e nero', 'seppia' => 'Seppia leggero' ) ),
					'fallback'     => array( 'type' => 'select', 'label' => 'Se manca la foto', 'default' => 'iniziali', 'options' => array( 'iniziali' => 'Riquadro con le iniziali', 'fiore' => 'Rametto di non ti scordar di me', 'nessuno' => 'Niente (solo il testo)' ) ),
				),
				'Pulsanti'        => array(
					'btn_shape'    => array( 'type' => 'select', 'label' => 'Forma dei pulsanti', 'default' => 'misto', 'options' => array( 'misto' => '"Lascia un fiore" a pillola, gli altri squadrati', 'pillola' => 'Tutti a pillola', 'arrotondato' => 'Tutti arrotondati', 'squadrato' => 'Tutti squadrati' ) ),
					'btn_call'     => array( 'type' => 'select', 'label' => 'Pulsante di chiamata', 'default' => 'contorno', 'options' => array( 'contorno' => 'Contorno', 'pieno' => 'Pieno' ) ),
				),
				'Pagina elenco'   => array(
					'list_min'     => array( 'type' => 'number', 'label' => 'Larghezza minima di una scheda', 'default' => 250, 'min' => 180, 'max' => 420, 'unit' => 'px', 'help' => 'Più è piccola, più schede per riga.' ),
					'list_n'       => array( 'type' => 'number', 'label' => 'Necrologi mostrati', 'default' => 48, 'min' => 3, 'max' => 300 ),
					'list_order'   => array( 'type' => 'select', 'label' => 'Ordine', 'default' => 'recenti', 'options' => array( 'recenti' => 'Dal più recente', 'vecchi' => 'Dal meno recente', 'alfabetico' => 'Alfabetico' ) ),
					'card_photo_w' => array( 'type' => 'number', 'label' => 'Larghezza della foto nella scheda', 'default' => 150, 'min' => 90, 'max' => 260, 'unit' => 'px' ),
					'card_fun'     => $on + array( 'label' => 'Mostra il funerale nelle schede' ),
					'card_fiori'   => $on + array( 'label' => 'Mostra i fiori nelle schede' ),
					'head_orn'     => $on + array( 'label' => 'Rametto accanto al titolo della pagina' ),
				),
				'Messaggi'        => array(
					'msg_cols'     => array( 'type' => 'select', 'label' => 'Messaggi di condoglianze', 'default' => '2', 'options' => array( '1' => 'Una colonna', '2' => 'Due colonne' ) ),
				),
				'CSS aggiuntivo'  => array(
					'custom_css'   => array( 'type' => 'code', 'label' => 'Regole CSS', 'default' => '', 'help' => 'Caricate dopo gli stili del plugin. La scheda ha classe .nb, l\'elenco .memoria-wrap.' ),
				),
			),
		),
		'testi'     => array(
			'label'    => 'Testi',
			'sections' => array(
				'Scheda del necrologio' => array(
					't_kicker'       => array( 'type' => 'text', 'label' => 'Occhiello sopra il nome', 'default' => 'In ricordo di' ),
					't_birth'        => array( 'type' => 'text', 'label' => 'Riga nascita', 'default' => 'Nascita' ),
					't_death'        => array( 'type' => 'text', 'label' => 'Riga scomparsa', 'default' => 'Scomparsa' ),
					't_place'        => array( 'type' => 'text', 'label' => 'Riga luogo', 'default' => 'Luogo' ),
					't_funeral'      => array( 'type' => 'text', 'label' => 'Riga funerale', 'default' => 'Funerale' ),
					't_note_title'   => array( 'type' => 'text', 'label' => 'Riquadro informazioni: titolo', 'default' => 'Fiori per il funerale e informazioni' ),
					't_note_text'    => array( 'type' => 'textarea', 'label' => 'Riquadro informazioni: testo', 'default' => 'Per far arrivare dei fiori alla cerimonia o per qualsiasi informazione, chiamaci: rispondiamo 24 ore su 24.' ),
					't_call'         => array( 'type' => 'text', 'label' => 'Pulsante di chiamata', 'default' => 'Chiama {telefono}', 'help' => '{telefono} diventa il numero come lo scrivi in Contatti.' ),
					't_back'         => array( 'type' => 'text', 'label' => 'Link all\'elenco', 'default' => 'Tutti i necrologi' ),
				),
				'Lascia un fiore'       => array(
					't_fl_btn'       => array( 'type' => 'text', 'label' => 'Pulsante', 'default' => 'Lascia un fiore' ),
					't_fl_done'      => array( 'type' => 'text', 'label' => 'Pulsante dopo il clic', 'default' => 'Hai lasciato un fiore' ),
					't_fl_zero'      => array( 'type' => 'text', 'label' => 'Nessun fiore ancora', 'default' => 'Sii il primo a lasciare un fiore' ),
					't_fl_one'       => array( 'type' => 'text', 'label' => 'Un fiore', 'default' => '1 fiore lasciato' ),
					't_fl_many'      => array( 'type' => 'text', 'label' => 'Più fiori', 'default' => '{n} fiori lasciati' ),
				),
				'Messaggi di condoglianze' => array(
					't_msg_one'      => array( 'type' => 'text', 'label' => 'Titolo con un messaggio', 'default' => '1 messaggio di condoglianze' ),
					't_msg_many'     => array( 'type' => 'text', 'label' => 'Titolo con più messaggi', 'default' => '{n} messaggi di condoglianze' ),
					't_form_title'   => array( 'type' => 'text', 'label' => 'Titolo del modulo', 'default' => 'Lascia un messaggio alla famiglia' ),
					't_form_label'   => array( 'type' => 'text', 'label' => 'Etichetta del campo', 'default' => 'Il tuo messaggio' ),
					't_form_notes'   => array( 'type' => 'textarea', 'label' => 'Nota sopra il modulo', 'default' => 'I messaggi vengono letti prima della pubblicazione. La tua email non sarà pubblicata.' ),
					't_form_submit'  => array( 'type' => 'text', 'label' => 'Pulsante di invio', 'default' => 'Invia il messaggio' ),
					't_spam'         => array( 'type' => 'text', 'label' => 'Errore anti-spam', 'default' => 'Verifica anti-spam non superata. Torna indietro, attendi qualche secondo e riprova.' ),
				),
				'Pagina elenco'         => array(
					't_list_title'   => array( 'type' => 'text', 'label' => 'Titolo', 'default' => 'Necrologi' ),
					't_list_intro'   => array( 'type' => 'textarea', 'label' => 'Introduzione', 'default' => "Pubblichiamo, con il consenso delle famiglie, i necrologi dei funerali che seguiamo, con giorno, ora e luogo della cerimonia.\n\nPuoi lasciare un fiore o un messaggio alla famiglia. I messaggi vengono letti da noi prima di essere pubblicati.", 'help' => 'Una riga vuota separa i paragrafi.' ),
					't_empty'        => array( 'type' => 'textarea', 'label' => 'Quando non ci sono necrologi', 'default' => "Al momento non ci sono necrologi pubblicati.\n\nPer pubblicare un necrologio o per informazioni chiamaci, 24 ore su 24." ),
					't_card_fun'     => array( 'type' => 'text', 'label' => 'Scheda: prima del funerale', 'default' => 'Funerale:' ),
					't_card_zero'    => array( 'type' => 'text', 'label' => 'Scheda: nessun fiore', 'default' => 'Lascia un fiore' ),
					't_card_one'     => array( 'type' => 'text', 'label' => 'Scheda: un fiore', 'default' => '1 fiore' ),
					't_card_many'    => array( 'type' => 'text', 'label' => 'Scheda: più fiori', 'default' => '{n} fiori' ),
				),
			),
		),
		'funzioni'  => array(
			'label'    => 'Funzioni',
			'sections' => array(
				'Cosa mostrare nella scheda' => array(
					'on_fiori'     => $on + array( 'label' => 'Lascia un fiore' ),
					'on_msgs'      => $on + array( 'label' => 'Messaggi di condoglianze' ),
					'on_rows'      => $on + array( 'label' => 'Tabella con nascita, scomparsa, luogo, funerale' ),
					'on_note'      => $on + array( 'label' => 'Riquadro informazioni con il pulsante di chiamata' ),
					'on_back'      => $on + array( 'label' => 'Link "Tutti i necrologi"' ),
					'on_qr'        => $on + array( 'label' => 'QR code per lo staff (visibile solo a chi è collegato)' ),
				),
				'Regole'                     => array(
					'fl_hour'      => array( 'type' => 'number', 'label' => 'Fiori massimi all\'ora dallo stesso indirizzo', 'default' => 30, 'min' => 1, 'max' => 500, 'help' => 'Ogni persona può lasciare un fiore al giorno per necrologio.' ),
					'msg_max'      => array( 'type' => 'number', 'label' => 'Lunghezza massima di un messaggio', 'default' => 2000, 'min' => 200, 'max' => 10000, 'unit' => 'caratteri' ),
					'noindex_empty'=> $on + array( 'label' => 'Pagina elenco fuori da Google finché non ci sono necrologi' ),
					'theme_compat' => array( 'type' => 'select', 'label' => 'Adattamento al tema', 'default' => 'auto', 'options' => array( 'auto' => 'Automatico', 'divi' => 'Divi', 'nessuno' => 'Nessuno' ), 'help' => 'Nasconde barra laterale e meta del tema sulle schede.' ),
				),
			),
		),
		'contatti'  => array(
			'label'    => 'Contatti e pagine',
			'sections' => array(
				'Contatti' => array(
					'phone_tel'    => array( 'type' => 'text', 'label' => 'Numero da chiamare', 'default' => '', 'help' => 'Formato internazionale, es. +39800134794.' ),
					'phone_label'  => array( 'type' => 'text', 'label' => 'Numero come si legge', 'default' => '', 'help' => 'Es. 800 134 794.' ),
					'mod_email'    => array( 'type' => 'email', 'label' => 'Email che approva i messaggi', 'default' => '', 'help' => 'Vuota: l\'email dell\'amministratore del sito.' ),
					'privacy_url'  => array( 'type' => 'text', 'label' => 'Indirizzo dell\'informativa privacy', 'default' => '', 'help' => 'Vuoto: la pagina privacy impostata in WordPress.' ),
				),
				'Pagine'   => array(
					'list_page'    => array( 'type' => 'page', 'label' => 'Pagina elenco', 'default' => 0, 'help' => 'Deve contenere [necrologi_testa][necrologi].' ),
					'slug'         => array( 'type' => 'slug', 'label' => 'Indirizzo delle schede', 'default' => 'necrologi', 'help' => 'Es. sito.it/necrologi/mario-rossi/. Cambialo solo all\'inizio: i vecchi link smetterebbero di funzionare.' ),
				),
			),
		),
		'antispam'  => array(
			'label'    => 'Anti-spam',
			'sections' => array(
				'Cloudflare Turnstile' => array(
					'ts_mode'      => array( 'type' => 'select', 'label' => 'Chiavi', 'default' => 'auto', 'options' => array( 'auto' => 'Le mie qui sotto, altrimenti quelle di Contact Form 7', 'proprie' => 'Solo le mie qui sotto', 'cf7' => 'Solo quelle di Contact Form 7', 'off' => 'Disattivato (sconsigliato)' ) ),
					'ts_site'      => array( 'type' => 'text', 'label' => 'Site key', 'default' => '' ),
					'ts_secret'    => array( 'type' => 'secret', 'label' => 'Secret key', 'default' => '' ),
					'ts_theme'     => array( 'type' => 'select', 'label' => 'Aspetto del riquadro', 'default' => 'light', 'options' => array( 'light' => 'Chiaro', 'dark' => 'Scuro', 'auto' => 'Come il dispositivo' ) ),
				),
				'Approvazione'         => array(
					'mod_mail'     => $on + array( 'label' => 'Email con "Approva" e "Elimina" per ogni nuovo messaggio' ),
				),
			),
		),
		'rapido'    => array(
			'label'    => 'Modulo rapido',
			'sections' => array(
				'Accesso'  => array(
					'q_on'         => $on + array( 'label' => 'Modulo rapido attivo' ),
					'q_page'       => array( 'type' => 'page', 'label' => 'Pagina del modulo', 'default' => 0, 'help' => 'Deve contenere [necrologio_rapido]. Resta fuori da Google e dalla cache.' ),
					'q_key'        => array( 'type' => 'key', 'label' => 'Chiave del link privato', 'default' => '' ),
					'q_rate'       => array( 'type' => 'number', 'label' => 'Pubblicazioni massime all\'ora', 'default' => 10, 'min' => 1, 'max' => 100 ),
					'q_notify'     => array( 'type' => 'email', 'label' => 'Avvisa a ogni pubblicazione', 'default' => '', 'help' => 'Vuota: l\'email dell\'amministratore del sito.' ),
				),
				'Valori e testi' => array(
					'q_place'      => array( 'type' => 'text', 'label' => 'Comune proposto', 'default' => '' ),
					'q_text_date'  => array( 'type' => 'textarea', 'label' => 'Testo standard con la data', 'default' => "Il {data} ci ha lasciati {nome}.\n\nNe danno il triste annuncio i familiari.", 'help' => 'Usato se il testo resta vuoto. {nome}, {data}.' ),
					'q_text_nodate'=> array( 'type' => 'textarea', 'label' => 'Testo standard senza data', 'default' => "Ci ha lasciati {nome}.\n\nNe danno il triste annuncio i familiari." ),
					'q_wa'         => array( 'type' => 'textarea', 'label' => 'Messaggio WhatsApp', 'default' => 'Necrologio di {nome}, con le informazioni sul funerale. Qui si può lasciare un messaggio di condoglianze: {link}' ),
					'q_consent'    => array( 'type' => 'text', 'label' => 'Conferma del consenso', 'default' => 'La famiglia ha dato il consenso a pubblicare nome, foto e dati del funerale.' ),
					'q_help'       => array( 'type' => 'text', 'label' => 'Chi chiamare in caso di errore', 'default' => 'chiama l\'assistenza' ),
				),
			),
		),
	);
	return $s;
}

/** Elenco piatto chiave => definizione. */
function memoria_fields() {
	static $f = null;
	if ( null === $f ) {
		$f = array();
		foreach ( memoria_schema() as $tab ) {
			foreach ( $tab['sections'] as $fields ) {
				$f += $fields;
			}
		}
	}
	return $f;
}

function memoria_defaults() {
	$d = array();
	foreach ( memoria_fields() as $k => $def ) {
		$d[ $k ] = $def['default'];
	}
	return $d;
}

/** Valori sostitutivi per l'anteprima (impostazioni non ancora salvate). */
$GLOBALS['memoria_override'] = null;

function memoria_all() {
	static $cache = null;
	if ( is_array( $GLOBALS['memoria_override'] ) ) {
		return $GLOBALS['memoria_override'];
	}
	if ( null === $cache ) {
		$saved = get_option( 'memoria_settings', array() );
		$cache = array_merge( memoria_defaults(), is_array( $saved ) ? $saved : array() );
	}
	return $cache;
}

function memoria_opt( $k ) {
	$a = memoria_all();
	return $a[ $k ] ?? null;
}

/** Testo impostato, con {segnaposto} sostituiti. */
function memoria_t( $k, $vars = array() ) {
	$t = (string) memoria_opt( $k );
	$vars += array( 'telefono' => (string) memoria_opt( 'phone_label' ) );
	foreach ( $vars as $n => $v ) {
		$t = str_replace( '{' . $n . '}', (string) $v, $t );
	}
	return $t;
}

/** Valida i valori inviati dal pannello. */
function memoria_sanitize( $in ) {
	$out = memoria_all();
	foreach ( memoria_fields() as $k => $def ) {
		$v = $in[ $k ] ?? null;
		switch ( $def['type'] ) {
			case 'toggle':
				$out[ $k ] = empty( $v ) ? 0 : 1;
				break;
			case 'color':
				$c = memoria_sanitize_color( (string) $v );
				$out[ $k ] = $c ? $c : $def['default'];
				break;
			case 'number':
				if ( null === $v || '' === $v ) {
					$out[ $k ] = $def['default'];
					break;
				}
				$n = (float) str_replace( ',', '.', (string) $v );
				$n = max( $def['min'] ?? -INF, min( $def['max'] ?? INF, $n ) );
				$out[ $k ] = ( isset( $def['step'] ) && floor( $def['step'] ) != $def['step'] ) ? round( $n, 2 ) : (int) round( $n );
				break;
			case 'select':
				$out[ $k ] = isset( $def['options'][ (string) $v ] ) ? (string) $v : $def['default'];
				break;
			case 'page':
				$out[ $k ] = absint( $v );
				break;
			case 'email':
				$out[ $k ] = sanitize_email( (string) $v );
				break;
			case 'slug':
				$s         = sanitize_title( (string) $v );
				$out[ $k ] = $s ? $s : $def['default'];
				break;
			case 'textarea':
				$out[ $k ] = sanitize_textarea_field( (string) $v );
				break;
			case 'code':
				$out[ $k ] = wp_strip_all_tags( (string) $v );
				break;
			case 'secret':
				// Campo vuoto = mantieni il valore salvato (non viene mai mostrato in chiaro).
				$v = trim( (string) $v );
				if ( '' !== $v ) {
					$out[ $k ] = '__clear__' === $v ? '' : sanitize_text_field( $v );
				}
				break;
			case 'key':
				$v         = preg_replace( '/[^A-Za-z0-9]/', '', (string) $v );
				$out[ $k ] = strlen( $v ) >= 16 ? $v : ( $out[ $k ] ? $out[ $k ] : wp_generate_password( 24, false ) );
				break;
			default:
				$out[ $k ] = sanitize_text_field( (string) $v );
		}
	}
	return $out;
}
