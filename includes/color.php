<?php
/**
 * Colori: i valori si salvano in oklch(); qui la conversione in esadecimale
 * per le email (molti client di posta non leggono oklch) e per il selettore colore.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Accetta "oklch(L% C H)", "oklch(L% C H / A)" o "#rrggbb". Restituisce array(L 0-1, C, H, A) o null.
 */
function memoria_parse_oklch( $s ) {
	$s = trim( strtolower( (string) $s ) );
	if ( preg_match( '/^oklch\(\s*([\d.]+)(%?)\s+([\d.]+)\s+([\d.]+)(?:deg)?\s*(?:\/\s*([\d.]+)(%?))?\s*\)$/', $s, $m ) ) {
		$l = (float) $m[1];
		$l = $m[2] ? $l / 100 : $l;
		$a = isset( $m[5] ) && '' !== $m[5] ? ( ! empty( $m[6] ) ? (float) $m[5] / 100 : (float) $m[5] ) : 1.0;
		return array( $l, (float) $m[3], (float) $m[4], $a );
	}
	if ( preg_match( '/^#([0-9a-f]{6})$/', $s, $m ) ) {
		return memoria_hex_to_oklch_arr( $m[1] );
	}
	return null;
}

function memoria_oklch_to_rgb( $l, $c, $h ) {
	$hr = deg2rad( $h );
	$a  = $c * cos( $hr );
	$b  = $c * sin( $hr );
	$l_ = $l + 0.3963377774 * $a + 0.2158037573 * $b;
	$m_ = $l - 0.1055613458 * $a - 0.0638541728 * $b;
	$s_ = $l - 0.0894841775 * $a - 1.2914855480 * $b;
	$l3 = $l_ * $l_ * $l_;
	$m3 = $m_ * $m_ * $m_;
	$s3 = $s_ * $s_ * $s_;
	$lin = array(
		4.0767416621 * $l3 - 3.3077115913 * $m3 + 0.2309699292 * $s3,
		-1.2684380046 * $l3 + 2.6097574011 * $m3 - 0.3413193965 * $s3,
		-0.0041960863 * $l3 - 0.7034186147 * $m3 + 1.7076147010 * $s3,
	);
	$out = array();
	foreach ( $lin as $v ) {
		$v     = $v <= 0.0031308 ? 12.92 * $v : 1.055 * pow( max( $v, 0 ), 1 / 2.4 ) - 0.055;
		$out[] = (int) round( max( 0, min( 1, $v ) ) * 255 );
	}
	return $out;
}

function memoria_hex_to_oklch_arr( $hex ) {
	$rgb = array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	$lin = array();
	foreach ( $rgb as $v ) {
		$v     = $v / 255;
		$lin[] = $v <= 0.04045 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
	}
	$l = pow( 0.4122214708 * $lin[0] + 0.5363325363 * $lin[1] + 0.0514459929 * $lin[2], 1 / 3 );
	$m = pow( 0.2119034982 * $lin[0] + 0.6806995451 * $lin[1] + 0.1073969566 * $lin[2], 1 / 3 );
	$s = pow( 0.0883024619 * $lin[0] + 0.2817188376 * $lin[1] + 0.6299787005 * $lin[2], 1 / 3 );
	$L = 0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s;
	$a = 1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s;
	$b = 0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s;
	$C = sqrt( $a * $a + $b * $b );
	$H = rad2deg( atan2( $b, $a ) );
	if ( $H < 0 ) {
		$H += 360;
	}
	return array( $L, $C, $H, 1.0 );
}

/** Colore in esadecimale (#rrggbb), ignorando la trasparenza. */
function memoria_hex( $s, $fallback = '#333333' ) {
	$p = memoria_parse_oklch( $s );
	if ( ! $p ) {
		return $fallback;
	}
	$rgb = memoria_oklch_to_rgb( $p[0], $p[1], $p[2] );
	return sprintf( '#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2] );
}

/** Normalizza un colore inserito nel pannello: oklch() valido, #hex convertito in oklch, altrimenti null. */
function memoria_sanitize_color( $s ) {
	$s = trim( (string) $s );
	if ( preg_match( '/^#[0-9a-fA-F]{6}$/', $s ) ) {
		$p = memoria_hex_to_oklch_arr( substr( strtolower( $s ), 1 ) );
		return sprintf( 'oklch(%s%% %s %s)', round( $p[0] * 100, 1 ), round( $p[1], 3 ), round( $p[2], 1 ) );
	}
	return memoria_parse_oklch( $s ) ? strtolower( preg_replace( '/\s+/', ' ', $s ) ) : null;
}
