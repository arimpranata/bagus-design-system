<?php
/**
 * Elementor → block editor converter (Tools → Bagus: Convert pages).
 *
 * Reads the `_elementor_data` JSON that Elementor stores for every page (so it
 * works after Elementor is deactivated) and rebuilds the page with core blocks
 * and the Bagus Theme block styles, keeping the original page structure:
 *
 *   first slider / photo section        → Gallery "Page hero slideshow"
 *   kicker + title + text section       → Group "Intro" (long text gets Read more)
 *   Tabs widget                         → Group "Tabs" (one panel per tab)
 *   Accordion widget                    → Details blocks
 *   photo + heading + text rows         → Media & Text rows (alternating)
 *   slider + heading + list rows        → "Photo row" Columns (rooms, dining)
 *   card widgets (hover boxes etc.)     → Card grid, swipe on mobile
 *   heading + list pairs                → Group "Facilities grid"
 *   HTML tables                         → Table block
 *   forms                               → [bagus_form] (Bagus Booking Forms) or [bagus_contact_form]
 *
 * Long lists (destinations, awards, special offers) become entries of the
 * theme's list post types when the theme provides them, shown with
 * [bagus_list ids="…"], so they can be edited one by one.
 *
 * The old content is kept as a revision and the Elementor data is untouched.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

/* --------------------------------------------------------------------------
 * 1. Helpers
 * ------------------------------------------------------------------------ */

/** Plain text from Elementor HTML-ish strings. */
function bagus_el_text( $html ) {
	return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' ) ) );
}

/** Alt text of an Elementor image setting (falls back to the attachment's alt). */
function bagus_el_alt( $img ) {
	if ( ! empty( $img['alt'] ) ) {
		return bagus_el_text( $img['alt'] );
	}
	if ( ! empty( $img['id'] ) && function_exists( 'get_post_meta' ) ) {
		return (string) get_post_meta( (int) $img['id'], '_wp_attachment_image_alt', true );
	}
	return '';
}

/** Is this URL an image file? */
function bagus_cv_is_img( $url ) {
	// Elementor's grey placeholder (empty image widgets) is not a photo.
	return is_string( $url ) && preg_match( '/\.(jpe?g|png|webp|gif|avif)(\?|$)/i', $url ) && ! preg_match( '#placeholder\.(png|jpe?g)|/elementor/assets/|/assets/images/placeholder|/wp-content/plugins/|/core/modules/#i', $url ); // Plugin demo pictures (gallery1.jpg …) are not photos.
}

/** Inline HTML allowed inside paragraphs / list items. */
function bagus_cv_inline( $html ) {
	$html = wp_kses(
		(string) $html,
		array(
			'a'      => array( 'href' => true, 'target' => true, 'rel' => true ),
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'br'     => array(),
		)
	);
	$html = str_replace( array( '&nbsp;', "\xc2\xa0" ), ' ', $html );
	// Line breaks pasted in the middle of a sentence (copied from articles / PDFs) → spaces.
	$html = preg_replace( '/(?<![.!?:;"”)>])\s*<br\s*\/?>\s*(?=[a-z(“"])/u', ' ', $html );
	$html = preg_replace( '/(<br\s*\/?>\s*)+$/i', '', trim( preg_replace( '/\s+/u', ' ', $html ) ) );
	return trim( preg_replace( '/^(<br\s*\/?>\s*)+/i', '', $html ) );
}

/** Elementor UPPERCASE / lowercase labels → Title Case. */
function bagus_cv_label( $t ) {
	$t = bagus_el_text( $t );
	return ( strtoupper( $t ) === $t || strtolower( $t ) === $t ) ? ucwords( strtolower( $t ) ) : $t;
}

/* --------------------------------------------------------------------------
 * 2. Block markup builders
 * ------------------------------------------------------------------------ */

function bagus_b_attrs( $attrs ) {
	return $attrs ? ' ' . wp_json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) : '';
}
function bagus_b_p( $html, $class = '' ) {
	return '<!-- wp:paragraph' . bagus_b_attrs( $class ? array( 'className' => $class ) : array() ) . ' --><p' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>' . $html . '</p><!-- /wp:paragraph -->';
}
function bagus_b_h( $t, $level = 2, $class = '', $anchor = '' ) {
	$attrs = array();
	if ( 2 !== $level ) {
		$attrs['level'] = $level;
	}
	if ( $class ) {
		$attrs['className'] = $class;
	}
	if ( $anchor ) {
		$attrs['anchor'] = $anchor;
	}
	return '<!-- wp:heading' . bagus_b_attrs( $attrs ) . ' --><h' . $level . ' class="wp-block-heading' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '"' . ( $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '' ) . '>' . esc_html( $t ) . '</h' . $level . '><!-- /wp:heading -->';
}
function bagus_b_list( $items, $ordered = false, $style = '' ) {
	$tag   = $ordered ? 'ol' : 'ul';
	$attrs = array_filter( array( 'ordered' => $ordered ? true : null, 'className' => $style ? 'is-style-' . $style : null ) );
	$out   = '<!-- wp:list' . bagus_b_attrs( $attrs ) . ' --><' . $tag . ' class="wp-block-list' . ( $style ? ' is-style-' . $style : '' ) . '">';
	foreach ( $items as $i ) {
		$cls  = 'features' === $style ? bagus_cv_feature_class( $i ) : '';
		$out .= '<!-- wp:list-item' . ( $cls ? ' {"className":"' . $cls . '"}' : '' ) . ' --><li' . ( $cls ? ' class="' . $cls . '"' : '' ) . '>' . $i . '</li><!-- /wp:list-item -->';
	}
	return $out . '</' . $tag . '><!-- /wp:list -->';
}
function bagus_b_img( $src, $alt = '', $href = '' ) {
	$img = '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '"/>';
	return '<!-- wp:image --><figure class="wp-block-image">' . ( $href ? '<a href="' . esc_url( $href ) . '">' . $img . '</a>' : $img ) . '</figure><!-- /wp:image -->';
}
function bagus_b_gallery( $imgs, $style = 'is-style-swipe' ) {
	$out = '<!-- wp:gallery {"linkTo":"none","className":"' . $style . '"} --><figure class="wp-block-gallery has-nested-images columns-default is-cropped ' . $style . '">';
	foreach ( $imgs as $img ) {
		$out .= bagus_b_img( $img[0], $img[1] );
	}
	return $out . '</figure><!-- /wp:gallery -->';
}
/** Icon class for a room feature ("Free Wi-Fi" → feat-wifi). */
function bagus_cv_feature_class( $html ) {
	$t   = strtolower( bagus_el_text( $html ) );
	$map = array( 'smoke' => 'smok', 'wifi' => 'wi-?fi|internet', 'net' => 'mosquito', 'pool' => 'pool', 'living' => 'living|lounge|sofa', 'size' => 'size(?! bed)|m2|m²|sqm', 'balcony' => 'balcony|terrace|day ?bed', 'bed' => '\\bbed|king|queen|twin', 'view' => 'view', 'shower' => 'shower|bath|jacuzzi|tub', 'tv' => '\\btv\\b|television', 'ac' => 'air ?con|\\bac\\b', 'safe' => '\\bsafe' );
	foreach ( $map as $k => $re ) {
		if ( preg_match( '/' . $re . '/', $t ) ) {
			return 'feat-' . $k;
		}
	}
	return 'feat-check';
}

function bagus_b_buttons( $btns, $center = false ) {
	$out = '<!-- wp:buttons' . ( $center ? ' {"layout":{"type":"flex","justifyContent":"center"}}' : '' ) . ' --><div class="wp-block-buttons' . ( $center ? ' is-content-justification-center' : '' ) . '">';
	foreach ( array_values( $btns ) as $i => $b ) {
		$cls  = $i ? ' is-style-outline' : '';
		$out .= '<!-- wp:button' . ( $i ? ' {"className":"is-style-outline"}' : '' ) . ' --><div class="wp-block-button' . $cls . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $b[1] ) . '">' . esc_html( bagus_cv_label( $b[0] ) ) . '</a></div><!-- /wp:button -->';
	}
	return $out . '</div><!-- /wp:buttons -->';
}
function bagus_b_group( $inner, $class ) {
	return '<!-- wp:group {"className":"' . $class . '","layout":{"type":"default"}} --><div class="wp-block-group ' . $class . '">' . $inner . '</div><!-- /wp:group -->';
}
function bagus_b_columns( $cols, $class = 'is-style-swipe' ) {
	$out = '<!-- wp:columns {"className":"' . $class . '"} --><div class="wp-block-columns ' . $class . '">';
	foreach ( $cols as $c ) {
		$out .= '<!-- wp:column --><div class="wp-block-column">' . $c . '</div><!-- /wp:column -->';
	}
	return $out . '</div><!-- /wp:columns -->';
}
function bagus_b_media_text( $src, $alt, $inner, $right ) {
	return '<!-- wp:media-text ' . ( $right ? '{"mediaPosition":"right","mediaType":"image"}' : '{"mediaType":"image"}' ) . ' --><div class="wp-block-media-text' . ( $right ? ' has-media-on-the-right' : '' ) . ' is-stacked-on-mobile"><figure class="wp-block-media-text__media"><img src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '"/></figure><div class="wp-block-media-text__content">' . $inner . '</div></div><!-- /wp:media-text -->';
}
function bagus_b_details( $summary, $inner, $open = false ) {
	return '<!-- wp:details' . ( $open ? ' {"showContent":true}' : '' ) . ' --><details class="wp-block-details"' . ( $open ? ' open' : '' ) . '><summary>' . esc_html( $summary ) . '</summary>' . $inner . '</details><!-- /wp:details -->';
}
function bagus_b_shortcode( $sc ) {
	return '<!-- wp:shortcode -->' . $sc . '<!-- /wp:shortcode -->';
}
function bagus_b_table( $table_html ) {
	return '<!-- wp:table --><figure class="wp-block-table">' . $table_html . '</figure><!-- /wp:table -->';
}
function bagus_b_embed( $url ) {
	$provider = false !== strpos( $url, 'vimeo' ) ? 'vimeo' : 'youtube';
	return '<!-- wp:embed {"url":"' . esc_url( $url ) . '","type":"video","providerNameSlug":"' . $provider . '","responsive":true,"className":"wp-embed-aspect-16-9 wp-has-aspect-ratio"} --><figure class="wp-block-embed is-type-video is-provider-' . $provider . ' wp-block-embed-' . $provider . ' wp-embed-aspect-16-9 wp-has-aspect-ratio"><div class="wp-block-embed__wrapper">' . "\n" . esc_url( $url ) . "\n" . '</div></figure><!-- /wp:embed -->';
}

/* --------------------------------------------------------------------------
 * 3. Elementor element → atoms
 *
 * Atom shapes:
 *   ['h', level, text]            ['p', inline-html]          ['list', [html…], ordered]
 *   ['img', url, alt, href]       ['gallery', [[url, alt]…]]  ['btn', text, url]
 *   ['table', html]               ['embed', url]              ['card', card]
 *   ['tabs', [[title, blocks]…]]  ['acc', [[title, blocks]…]] ['raw', blocks]
 *   ['div']  (divider / spacer: a visual break only)
 * ------------------------------------------------------------------------ */

/** Text-editor / HTML → atoms. */
function bagus_cv_html_atoms( $html ) {
	$atoms = array();
	$html  = trim( (string) $html );
	if ( '' === $html ) {
		return $atoms;
	}
	if ( ! preg_match( '/<(p|ul|ol|h[1-6]|table|div)\b/i', $html ) ) {
		$html = wpautop( $html );
	}
	$doc = new DOMDocument();
	libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8"?><div id="bagus-root">' . $html . '</div>' );
	libxml_clear_errors();
	$root = $doc->getElementById( 'bagus-root' );
	if ( ! $root ) {
		return $atoms;
	}
	$inner = function ( $node ) use ( $doc ) {
		$h = '';
		foreach ( $node->childNodes as $c ) {
			$h .= $doc->saveHTML( $c );
		}
		return $h;
	};
	$loose = '';
	$flush = function () use ( &$loose, &$atoms ) {
		$t = bagus_cv_inline( $loose );
		if ( preg_match( '#^<(strong|b)>([^<]{2,70})</\1>:?$#', $t, $bm ) ) {
			$atoms[] = array( 'h', 4, rtrim( bagus_el_text( $bm[2] ), ': ' ) );
		} elseif ( '' !== bagus_el_text( $t ) ) {
			$atoms[] = array( 'p', $t );
		}
		$loose = '';
	};
	$walk = function ( $node ) use ( &$walk, &$atoms, &$loose, $flush, $inner, $doc ) {
		foreach ( $node->childNodes as $c ) {
			if ( ! ( $c instanceof DOMElement ) ) {
				$loose .= $doc->saveHTML( $c );
				continue;
			}
			$tag = strtolower( $c->tagName );
			if ( in_array( $tag, array( 'a', 'strong', 'b', 'em', 'i', 'span', 'br', 'u', 'small', 'sup', 'font' ), true ) ) {
				$loose .= $doc->saveHTML( $c );
				continue;
			}
			$flush();
			if ( 'p' === $tag ) {
				foreach ( $c->getElementsByTagName( 'img' ) as $img ) {
					if ( $img->getAttribute( 'src' ) ) {
						$atoms[] = array( 'img', $img->getAttribute( 'src' ), $img->getAttribute( 'alt' ), '' );
					}
				}
				foreach ( preg_split( '/<br\s*\/?>\s*<br\s*\/?>/i', $inner( $c ) ) as $part ) {
					$t = bagus_cv_inline( $part );
					if ( '' === bagus_el_text( $t ) ) {
						continue;
					}
					// A short paragraph that is all bold is a label heading ("Access", "Room Options:").
					if ( preg_match( '#^<(strong|b)>([^<]{2,70})</\1>:?$#', $t, $bm ) ) {
						$atoms[] = array( 'h', 4, rtrim( bagus_el_text( $bm[2] ), ': ' ) );
						continue;
					}
					$atoms[] = array( 'p', $t );
				}
			} elseif ( preg_match( '/^h([1-6])$/', $tag, $m ) ) {
				$t = bagus_el_text( $c->textContent );
				if ( '' !== $t ) {
					$atoms[] = array( 'h', (int) $m[1], $t );
				}
			} elseif ( 'ul' === $tag || 'ol' === $tag ) {
				$items = array();
				foreach ( $c->childNodes as $li ) {
					if ( $li instanceof DOMElement && 'li' === strtolower( $li->tagName ) ) {
						$t = bagus_cv_inline( $inner( $li ) );
						if ( '' !== bagus_el_text( $t ) ) {
							$items[] = $t;
						}
					}
				}
				if ( $items ) {
					$atoms[] = array( 'list', $items, 'ol' === $tag );
				}
			} elseif ( 'table' === $tag ) {
				$atoms[] = array( 'table', bagus_cv_table( $c, $doc ) );
			} elseif ( 'img' === $tag ) {
				if ( $c->getAttribute( 'src' ) ) {
					$atoms[] = array( 'img', $c->getAttribute( 'src' ), $c->getAttribute( 'alt' ), '' );
				}
			} elseif ( 'iframe' === $tag ) {
				$src = $c->getAttribute( 'src' );
				if ( preg_match( '#(youtube\.com|youtu\.be|vimeo\.com)#', $src ) ) {
					$atoms[] = array( 'embed', preg_replace( '#^(https?:)?//(www\.)?youtube(-nocookie)?\.com/embed/([^?&"]+).*#', 'https://www.youtube.com/watch?v=$4', $src ) );
				}
			} elseif ( in_array( $tag, array( 'script', 'style', 'noscript', 'svg', 'form', 'button', 'input', 'select', 'textarea' ), true ) ) {
				continue;
			} else {
				$walk( $c );
				$flush();
			}
		}
	};
	$walk( $root );
	$flush();
	return $atoms;
}

/** Clean table markup (text + links only). */
function bagus_cv_table( $table, $doc ) {
	$rows = array();
	foreach ( $table->getElementsByTagName( 'tr' ) as $tr ) {
		$cells = array();
		foreach ( $tr->childNodes as $td ) {
			if ( $td instanceof DOMElement && in_array( strtolower( $td->tagName ), array( 'td', 'th' ), true ) ) {
				$h = '';
				foreach ( $td->childNodes as $c ) {
					$h .= $doc->saveHTML( $c );
				}
				$cells[] = array( strtolower( $td->tagName ), bagus_cv_inline( $h ) );
			}
		}
		if ( $cells ) {
			$rows[] = $cells;
		}
	}
	if ( ! $rows ) {
		return '';
	}
	$head = 'th' === $rows[0][0][0] ? array_shift( $rows ) : null;
	$out  = '<table>';
	if ( $head ) {
		$out .= '<thead><tr>' . implode( '', array_map( fn( $c ) => '<th>' . $c[1] . '</th>', $head ) ) . '</tr></thead>';
	}
	$out .= '<tbody>';
	foreach ( $rows as $r ) {
		$out .= '<tr>' . implode( '', array_map( fn( $c ) => '<td>' . $c[1] . '</td>', $r ) ) . '</tr>';
	}
	return $out . '</tbody></table>';
}

/** Collect all image settings ({url,…}) found anywhere in a settings array. */
function bagus_cv_images_in( $s, &$out = array() ) {
	foreach ( (array) $s as $k => $v ) {
		if ( is_array( $v ) ) {
			if ( isset( $v['url'] ) && bagus_cv_is_img( $v['url'] ) && ! preg_match( '/^_|icon|background_overlay|logo/', (string) $k ) ) {
				$out[ $v['url'] ] = array( $v['url'], bagus_el_alt( $v ) );
			} else {
				bagus_cv_images_in( $v, $out );
			}
		}
	}
	return array_values( $out );
}

/**
 * Generic reading of any add-on widget (Unlimited Elements, PowerPack, Happy
 * Addons, Qi …): finds its image, title, text and link whatever the keys are.
 * A repeater (list of items with an image or title) gives one card per item.
 *
 * @return array<int,array{img:string,alt:string,title:string,text:string,link:string,label:string}>
 */
function bagus_cv_generic_cards( $s ) {
	$found = array();
	foreach ( (array) $s as $k => $v ) {
		if ( is_array( $v ) && isset( $v[0] ) && is_array( $v[0] ) && ! preg_match( '/^_|typography|shadow|border|padding|margin/', (string) $k ) ) {
			$cards = array();
			foreach ( $v as $item ) {
				$c = bagus_cv_generic_card( (array) $item );
				if ( $c['title'] || $c['img'] ) {
					$cards[] = $c;
				}
			}
			if ( count( $cards ) > 1 ) {
				return $cards;
			}
			$found = $found ? $found : $cards;
		}
	}
	$c = bagus_cv_generic_card( (array) $s );
	return ( $c['title'] || $c['img'] ) ? array( $c ) : $found;
}

/** One card from a flat settings array. */
function bagus_cv_generic_card( $s ) {
	$c    = array( 'img' => '', 'alt' => '', 'title' => '', 'text' => '', 'link' => '', 'label' => '' );
	$skip = '/^_|size|tag|color|typography|align|position|icon|css|class|^id$|animation|font|width|height|style|effect|overlay|motion|transform|layout|direction|speed|ratio|_type$|selected|target|nofollow|tooltip|badge|ribbon|placeholder|label_text|prefix|suffix|separator|plugin|brand|author|^ha_|^pp_|^eael|^premium/';
	foreach ( $s as $k => $v ) {
		$k = (string) $k;
		if ( is_array( $v ) ) {
			if ( ! $c['img'] && isset( $v['url'] ) && bagus_cv_is_img( $v['url'] ) && ! preg_match( '/icon|logo|background_overlay/', $k ) ) {
				$c['img'] = $v['url'];
				$c['alt'] = bagus_el_alt( $v );
			} elseif ( ! $c['link'] && isset( $v['url'] ) && is_string( $v['url'] ) && '' !== $v['url'] && ! bagus_cv_is_img( $v['url'] ) && preg_match( '/link|url|button/', $k ) ) {
				$c['link'] = bagus_cv_link( $v );
			}
			continue;
		}
		if ( ! is_string( $v ) || '' === trim( $v ) || preg_match( $skip, $k ) || bagus_cv_is_junk_text( $v ) || preg_match( '/^(i am a|lorem ipsum|click here|your (title|text|description))/i', trim( wp_strip_all_tags( $v ) ) ) || preg_match( '/^(yes|no|none|default|custom|[\d.]+(px|em|%)?)$/i', trim( $v ) ) ) {
			continue;
		}
		if ( ! $c['link'] && preg_match( '#^(https?://|/|\#)#', trim( $v ) ) && preg_match( '/link|url/', $k ) ) {
			$c['link'] = bagus_cv_link( trim( $v ) );
		} elseif ( ! $c['label'] && preg_match( '/button|btn|link_text|read_?more|cta/', $k ) ) {
			$c['label'] = bagus_el_text( $v );
		} elseif ( ! $c['title'] && preg_match( '/title|heading|name|caption/', $k ) && mb_strlen( bagus_el_text( $v ) ) < 160 ) {
			$c['title'] = bagus_el_text( $v );
		} elseif ( ! $c['text'] && preg_match( '/desc|content|text|editor|excerpt|subtitle|sub_title|info/', $k ) ) {
			$c['text'] = (string) $v;
		}
	}
	return $c;
}

/**
 * A block of SEO keywords: many short comma-separated phrases and hardly any
 * sentences, or marketing-funnel notes (TOFU / MOFU / BOFU).
 */
function bagus_cv_is_keyword_block( $html ) {
	$html = (string) $html;
	if ( preg_match( '/\b(TOFU|MOFU|BOFU)\b/', wp_strip_all_tags( $html ) ) ) {
		return true;
	}
	// Real lists (facilities, inclusions) are content, never keyword blocks.
	if ( preg_match( '/<(ul|ol|li|h[1-6]|strong|b)\b/i', $html ) ) {
		return false;
	}
	$text = bagus_el_text( str_replace( array( '</p>', '<br>', '<br/>', '<br />' ), ' ', $html ) );
	if ( '' === $text || substr_count( $text, ',' ) < 6 ) {
		return false;
	}
	$parts = array_values( array_filter( array_map( 'trim', explode( ',', $text ) ) ) );
	if ( count( $parts ) < 6 ) {
		return false;
	}
	$words     = array_sum( array_map( fn( $p ) => count( preg_split( '/\s+/', $p ) ), $parts ) ) / count( $parts );
	$sentences = preg_match_all( '/[.!?](\s|$)/', $text );
	return $words <= 6 && $sentences <= 1;
}

/** Is a heading just the resort / site name ("BAGUS JATI")? The header already shows it. */
function bagus_cv_is_brand( $h ) {
	$h     = strtolower( trim( $h ) );
	$names = array( function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'name' ) : '' );
	if ( function_exists( 'bagus_data' ) ) {
		$names[] = (string) ( ( (array) bagus_data( 'brand' ) )['name'] ?? '' );
	}
	foreach ( array_filter( $names ) as $n ) {
		$n = strtolower( trim( $n ) );
		if ( $h === $n || ( strlen( $h ) >= 6 && 0 === strpos( $n, $h ) ) ) {
			return true;
		}
	}
	return false;
}

/** Strings that are add-on / builder defaults, never real content. */
function bagus_cv_is_junk_text( $t ) {
	return (bool) preg_match( '/^(happy ?addons?|power ?pack|unlimited elements|qi addons|elementor|essential addons|jet\w*|ultimate addons|premium addons|i am a\b|lorem ipsum|click here|your (title|text|description)|add your|title|heading|description)\.?$/i', trim( wp_strip_all_tags( (string) $t ) ) );
}

/** Elementor link setting → URL ('' for popups / anchors to actions). */
function bagus_cv_link( $link ) {
	$url = is_array( $link ) ? (string) ( $link['url'] ?? '' ) : (string) $link;
	return ( '' === $url || 0 === strpos( $url, '#elementor-action' ) ) ? '' : $url;
}

/**
 * Elementor element list → atoms.
 *
 * @param array $elements Elements.
 * @param array $ctx      Context (page title/slug, tab title …).
 * @return array
 */
function bagus_cv_atoms( $elements, $ctx ) {
	$atoms = array();
	foreach ( (array) $elements as $el ) {
		foreach ( bagus_cv_el_atoms( $el, $ctx ) as $a ) {
			$atoms[] = $a;
		}
	}
	return $atoms;
}

/** One element → atoms. */
function bagus_cv_el_atoms( $el, $ctx ) {
	$el    = (array) $el;
	$s     = isset( $el['settings'] ) && is_array( $el['settings'] ) ? $el['settings'] : array();
	$type  = (string) ( $el['widgetType'] ?? '' );
	$kids  = isset( $el['elements'] ) && is_array( $el['elements'] ) ? $el['elements'] : array();
	$atoms = array();

	// Hidden on every screen size in Elementor (old drafts, test headings): not part of the page.
	// Elementor often duplicates a block for phones and hides it on desktop: the desktop version is the one kept.
	if ( ! empty( $s['hide_desktop'] ) ) {
		return array();
	}

	$anchor = sanitize_html_class( (string) ( $s['_element_id'] ?? '' ) );
	if ( $anchor ) {
		$inner = bagus_cv_el_atoms( array_merge( $el, array( 'settings' => array_diff_key( $s, array( '_element_id' => 1 ) ) ) ), $ctx );
		return $inner ? array_merge( array( array( 'anchor', $anchor ) ), $inner ) : array();
	}
	if ( 'menu-anchor' === $type && ! empty( $s['anchor'] ) ) {
		return array( array( 'anchor', sanitize_html_class( $s['anchor'] ) ) );
	}

	if ( '' === $type && 'column-reverse' === ( $s['flex_direction'] ?? '' ) ) {
		$kids = array_reverse( $kids ); // Shown bottom-to-top in the original.
	}

	if ( '' === $type ) { // container / section / column.
		if ( ! empty( $s['background_slideshow_gallery'] ) && is_array( $s['background_slideshow_gallery'] ) ) {
			$imgs = array();
			foreach ( $s['background_slideshow_gallery'] as $g ) {
				if ( ! empty( $g['url'] ) ) {
					$imgs[] = array( $g['url'], bagus_el_alt( $g ) );
				}
			}
			if ( $imgs ) {
				$atoms[] = array( 'gallery', $imgs, 'bg' );
			}
		} elseif ( ! empty( $s['background_image']['url'] ) && ! $kids ) {
			$atoms[] = array( 'gallery', array( array( $s['background_image']['url'], bagus_el_alt( $s['background_image'] ) ) ), 'bg' );
		}
		return array_merge( $atoms, bagus_cv_atoms( $kids, $ctx ) );
	}

	switch ( $type ) {
		case 'heading':
		case 'theme-post-title':
		case 'animated-headline':
			$t = bagus_el_text( $s['title'] ?? trim( ( $s['before_text'] ?? '' ) . ' ' . ( $s['highlighted_text'] ?? '' ) . ' ' . ( $s['after_text'] ?? '' ) ) );
			if ( '' !== $t ) {
				$level   = (int) preg_replace( '/\D/', '', (string) ( $s['header_size'] ?? 'h2' ) );
				$atoms[] = array( 'h', ( $level >= 1 && $level <= 6 ) ? $level : 2, $t );
			}
			break;

		case 'text-editor':
		case 'theme-post-content':
			if ( bagus_cv_is_keyword_block( $s['editor'] ?? '' ) ) {
				break; // SEO keyword lists ("healthy restaurant ubud, vegan restaurant ubud, …") are not page content.
			}
			$atoms = bagus_cv_html_atoms( $s['editor'] ?? '' );
			break;

		case 'html':
			$atoms = array_values(
				array_filter(
					bagus_cv_html_atoms( $s['html'] ?? '' ),
					fn( $a ) => in_array( $a[0], array( 'table', 'embed', 'img' ), true ) || ( in_array( $a[0], array( 'p', 'h', 'list' ), true ) && false === strpos( wp_json_encode( $a ), '{' ) )
				)
			);
			break;

		case 'shortcode':
			if ( ! empty( $s['shortcode'] ) && ! preg_match( '/elementor|contact-form-7|wpforms|fluentform|gravityform/i', $s['shortcode'] ) ) {
				$atoms[] = array( 'raw', bagus_b_shortcode( $s['shortcode'] ) );
			}
			break;

		case 'image':
			if ( ! empty( $s['image']['url'] ) && bagus_cv_is_img( $s['image']['url'] ) ) {
				$atoms[] = array( 'img', $s['image']['url'], bagus_el_alt( $s['image'] ), 'custom' === ( $s['link_to'] ?? '' ) ? bagus_cv_link( $s['link'] ?? '' ) : '' );
			}
			break;

		case 'image-carousel':
		case 'image-gallery':
		case 'basic-gallery':
		case 'gallery':
		case 'media-carousel':
		case 'slides':
		case 'qi_addons_for_elementor_image_slider':
		case 'qi_addons_for_elementor_image_gallery':
		case 'qi_addons_for_elementor_image_gallery_masonry':
		case 'pp-image-slider':
		case 'pp-image-gallery':
		case 'ucaddon_uc_slider_image':
		case 'ucaddon_uc_image_carousel':
			if ( ! empty( $s['galleries'] ) && is_array( $s['galleries'] ) ) { // Elementor Pro filterable gallery.
				foreach ( $s['galleries'] as $g ) {
					$imgs = array();
					foreach ( (array) ( $g['multiple_gallery'] ?? array() ) as $img ) {
						if ( ! empty( $img['url'] ) ) {
							$imgs[] = array( $img['url'], bagus_el_alt( $img ) );
						}
					}
					if ( $imgs ) {
						if ( ! empty( $g['gallery_title'] ) ) {
							$atoms[] = array( 'h', 3, bagus_el_text( $g['gallery_title'] ) );
						}
						$atoms[] = array( 'gallery', $imgs, '' );
					}
				}
				break;
			}
			$imgs = bagus_cv_images_in( $s );
			if ( $imgs ) {
				// Sliders / carousels stay a one-row swipe carousel; grid galleries may become a photo grid.
				$atoms[] = array( 'gallery', $imgs, preg_match( '/slider|carousel|slides/', $type ) ? 'slider' : '' );
			}
			break;

		case 'video':
			$url = $s['youtube_url'] ?? $s['vimeo_url'] ?? ( $s['external_url']['url'] ?? '' );
			if ( $url ) {
				$atoms[] = array( 'embed', $url );
			}
			break;

		case 'button':
			$url = bagus_cv_link( $s['link'] ?? '' );
			if ( $url ) {
				$atoms[] = array( 'btn', bagus_el_text( $s['text'] ?? __( 'Read More', 'bagus' ) ), $url );
			}
			break;

		case 'icon-list':
		case 'ha-feature-list':
		case 'price-list':
			$items = array();
			foreach ( (array) ( $s['icon_list'] ?? $s['list_items'] ?? $s['features_list'] ?? $s['price_list'] ?? array() ) as $item ) {
				$item = (array) $item;
				$t    = bagus_el_text( $item['text'] ?? $item['title'] ?? $item['feature_text'] ?? '' );
				if ( '' !== $t ) {
					$u       = bagus_cv_link( $item['link'] ?? '' );
					$items[] = $u ? '<a href="' . esc_url( $u ) . '">' . esc_html( $t ) . '</a>' : esc_html( $t );
				}
			}
			if ( $items ) {
				$atoms[] = array( 'list', $items, false, 'icon-list' === $type || 'ha-feature-list' === $type ? 'features' : '' );
			}
			break;

		case 'form':
		case 'ha-cf7':
		case 'pp-contact-form-7':
		case 'wpforms':
			// Elementor Pro forms → Bagus Booking Forms with the same fields (when that plugin is active).
			if ( 'form' === $type && function_exists( 'bagus_forms_import_elementor' ) && ! empty( $s['form_fields'] ) ) {
				$fid = bagus_forms_import_elementor( $s, $ctx['title'] );
				if ( $fid ) {
					$atoms[] = array( 'raw', bagus_b_shortcode( '[bagus_form id="' . (int) $fid . '"]' ) );
				}
				break; // 0 = e-mail sign-up only: the theme footer already has the newsletter form.
			}
			$atoms[] = array( 'raw', bagus_b_shortcode( '[bagus_contact_form subject="' . esc_attr( $ctx['title'] ) . '"]' ) );
			break;

		case 'posts':
		case 'loop-grid':
		case 'loop-carousel':
		case 'portfolio':
			$atoms[] = array( 'raw', '<!-- wp:latest-posts {"postsToShow":3,"displayPostDate":true,"displayFeaturedImage":true,"featuredImageSizeSlug":"medium_large","postLayout":"grid","columns":3} /-->' );
			break;

		case 'nested-tabs':
		case 'nested-accordion':
			$titles = array();
			$ids    = array();
			foreach ( (array) ( $s['tabs'] ?? $s['items'] ?? array() ) as $t ) {
				$t        = (array) $t;
				$titles[] = bagus_el_text( $t['tab_title'] ?? $t['item_title'] ?? '' );
				$ids[]    = sanitize_html_class( (string) ( $t['element_id'] ?? '' ) );
			}
			$panels = array();
			foreach ( $kids as $i => $kid ) {
				$title = '' !== ( $titles[ $i ] ?? '' ) ? $titles[ $i ] : sprintf( 'Tab %d', $i + 1 );
				$sub   = array_merge( $ctx, array( 'tab' => $title, 'depth' => $ctx['depth'] + 1 ) );
				// The panel container itself may hold widgets directly.
				$panels[] = array( $title, bagus_cv_blocks( array( array( 'elType' => 'container', 'elements' => (array) ( $kid['elements'] ?? array() ) ) ), $sub ), $ids[ $i ] ?? '' );
			}
			if ( $panels ) {
				$atoms[] = array( 'nested-tabs' === $type ? 'tabs' : 'acc', $panels );
			}
			return $atoms;

		case 'accordion':
		case 'toggle':
		case 'tabs':
			$panels = array();
			foreach ( (array) ( $s['tabs'] ?? array() ) as $t ) {
				$t        = (array) $t;
				$panels[] = array( bagus_el_text( $t['tab_title'] ?? '' ), bagus_cv_render_atoms( bagus_cv_html_atoms( $t['tab_content'] ?? '' ), array_merge( $ctx, array( 'tab' => bagus_el_text( $t['tab_title'] ?? '' ) ) ) ) );
			}
			if ( $panels ) {
				$atoms[] = array( 'tabs' === $type ? 'tabs' : 'acc', $panels );
			}
			break;

		case 'bagus_buttons_center':
			$atoms[] = array( 'raw', bagus_b_buttons( (array) ( $s['buttons'] ?? array() ), true ) );
			break;

		case 'divider':
		case 'spacer':
			$atoms[] = array( 'div' );
			break;

		case 'icon':
		case 'menu-anchor':
		case 'nav-menu':
		case 'social-icons':
		case 'ha-social-icons':
		case 'theme-site-logo':
		case 'counter':
		case 'reviews':
		case 'testimonial':
		case 'google_maps':
		case 'lottie':
			break;

		default: // Add-on cards: hover boxes, image accordions, icon boxes …
			foreach ( bagus_cv_generic_cards( $s ) as $c ) {
				$atoms[] = array( 'card', $c );
			}
	}

	if ( $kids ) {
		$atoms = array_merge( $atoms, bagus_cv_atoms( $kids, $ctx ) );
	}
	return $atoms;
}

/* --------------------------------------------------------------------------
 * 4. Atoms → blocks
 * ------------------------------------------------------------------------ */

/**
 * Does this container place its children side by side on desktop (photo next
 * to text)? Elementor containers stack (column) unless set to row; old
 * sections always put their columns side by side.
 */
function bagus_cv_is_row( $el ) {
	$s = (array) ( $el['settings'] ?? array() );
	if ( 'section' === ( $el['elType'] ?? '' ) ) {
		return count( (array) ( $el['elements'] ?? array() ) ) > 1;
	}
	if ( 'grid' === ( $s['container_type'] ?? '' ) ) {
		return (int) ( $s['grid_columns_grid']['size'] ?? 3 ) > 1;
	}
	$kids = array_filter( (array) ( $el['elements'] ?? array() ), fn( $k ) => ! empty( $k ) );
	return count( $kids ) > 1 && in_array( (string) ( $s['flex_direction'] ?? '' ), array( 'row', 'row-reverse' ), true );
}

/** Is an atom a photo (image or slider)? */
function bagus_cv_is_media( $a ) {
	return in_array( $a[0], array( 'img', 'gallery' ), true );
}

/** First [url, alt] of a media atom. */
function bagus_cv_first_img( $a ) {
	return 'img' === $a[0] ? array( $a[1], $a[2] ) : $a[1][0];
}

/**
 * A "row item": one photo/slider + one heading + text / list / buttons.
 *
 * @return array|null [media atom, heading text, body atoms]
 */
function bagus_cv_as_item( $atoms ) {
	$atoms = array_values( array_filter( $atoms, fn( $a ) => ! in_array( $a[0], array( 'div', 'anchor' ), true ) ) );
	$media = array_values( array_filter( $atoms, 'bagus_cv_is_media' ) );
	$heads = array_values( array_filter( $atoms, fn( $a ) => 'h' === $a[0] ) );
	if ( 1 !== count( $media ) || 1 !== count( $heads ) ) {
		return null;
	}
	foreach ( $atoms as $a ) {
		if ( ! in_array( $a[0], array( 'img', 'gallery', 'h', 'p', 'list', 'btn' ), true ) ) {
			return null;
		}
	}
	$mi = array_search( $media[0], $atoms, true );
	if ( $mi > 0 && $mi < count( $atoms ) - 1 && ! ( 1 === $mi && 'h' === $atoms[0][0] ) ) {
		return null; // Photo in the middle of the text: a normal section, not a row.
	}
	$body  = array_values( array_filter( $atoms, fn( $a ) => ! bagus_cv_is_media( $a ) && 'h' !== $a[0] ) );
	$right = array_search( $media[0], $atoms, true ) === count( $atoms ) - 1 && count( $atoms ) > 1; // Photo after the text in the original.
	return array( $media[0], $heads[0][2], $body, $right );
}

/** Render a run of row items: list post type entries, or Media & Text rows. */
function bagus_cv_render_items( $items, $ctx ) {
	$type = count( $items ) >= 3 ? bagus_cv_list_type( $ctx, 'rows' ) : '';
	if ( $type ) {
		$ids = array();
		foreach ( $items as $i => $it ) {
			$text  = '';
			$link  = '';
			$label = '';
			foreach ( $it[2] as $a ) {
				if ( 'p' === $a[0] ) {
					$text .= bagus_b_p( $a[1] );
				} elseif ( 'list' === $a[0] ) {
					$text .= bagus_b_list( $a[1], $a[2] );
				} elseif ( 'btn' === $a[0] && ! $link ) {
					$link  = $a[2];
					$label = $a[1];
				}
			}
			$img   = bagus_cv_first_img( $it[0] );
			$ids[] = bagus_cv_save_item( $type, $it[1], $text, $img[0], $img[1], $link, $label, array_merge( $ctx, array( 'order' => $i, 'right' => ! empty( $it[3] ) ) ) );
		}
		$ids = array_filter( $ids );
		if ( $ids ) {
			return bagus_b_shortcode( '[bagus_list type="' . $type . '" ids="' . implode( ',', $ids ) . '"]' );
		}
	}
	$out = '';
	foreach ( $items as $it ) {
		$out  .= $it[4] ?? '';
		$video = '';
		foreach ( array_merge( array( $it[0] ), $it[2] ) as $a ) {
			$u = 'img' === $a[0] ? $a[3] : ( 'btn' === $a[0] ? $a[2] : '' );
			if ( $u && preg_match( '#(youtube\.com/watch|youtu\.be/|vimeo\.com/\d)#', $u ) ) {
				$video = $u;
			}
		}
		if ( $video ) { // Video rows: the film itself instead of a photo + "Video" button.
			$body  = array_values( array_filter( $it[2], fn( $a ) => ! ( 'btn' === $a[0] && $a[2] === $video ) ) );
			$out  .= bagus_b_columns( array( bagus_b_embed( $video ), bagus_b_h( $it[1], $ctx['tab'] ? 3 : 2 ) . bagus_cv_render_atoms( $body, $ctx ) ), 'is-style-photo-row' . ( ! empty( $it[3] ) ? ' is-flipped' : '' ) );
			continue;
		}
		$inner = bagus_b_h( $it[1], $ctx['tab'] ? 3 : 2 ) . bagus_cv_render_atoms( $it[2], $ctx );
		if ( 'img' === $it[0][0] || 1 === count( $it[0][1] ) ) {
			$img  = bagus_cv_first_img( $it[0] );
			$out .= bagus_b_media_text( $img[0], $img[1], $inner, ! empty( $it[3] ) );
		} else {
			$out .= bagus_b_columns( array( bagus_b_gallery( $it[0][1] ), $inner ), 'is-style-photo-row' . ( ! empty( $it[3] ) ? ' is-flipped' : '' ) );
		}
	}
	return $out;
}

/** Render cards: list post type entries, or a card grid. */
function bagus_cv_render_cards( $cards, $ctx ) {
	$type = bagus_cv_list_type( $ctx, 'cards' );
	if ( $type ) {
		$ids = array();
		foreach ( $cards as $i => $c ) {
			$text  = '' !== trim( $c['text'] ) ? bagus_cv_render_atoms( bagus_cv_html_atoms( $c['text'] ), $ctx ) : '';
			$ids[] = bagus_cv_save_item( $type, $c['title'] ? $c['title'] : $c['alt'], $text, $c['img'], $c['alt'], $c['link'], $c['label'], array_merge( $ctx, array( 'order' => $i ) ) );
		}
		$ids = array_filter( $ids );
		if ( $ids ) {
			return bagus_b_shortcode( '[bagus_list type="' . $type . '" layout="cards" ids="' . implode( ',', $ids ) . '"]' );
		}
	}
	$cols = array();
	foreach ( $cards as $c ) {
		$body   = $c['title'] ? bagus_b_h( $c['title'], 3 ) : '';
		$body  .= '' !== trim( $c['text'] ) ? bagus_cv_render_atoms( bagus_cv_html_atoms( $c['text'] ), $ctx ) : '';
		$body  .= $c['link'] ? bagus_b_buttons( array( array( $c['label'] ? $c['label'] : __( 'Discover', 'bagus' ), $c['link'] ) ) ) : '';
		$inner  = $c['img'] ? bagus_b_img( $c['img'], $c['alt'], $c['link'] ) . bagus_b_group( $body, 'card-glass__body' ) : $body;
		$cols[] = bagus_b_group( $inner, $c['img'] ? 'is-style-card has-photo card-glass' : 'is-style-card' );
	}
	return bagus_b_columns( $cols, 'is-style-swipe' . ( count( $cols ) > 4 ? ' is-grid' : '' ) );
}

/** Which list post type (if any) a run of items belongs to. */
function bagus_cv_list_type( $ctx, $layout ) {
	$type = '';
	if ( function_exists( 'post_type_exists' ) ) {
		$hay = strtolower( $ctx['slug'] . ' ' . $ctx['title'] . ' ' . $ctx['tab'] );
		$map = 'rows' === $layout ? array( 'bagus_destination' => '/destination/', 'bagus_award' => '/award/' ) : array( 'bagus_offer' => '/offer|promo|deal/' );
		foreach ( $map as $t => $re ) {
			if ( preg_match( $re, $hay ) && post_type_exists( $t ) ) {
				$type = $t;
				break;
			}
		}
	}
	return (string) apply_filters( 'bagus_migration_list_type', $type, $ctx, $layout );
}

/** Create or update one list entry (matched by title within its type). */
function bagus_cv_save_item( $type, $title, $content, $img, $alt, $link, $label, $ctx ) {
	$title = bagus_el_text( $title );
	if ( '' === $title || ! empty( $ctx['dry'] ) ) {
		return 0;
	}
	if ( strtoupper( $title ) === $title ) {
		$title = ucwords( strtolower( $title ) );
	}
	$existing = get_posts( array( 'post_type' => $type, 'title' => $title, 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids' ) );
	$args     = array(
		'post_type'    => $type,
		'post_title'   => wp_slash( $title ),
		'post_content' => wp_slash( $content ),
		'post_status'  => 'publish',
		'menu_order'   => (int) ( $ctx['order'] ?? 0 ),
	);
	if ( $existing ) {
		$args['ID'] = $existing[0];
		$id         = wp_update_post( $args, true );
	} else {
		$id = wp_insert_post( $args, true );
	}
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}
	if ( $img ) {
		$att = attachment_url_to_postid( preg_replace( '/-\d+x\d+(\.\w+)$/', '$1', $img ) );
		if ( $att ) {
			set_post_thumbnail( $id, $att );
		}
		update_post_meta( $id, '_bagus_image', esc_url_raw( $img ) );
		update_post_meta( $id, '_bagus_image_alt', sanitize_text_field( $alt ) );
	}
	update_post_meta( $id, '_bagus_media_right', ! empty( $ctx['right'] ) ? '1' : '' );
	update_post_meta( $id, '_bagus_link', esc_url_raw( $link ) );
	update_post_meta( $id, '_bagus_link_label', sanitize_text_field( $label ) );
	return (int) $id;
}

/**
 * Atoms → blocks, in order, with small patterns (galleries, button rows,
 * facilities, inline row items).
 */
function bagus_cv_render_atoms( $atoms, $ctx ) {
	$atoms = array_values( array_filter( $atoms, fn( $a ) => 'div' !== $a[0] ) );
	$out   = '';
	$n     = count( $atoms );
	$k     = 0;
	$btns  = array();
	$cards = array();
	$flush = function () use ( &$out, &$btns, &$cards, $ctx ) {
		if ( $btns ) {
			$out .= bagus_b_buttons( $btns );
			$btns = array();
		}
		if ( $cards ) {
			$out  .= bagus_cv_render_cards( $cards, $ctx );
			$cards = array();
		}
	};
	$hl = $ctx['tab'] ? 3 : 2; // Section heading level inside tabs.
	while ( $k < $n ) {
		$a = $atoms[ $k ];
		if ( 'btn' !== $a[0] && 'card' !== $a[0] ) {
			$flush();
		}
		switch ( $a[0] ) {
			case 'btn':
				$btns[] = array( $a[1], $a[2] );
				break;
			case 'card':
				$cards[] = $a[1];
				break;
			case 'p':
				$out .= bagus_b_p( $a[1] );
				break;
			case 'list':
				$out .= bagus_b_list( $a[1], $a[2], $a[3] ?? '' );
				break;
			case 'h':
				// Facilities: ≥ 2 heading + list pairs.
				if ( isset( $atoms[ $k + 3 ] ) && 'list' === $atoms[ $k + 1 ][0] && 'h' === $atoms[ $k + 2 ][0] && 'list' === $atoms[ $k + 3 ][0] ) {
					$facs = '';
					while ( $k + 1 < $n && 'h' === $atoms[ $k ][0] && 'list' === $atoms[ $k + 1 ][0] ) {
						$facs .= bagus_b_group( bagus_b_h( $atoms[ $k ][2], 3 ) . bagus_b_list( $atoms[ $k + 1 ][1], $atoms[ $k + 1 ][2] ), 'facility' );
						$k    += 2;
					}
					$out .= bagus_b_group( $facs, 'is-style-facilities' );
					continue 2;
				}
				// Heading + photo + text (h i t …): a row item too.
				if ( ! empty( $ctx['row'] ) && isset( $atoms[ $k + 2 ] ) && 'img' === $atoms[ $k + 1 ][0] && in_array( $atoms[ $k + 2 ][0], array( 'p', 'list' ), true ) && $a[1] >= $hl ) {
					$items = array();
					while ( $k + 2 < $n && 'h' === $atoms[ $k ][0] && 'img' === $atoms[ $k + 1 ][0] && in_array( $atoms[ $k + 2 ][0], array( 'p', 'list' ), true ) ) {
						$j    = $k + 2;
						$body = array();
						while ( $j < $n && in_array( $atoms[ $j ][0], array( 'p', 'list', 'btn' ), true ) ) {
							$body[] = $atoms[ $j ];
							$j++;
						}
						$items[] = array( $atoms[ $k + 1 ], $atoms[ $k ][2], $body );
						$k       = $j;
					}
					$out .= bagus_cv_render_items( $items, $ctx );
					continue 2;
				}
				// "Valid Stay Period / 18 – 20 March 2026 / Valid for …": a run of short headings → highlight box.
				$run = 0;
				while ( isset( $atoms[ $k + $run ] ) && 'h' === $atoms[ $k + $run ][0] ) {
					$run++;
				}
				if ( ( $run >= 3 || ( 2 === $run && preg_match( '/\d/', $atoms[ $k + 1 ][2] ) ) ) && mb_strlen( $a[2] ) <= 40 && ! ( isset( $atoms[ $k + $run ] ) && 'list' === $atoms[ $k + $run ][0] ) ) {
					$box = bagus_b_h( $a[2], $hl + 1, 'highlight__title' ) . bagus_b_p( esc_html( $atoms[ $k + 1 ][2] ), 'highlight__lead' );
					for ( $j = 2; $j < $run; $j++ ) {
						$box .= bagus_b_p( esc_html( $atoms[ $k + $j ][2] ), 'highlight__note' );
					}
					$out .= bagus_b_group( $box, 'is-style-highlight' );
					$k   += $run;
					continue 2;
				}
				if ( bagus_cv_is_brand( $a[2] ) ) {
					break; // A heading that is only the resort's name ("BAGUS JATI"): the header already shows it.
				}
				if ( ( $k > 0 && 'h' === $atoms[ $k - 1 ][0] && strtolower( $atoms[ $k - 1 ][2] ) === strtolower( $a[2] ) ) || ( strtolower( $a[2] ) === strtolower( $ctx['title'] ) && 0 === $ctx['depth'] && '' === $out ) || ( $ctx['tab'] && strtolower( $a[2] ) === strtolower( $ctx['tab'] ) ) ) {
					break; // The theme prints the page title / the tab already names it.
				}
				$level = max( $hl, min( 4, $a[1] ) );
				$out  .= bagus_b_h( $a[2], $level, 2 === $level ? 'is-style-divider' : '' );
				break;
			case 'img':
			case 'gallery':
				// Inline row items: photo + heading + text, repeated (only where the original sits side by side).
				if ( ! empty( $ctx['row'] ) && isset( $atoms[ $k + 2 ] ) && 'h' === $atoms[ $k + 1 ][0] && in_array( $atoms[ $k + 2 ][0], array( 'p', 'list', 'btn' ), true ) ) {
					$items = array();
					while ( $k + 1 < $n && bagus_cv_is_media( $atoms[ $k ] ) && 'h' === $atoms[ $k + 1 ][0] ) {
						$j    = $k + 2;
						$body = array();
						while ( $j < $n && in_array( $atoms[ $j ][0], array( 'p', 'list', 'btn' ), true ) ) {
							$body[] = $atoms[ $j ];
							$j++;
						}
						$items[] = array( $atoms[ $k ], $atoms[ $k + 1 ][2], $body );
						$k       = $j;
					}
					$out .= bagus_cv_render_items( $items, $ctx );
					continue 2;
				}
				if ( 'gallery' === $a[0] ) {
					$gs   = 'slider' === ( $a[2] ?? '' ) || 'bg' === ( $a[2] ?? '' ) ? 'is-style-swipe' : ( count( $a[1] ) >= 9 ? 'is-style-grid' : 'is-style-grid-2' ); // Grid galleries in the original stay grids (calendar posters: 2 columns).
					$out .= 1 === count( $a[1] ) ? bagus_b_img( $a[1][0][0], $a[1][0][1] ) : bagus_b_gallery( $a[1], $gs );
					break;
				}
				$imgs = array( array( $a[1], $a[2] ) );
				while ( isset( $atoms[ $k + 1 ] ) && 'img' === $atoms[ $k + 1 ][0] && ! ( isset( $atoms[ $k + 2 ] ) && 'h' === $atoms[ $k + 2 ][0] ) ) {
					$k++;
					$imgs[] = array( $atoms[ $k ][1], $atoms[ $k ][2] );
				}
				$out .= 1 === count( $imgs ) ? bagus_b_img( $a[1], $a[2], $a[3] ) : bagus_b_gallery( $imgs, count( $imgs ) >= 9 ? 'is-style-grid' : 'is-style-swipe' );
				break;
			case 'table':
				$out .= $a[1] ? bagus_b_table( $a[1] ) : '';
				break;
			case 'embed':
				$out .= bagus_b_embed( $a[1] );
				break;
			case 'raw':
				$out .= $a[1];
				break;
			case 'anchor':
				$out .= bagus_cv_anchor_html( $a[1] );
				break;
			case 'tabs':
				$out .= bagus_cv_render_tabs( $a[1], $ctx );
				break;
			case 'acc':
				foreach ( $a[1] as $p ) {
					if ( '' !== trim( $p[1] ) ) {
						// A one-item accordion is used as a box in the original: keep it open.
						$out .= bagus_b_details( bagus_cv_label( $p[0] ), $p[1], 1 === count( $a[1] ) );
					}
				}
				break;
		}
		$k++;
	}
	$flush();
	return $out;
}

/** Tabs → Group "Tabs" with one panel per tab (a single tab is shown inline). */
function bagus_cv_render_tabs( $panels, $ctx ) {
	$panels = array_values( array_filter( $panels, fn( $p ) => '' !== trim( $p[1] ) ) );
	if ( ! $panels ) {
		return '';
	}
	if ( 1 === count( $panels ) ) {
		return $panels[0][1];
	}
	$inner = '';
	foreach ( $panels as $p ) {
		$inner .= bagus_b_group( bagus_b_h( bagus_cv_label( $p[0] ), 2, 'tab-panel__title', ! empty( $p[2] ) ? $p[2] : sanitize_title( $p[0] ) ) . $p[1], 'tab-panel' );
	}
	return bagus_b_group( $inner, 'is-style-tabs' );
}

/**
 * Element list (siblings) → blocks, recognising row items and cards that are
 * spread over sibling containers.
 */
function bagus_cv_blocks( $elements, $ctx ) {
	$units = array();
	$pre   = array();
	foreach ( (array) $elements as $el ) {
		$el      = (array) $el;
		$all     = bagus_cv_el_atoms( $el, $ctx );
		$real    = array_values( array_filter( $all, fn( $a ) => ! in_array( $a[0], array( 'div', 'anchor' ), true ) ) );
		$anchors = '';
		foreach ( $all as $a ) {
			if ( 'anchor' === $a[0] ) {
				$anchors .= bagus_cv_anchor_html( $a[1] );
			}
		}
		if ( ! $real ) {
			continue;
		}
		$pre[ count( $units ) ] = $anchors;
		$is_con = '' === (string) ( $el['widgetType'] ?? '' );
		$item   = $is_con && bagus_cv_is_row( $el ) ? bagus_cv_as_item( $real ) : null;
		if ( $item && false !== strpos( (string) ( $el['settings']['flex_direction'] ?? '' ), 'reverse' ) ) {
			$item[3] = ! $item[3]; // Elementor "row reverse": the photo shows on the other side.
		}
		$pairs  = count( $real ) % 2 ? array() : array_chunk( $real, 2 );
		if ( $pairs && ! array_filter( $pairs, fn( $p ) => 'h' !== $p[0][0] || 'list' !== $p[1][0] ) ) {
			$units[] = array( 'fac', $pairs );
		} elseif ( $item ) {
			$units[] = array( 'item', $item );
		} elseif ( count( array_filter( $real, fn( $a ) => 'card' === $a[0] ) ) === count( $real ) ) {
			$units[] = array( 'cards', array_map( fn( $a ) => $a[1], $real ) );
		} else {
			$units[] = array( 'atoms', $real, $el );
		}
	}

	// "Title + Book now" bars (rooms): heading left, button right, shown above the photos as in the original.
	foreach ( $units as $i => $u ) {
		if ( 'atoms' !== $u[0] || ! bagus_cv_is_row( $u[2] ) ) {
			continue;
		}
		$hs = array_filter( $u[1], fn( $a ) => 'h' === $a[0] );
		if ( 1 === count( $hs ) && ! array_filter( $u[1], fn( $a ) => ! in_array( $a[0], array( 'h', 'btn' ), true ) ) && array_filter( $u[1], fn( $a ) => 'btn' === $a[0] ) ) {
			$units[ $i ] = array( 'titlerow', reset( $hs )[2], array_values( array_map( fn( $a ) => array( $a[1], $a[2] ), array_filter( $u[1], fn( $a ) => 'btn' === $a[0] ) ) ) );
			if ( $i > 0 && 'atoms' === $units[ $i - 1 ][0] && ! array_filter( $units[ $i - 1 ][1], fn( $a ) => ! bagus_cv_is_media( $a ) ) ) {
				$tmp             = $units[ $i - 1 ];
				$units[ $i - 1 ] = $units[ $i ];
				$units[ $i ]     = $tmp;
			}
		}
	}

	$out = '';
	$n   = count( $units );
	for ( $k = 0; $k < $n; $k++ ) {
		$u    = $units[ $k ];
		$out .= $pre[ $k ] ?? '';
		if ( 'titlerow' === $u[0] ) {
			$out .= bagus_b_group( bagus_b_h( $u[1], $ctx['tab'] ? 3 : 2 ) . bagus_b_buttons( $u[2] ), 'is-style-title-row' );
			continue;
		}
		if ( 'item' === $u[0] ) {
			$first = $k;
			$items = array();
			while ( $k < $n && 'item' === $units[ $k ][0] ) {
				$it    = $units[ $k ][1];
				$it[4] = $k === $first ? '' : ( $pre[ $k ] ?? '' ); // Anchor of each row (the first was printed above).
				// A following sibling with only lists / text / buttons belongs to this item (room features).
				$next = $units[ $k + 1 ] ?? null;
				if ( $next && 'atoms' === $next[0] && ! array_filter( $next[1], fn( $a ) => ! in_array( $a[0], array( 'list', 'btn', 'p' ), true ) ) && array_filter( $next[1], fn( $a ) => 'list' === $a[0] ) ) {
					$it[2] = array_merge( array_values( array_filter( $it[2], fn( $a ) => 'btn' !== $a[0] ) ), $next[1] );
					$k++;
				}
				$items[] = $it;
				$k++;
			}
			$k--;
			$out .= bagus_cv_render_items( $items, $ctx );
		} elseif ( 'fac' === $u[0] ) {
			$pairs = $u[1];
			while ( isset( $units[ $k + 1 ] ) && 'fac' === $units[ $k + 1 ][0] ) {
				$k++;
				$pairs = array_merge( $pairs, $units[ $k ][1] );
			}
			if ( count( $pairs ) < 2 ) {
				$out .= bagus_cv_render_atoms( $pairs[0], $ctx );
				continue;
			}
			$facs = '';
			foreach ( $pairs as $p ) {
				$facs .= bagus_b_group( bagus_b_h( $p[0][2], 3 ) . bagus_b_list( $p[1][1], $p[1][2] ), 'facility' );
			}
			$out .= bagus_b_group( $facs, 'is-style-facilities' );
		} elseif ( 'cards' === $u[0] ) {
			$cards = $u[1];
			while ( isset( $units[ $k + 1 ] ) && 'cards' === $units[ $k + 1 ][0] ) {
				$k++;
				$cards = array_merge( $cards, $units[ $k ][1] );
			}
			$out .= bagus_cv_render_cards( $cards, $ctx );
		} else {
			$el      = $u[2];
			$kids    = isset( $el['elements'] ) && is_array( $el['elements'] ) ? $el['elements'] : array();
			$is_con  = '' === (string) ( $el['widgetType'] ?? '' );
			$sub_con = count( array_filter( $kids, fn( $c ) => '' === (string) ( ( (array) $c )['widgetType'] ?? '' ) ) );
			// Side-by-side containers in the original stay side by side (photo | text, text | text …).
			if ( $is_con && bagus_cv_is_row( $el ) && $sub_con >= 2 && $sub_con === count( $kids ) && ! array_filter( $u[1], fn( $a ) => in_array( $a[0], array( 'tabs', 'card' ), true ) ) ) {
				$cols  = array();
				$media = array();
				foreach ( $kids as $kid ) {
					$ka = array_values( array_filter( bagus_cv_el_atoms( $kid, $ctx ), fn( $a ) => ! in_array( $a[0], array( 'div', 'anchor' ), true ) ) );
					if ( ! $ka ) {
						continue;
					}
					// A photo column may carry a short caption / title above the photo.
					$txt     = implode( ' ', array_map( fn( $a ) => is_string( $a[1] ?? null ) ? bagus_el_text( $a[2] ?? $a[1] ) : '', array_filter( $ka, fn( $a ) => ! bagus_cv_is_media( $a ) && 'embed' !== $a[0] ) ) );
					$media[] = (bool) array_filter( $ka, fn( $a ) => bagus_cv_is_media( $a ) || 'embed' === $a[0] ) && ! array_filter( $ka, fn( $a ) => ! in_array( $a[0], array( 'img', 'gallery', 'embed', 'h', 'p', 'btn' ), true ) ) && mb_strlen( $txt ) <= 160;
					$cols[]  = bagus_cv_blocks( array( $kid ), $ctx );
				}
				if ( 'row-reverse' === ( $el['settings']['flex_direction'] ?? '' ) ) {
					$cols  = array_reverse( $cols ); // Shown right-to-left in the original.
					$media = array_reverse( $media );
				}
				if ( 2 === count( $cols ) && in_array( true, $media, true ) ) {
					// One single photo beside a long text (event / package posters): show it whole, sticky.
					$mi     = $media[0] ? 0 : 1;
					$poster = 1 === substr_count( $cols[ $mi ], '<!-- wp:image' ) && false === strpos( $cols[ $mi ], 'wp:gallery' ) && strlen( wp_strip_all_tags( $cols[ 1 - $mi ] ) ) > 300;
					$out   .= bagus_b_columns( $cols, 'is-style-photo-row' . ( $media[1] && ! $media[0] ? ' is-flipped' : '' ) . ( $poster ? ' is-poster' : '' ) );
					continue;
				}
				if ( count( $cols ) >= 2 ) {
					// Text boxes side by side (treatments, activities, venues) → cards, like the original boxes.
					if ( ! in_array( true, $media, true ) ) {
						$cols = array_map( fn( $c ) => false === strpos( $c, 'wp:columns' ) && false === strpos( $c, 'is-style-card' ) && false === strpos( $c, 'is-style-features' ) && ( false !== strpos( $c, 'wp:heading' ) || false !== strpos( $c, 'wp:buttons' ) || false !== strpos( $c, 'wp:list' ) || false !== strpos( $c, '<p><strong>' ) ) ? bagus_b_group( $c, 'is-style-card' ) : $c, $cols );
					}
					$out .= bagus_b_columns( $cols, count( $cols ) >= 3 ? 'is-style-swipe' : 'is-style-split' );
					continue;
				}
				$out .= implode( '', $cols );
				continue;
			}
			// Containers holding containers: look for items / cards one level down.
			if ( $is_con && $sub_con >= 1 && count( $kids ) >= 2 ) {
				$bg   = array_values( array_filter( $u[1], fn( $a ) => 'gallery' === $a[0] && 'bg' === ( $a[2] ?? '' ) ) );
				$out .= $bg ? bagus_cv_render_atoms( $bg, $ctx ) : '';
				$out .= bagus_cv_blocks( $kids, $ctx );
			} elseif ( $is_con && 1 === count( $kids ) && '' === (string) ( ( (array) $kids[0] )['widgetType'] ?? '' ) ) {
				$out .= bagus_cv_blocks( $kids, $ctx );
			} else {
				$out .= bagus_cv_render_atoms( $u[1], array_merge( $ctx, array( 'row' => $is_con && bagus_cv_is_row( $el ) ) ) );
			}
		}
	}
	return $out;
}

/** An anchor target for menu links like /dining/#surya (duplicates are removed per page in bagus_cv_page()). */
function bagus_cv_anchor_html( $id ) {
	return '' === $id ? '' : '<!-- wp:html --><span id="' . esc_attr( $id ) . '" class="bagus-anchor"></span><!-- /wp:html -->';
}

/** Add centred buttons at the end of the last panel of the first Tabs widget inside $el. */
function bagus_cv_attach_to_last_tab( &$el, $buttons ) {
	if ( 'nested-tabs' === ( $el['widgetType'] ?? '' ) && ! empty( $el['elements'] ) ) {
		$last                                = count( $el['elements'] ) - 1;
		$el['elements'][ $last ]['elements'][] = array( 'elType' => 'widget', 'widgetType' => 'bagus_buttons_center', 'settings' => array( 'buttons' => $buttons ) );
		return true;
	}
	if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
		foreach ( $el['elements'] as &$kid ) {
			if ( bagus_cv_attach_to_last_tab( $kid, $buttons ) ) {
				return true;
			}
		}
	}
	return false;
}

/**
 * Whole page: hero, intro, then every section.
 *
 * @param array $data Elementor elements.
 * @param array $ctx  title, slug.
 * @return string Block markup.
 */
function bagus_cv_page( $data, $ctx ) {
	$ctx      = array_merge( array( 'title' => '', 'slug' => '', 'tab' => '', 'depth' => 0, 'dry' => false ), $ctx );
	$sections = array_values( (array) $data );
	$out      = array();
	while ( $sections && ! array_filter( bagus_cv_el_atoms( $sections[0], $ctx ), fn( $a ) => ! in_array( $a[0], array( 'div', 'anchor' ), true ) ) ) {
		array_shift( $sections ); // Empty spacer sections at the top.
	}

	// A row of buttons right after a tabs section belongs to its last tab (e.g. "Read more" under Calendar of Events).
	foreach ( $sections as $i => $sec ) {
		$next = $sections[ $i + 1 ] ?? null;
		if ( ! $next ) {
			break;
		}
		$na = array_values( array_filter( bagus_cv_el_atoms( $next, array_merge( $ctx, array( 'dry' => true ) ) ), fn( $a ) => ! in_array( $a[0], array( 'div', 'anchor' ), true ) ) );
		if ( ! $na || array_filter( $na, fn( $a ) => 'btn' !== $a[0] ) || ! bagus_cv_attach_to_last_tab( $sections[ $i ], array_map( fn( $a ) => array( $a[1], $a[2] ), $na ) ) ) {
			continue;
		}
		unset( $sections[ $i + 1 ] );
		$sections = array_values( $sections );
		break;
	}

	// Hero: first section that is only photos (slider / background).
	$first = $sections ? array_values( array_filter( bagus_cv_el_atoms( $sections[0], $ctx ), fn( $a ) => ! in_array( $a[0], array( 'div', 'anchor' ), true ) ) ) : array();
	if ( $first && ! array_filter( $first, fn( $a ) => ! bagus_cv_is_media( $a ) ) ) {
		$imgs = array();
		foreach ( $first as $a ) {
			foreach ( 'img' === $a[0] ? array( array( $a[1], $a[2] ) ) : $a[1] as $img ) {
				$imgs[ $img[0] ] = $img;
			}
		}
		$out[] = bagus_b_gallery( array_slice( array_values( $imgs ), 0, 8 ), 'is-style-hero' );
		array_shift( $sections );
	}

	// Intro: the first text-only section (kicker + title + divider + text).
	if ( $sections ) {
		$atoms = array_values( array_filter( bagus_cv_el_atoms( $sections[0], $ctx ), fn( $a ) => ! in_array( $a[0], array( 'div', 'anchor' ), true ) ) );
		$only  = $atoms && ! array_filter( $atoms, fn( $a ) => ! in_array( $a[0], array( 'h', 'p', 'list', 'btn' ), true ) );
		if ( $only && 'h' === $atoms[0][0] ) {
			array_shift( $sections );
			$heads = array();
			while ( $atoms && 'h' === $atoms[0][0] && count( $heads ) < 2 ) {
				$h = array_shift( $atoms );
				// The original page's own H1 (when it differs from the page title) becomes the page's
				// "Page title (H1)" option instead of a second title in the intro.
				if ( 1 === $h[1] && strtolower( $h[2] ) !== strtolower( $ctx['title'] ) && empty( $GLOBALS['bagus_cv_h1'] ) && ! bagus_cv_is_brand( $h[2] ) ) {
					$GLOBALS['bagus_cv_h1'] = $h[2];
					continue;
				}
				$heads[] = $h[2];
			}
			$heads = array_values( array_unique( array_filter( $heads, fn( $h ) => strtolower( $h ) !== strtolower( $ctx['title'] ) && ! bagus_cv_is_brand( $h ) ) ) );
			$intro = '';
			if ( 2 === count( $heads ) ) {
				$intro .= bagus_b_p( esc_html( $heads[0] ), 'intro__kicker' ) . bagus_b_h( $heads[1], 2, 'intro__title' );
			} elseif ( $heads ) {
				$intro .= bagus_b_h( $heads[0], 2, 'intro__title' );
			}
			$text = array_values( array_filter( $atoms, fn( $a ) => 'btn' !== $a[0] ) );
			$btns = array_values( array_filter( $atoms, fn( $a ) => 'btn' === $a[0] ) );
			if ( $text ) {
				$body   = bagus_cv_render_atoms( $text, array_merge( $ctx, array( 'depth' => 1 ) ) );
				$intro .= strlen( wp_strip_all_tags( $body ) ) > 600 ? bagus_b_group( $body, 'is-style-readmore' ) : $body;
			}
			if ( $btns ) {
				$intro .= bagus_b_buttons( array_map( fn( $a ) => array( $a[1], $a[2] ), $btns ) );
			}
			if ( '' !== $intro ) {
				$out[] = bagus_b_group( $intro, 'is-style-intro' );
			}
		}
	}

	$out[] = bagus_cv_blocks( $sections, $ctx );
	$html  = implode( "\n", array_filter( $out ) );
	// Each anchor id once (the first, where the section starts).
	$seen = array();
	return preg_replace_callback(
		'#<!-- wp:html --><span id="([^"]+)" class="bagus-anchor"></span><!-- /wp:html -->#',
		function ( $m ) use ( &$seen ) {
			if ( isset( $seen[ $m[1] ] ) ) {
				return '';
			}
			$seen[ $m[1] ] = true;
			return $m[0];
		},
		$html
	);
}

/**
 * Convert one page. Returns the new block content (and saves it unless $dry).
 *
 * @param int  $post_id Page ID.
 * @param bool $dry     Only return the markup.
 * @return string|WP_Error
 */
function bagus_convert_elementor_page( $post_id, $dry = false ) {
	$raw = get_post_meta( $post_id, '_elementor_data', true );
	if ( ! $raw || ( is_string( $raw ) && in_array( trim( $raw ), array( '[]', '{}', '""' ), true ) ) ) {
		return new WP_Error( 'bagus_no_elementor', __( 'This page has no Elementor data.', 'bagus' ) );
	}
	$data = is_array( $raw ) ? $raw : json_decode( is_string( $raw ) ? $raw : '', true );
	if ( ! is_array( $data ) ) {
		$data = json_decode( wp_unslash( (string) $raw ), true );
	}
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'bagus_bad_json', __( 'Elementor data could not be read.', 'bagus' ) );
	}
	$GLOBALS['bagus_cv_h1'] = '';
	$blocks = bagus_cv_page(
		$data,
		array(
			'title' => get_the_title( $post_id ),
			'slug'  => (string) get_post_field( 'post_name', $post_id ),
			'dry'   => $dry,
		)
	);
	if ( '' === trim( $blocks ) ) {
		return new WP_Error( 'bagus_empty', __( 'Nothing to convert on this page.', 'bagus' ) );
	}
	if ( $dry ) {
		return $blocks;
	}
	// Pages saved with an Elementor template ("Elementor Full Width", "Canvas" …) are refused by
	// wp_update_post() ("Invalid page template.") once that template no longer exists: reset it first.
	$tpl = (string) get_post_meta( $post_id, '_wp_page_template', true );
	if ( '' !== $tpl && 'default' !== $tpl && ! array_key_exists( $tpl, wp_get_theme()->get_page_templates( get_post( $post_id ), (string) get_post_type( $post_id ) ) ) ) {
		update_post_meta( $post_id, '_bagus_old_template', $tpl );
		update_post_meta( $post_id, '_wp_page_template', 'default' );
	}
	$res = wp_update_post( array( 'ID' => $post_id, 'post_content' => wp_slash( $blocks ) ), true ); // Old content stays as a revision.
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	update_post_meta( $post_id, '_elementor_edit_mode', '' ); // Elementor (if still active) no longer overrides the page.
	update_post_meta( $post_id, '_bagus_converted', current_time( 'mysql' ) );
	if ( ! empty( $GLOBALS['bagus_cv_h1'] ) && ! get_post_meta( $post_id, '_bagus_h1', true ) ) {
		update_post_meta( $post_id, '_bagus_h1', sanitize_text_field( bagus_cv_label( $GLOBALS['bagus_cv_h1'] ) === $GLOBALS['bagus_cv_h1'] ? $GLOBALS['bagus_cv_h1'] : ucwords( strtolower( $GLOBALS['bagus_cv_h1'] ) ) ) );
	}
	clean_post_cache( $post_id );
	return $blocks;
}

/* --------------------------------------------------------------------------
 * 5. Admin screen: Tools → Bagus: Convert pages
 *    Each page is converted in its own request (no time-outs, one broken
 *    page does not stop the rest, and every result is reported).
 * ------------------------------------------------------------------------ */

add_action(
	'admin_menu',
	function () {
		add_management_page( __( 'Bagus: Convert pages', 'bagus' ), __( 'Bagus: Convert pages', 'bagus' ), 'edit_pages', 'bagus-convert', 'bagus_convert_screen' );
	}
);

add_action(
	'wp_ajax_bagus_convert_one',
	function () {
		check_ajax_referer( 'bagus_convert', 'nonce' );
		$id = absint( $_POST['id'] ?? 0 );
		if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
			wp_send_json_error( array( 'message' => __( 'Not allowed.', 'bagus' ) ) );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 120 ); // phpcs:ignore
		}
		wp_raise_memory_limit( 'admin' );
		try {
			$r = bagus_convert_elementor_page( $id );
		} catch ( Throwable $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')' ) );
		}
		if ( is_wp_error( $r ) && in_array( $r->get_error_code(), array( 'bagus_no_elementor', 'bagus_empty' ), true ) ) {
			// Pages with an empty Elementor layout (only a title, or normal editor content): nothing to do.
			wp_send_json_success( array( 'status' => __( 'Skipped: no Elementor layout on this page (content unchanged)', 'bagus' ), 'url' => get_permalink( $id ), 'skipped' => true ) );
		}
		if ( is_wp_error( $r ) ) {
			wp_send_json_error( array( 'message' => $r->get_error_message() ) );
		}
		wp_send_json_success(
			array(
				'status' => sprintf( /* translators: %s: date */ __( 'Converted %s', 'bagus' ), get_post_meta( $id, '_bagus_converted', true ) ),
				'url'    => get_permalink( $id ),
			)
		);
	}
);

/** Render the converter screen. */
function bagus_convert_screen() {
	if ( ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	$pages = get_posts(
		array(
			'post_type'      => array( 'page', 'post' ),
			'post_status'    => array( 'publish', 'draft', 'private', 'pending', 'future' ),
			'posts_per_page' => -1,
			'meta_key'       => '_elementor_data', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	echo '<div class="wrap"><h1>' . esc_html__( 'Bagus: Convert Elementor pages to blocks', 'bagus' ) . '</h1>';
	echo '<p>' . esc_html__( 'Rebuilds each selected page with blocks in the Bagus layout, keeping its structure: hero slideshow, intro with Read more, tabs, accordions, photo & text rows, cards and facility lists. Destinations, awards and special offers become separate entries you can edit one by one. Pages are converted one at a time and each result is shown in the Status column. The previous content is saved as a revision and the Elementor data is not deleted, so a page can be restored at any time, and converted pages can be converted again.', 'bagus' ) . '</p>';
	if ( ! $pages ) {
		echo '<p><em>' . esc_html__( 'No pages with Elementor data were found.', 'bagus' ) . '</em></p></div>';
		return;
	}
	echo '<form id="bagus-convert">';
	echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Convert selected pages', 'bagus' ) . '</button> <span id="bagus-progress" style="margin-left:8px"></span></p>';
	echo '<table class="widefat striped"><thead><tr><td class="check-column"><input type="checkbox" onclick="document.querySelectorAll(\'.bagus-id\').forEach(c=>c.checked=this.checked)"></td><th>' . esc_html__( 'Page', 'bagus' ) . '</th><th>' . esc_html__( 'Status', 'bagus' ) . '</th></tr></thead><tbody>';
	foreach ( $pages as $p ) {
		$conv  = get_post_meta( $p->ID, '_bagus_converted', true );
		$front = (int) get_option( 'page_on_front' ) === (int) $p->ID;
		$raw   = get_post_meta( $p->ID, '_elementor_data', true );
		$empty = ! $raw || ( is_string( $raw ) && in_array( trim( $raw ), array( '[]', '{}', '""' ), true ) );
		if ( $empty ) {
			printf(
				'<tr><th class="check-column"><input class="bagus-id" type="checkbox" value="%1$d"></th><td><a href="%2$s" target="_blank">%3$s</a> <code>/%4$s/</code></td><td class="bagus-status" id="bagus-status-%1$d" style="color:#646970">%5$s</td></tr>',
				(int) $p->ID,
				esc_url( get_permalink( $p ) ),
				esc_html( get_the_title( $p ) ),
				esc_html( get_page_uri( $p ) ),
				esc_html__( 'No Elementor layout (empty or normal content): nothing to convert', 'bagus' )
			);
			continue;
		}
		printf(
			'<tr><th class="check-column"><input class="bagus-id" type="checkbox" value="%1$d" %4$s></th><td><strong><a href="%2$s" target="_blank">%3$s</a></strong> <code>/%5$s/</code></td><td class="bagus-status" id="bagus-status-%1$d">%6$s</td></tr>',
			(int) $p->ID,
			esc_url( get_permalink( $p ) ),
			esc_html( get_the_title( $p ) ),
			( $conv || $front ) ? '' : 'checked',
			esc_html( get_page_uri( $p ) ) . ( $front ? '</code> <em>' . esc_html__( '(homepage: shown with the theme sections, converting it is optional)', 'bagus' ) . '</em><code hidden>' : '' ),
			$conv ? esc_html( sprintf( /* translators: %s: date */ __( 'Converted %s', 'bagus' ), $conv ) ) : esc_html__( 'Elementor', 'bagus' )
		);
	}
	echo '</tbody></table></form></div>';
	?>
	<script>
	(() => {
		const form = document.getElementById('bagus-convert');
		const prog = document.getElementById('bagus-progress');
		const nonce = <?php echo wp_json_encode( wp_create_nonce( 'bagus_convert' ) ); ?>;
		const ajax = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
		const L = <?php echo wp_json_encode( array( 'busy' => __( 'Converting…', 'bagus' ), 'done' => __( 'converted', 'bagus' ), 'failed' => __( 'failed (see Status)', 'bagus' ) ) ); ?>;
		form.addEventListener('submit', async (e) => {
			e.preventDefault();
			const boxes = [...form.querySelectorAll('.bagus-id:checked')];
			if (!boxes.length) return;
			const btn = form.querySelector('button[type=submit]');
			btn.disabled = true;
			let ok = 0, bad = 0;
			for (const [i, box] of boxes.entries()) {
				const cell = document.getElementById('bagus-status-' + box.value);
				prog.textContent = `${i + 1} / ${boxes.length} …`;
				cell.style.color = '';
				cell.textContent = L.busy;
				try {
					const body = new URLSearchParams({ action: 'bagus_convert_one', nonce, id: box.value });
					const res = await fetch(ajax, { method: 'POST', credentials: 'same-origin', body });
					const text = await res.text();
					let json = null;
					try { json = JSON.parse(text.slice(text.indexOf('{'))); } catch (err) {}
					if (json && json.success && json.data.skipped) {
						box.checked = false;
						cell.style.color = '#646970';
						cell.textContent = '– ' + json.data.status;
					} else if (json && json.success) {
						ok++;
						box.checked = false;
						cell.textContent = '✓ ';
						const a = document.createElement('a');
						a.href = json.data.url; a.target = '_blank'; a.textContent = json.data.status;
						cell.append(a);
					} else {
						bad++;
						cell.style.color = '#b32d2e';
						cell.textContent = '✗ ' + (json && json.data && json.data.message ? json.data.message : `HTTP ${res.status}: ` + text.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 200));
					}
				} catch (err) {
					bad++;
					cell.style.color = '#b32d2e';
					cell.textContent = '✗ ' + err.message;
				}
			}
			prog.textContent = `${ok} ${L.done}` + (bad ? `, ${bad} ${L.failed}` : '');
			btn.disabled = false;
		});
	})();
	</script>
	<?php
}

/* --------------------------------------------------------------------------
 * 6. WP-CLI: wp bagus convert [<id>…] [--all] [--dry-run]
 * ------------------------------------------------------------------------ */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'bagus convert',
		function ( $args, $assoc ) {
			$ids = array_map( 'absint', $args );
			if ( ! empty( $assoc['all'] ) ) {
				$ids = get_posts( array( 'post_type' => array( 'page', 'post' ), 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_elementor_data', 'post_status' => 'any' ) ); // phpcs:ignore
			}
			foreach ( $ids as $id ) {
				try {
					$r = bagus_convert_elementor_page( $id, ! empty( $assoc['dry-run'] ) );
				} catch ( Throwable $e ) {
					$r = new WP_Error( 'bagus_fatal', $e->getMessage() );
				}
				if ( is_wp_error( $r ) ) {
					WP_CLI::warning( get_the_title( $id ) . ': ' . $r->get_error_message() );
				} elseif ( ! empty( $assoc['dry-run'] ) ) {
					WP_CLI::line( $r );
				} else {
					WP_CLI::success( get_the_title( $id ) . ' converted.' );
				}
			}
		}
	);
}
