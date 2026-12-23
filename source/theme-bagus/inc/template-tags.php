<?php
/**
 * Template helpers.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Resolve an image (attachment ID or URL) to src/srcset/width/height.
 * URLs that belong to the media library are mapped back to their attachment
 * so WordPress can serve responsive srcset + modern formats.
 *
 * @param int|string $image ID or URL.
 * @param string     $size  Image size.
 * @return array{src:string,srcset:string,width:int,height:int,id:int}
 */
function bagus_image_attrs( $image, $size = 'large' ) {
	$out = array( 'src' => '', 'srcset' => '', 'width' => 0, 'height' => 0, 'id' => 0 );
	if ( ! $image ) {
		return $out;
	}

	$id = 0;
	if ( is_numeric( $image ) ) {
		$id = (int) $image;
	} else {
		static $map = null;
		$out['src'] = $image;
		if ( null === $map ) {
			$map = get_transient( 'bagus_img_map2' );
			$map = is_array( $map ) ? $map : array();
		}
		if ( array_key_exists( $image, $map ) ) {
			$id = (int) $map[ $image ];
		} else {
			// One lookup per URL, persisted once at shutdown (avoids a DB write per image).
			$id            = bagus_attachment_id_from_url( $image );
			$map[ $image ] = $id;
			if ( ! has_action( 'shutdown', 'bagus_save_img_map' ) ) {
				add_action( 'shutdown', 'bagus_save_img_map' );
			}
			$GLOBALS['bagus_img_map2'] = $map;
		}
	}

	if ( $id ) {
		$src = wp_get_attachment_image_src( $id, $size );
		if ( $src ) {
			$out['id']     = $id;
			$out['src']    = $src[0];
			$out['width']  = (int) $src[1];
			$out['height'] = (int) $src[2];
			$out['srcset'] = (string) wp_get_attachment_image_srcset( $id, $size );
		}
	}
	return $out;
}

/**
 * Attachment ID for an upload URL, also when the URL points at another host
 * with the same uploads path (live ↔ dev copy), at a resized copy
 * (photo-1536x1024.jpg) or at the original of a "-scaled" image.
 */
function bagus_attachment_id_from_url( $url ) {
	$url   = (string) $url;
	$up    = wp_get_upload_dir();
	$base  = (string) $up['baseurl'];
	$bpath = (string) wp_parse_url( $base, PHP_URL_PATH );
	$path  = (string) wp_parse_url( $url, PHP_URL_PATH );
	if ( '' === $path || '' === $bpath || 0 !== strpos( $path, $bpath . '/' ) ) {
		return 0;
	}
	$local = $base . substr( $path, strlen( $bpath ) );
	$tries = array( $local );
	$plain = preg_replace( '/-\d+x\d+(\.\w+)$/', '$1', $local );
	$tries[] = $plain;
	$tries[] = preg_replace( '/(\.\w+)$/', '-scaled$1', $plain );
	foreach ( array_unique( $tries ) as $try ) {
		$id = (int) attachment_url_to_postid( $try );
		if ( $id ) {
			return $id;
		}
	}
	return 0;
}

/**
 * Content images without an attachment class (pages built by the converter,
 * pasted URLs): find the attachment and add width/height + srcset/sizes so
 * phones download a small copy instead of the full-size photo.
 */
add_filter(
	'wp_content_img_tag',
	function ( $img, $context, $attachment_id ) {
		if ( preg_match( '#\ssrc="[^"]*(placeholder\.png|/elementor/assets/|/wp-content/plugins/[^"]*/images/|/core/modules/[^"]*/images/)[^"]*"#i', $img ) ) {
			return ''; // Elementor's empty-image placeholder (also 404 once Elementor is removed).
		}
		if ( $attachment_id || false !== strpos( $img, ' srcset=' ) || ! preg_match( '/\ssrc="([^"]+)"/', $img, $m ) ) {
			return $img;
		}
		$a = bagus_image_attrs( html_entity_decode( $m[1] ), 'large' );
		if ( ! $a['id'] ) {
			return $img;
		}
		$attrs = ' src="' . esc_url( $a['src'] ) . '"';
		if ( $a['srcset'] ) {
			$attrs .= ' srcset="' . esc_attr( $a['srcset'] ) . '" sizes="(min-width: 1024px) 50vw, 100vw"';
		}
		if ( $a['width'] && false === strpos( $img, ' width=' ) ) {
			$attrs .= ' width="' . (int) $a['width'] . '" height="' . (int) $a['height'] . '"';
		}
		if ( false === strpos( $img, ' loading=' ) && false === strpos( $img, 'fetchpriority' ) ) {
			$attrs .= ' loading="lazy"';
		}
		return str_replace( $m[0], $attrs, $img );
	},
	10,
	3
);

/** Persist the URL → attachment map collected during the request. */
function bagus_save_img_map() {
	if ( isset( $GLOBALS['bagus_img_map2'] ) ) {
		set_transient( 'bagus_img_map2', $GLOBALS['bagus_img_map2'], WEEK_IN_SECONDS );
	}
}

/**
 * Output a responsive <img>. Lazy by default; pass ['loading'=>'eager','fetchpriority'=>'high'] for the LCP image.
 *
 * @param int|string $image Image ID or URL.
 * @param string     $alt   Alt text.
 * @param array      $attrs Extra attributes (class, sizes, loading, fetchpriority, width, height).
 * @param string     $size  Image size.
 * @return string
 */
function bagus_img( $image, $alt = '', $attrs = array(), $size = 'large' ) {
	$img = bagus_image_attrs( $image, $size );
	if ( ! $img['src'] ) {
		return '';
	}
	if ( $img['id'] && '' === $alt ) {
		$alt = (string) get_post_meta( $img['id'], '_wp_attachment_image_alt', true );
	}
	$attrs = array_merge(
		array(
			'loading'  => 'lazy',
			'decoding' => 'async',
			'sizes'    => '(min-width: 1024px) 50vw, 100vw',
		),
		$attrs
	);
	if ( 'eager' === $attrs['loading'] ) {
		unset( $attrs['loading'] );
	}
	if ( $img['width'] && empty( $attrs['width'] ) ) {
		$attrs['width']  = $img['width'];
		$attrs['height'] = $img['height'];
	}
	if ( ! $img['srcset'] ) {
		unset( $attrs['sizes'] );
	}

	$html = '<img src="' . esc_url( $img['src'] ) . '" alt="' . esc_attr( $alt ) . '"';
	if ( $img['srcset'] ) {
		$html .= ' srcset="' . esc_attr( $img['srcset'] ) . '"';
	}
	foreach ( $attrs as $k => $v ) {
		if ( '' === $v || null === $v ) {
			continue;
		}
		$html .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
	}
	return $html . '>';
}

/**
 * Is a URL external to this site?
 *
 * @param string $url URL.
 * @return bool
 */
function bagus_is_external( $url ) {
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! $host ) {
		return false;
	}
	$home = wp_parse_url( home_url(), PHP_URL_HOST );
	return strtolower( preg_replace( '/^www\./', '', $host ) ) !== strtolower( preg_replace( '/^www\./', '', (string) $home ) );
}

/**
 * Link attributes: external links open in a new tab with rel="noopener".
 *
 * @param string $url URL.
 * @return string
 */
function bagus_link_attrs( $url ) {
	$attr = ' href="' . esc_url( $url ) . '"';
	if ( bagus_is_external( $url ) ) {
		$attr .= ' target="_blank" rel="noopener"';
	}
	return $attr;
}

/**
 * Button markup.
 *
 * @param string $label Label.
 * @param string $url   URL.
 * @param string $style primary|ghost|light|link.
 * @param string $icon  Optional icon key.
 * @param array  $extra Extra attributes.
 * @return string
 */
function bagus_button( $label, $url, $style = 'primary', $icon = '', $extra = array() ) {
	$class = 'btn btn--' . $style . ( isset( $extra['class'] ) ? ' ' . $extra['class'] : '' );
	unset( $extra['class'] );
	$attrs = '';
	foreach ( $extra as $k => $v ) {
		$attrs .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
	}
	$inner = ( $icon ? bagus_icon( $icon ) : '' ) . '<span>' . esc_html( $label ) . '</span>';
	if ( 'link' === $style ) {
		$inner .= bagus_icon( 'arrow-right' );
	}
	return '<a class="' . esc_attr( $class ) . '"' . bagus_link_attrs( $url ) . $attrs . ' data-magnetic>' . $inner . '</a>';
}

/**
 * Site logo (Customizer logo → preset logo → text).
 *
 * @param string $context header|footer.
 */
function bagus_logo( $context = 'header' ) {
	$brand = bagus_data( 'brand' );
	$name  = $brand['name'] ? $brand['name'] : get_bloginfo( 'name' );
	echo '<a class="brand brand--' . esc_attr( $context ) . '" href="' . esc_url( home_url( '/' ) ) . '" rel="home" aria-label="' . esc_attr( $name ) . '">';
	$logo_id = get_theme_mod( 'custom_logo' );
	// An outdated logo still set under Site Identity gives way to the preset's new one; any other upload wins.
	if ( $logo_id && ! empty( $brand['logo_replaces'] ) && 0 === strpos( wp_basename( (string) get_attached_file( (int) $logo_id ) ), $brand['logo_replaces'] ) ) {
		$logo_id = 0;
	}
	$white = ! empty( $brand['logo_white_text'] ) ? bagus_white_text_logo( $logo_id ? (int) $logo_id : bagus_attachment_id_from_url( $brand['logo'] ?? '' ) ) : null;
	if ( $white ) {
		printf( '<img src="%1$s" alt="%2$s" class="brand__img" decoding="async" width="%3$d" height="%4$d">', esc_url( $white[0] ), esc_attr( $brand['logo_alt'] ?? $name ), (int) $white[1], (int) $white[2] );
	} elseif ( $logo_id ) {
		echo bagus_img( (int) $logo_id, $brand['logo_alt'] ?? $name, array( 'loading' => 'eager', 'sizes' => max( 160, absint( get_theme_mod( 'bagus_logo_w', 0 ) ) ) . 'px', 'class' => 'brand__img' ), 'medium' ); // phpcs:ignore
	} elseif ( ! empty( $brand['logo'] ) ) {
		list( $w, $h ) = $brand['logo_size'] ?? array( 254, 150 );
		echo bagus_img( $brand['logo'], $brand['logo_alt'] ?? $name, array( 'loading' => 'eager', 'sizes' => max( 160, absint( get_theme_mod( 'bagus_logo_w', 0 ) ) ) . 'px', 'class' => 'brand__img', 'width' => $w, 'height' => $h ), 'medium' ); // phpcs:ignore
	} else {
		echo '<span class="brand__text">' . esc_html( $name ) . '</span>';
	}
	echo '</a>';
}

/**
 * Section heading helper.
 *
 * @param string $kicker Small text above.
 * @param string $title  Heading.
 * @param string $tag    Heading tag.
 * @param string $id     Heading id (for aria-labelledby).
 * @param string $align  start|center.
 */
function bagus_heading( $kicker, $title, $tag = 'h2', $id = '', $align = 'start' ) {
	echo '<header class="sec-head sec-head--' . esc_attr( $align ) . '">';
	if ( $kicker ) {
		echo '<p class="kicker" data-reveal="fade">' . esc_html( $kicker ) . '</p>';
	}
	printf(
		'<%1$s class="sec-title"%2$s data-split>%3$s</%1$s>',
		tag_escape( $tag ),
		$id ? ' id="' . esc_attr( $id ) . '"' : '',
		esc_html( $title )
	);
	echo '</header>';
}

/**
 * Swipe carousel wrapper (scroll-snap track + controls), see assets/js/carousel.js.
 *
 * @param string   $label    Accessible name.
 * @param string[] $slides   Slide inner HTML (already escaped).
 * @param array    $opts     variant (cards|media|full), autoplay (ms), class.
 */
function bagus_carousel( $label, $slides, $opts = array() ) {
	$opts  = array_merge( array( 'variant' => 'cards', 'autoplay' => 0, 'class' => '', 'lightbox' => false, 'progress' => false ), $opts );
	$total = count( $slides );
	if ( ! $total ) {
		return;
	}
	printf(
		'<section class="carousel carousel--%1$s %2$s" aria-roledescription="carousel" aria-label="%3$s"%4$s%5$s>',
		esc_attr( $opts['variant'] ),
		esc_attr( $opts['class'] ),
		esc_attr( $label ),
		$opts['autoplay'] ? ' data-autoplay="' . absint( $opts['autoplay'] ) . '"' : '',
		$opts['lightbox'] ? ' data-lightbox' : ''
	);
	if ( $total > 1 ) {
		echo '<div class="carousel__controls">';
		echo '<button type="button" class="carousel__btn" data-direction="previous" aria-label="' . esc_attr__( 'Previous slide', 'bagus' ) . '">' . bagus_icon( 'arrow-left' ) . '</button>'; // phpcs:ignore
		echo '<button type="button" class="carousel__btn" data-direction="next" aria-label="' . esc_attr__( 'Next slide', 'bagus' ) . '">' . bagus_icon( 'arrow-right' ) . '</button>'; // phpcs:ignore
		echo '</div>';
	}
	echo '<div class="carousel__track" tabindex="0" role="group" aria-label="' . esc_attr__( 'Slides', 'bagus' ) . '">';
	foreach ( $slides as $i => $html ) {
		if ( $i && 'media' === $opts['variant'] ) {
			// Browsers fetch lazy pictures far outside the track; these wait for assets/js/lib/carousel.js.
			$html = str_replace( array( '<img src="', ' srcset="' ), array( '<img data-src="', ' data-srcset="' ), $html );
		}
		/* translators: 1: slide number, 2: total slides */
		$pos = sprintf( __( '%1$d of %2$d', 'bagus' ), $i + 1, $total );
		/* translators: %d: slide number */
		$marker = sprintf( __( 'Go to slide %d', 'bagus' ), $i + 1 );
		echo '<div class="carousel__slide" role="group" aria-roledescription="slide" aria-label="' . esc_attr( $pos ) . '" data-marker-name="' . esc_attr( $marker ) . '">' . $html . '</div>'; // phpcs:ignore
	}
	echo '</div>';
	if ( $total > 1 && $opts['progress'] ) {
		echo '<div class="carousel__progress" aria-hidden="true"><span></span></div>';
	}
	if ( $total > 1 ) {
		echo '<p class="sr-only" role="status" aria-live="polite"></p>';
		echo '<nav class="carousel__markers" aria-label="' . esc_attr__( 'Choose a slide', 'bagus' ) . '"></nav>';
	}
	echo '</section>';
}

/** Posted-on meta. */
function bagus_posted_on() {
	printf(
		'<time class="entry-date" datetime="%1$s">%2$s</time>',
		esc_attr( get_the_date( DATE_W3C ) ),
		esc_html( get_the_date() )
	);
}

/** Breadcrumbs: the theme's own on every site (schema in inc/seo.php when no SEO plugin). */
function bagus_breadcrumbs() {
	if ( is_front_page() ) {
		return;
	}
	// Always the theme's own trail (Home / Page), so every site looks the same; an SEO
	// plugin's breadcrumb setting still gives its own schema.
	$items = bagus_breadcrumb_items();
	echo '<nav class="crumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'bagus' ) . '"><ol>';
	$last = count( $items ) - 1;
	foreach ( $items as $i => $item ) {
		if ( $i === $last ) {
			echo '<li aria-current="page">' . esc_html( $item['name'] ) . '</li>';
		} else {
			echo '<li><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a></li>';
		}
	}
	echo '</ol></nav>';
}

/**
 * Breadcrumb trail as data (used for markup and JSON-LD).
 *
 * @return array<int,array{name:string,url:string}>
 */
function bagus_breadcrumb_items() {
	$items = array( array( 'name' => __( 'Home', 'bagus' ), 'url' => home_url( '/' ) ) );
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( 'post' === $post->post_type && get_option( 'page_for_posts' ) ) {
			$items[] = array( 'name' => get_the_title( get_option( 'page_for_posts' ) ), 'url' => get_permalink( get_option( 'page_for_posts' ) ) );
		}
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor ) {
			$items[] = array( 'name' => get_the_title( $ancestor ), 'url' => get_permalink( $ancestor ) );
		}
		$items[] = array( 'name' => get_the_title( $post ), 'url' => get_permalink( $post ) );
	} elseif ( is_home() ) {
		$items[] = array( 'name' => single_post_title( '', false ), 'url' => get_permalink( get_option( 'page_for_posts' ) ) );
	} elseif ( is_archive() ) {
		$items[] = array( 'name' => wp_strip_all_tags( get_the_archive_title() ), 'url' => '' );
	} elseif ( is_search() ) {
		/* translators: %s: search query */
		$items[] = array( 'name' => sprintf( __( 'Search: %s', 'bagus' ), get_search_query() ), 'url' => '' );
	} elseif ( is_404() ) {
		$items[] = array( 'name' => __( 'Page not found', 'bagus' ), 'url' => '' );
	}
	return $items;
}

/**
 * Split a post's blocks: a leading Gallery block with the "Page hero slideshow"
 * style becomes the page hero; everything else is rendered as content.
 *
 * @param int|WP_Post|null $post Post.
 * @return array{images:array<int,array{0:string,1:string}>,content:string}
 */
/**
 * Is this picture really on the server? Uploads whose file is gone (deleted or
 * never copied to this site) are left out instead of showing an empty frame.
 * Pictures on other hosts are trusted.
 */
function bagus_image_exists( $url ) {
	static $seen = array();
	if ( isset( $seen[ $url ] ) ) {
		return $seen[ $url ];
	}
	// Elementor's grey stand-in picture (placeholder.png, placeholder-12.png) is not a photo.
	if ( preg_match( '#/placeholder(-\d+)*(-\d+x\d+)?\.(png|jpe?g|webp)$#i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
		return $seen[ $url ] = false;
	}
	$file = function_exists( 'bagus_upload_file' ) ? bagus_upload_file( $url ) : '';
	if ( ! $file ) {
		return $seen[ $url ] = true;
	}
	return $seen[ $url ] = file_exists( $file ) || file_exists( preg_replace( '/-(\d+x\d+|scaled)(\.\w+)$/', '$2', $file ) );
}

/* Content photos whose file is missing are dropped (Tools → Bagus: Link check lists them). */
add_filter(
	'render_block',
	function ( $html, $block ) {
		if ( is_admin() || ! in_array( $block['blockName'] ?? '', array( 'core/image', 'core/gallery', 'core/media-text', 'core/cover' ), true ) ) {
			return $html;
		}
		if ( 'core/image' === $block['blockName'] ) {
			return preg_match( '/<img[^>]+src="([^"]+)"/', $html, $m ) && ! bagus_image_exists( html_entity_decode( $m[1] ) ) ? '' : $html;
		}
		if ( 'core/gallery' === $block['blockName'] ) {
			$html = preg_replace_callback(
				'#<figure class="wp-block-image[^"]*"[^>]*>.*?</figure>#s',
				fn( $f ) => preg_match( '/<img[^>]+src="([^"]+)"/', $f[0], $m ) && ! bagus_image_exists( html_entity_decode( $m[1] ) ) ? '' : $f[0],
				$html
			);
			return preg_match( '/<img/', $html ) ? $html : '';
		}
		return $html;
	},
	5,
	2
);

function bagus_split_hero( $post = null ) {
	$post   = get_post( $post );
	$blocks = parse_blocks( (string) $post->post_content );
	$images = array();
	foreach ( $blocks as $i => $block ) {
		if ( empty( $block['blockName'] ) ) {
			if ( '' === trim( (string) $block['innerHTML'] ) ) {
				continue;
			}
			break;
		}
		if ( 'core/gallery' === $block['blockName'] && false !== strpos( (string) ( $block['attrs']['className'] ?? '' ), 'is-style-hero' ) ) {
			$html = render_block( $block );
			if ( preg_match_all( '/<img[^>]+>/i', $html, $tags ) ) {
				foreach ( $tags[0] as $tag ) {
					preg_match( '/src="([^"]+)"/', $tag, $src );
					preg_match( '/alt="([^"]*)"/', $tag, $alt );
					// A plugin's demo picture (Unlimited Elements gallery1.jpg …) is not a page photo.
					if ( ! empty( $src[1] ) && ! preg_match( '#/(wp-content/plugins|core/modules)/#', $src[1] ) && bagus_image_exists( html_entity_decode( $src[1] ) ) ) {
						$images[] = array( html_entity_decode( $src[1] ), isset( $alt[1] ) ? html_entity_decode( $alt[1] ) : '' );
					}
				}
			}
			unset( $blocks[ $i ] );
		}
		break;
	}
	// The original site's hero photos when the converted page lost them (placeholders / missing files).
	$orig = bagus_original_hero( $post );
	if ( count( $orig ) > count( $images ) ) {
		$images = $orig;
	}
	return array( 'images' => $images, 'content' => serialize_blocks( $blocks ) );
}

/** Hero photos of the original site for this page (presets/heroes/<preset>.php), only files that exist here. */
function bagus_original_hero( $post = null ) {
	static $lists = array();
	$post = get_post( $post );
	if ( ! $post ) {
		return array();
	}
	$slug = get_theme_mod( 'bagus_preset', function_exists( 'bagus_default_preset' ) ? bagus_default_preset() : '' );
	if ( ! isset( $lists[ $slug ] ) ) {
		$file            = get_template_directory() . '/presets/heroes/' . sanitize_file_name( (string) $slug ) . '.php';
		$lists[ $slug ] = is_readable( $file ) ? (array) include $file : array();
	}
	$path = trim( (string) wp_parse_url( get_permalink( $post ), PHP_URL_PATH ), '/' );
	$urls = $lists[ $slug ][ $path ] ?? $lists[ $slug ][ $post->post_name ] ?? array();
	$out  = array();
	foreach ( $urls as $u ) {
		if ( bagus_image_exists( $u ) ) {
			$out[] = array( $u, get_the_title( $post ) );
		}
	}
	return $out;
}

/**
 * [bagus_section name="villas"] — reuse any homepage section on inner pages.
 */
add_shortcode(
	'bagus_section',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'name' => '' ), $atts, 'bagus_section' );
		$name = sanitize_key( $atts['name'] );
		if ( ! $name || ! locate_template( 'template-parts/sections/' . $name . '.php' ) || ! bagus_data( $name ) ) {
			return '';
		}
		ob_start();
		echo '<div class="embedded-section">';
		get_template_part( 'template-parts/sections/' . $name, null, array( 'data' => bagus_data( $name ) ) );
		echo '</div>';
		return ob_get_clean();
	}
);

/**
 * Content clean-up at render time (also for pages converted earlier):
 * - a heading that is only the resort's name ("BAGUS JATI") is dropped, the header shows it;
 * - line breaks pasted in the middle of a sentence become spaces.
 */
add_filter(
	'render_block',
	function ( $html, $block ) {
		if ( is_admin() || empty( $block['blockName'] ) ) {
			return $html;
		}
		if ( 'core/heading' === $block['blockName'] ) {
			$text  = strtolower( trim( wp_strip_all_tags( html_entity_decode( $html ) ) ) );
			$names = array_filter( array( strtolower( (string) get_bloginfo( 'name' ) ), strtolower( (string) ( ( (array) bagus_data( 'brand' ) )['name'] ?? '' ) ) ) );
			if ( $text && in_array( $text, $names, true ) && ! preg_match( '/tab-panel__title|intro__kicker|intro__title/', $html ) ) {
				return '';
			}
		}
		if ( 'core/paragraph' === $block['blockName'] && false !== stripos( $html, '<br' ) ) {
			$html = preg_replace( '/(?<![.!?:;"”)>])\s*<br\s*\/?>\s*(?=[a-z(“"])/u', ' ', $html );
		}
		return $html;
	},
	10,
	2
);

/**
 * Location line as "Regency 80561, Bali - Indonesia" (also for older values
 * typed in the Customizer such as "Gianyar, Bali, 80561").
 */
function bagus_format_location( $loc ) {
	$loc = trim( (string) $loc );
	if ( '' === $loc || stripos( $loc, 'indonesia' ) !== false || ! preg_match( '/\b(\d{5})\b/', $loc, $zip ) ) {
		return $loc;
	}
	$parts   = array_values( array_filter( array_map( 'trim', preg_split( '/,/', preg_replace( '/\b\d{5}\b/', '', $loc ) ) ) ) );
	$regency = $parts ? strtok( $parts[0], ' ' ) : '';
	$regency = mb_convert_case( mb_strtolower( (string) $regency ), MB_CASE_TITLE );
	return trim( $regency . ' ' . $zip[1] ) . ', Bali - Indonesia';
}


/* ------------------------------------------------------------ The Resort page */

/** True on the resort's profile page ("the-resort"). */
function bagus_is_resort_page( $post = null ) {
	$post = get_post( $post ?: ( is_singular( 'page' ) ? get_queried_object_id() : 0 ) );
	return $post && 'page' === $post->post_type && (bool) preg_match( '/^(the-)?resort(-profile)?$/', (string) $post->post_name );
}

/** This resort's own name (preset brand, else the site title). */
function bagus_resort_name() {
	$name = trim( (string) ( ( (array) bagus_data( 'brand' ) )['name'] ?? '' ) );
	return '' !== $name ? $name : (string) get_bloginfo( 'name' );
}

/** The Resort page's own subheading ("Wellness Farm & Lifestyle Retreat" on Agro), kept from its original H1. */
function bagus_resort_tagline( $post = null ) {
	$post = get_post( $post ?: get_queried_object_id() );
	if ( ! $post || ! bagus_is_resort_page( $post ) ) {
		return '';
	}
	$ok = static function ( $t ) use ( $post ) {
		$t = trim( html_entity_decode( wp_strip_all_tags( (string) $t ), ENT_QUOTES, 'UTF-8' ) );
		$n = static fn( $s ) => preg_replace( '/[^a-z]+/', '', strtolower( (string) $s ) );
		if ( '' === $t || $n( $t ) === $n( get_the_title( $post ) ) || bagus_is_other_resort_name( $t ) || $n( $t ) === $n( bagus_resort_name() ) || $n( $t ) === $n( get_bloginfo( 'name' ) ) ) {
			return '';
		}
		return $t;
	};
	$h1 = $ok( get_post_meta( $post->ID, '_bagus_h1', true ) );
	if ( '' === $h1 && preg_match( '#<h2[^>]*intro__title[^>]*>(.*?)</h2>#is', (string) $post->post_content, $m ) ) {
		$h1 = $ok( $m[1] ); // The intro heading was the subheading ("Wellness Farm & Lifestyle Retreat").
	}
	return $h1;
}

/**
 * The Resort page reads the same on every site, as on Bagus Jati: H1 "The Resort",
 * the line, then the text. A resort-name title inside the intro ("BAGUS JATI",
 * "Puri Bagus Candidasa") is dropped; a subheading goes in the page hero.
 */
add_filter(
	'render_block',
	function ( $html, $block ) {
		if ( is_admin() || 'core/group' !== ( $block['blockName'] ?? '' ) || false === strpos( $html, 'intro__title' ) || ! bagus_is_resort_page() ) {
			return $html;
		}
		return preg_replace( '#<h2[^>]*intro__title[^>]*>.*?</h2>\s*(<p class="intro__tagline">.*?</p>)?#is', '', $html, 1 );
	},
	11,
	2
);

/* A phone number typed as a link target ("+62 8510 0733 111") becomes a working tel: link. */
add_filter(
	'the_content',
	function ( $html ) {
		return preg_replace_callback(
			'/href=(["\'])(?:https?:\/\/[^"\']*\/)?(\+\d[\d\s().\-]{6,}\d|0\d{2,4}(?:[\s.\-]\d{2,5}){2,})\1/',
			fn( $m ) => 'href=' . $m[1] . 'tel:' . preg_replace( '/[^\d+]/', '', $m[2] ) . $m[1],
			$html
		);
	},
	20
);

/* ------------------------------------------------ Names left over from a sister site */

/** Is this text exactly the name of another Bagus resort (not this site)? */
function bagus_is_other_resort_name( $text ) {
	$n = static fn( $s ) => preg_replace( '/[^a-z]+/', '', strtolower( html_entity_decode( wp_strip_all_tags( (string) $s ) ) ) );
	$t = $n( $text );
	if ( '' === $t ) {
		return false;
	}
	$all  = array( 'bagusjati', 'puribaguscandidasa', 'puribaguslovina', 'baguspurilovina', 'puribagusmanggis', 'bagusagropelaga' );
	$self = array( $n( function_exists( 'bagus_resort_name' ) ? bagus_resort_name() : '' ), $n( get_bloginfo( 'name' ) ) );
	return in_array( $t, $all, true ) && ! in_array( $t, $self, true );
}

/* A content heading that is only another resort's name ("BAGUS JATI" copied into a Manggis page) is dropped. */
add_filter(
	'render_block',
	function ( $html, $block ) {
		if ( is_admin() || 'core/heading' !== ( $block['blockName'] ?? '' ) || false !== strpos( $html, 'intro__title' ) ) {
			return $html;
		}
		return bagus_is_other_resort_name( $html ) ? '' : $html;
	},
	9,
	2
);


/* ------------------------------------------------ Other rooms under a room page */

/**
 * Room / villa detail pages end with the other room types (photo, name, size),
 * as on the original sites ("Superior Farm Room · Deluxe Farm Room …").
 */
add_filter(
	'the_content',
	function ( $html ) {
		if ( is_admin() || ! is_singular( 'page' ) || ! in_the_loop() || ! is_main_query() || false !== strpos( $html, 'class="villa-others' ) ) {
			return $html;
		}
		$items = (array) ( ( (array) bagus_data( 'villas' ) )['items'] ?? array() );
		$here  = trim( (string) wp_parse_url( get_permalink(), PHP_URL_PATH ), '/' );
		$path  = fn( $u ) => trim( (string) wp_parse_url( (string) $u, PHP_URL_PATH ), '/' );
		$match = array_filter( $items, fn( $v ) => $here && $path( $v['url'] ?? '' ) === $here );
		if ( ! $match || count( $items ) < 2 ) {
			return $html;
		}
		ob_start();
		get_template_part( 'template-parts/sections/villa-others', null, array( 'items' => array_values( array_filter( $items, fn( $v ) => $path( $v['url'] ?? '' ) !== $here ) ) ) );
		return $html . ob_get_clean();
	},
	30
);

/*
 * The resort map at the top of a tab ("Destinations") shows at full content width on
 * every site, as on Bagus Jati, from a sharp enough file; its white paper blends into the page.
 */
add_filter(
	'render_block',
	function ( $html, $block ) {
		if ( is_admin() || 'core/group' !== ( $block['blockName'] ?? '' ) || false === strpos( $html, 'tab-panel__title' ) ) {
			return $html;
		}
		return preg_replace_callback(
			'#(<h2[^>]*tab-panel__title[^>]*>.*?</h2>\s*)<figure class="wp-block-image([^"]*)">(<img[^>]*>)#is',
			static function ( $m ) {
				$img = preg_replace( '/\ssizes="[^"]*"/', '', $m[3] );
				$img = preg_replace( '/<img/', '<img sizes="(min-width: 1200px) 1140px, 100vw"', $img, 1 );
				return $m[1] . '<figure class="wp-block-image is-map' . $m[2] . '">' . $img;
			},
			$html,
			1
		);
	},
	12,
	2
);

/* ------------------------------------------------ Destination links → Google Maps */

/** Google Maps search link for a place in Bali. */
function bagus_maps_url( $place ) {
	$place = trim( html_entity_decode( wp_strip_all_tags( (string) $place ), ENT_QUOTES, 'UTF-8' ) );
	return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $place . ( preg_match( '/\bbali\b/i', $place ) ? '' : ', Bali' ) );
}

/**
 * Rewrite links in $html to Google Maps. Every link is rewritten when $all is true
 * (The Resort → Destinations), else only links to sites that died or now redirect to
 * gambling / other businesses. Google Maps links are kept. The place is the link text,
 * or the heading above it when the text is "Read more".
 */
function bagus_links_to_maps( $html, $all = false ) {
	$dead = '#^https?://(www\.)?(balitourismboard\.org|balitoursclub\.com|bali-indonesia\.com|badungtourism\.com|diparda\.gianyarkab\.go\.id)(/|$)#i';
	$keep = '#^https?://((www\.)?google\.[a-z.]+/maps|maps\.google\.[a-z.]+|maps\.app\.goo\.gl|goo\.gl/maps)#i';
	return preg_replace_callback(
		'#<a\s([^>]*?)href=(["\'])([^"\']+)\2([^>]*)>(.*?)</a>#is',
		static function ( $m ) use ( $html, $all, $dead, $keep ) {
			$url = html_entity_decode( $m[3] );
			// Short Maps links checked to open the wrong place ("Candidasa" opened Manggis).
			$wrong = array( 'https://maps.app.goo.gl/G68Ksr1AQJn1nHzAA' );
			if ( $all && in_array( rtrim( $url, '/' ), $wrong, true ) && ! preg_match( '/manggis/i', wp_strip_all_tags( $m[5] ) ) ) {
				$url = 'https://wrong.invalid/';
			}
			if ( preg_match( $keep, $url ) || ! preg_match( '#^https?://#i', $url ) || ( ! $all && ! preg_match( $dead, $url ) ) ) {
				return $m[0];
			}
			if ( $all && preg_match( '#^https?://[^/]*(reserveonline|' . preg_quote( (string) wp_parse_url( home_url(), PHP_URL_HOST ), '#' ) . ')#i', $url ) ) {
				return $m[0];
			}
			$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $m[5] ) ) );
			if ( '' === $text || preg_match( '/^(read more|more|discover( more)?|details?|selengkapnya|baca selengkapnya|tourist attractions.*|view|see more)$/i', $text ) ) {
				$pos  = strpos( $html, $m[0] );
				$text = '';
				if ( false !== $pos && preg_match_all( '#<h[2-5][^>]*>(.*?)</h[2-5]>#is', substr( $html, max( 0, $pos - 4000 ), min( $pos, 4000 ) ), $h ) ) {
					$text = trim( wp_strip_all_tags( end( $h[1] ) ) );
				}
				if ( '' === $text ) {
					return $m[0];
				}
			}
			$attrs = preg_replace( '/\s(target|rel)=(["\'])[^"\']*\2/i', '', $m[1] . $m[4] );
			return '<a ' . ( trim( $attrs ) ? trim( $attrs ) . ' ' : '' ) . 'href="' . esc_url( bagus_maps_url( $text ) ) . '" target="_blank" rel="noopener">' . $m[5] . '</a>';
		},
		$html
	);
}

add_filter(
	'the_content',
	function ( $html ) {
		if ( is_admin() || false === stripos( $html, '<a' ) ) {
			return $html;
		}
		// The Resort → Destinations tab: every place links to its Google Maps location.
		if ( function_exists( 'bagus_is_resort_page' ) && bagus_is_resort_page() && preg_match( '#<h2[^>]*tab-panel__title[^>]*id="[^"]*destinat[^"]*"[^>]*>#i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
			$start = $m[0][1];
			$end   = preg_match( '#<h2[^>]*tab-panel__title#i', $html, $n, PREG_OFFSET_CAPTURE, $start + strlen( $m[0][0] ) ) ? $n[0][1] : strlen( $html );
			$html  = substr( $html, 0, $start ) . bagus_links_to_maps( substr( $html, $start, $end - $start ), true ) . substr( $html, $end );
		}
		// Everywhere: links to dead / hijacked travel sites go to Google Maps instead.
		return bagus_links_to_maps( $html, false );
	},
	25
);
