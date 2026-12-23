<?php
/**
 * Logo with white lettering (preset `brand.logo_white_text`).
 *
 * Made once from the uploaded logo: near-black, colourless pixels become white,
 * colours (the green mark) stay, and the empty margin around the logo is cut
 * off, so it shows larger at the same menu-bar height. The upload is not changed.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

/**
 * @param int $id Logo attachment.
 * @return array|null URL, width, height; null when it cannot be made (the original is used).
 */
function bagus_white_text_logo( $id ) {
	$file = $id ? (string) get_attached_file( $id ) : '';
	if ( '' === $file || ! is_readable( $file ) ) {
		return null;
	}
	$up   = wp_get_upload_dir();
	$name = 'bagus-logo/' . $id . '-' . substr( md5( $file . filemtime( $file ) ), 0, 10 ) . '-white.png';
	$dest = $up['basedir'] . '/' . $name;
	if ( ! file_exists( $dest ) ) {
		$failed = 'bagus_logo_fail_' . md5( $name );
		if ( get_transient( $failed ) ) {
			return null;
		}
		if ( ! wp_mkdir_p( dirname( $dest ) ) || ! bagus_make_white_text_logo( $file, $dest ) ) {
			set_transient( $failed, 1, DAY_IN_SECONDS );
			return null;
		}
	}
	$size = getimagesize( $dest );
	return $size ? array( set_url_scheme( $up['baseurl'] . '/' . $name ), $size[0], $size[1] ) : null;
}

/**
 * @param string $file Source image.
 * @param string $dest PNG to write.
 * @return bool
 */
function bagus_make_white_text_logo( $file, $dest ) {
	if ( ! function_exists( 'imagecreatefromstring' ) || ! function_exists( 'imagepng' ) ) {
		return false;
	}
	$info = getimagesize( $file );
	if ( ! $info || $info[0] * $info[1] > 6000000 ) {
		return false;
	}
	$im = @imagecreatefromstring( (string) file_get_contents( $file ) ); // phpcs:ignore
	if ( ! $im ) {
		return false;
	}
	imagepalettetotruecolor( $im );
	imagealphablending( $im, false );
	imagesavealpha( $im, true );
	if ( $info[1] > 400 ) { // Plenty for a menu bar on sharp screens.
		$small = imagescale( $im, (int) round( $info[0] * 400 / $info[1] ), 400 );
		if ( $small ) {
			$im = $small;
			imagealphablending( $im, false );
			imagesavealpha( $im, true );
		}
	}
	$w = imagesx( $im );
	$h = imagesy( $im );
	if ( ( imagecolorat( $im, 0, 0 ) >> 24 & 127 ) < 100 ) {
		return false; // No transparent background: white letters could vanish into it.
	}
	$x1 = $w;
	$y1 = $h;
	$x2 = -1;
	$y2 = -1;
	for ( $y = 0; $y < $h; $y++ ) {
		for ( $x = 0; $x < $w; $x++ ) {
			$c = imagecolorat( $im, $x, $y );
			$a = $c >> 24 & 127;
			if ( $a > 120 ) {
				continue;
			}
			$x1 = min( $x1, $x );
			$x2 = max( $x2, $x );
			$y1 = min( $y1, $y );
			$y2 = max( $y2, $y );
			$rgb = array( $c >> 16 & 255, $c >> 8 & 255, $c & 255 );
			if ( max( $rgb ) < 90 && max( $rgb ) - min( $rgb ) < 32 ) {
				imagesetpixel( $im, $x, $y, $a << 24 | 0xFFFFFF );
			}
		}
	}
	if ( $x2 < $x1 ) {
		return false;
	}
	$out = imagecrop( $im, array( 'x' => $x1, 'y' => $y1, 'width' => $x2 - $x1 + 1, 'height' => $y2 - $y1 + 1 ) );
	if ( ! $out ) {
		return false;
	}
	imagesavealpha( $out, true );
	return imagepng( $out, $dest, 9 );
}
