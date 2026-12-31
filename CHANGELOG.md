# Changelog

## 1.21.2
- Modulo rapido: i campi affiancati si mettono uno sotto l'altro quando manca lo spazio, anche con i caratteri ingranditi. Data e ora non escono più dallo schermo su iPhone.

## 1.21.1
- Variabile Rank Math %necrologio_titolo%: "Mario Rossi (1946–2026) · Necrologio, Torino". Se supera 60 caratteri toglie prima il comune, poi gli anni.

## 1.21.0
- Variabili per Rank Math: %necrologio% ("Necrologio, Torino", senza virgola appesa se manca il comune) e %necrologio_descrizione% (nome, anni, giorno, ora e luogo del funerale, entro 160 caratteri).

## 1.20.1
- Riquadro "Dati del necrologio" in bacheca rifatto con i campi separati del modulo rapido: date con calendario, giorno, ora e luogo distinti per funerale, camera ardente e rosario, collegamento online, dopo il funerale. Le righe della scheda si ricompongono da questi campi.
- Salvataggio unico per bacheca e modulo rapido (memoria_details_parse/save): stessi testi da entrambe le parti.
- Necrologi scritti a mano in passato: i testi vecchi restano visibili e non si perdono salvando.
- Corretto: con "nello stesso luogo del funerale" il campo luogo del rosario non si riempie più con il testo composto.

## 1.20.0
- Dati strutturati schema.org Person su ogni necrologio: nome, nome e cognome separati, data di nascita, data di scomparsa, foto e parenti collegati (spouse, parent, children, sibling). Si spengono da Impostazioni › Cosa mostrare.
- Necrologi collegati della stessa famiglia: riquadro "Famiglia" in bacheca e sezione "Famiglia" nel modulo rapido. Il collegamento è reciproco (padre ↔ figlio), l'etichetta segue il genere ("Madre", "Padre"); "coniugata/vedova" vale come donna.
- Sulla scheda, riquadro "Ricordiamo anche" con parentela, nome e anni; mostra solo i necrologi pubblicati. Titolo modificabile, riquadro spegnibile.

## 1.19.3
- Tolta la regola "pagina elenco fuori da Google finché non ci sono necrologi" e la sua impostazione: la pagina Necrologi è sempre indicizzabile.

## 1.19.2
- Testo standard del necrologio con l'età accanto alla data: "Il 18 dicembre 2026, all'età di 86 anni, ci ha lasciati Maria Rossi." Nuovo segnaposto {eta}; nei testi standard salvati prima l'età si aggiunge da sola dopo {data}. Senza data di nascita (o con un'età impossibile) la frase resta come prima. Vale anche per l'importazione in massa.

## 1.19.1
- Modulo rapido: tolto il campo Passcode. ID riunione e Nota sulla stessa riga, con l'avviso che il passcode lo comunica la famiglia e di attivare la sala d'attesa. Il controllo prima di pubblicare lo ricorda per i link di Zoom. I passcode salvati prima si cancellano alla prima modifica del necrologio.

## 1.19.0
- Modulo rapido più compatto e più arioso: quattro schede (Defunto, Funerale, Altro facoltativo, Annuncio) più i consensi, con spazio uniforme fra le schede e campi più stretti dentro. Suggerimenti come testo di esempio nei campi invece che su righe in più. "Cognome del marito" compare solo se si sceglie coniugata o vedova; il luogo del rosario sparisce con "nello stesso luogo del funerale". Foto con un unico pulsante grande. Niente più riquadri annidati nei facoltativi.

## 1.18.0
- Pagina "Pubblica necrologio" ottimizzata per il telefono: pulsante Pubblica sempre visibile in basso; campi con etichette lunghe uno sotto l'altro e campi affiancati allineati; pulsante grande per la foto; sezione dei facoltativi e "Mostra gli altri" come barre facili da toccare; campo del link online con lo stesso stile degli altri; bordo evidente sul campo attivo; margini ridotti.
- Su questa pagina di servizio il tema non mostra colonna laterale, titolo doppio e chat di WhatsApp.
- Elenco dei necrologi pubblicati: i primi 6, gli altri con "Mostra gli altri".

## 1.17.0
- Impostazioni: campo di ricerca in alto. Cerca in tutte le schede (etichette, spiegazioni, opzioni dei menu, nomi delle sezioni), apre le sezioni con risultati, nasconde il resto e conta i risultati. Tasto / per andare alla ricerca, Esc per chiuderla.

## 1.16.1
- Collegamento online: il passcode non è più pubblico. Sulla pagina restano il pulsante (con il link ripulito dal passcode incorporato ?pwd=) e l'ID, più la frase "Il passcode lo comunica la famiglia, oppure chiama il …". Mai nella storia, nell'immagine Facebook o nel testo del post.
- Manifesto: casella "Passcode" (spenta di default) per stamparlo sul manifesto o nell'immagine per WhatsApp, che vanno a persone scelte.
- L'email allo staff riporta passcode e link completo.

## 1.16.0
- Email di notifica in HTML (con versione solo testo): necrologio completo (foto, date, camera ardente, rosario, funerale, collegamento online, testo intero) e pulsanti chiari: Apri il necrologio, Invia su WhatsApp, Manifesto immagine e PDF, Prepara il post Facebook (se c'è il consenso), Correggi o togli dal sito. I link di stampa funzionano anche senza essere collegati.
- Stessa cornice per l'email delle condoglianze da approvare.

## 1.15.0
- QR code: nuovo disegno "Sobrio" (quadratini classici, occhi con cornice arrotondata e centro appena smussato), ora predefinito: il più serio e il più leggibile anche piccolo. Tolto "Linee orizzontali"; chi l'aveva scelto passa a "Sobrio".

## 1.14.1
- Testo del post Facebook: giorno della settimana in minuscolo dopo "Funerale:".

## 1.14.0
- Facebook, fase 1 (a mano): nel modulo rapido la casella "La famiglia acconsente anche alla pubblicazione sulla pagina Facebook". Solo con il consenso compaiono "Prepara il post Facebook" (dopo la pubblicazione e nel widget della bacheca) e il pulsante Facebook nel manifesto: immagine 4:5 (1080×1350), testo del post da copiare senza link, link con UTM (utm_source=facebook, utm_content=post) da copiare per il primo commento, collegamento a Meta Business Suite.
- Nuovo formato del manifesto "Post Facebook 4:5": senza QR (dallo schermo non si inquadra), con il nome del sito.

## 1.13.0
- Collegamento online (Zoom, YouTube, Meet, Teams…): nel modulo rapido link, ID riunione, passcode e nota. Sulla pagina un riquadro "Partecipa online" con il pulsante "Apri Zoom" e ID/passcode grandi con "Copia"; sul manifesto e nella storia una riga leggibile (Zoom · ID 812 3456 7890 · passcode 4321). L'ID di Zoom si ricava dal link se manca. Il riquadro sparisce il giorno dopo il funerale. Clic misurati (evento memoria_online).
- Controllo prima di pubblicare: link non valido, Zoom senza passcode.

## 1.12.0
- Necrologi → Importa: necrologi passati in massa da CSV (Excel) o righe incollate, con modello da scaricare, controllo riga per riga (date, doppioni, foto) prima di creare qualsiasi cosa, bozze o pubblicati, data del necrologio = data della scomparsa, foto prese da Media per nome del file o da un indirizzo https. Nessuna email.
- Widget "Necrologi" in bacheca: messaggi da approvare, necrologi e fiori del mese, funerali dei prossimi 7 giorni con link al manifesto, ultimi necrologi, pulsanti rapidi.

## 1.11.0
- QR code: 5 disegni pronti al posto di puntini/occhi separati (fluido, linee verticali, linee orizzontali, fluido con occhi tondi, quadratini morbidi con occhi a foglia), scelti anche cliccando sulle miniature dell'anteprima.
- QR in negativo (chiaro su scuro): sul piede viola del manifesto niente riquadro bianco.
- Impostazioni: tutti i pannelli partono chiusi.

## 1.10.0
- Manifesto: logo come nell'intestazione del sito (icona + scritta), preso dal logo di Divi o da Impostazioni → Manifesto: logo (SVG); la scritta prende il viola del manifesto, anche nell'immagine e nel PDF.
- Tolti lo stile classico e la scelta del simbolo (croce/rametto): il manifesto è solo lilla. I manifesti salvati con lo stile classico si riaprono in lilla.

## 1.9.0
- QR code con design personalizzabile (Impostazioni → Aspetto → Codice QR): puntini tondi, arrotondati o quadrati; occhi tondi, arrotondati o quadrati; colori; logo al centro (icona del sito o immagine scelta dalla Libreria media). Anteprima dal vivo nel pannello.
- Con il logo il QR usa la correzione d'errore più alta (H).
- Indirizzo corto dentro il QR (/?nq=123m) che rimanda alla pagina con gli utm: meno moduli, puntini più grandi, lettura più facile anche piccolo sul manifesto. I QR già stampati continuano a funzionare.
- Stesso disegno ovunque: manifesto, santini, libro, modulo rapido e QR dello staff. "Scarica solo il QR code" ora scarica un PNG 1200×1200.

## 1.8.3
- Modulo rapido: "Coniugata o vedova" con il cognome del marito ("in Bianchi" / "ved. Bianchi"). Va nel titolo e, sul manifesto, sotto il nome ("Rossi Maria" / "ved. Bianchi"). L'indirizzo della pagina resta nome-cognome-data.
- Rosario o veglia: aggiunti "Ultimo saluto" e "Cerimonia di commiato" per le cerimonie non religiose.

## 1.8.2
- Rosario o veglia: menu "Cosa si scrive" (Santo Rosario / Veglia di preghiera) che cambia l'etichetta su pagina e manifesto.

## 1.8.1
- Modulo rapido: Nome e Cognome in due campi. Il manifesto mette il cognome prima senza indovinare (De Luca, Dell'Acqua, secondi nomi). I necrologi già pubblicati vengono divisi in automatico quando si riaprono per modificarli.

## 1.8.0
- Modulo rapido: camera ardente (luogo, giorno, orari) e rosario (giorno, ora, luogo o "nello stesso luogo del funerale") in campi separati; righe del manifesto composte da sole.
- Suggerimenti dei luoghi su tutti i campi "luogo": quelli già usati più una lista di indirizzi verificati (Impostazioni → Luoghi da suggerire).
- "PDF da stampare": file PDF alla misura esatta del foglio (A4 orizzontale ecc.), al posto della stampa del browser che su Safari ignorava l'orientamento e rovinava le sfumature.
- Immagine per WhatsApp sempre verticale; niente ombre nelle esportazioni (Safari le disegnava come bande scure); fiore di sfondo più leggero.
- Età oltre 112 anni non stampata (data di nascita sbagliata); luogo del funerale con iniziale maiuscola.
- Controllo prima di pubblicare: date di camera ardente e rosario rispetto a morte e funerale, luoghi mancanti.

## 1.7.7
- Immagine per WhatsApp su iPhone (Safari): doppio passaggio per evitare immagini senza foto o con caratteri sbagliati.

## 1.7.6
- Nomi lunghi: se su una riga il nome scenderebbe sotto l'85% della dimensione normale, va su due righe bilanciate invece di rimpicciolirsi (storia: fino a tre righe).

## 1.7.5
- Storia 9:16: orari e giorno un po' più piccoli (lo spazio va ai testi).

## 1.7.4
- Link condivisi con utm: pulsante Condividi della pagina (utm_source=whatsapp o condivisione, utm_medium=social, utm_campaign=necrologi, utm_content=pulsante-condividi) e pulsante "Invia su WhatsApp" del modulo rapido (utm_content=agenzia).

## 1.7.3
- Storia 9:16: accanto alla foto, a destra, frase, nome, età e chi dà l'annuncio.

## 1.7.2
- Indirizzo dei nuovi necrologi con la data della scomparsa (es. /necrologi/giovanni-bertolino-16-12-2026/): gli omonimi non diventano più nome-cognome-2. Gli indirizzi esistenti non cambiano, così i QR già stampati continuano a funzionare.

## 1.7.1
- Manifesto: i testi crescono fino a riempire il foglio (non solo si rimpiccioliscono quando non ci stanno); nome più grande quando c'è spazio; foto più grande nell'A4 orizzontale.
- Storia 9:16: nome e frase accanto alla foto in un unico blocco, senza vuoti.

## 1.7.0
- Foto centrata sul volto: il volto viene trovato nel browser (face-api, modello Tiny Face Detector, MIT; la foto non esce dal sito) già nel modulo rapido, con anteprima dell'inquadratura. Manifesti, immagini e storie ingrandiscono e centrano il volto qualunque sia la foto; nella scheda del sito e nei santini la foto è spostata sul volto.
- Per le foto già caricate il volto viene cercato la prima volta che si apre il manifesto.
- Nel manifesto la foto si può trascinare per correggere l'inquadratura (salvata per tutte le stampe).
- Storia 9:16: corretto lo spazio vuoto tra foto e nome.

## 1.6.0
- Storia 9:16 ridisegnata: ogni momento (camera ardente, rosario, funerale) è una scheda con il giorno in un riquadro (SAB 19 DIC) e l'orario in grande; il luogo sotto. Date e orari vengono letti dalle righe del programma; se c'è solo il giorno della settimana, la data viene ricavata da quella del funerale.
- Storia senza foto: nome centrato.

## 1.5.2
- Controllo: elenchi senza pallini con Divi.

## 1.5.1
- Controllo: nomi di chiese, cimiteri e vie con le iniziali maiuscole (Santa Giulia, Cimitero Monumentale, corso Regina Margherita); spazio dopo il punto anche prima di una minuscola.

## 1.5.0
- Modulo rapido: controllo prima di pubblicare. Propone le correzioni (maiuscole nei nomi e nei luoghi, spazi e virgole, accenti scritti con l'apostrofo, orari 9,30 → 9:30, parole ripetute, maiuscola a inizio frase) e segnala le date incoerenti (morte prima della nascita, funerale passato, di domenica o lontano, giorno della settimana sbagliato, ora insolita, luogo mancante). Mostra il riepilogo di come verrà pubblicato. Nulla cambia senza conferma.
- Correttore ortografico del telefono attivo sui campi di testo.

## 1.4.2
- Storia 9:16 ridisegnata per il telefono: foto piccola accanto al nome, programma su una colonna, testi circa il 50% più grandi.

## 1.4.1
- Storia 9:16: testi più grandi, leggibili sul telefono.
- Orari nelle righe del programma: a capo più naturale.

## 1.4.0
- Manifesto in stile lilla (foto a sinistra, programma in righe: camera ardente, rosario, funerale, cremazione o sepoltura), oltre al classico.
- Formati nuovi: A4 orizzontale (tavolo firme) e storia 9:16 per i social.
- Pulsante "Immagine per WhatsApp": PNG a tutta pagina; da telefono apre la condivisione.
- In stampa: bordo bianco e piede chiaro (meno inchiostro, niente bordi storti).
- Modulo rapido: camera ardente, rosario o veglia, cremazione o sepoltura (facoltativi); compaiono anche nella scheda del sito.
- Nome sul manifesto con il cognome prima, come d'uso.

## 1.3.1 (17 dicembre 2026)

- Manifesto: "nella chiesa di…", "nel cimitero…" invece di "presso Chiesa di…".

## 1.3.0 (17 dicembre 2026)

- Editor del manifesto: tipi necrologio, partecipazione, ringraziamento, trigesimo e anniversario; formati A4, A3, 50×70 e 70×100; simbolo (nessuno, croce, rametto); lui, lei o neutro; foto, bianco e nero, QR.
- Testi proposti secondo le formule d'uso ("È mancata all'affetto dei suoi cari", "di anni", "I funerali avranno luogo…", "Si ringrazia anticipatamente…"), modificabili cliccandoci sopra e salvati nel necrologio.
- I testi si adattano da soli al foglio (nome alla larghezza, corpo all'altezza). PDF alla misura scelta per la tipografia.
- Santini: testi modificabili, le quattro copie si aggiornano insieme; frase facoltativa.

## 1.2.2 (17 dicembre 2026)

- Il ?ver= dei file di Memoria resta anche con l'opzione di SiteGround che toglie le query string: dopo un aggiornamento i browser scaricano i file nuovi.

## 1.2.1 (17 dicembre 2026)

- I file di Memoria restano fuori da minificazione e unione di SiteGround Optimizer (che li copiava senza versione: dopo un aggiornamento poteva servire lo script vecchio).
- A ogni nuova versione la cache delle pagine viene svuotata da sola.

## 1.2.0 (17 dicembre 2026)

- Misurazione: eventi per Google Tag Manager (memoria_fiore, memoria_messaggio, memoria_condividi, memoria_chiamata) e QR con utm_source manifesto, santino o qr, per contare le visite arrivate dalla carta.
- Pulsante "Condividi" sulla scheda (condivisione del telefono o WhatsApp).
- Modulo rapido: elenco dei necrologi pubblicati, modifica di testo, date, funerale e foto, "Togli dal sito" (torna in bozza).
- Stampe: manifesto A4, foglio di 4 santini, libro delle condoglianze; pronte per stampa o PDF, con QR generato sul sito e opzione foto in bianco e nero.
- Email della famiglia nel necrologio: le approvazioni dei messaggi possono andare all'agenzia, alla famiglia o a entrambe.
- Nuove impostazioni: nome e recapito dell'agenzia per le stampe, testi di stampe e condivisione.

## 1.1.0 (17 dicembre 2026)

- Colori: tavolozze pronte (Erbario, Lavanda, Salvia, Pietra, Seppia) e, per ogni colore, le varianti coerenti come campioni; il colore libero resta sotto "Altro". La tavolozza diventa "Personalizzata" se un colore non coincide.
- Dimensioni a passi sensati (titoli di 4 o 8 px, spazi di 16 px, larghezze di 20 o 40 px); i valori fuori passo vengono arrotondati.
- Diventano scelte pronte: angoli dei riquadri, inclinazione della foto, dimensione e numero delle schede, limiti di fiori, messaggi e pubblicazioni.
- Caratteri scelti da una lista curata (o quelli del tema) invece che scritti a mano.

## 1.0.0 (17 dicembre 2026)

- Prima versione: sostituisce i tre snippet "Necrologi e condoglianze online", "Inserimento rapido" e "Turnstile e approvazione via email".
- Pannello con anteprima dal vivo, esporta e importa.
- QR code generato sul sito invece che da un servizio esterno.
- Chiavi Turnstile proprie, con ripiego su quelle di Contact Form 7.
