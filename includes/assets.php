<?php
defined( 'ABSPATH' ) || exit;

/** Le impostazioni dell'aspetto diventano variabili CSS. */
function memoria_css_vars() {
	$o    = memoria_all();
	$cols = array( '4-8' => 'minmax(0,4fr) minmax(0,8fr)', '5-7' => 'minmax(0,5fr) minmax(0,7fr)', '6-6' => 'minmax(0,1fr) minmax(0,1fr)' );
	$r    = array( 'pillola' => '999px', 'arrotondato' => '10px', 'squadrato' => '2px', 'misto' => '2px' );
	$fl   = array( 'pillola' => '999px', 'arrotondato' => '10px', 'squadrato' => '2px', 'misto' => '999px' );
	$v    = array(
		'paper'      => $o['c_paper'],
		'card'       => $o['c_card'],
		'ink'        => $o['c_ink'],
		'muted'      => $o['c_muted'],
		'rule'       => $o['c_rule'],
		'acc'        => $o['c_accent'],
		'btn-text'   => $o['c_btn_text'],
		'photo-bg'   => $o['c_photo_bg'],
		'mount'      => $o['c_mount'],
		'petal'      => $o['c_petal'],
		'petal-edge' => $o['c_petal_edge'],
		'eye'        => $o['c_eye'],
		'stem'       => $o['c_stem'],
		'fh'         => memoria_font( $o['f_head'], 'serif' ),
		'fb'         => memoria_font( $o['f_body'], 'sans-serif' ),
		'fh-w'       => (int) $o['f_head_w'],
		's-name'     => (int) $o['s_name'] . 'px',
		's-name-m'   => (int) $o['s_name_m'] . 'px',
		's-text'     => (int) $o['s_text'] . 'px',
		's-body'     => (int) $o['s_body'] . 'px',
		's-list'     => (int) $o['s_list_title'] . 'px',
		'max'        => (int) $o['max_w'] . 'px',
		'gap'        => (int) $o['gap'] . 'px',
		'pad'        => (int) $o['pad_top'] . 'px',
		'radius'     => (int) $o['radius'] . 'px',
		'ratio'      => $o['ratio'],
		'photo-w'    => (int) $o['photo_w'] . 'px',
		'rot'        => (float) $o['rotate'] . 'deg',
		'card-photo' => (int) $o['card_photo_w'] . 'px',
		'list-min'   => (int) $o['list_min'] . 'px',
		'cols'       => $cols[ $o['cols'] ] ?? $cols['5-7'],
		'btn-r'      => $r[ $o['btn_shape'] ] ?? '2px',
		'fl-r'       => $fl[ $o['btn_shape'] ] ?? '999px',
	);
	$css = '';
	foreach ( $v as $k => $val ) {
		$css .= '--m-' . $k . ':' . $val . ';';
	}
	return 'body.single-' . MEMORIA_CPT . ',.memoria-scope{' . $css . '}';
}

/** Nome di font ripulito per il CSS. */
function memoria_font( $s, $generic ) {
	$parts = array();
	foreach ( explode( ',', (string) $s ) as $p ) {
		$p = trim( preg_replace( '/[^A-Za-z0-9 \-]/', '', $p ) );
		if ( '' === $p ) {
			continue;
		}
		$parts[] = in_array( strtolower( $p ), array( 'serif', 'sans-serif', 'system-ui', 'monospace', 'cursive', 'inherit' ), true ) || false === strpos( $p, ' ' ) ? $p : '"' . $p . '"';
	}
	return $parts ? implode( ',', $parts ) : $generic;
}

/** URL di Google Fonts per i due caratteri (primo nome di ciascuno). */
function memoria_google_fonts_url() {
	$fam = array();
	foreach ( array( 'f_head', 'f_body' ) as $k ) {
		$first = trim( preg_replace( '/[^A-Za-z0-9 ]/', '', explode( ',', (string) memoria_opt( $k ) )[0] ) );
		if ( $first && ! in_array( strtolower( $first ), array( 'serif', 'sans-serif', 'system-ui', 'georgia', 'arial', 'helvetica', 'inherit' ), true ) ) {
			$fam[ $first ] = 'family=' . str_replace( ' ', '+', $first ) . ':ital,wght@0,300..700;1,400';
		}
	}
	return $fam ? 'https://fonts.googleapis.com/css2?' . implode( '&', $fam ) . '&display=swap' : '';
}

/** Classi che applicano le scelte di impaginazione. */
function memoria_root_classes() {
	$o = memoria_all();
	$c = array(
		'memoria-scope',
		'm-layout-' . $o['layout'],
		'm-frame-' . $o['frame'],
		'm-filter-' . $o['filter'],
		'm-kick-' . $o['kicker_case'],
		'm-call-' . $o['btn_call'],
	);
	if ( $o['sticky'] ) {
		$c[] = 'm-sticky';
	}
	if ( $o['mhead'] ) {
		$c[] = 'm-mhead';
	}
	return implode( ' ', $c );
}

function memoria_theme_is_divi() {
	$c = memoria_opt( 'theme_compat' );
	if ( 'divi' === $c ) {
		return true;
	}
	if ( 'nessuno' === $c ) {
		return false;
	}
	return 'divi' === strtolower( get_template() ) || function_exists( 'et_setup_theme' );
}

/** CSS che adatta la pagina del tema alla scheda (barra laterale, meta, sfondo). */
function memoria_theme_css() {
	$cpt  = MEMORIA_CPT;
	$list = (int) memoria_opt( 'list_page' );
	$css  = "body.single-{$cpt}{background:var(--m-paper)}";
	if ( memoria_theme_is_divi() ) {
		$css .= "body.single-{$cpt} #main-content" . ( $list ? ",body.page-id-{$list} #main-content" : '' ) . '{background:var(--m-paper)!important}'
			. "body.single-{$cpt} #main-content .container:before{display:none}"
			. "body.single-{$cpt} #sidebar,body.single-{$cpt} .et_post_meta_wrapper:first-child,body.single-{$cpt} .post-meta,body.single-{$cpt} .reply-container,body.single-{$cpt} .comment_avatar{display:none!important}"
			. "body.single-{$cpt} #left-area{width:100%!important;max-width:var(--m-max);padding:0!important;margin:0 auto;float:none}"
			. "body.single-{$cpt} article.{$cpt}{margin:0!important;padding:0!important}"
			. "body.single-{$cpt} .entry-content{padding:0!important;margin:0!important}"
			. "@media (max-width:980px){body.single-{$cpt} #left-area,body.single-{$cpt} #comment-wrap{padding-left:0!important;padding-right:0!important}}";
	} else {
		$css .= "body.single-{$cpt} .entry-header,body.single-{$cpt} .post-thumbnail,body.single-{$cpt} .entry-meta,body.single-{$cpt} .entry-footer,body.single-{$cpt} .comment-author .avatar{display:none}";
	}
	return $css;
}

function memoria_needs_assets() {
	if ( is_singular( MEMORIA_CPT ) ) {
		return true;
	}
	if ( is_singular() ) {
		$p = get_post();
		if ( $p && ( has_shortcode( $p->post_content, 'necrologi' ) || has_shortcode( $p->post_content, 'necrologi_testa' ) || (int) memoria_opt( 'list_page' ) === (int) $p->ID ) ) {
			return true;
		}
	}
	return false;
}

function memoria_enqueue() {
	wp_enqueue_style( 'memoria', MEMORIA_URL . 'assets/memoria.css', array(), MEMORIA_VERSION );
	wp_add_inline_style( 'memoria', memoria_css_vars() . memoria_theme_css() . (string) memoria_opt( 'custom_css' ) );
	if ( memoria_opt( 'f_google' ) && ( $g = memoria_google_fonts_url() ) ) {
		wp_enqueue_style( 'memoria-fonts', $g, array(), null );
	}
	wp_enqueue_script( 'memoria', MEMORIA_URL . 'assets/memoria.js', array(), MEMORIA_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script( 'memoria', 'memoriaCfg', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'track' => (bool) memoria_opt( 'track' ),
		't'    => array(
			'zero' => memoria_t( 't_fl_zero' ),
			'one'  => memoria_t( 't_fl_one' ),
			'many' => memoria_t( 't_fl_many' ),
			'done' => memoria_t( 't_fl_done' ),
		),
	) );
	if ( is_singular( MEMORIA_CPT ) && memoria_opt( 'on_qr' ) && current_user_can( 'edit_posts' ) ) {
		wp_enqueue_script( 'memoria-qr', MEMORIA_URL . 'assets/qrcode.js', array(), '2.0.4', true );
	}
}

add_action( 'wp_enqueue_scripts', function () {
	if ( memoria_needs_assets() ) {
		memoria_enqueue();
	}
} );

add_filter( 'body_class', function ( $c ) {
	if ( is_singular( MEMORIA_CPT ) ) {
		$c[] = 'memoria-msgs-' . ( '1' === (string) memoria_opt( 'msg_cols' ) ? '1' : '2' );
		if ( ! memoria_opt( 'on_msgs' ) ) {
			$c[] = 'memoria-no-msgs';
		}
	}
	return $c;
} );

/*
 * SiteGround Optimizer copia gli script in file minificati senza versione:
 * dopo un aggiornamento i visitatori potrebbero ricevere la copia vecchia.
 * I file di Memoria sono piccoli: restano fuori da minificazione, unione e
 * rimozione delle query string, così vale il ?ver= di WordPress.
 */
$memoria_sgo_exclude = function ( $list ) {
	return array_merge( (array) $list, array( 'memoria', 'memoria-qr', 'memoria-turnstile', 'memoria-fonts' ) );
};
foreach ( array( 'sgo_js_minify_exclude', 'sgo_javascript_combine_exclude', 'sgo_js_async_exclude', 'sgo_css_minify_exclude', 'sgo_css_combine_exclude', 'sgo_rqs_exclude' ) as $memoria_f ) {
	add_filter( $memoria_f, $memoria_sgo_exclude );
}

// Nuova versione installata: svuota la cache delle pagine (anche quella di SiteGround).
add_action( 'init', function () {
	if ( get_option( 'memoria_version' ) === MEMORIA_VERSION ) {
		return;
	}
	update_option( 'memoria_version', MEMORIA_VERSION, true );
	if ( function_exists( 'sg_cachepress_purge_everything' ) ) {
		sg_cachepress_purge_everything();
	} elseif ( function_exists( 'sg_cachepress_purge_cache' ) ) {
		sg_cachepress_purge_cache();
	}
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}
	do_action( 'litespeed_purge_all' );
}, 20 );
