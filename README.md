# Memoria

Necrologi online per onoranze funebri, come plugin WordPress.

- **Scheda del necrologio**: foto con cornice, nome, nascita, scomparsa, luogo, funerale, testo, riquadro con il numero da chiamare.
- **Pagina elenco** con le schede dei necrologi.
- **Lascia un fiore**: un fiore per persona al giorno, conteggio sempre aggiornato anche con la cache.
- **Messaggi di condoglianze**: sempre moderati, Cloudflare Turnstile, email con "Approva" ed "Elimina" (il link apre una conferma, quindi i controlli automatici dei link nelle email non approvano nulla).
- **Modulo rapido da telefono**: link privato con chiave, pubblica subito, poi WhatsApp e QR code per i manifesti.
- **QR code generato sul sito** (nessun servizio esterno), con utm per misurare le visite da manifesti e santini.
- **Stampe**: editor del manifesto (5 tipi, formati fino a 70×100, simbolo, testi modificabili e salvati, adattamento automatico), foglio di santini, libro delle condoglianze. Stampa o PDF dal browser.
- **Modulo rapido**: anche modifica e ritiro dei necrologi dal telefono.
- **Misurazione**: eventi `memoria_fiore`, `memoria_messaggio`, `memoria_condividi`, `memoria_chiamata` nel dataLayer di Google Tag Manager.
- **Pannello** in Necrologi › Impostazioni: colori (oklch), caratteri, impaginazione, cornice e tono della foto, pulsanti, elenco, testi, funzioni, contatti, anti-spam, modulo rapido. Anteprima dal vivo (scheda, elenco, elenco vuoto; computer e telefono). Esporta e importa le impostazioni tra siti.

## Shortcode

- `[necrologi_testa][necrologi]`: pagina elenco (titolo e introduzione, poi le schede).
- `[necrologio_rapido]`: modulo rapido (la pagina va impostata in Modulo rapido; resta fuori da Google e dalla cache).

## Aggiornamenti

Ogni release con l'allegato `memoria.zip` compare in Bacheca › Aggiornamenti.
Per pubblicarne una basta alzare la versione in `memoria.php` (intestazione e `MEMORIA_VERSION`) e fare push su `main`: la GitHub Action crea tag, zip e release.

Disattivare gli aggiornamenti: `define( 'MEMORIA_DISABLE_UPDATES', true );` in `wp-config.php`.

## Compatibilità

- Tipo di contenuto `necrologio` e campi `_ntsdm_*`: gli stessi degli snippet usati in precedenza, nessuna migrazione dei dati.
- Temi: adattamento automatico per Divi; per gli altri temi nasconde intestazione e meta standard.
- Cache: svuota SiteGround, WP Rocket, LiteSpeed, W3 Total Cache e WP Super Cache quando serve.
- SEO: Rank Math, Yoast e robots di WordPress.
- Librerie incluse: qrcode-generator (MIT) per i QR, html-to-image 1.11.13 (MIT, `assets/html-to-image.LICENSE`) per le immagini WhatsApp e social.
- face-api 1.7.15 di Vladimir Mandic (MIT, `assets/vendor/face-api.LICENSE`) con il modello Tiny Face Detector, per centrare le foto sul volto. Caricato solo quando serve.
