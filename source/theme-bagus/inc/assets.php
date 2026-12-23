<?php
/**
 * Front-end assets: design tokens, fonts, CSS and the motion library.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Font choices offered in the Customizer (Google Fonts families).
 *
 * @return array<string,array{0:string,1:string}> key => [CSS family stack, Google query]
 */
function bagus_fonts() {
	return apply_filters(
		'bagus_fonts',
		array(
			'cormorant'  => array( '"Cormorant Garamond", Georgia, serif', 'Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400' ),
			'cinzel'     => array( 'Cinzel, "Times New Roman", serif', 'Cinzel:wght@400;500;600;700' ),
			'fraunces'   => array( 'Fraunces, Georgia, serif', 'Fraunces:opsz,wght@9..144,300..600' ),
			'playfair'   => array( '"Playfair Display", Georgia, serif', 'Playfair+Display:ital,wght@0,400..700;1,400' ),
			'dm-serif'   => array( '"DM Serif Display", Georgia, serif', 'DM+Serif+Display:ital@0;1' ),
			'jost'       => array( 'Jost, system-ui, sans-serif', 'Jost:wght@300..600' ),
			'manrope'    => array( 'Manrope, system-ui, sans-serif', 'Manrope:wght@300..700' ),
			'montserrat' => array( 'Montserrat, system-ui, sans-serif', 'Montserrat:wght@300..600' ),
			'inter'      => array( 'Inter, system-ui, sans-serif', 'Inter:wght@300..700' ),
			'system'     => array( 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif', '' ),
		)
	);
}

/**
 * Colour tokens from the Customizer.
 *
 * @return array<string,string>
 */
function bagus_colors() {
	$defaults = array(
		'primary'   => '#5e6c37', // Jungle green (buttons, icon tiles, headings).
		'secondary' => '#7a5a3a', // Teak brown (header, kickers).
		'accent'    => '#c4a168', // Temple gold (dividers, highlights).
		'ink'       => '#2b2824', // Text.
		'surface'   => '#f8f5ef', // Rice-paper background.
		'dark'      => '#2a2b28', // Charcoal (footer, dark bands).
	);
	// The active preset may bring its own colours (Customizer values still win).
	$preset_colors = function_exists( 'bagus_data' ) ? (array) bagus_data( 'colors' ) : array();
	foreach ( $preset_colors as $k => $v ) {
		if ( isset( $defaults[ $k ] ) && sanitize_hex_color( $v ) ) {
			$defaults[ $k ] = $v;
		}
	}
	$out = array();
	foreach ( $defaults as $k => $v ) {
		$val       = sanitize_hex_color( get_theme_mod( 'bagus_color_' . $k, $v ) );
		$out[ $k ] = $val ? $val : $v;
	}
	return apply_filters( 'bagus_colors', $out );
}

/** Font keys in use (heading + body) that need a web font. */
function bagus_font_keys() {
	$fonts = bagus_fonts();
	$keys  = array();
	foreach ( array( get_theme_mod( 'bagus_font_heading', 'cinzel' ), get_theme_mod( 'bagus_font_body', 'jost' ) ) as $key ) {
		if ( isset( $fonts[ $key ] ) && $fonts[ $key ][1] ) {
			$keys[] = $key;
		}
	}
	return array_unique( $keys );
}

/**
 * Google Fonts URL — only when a site opts in with
 * add_filter( 'bagus_external_fonts', '__return_true' ). By default the fonts
 * are served from the theme (assets/fonts), so no visitor IP address is sent
 * to Google (UU PDP Pasal 56: transfer ke luar negeri).
 */
function bagus_fonts_url() {
	if ( ! apply_filters( 'bagus_external_fonts', false ) ) {
		return '';
	}
	$fonts    = bagus_fonts();
	$families = array();
	foreach ( bagus_font_keys() as $key ) {
		$families[] = 'family=' . $fonts[ $key ][1];
	}
	return $families ? 'https://fonts.googleapis.com/css2?' . implode( '&', $families ) . '&display=swap' : '';
}

/** Self-hosted @font-face rules for the fonts in use. */
function bagus_fonts_css() {
	if ( bagus_fonts_url() ) {
		return '';
	}
	$css = '';
	foreach ( bagus_font_keys() as $key ) {
		$file = BAGUS_DIR . '/assets/fonts/' . $key . '.css';
		if ( file_exists( $file ) ) {
			$css .= preg_replace( '/url\(([\w.-]+\.woff2)\)/', 'url(' . BAGUS_URI . '/assets/fonts/$1)', (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}
	return $css;
}

/** Latin font files to preload (first paint without a font swap). */
function bagus_fonts_preload() {
	$urls = array();
	foreach ( bagus_font_keys() as $key ) {
		$file = BAGUS_DIR . '/assets/fonts/' . $key . '.css';
		if ( file_exists( $file ) && preg_match( '#/\* latin \*/\s*@font-face \{[^}]*?url\(([\w.-]+\.woff2)\)#', (string) file_get_contents( $file ), $m ) ) { // phpcs:ignore
			$urls[] = BAGUS_URI . '/assets/fonts/' . $m[1];
		}
	}
	return $urls;
}

/** Page background image URLs [desktop, phone] or empty. Preset `page_bg` => 'leaves' turns the theme image on. */
function bagus_page_bg() {
	$mode = (string) get_theme_mod( 'bagus_page_bg', '' );
	if ( '' === $mode ) {
		$mode = (string) ( bagus_data( 'page_bg' ) ?: 'none' );
	}
	if ( 'custom' === $mode ) {
		$url = (string) get_theme_mod( 'bagus_page_bg_image', '' );
		return $url ? array( $url, $url ) : array();
	}
	if ( 'leaves' === $mode ) {
		return array( BAGUS_URI . '/assets/img/page-bg.webp', BAGUS_URI . '/assets/img/page-bg-m.webp' );
	}
	return array();
}

/** Inline :root tokens. Everything else in main.css derives from these. */
function bagus_tokens_css() {
	$c     = bagus_colors();
	$fonts = bagus_fonts();
	$h     = $fonts[ get_theme_mod( 'bagus_font_heading', 'cinzel' ) ][0] ?? $fonts['cinzel'][0];
	$b     = $fonts[ get_theme_mod( 'bagus_font_body', 'jost' ) ][0] ?? $fonts['jost'][0];
	$r     = absint( get_theme_mod( 'bagus_radius', 6 ) );

	return sprintf(
		':root{--c-primary:%1$s;--c-accent:%2$s;--c-ink:%3$s;--c-surface:%4$s;--c-dark:%5$s;--f-head:%6$s;--f-body:%7$s;--radius:%8$dpx;--c-secondary:%9$s;' .
		'--wp--preset--color--primary:var(--c-primary);--wp--preset--color--accent:var(--c-accent);--wp--preset--color--ink:var(--c-ink);--wp--preset--color--surface:var(--c-surface);--wp--preset--color--dark:var(--c-dark)}',
		$c['primary'],
		$c['accent'],
		$c['ink'],
		$c['surface'],
		$c['dark'],
		$h,
		$b,
		$r,
		$c['secondary']
	) . ':root{--c-primary-text:' . bagus_readable_on_light( array( $c['primary'], $c['secondary'], $c['ink'] ) ) . '}' . bagus_logo_css();
}

/** First colour that reads on a light background (contrast 4.5:1 against white), e.g. Agro's light green → its dark olive. */
function bagus_readable_on_light( $colors ) {
	foreach ( (array) $colors as $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( ! preg_match( '/^[0-9a-f]{6}$/i', $hex ) ) {
			continue;
		}
		$l = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $w ) {
			$v  = hexdec( substr( $hex, $i * 2, 2 ) ) / 255;
			$l += $w * ( $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 ) );
		}
		if ( 1.05 / ( $l + 0.05 ) >= 4.5 ) {
			return '#' . $hex;
		}
	}
	return '#2b2824';
}

/** Logo size from the Customizer (Site Identity). Empty when nothing is set. */
function bagus_logo_css() {
	if ( bagus_logo_is_uniform() ) {
		return '';
	}
	$h  = min( 140, absint( get_theme_mod( 'bagus_logo_h', 0 ) ) );
	$hm = min( 100, absint( get_theme_mod( 'bagus_logo_h_m', 0 ) ) );
	$w  = min( 420, absint( get_theme_mod( 'bagus_logo_w', 0 ) ) );
	$f  = min( 200, absint( get_theme_mod( 'bagus_logo_footer_h', 0 ) ) );
	$css = '';
	if ( $w ) {
		$css .= sprintf( '.brand__img{max-width:%dpx}', $w );
	}
	if ( $hm ) {
		$css .= sprintf( '@media (max-width:1023px){:root{--header-h:%1$dpx}.site-header .brand__img{height:%2$dpx}}', max( 64, $hm + 16 ), $hm );
	}
	if ( $h ) {
		$css .= sprintf( '@media (min-width:1024px){:root{--header-h:%1$dpx}.site-header .brand__img{height:%2$dpx}}', max( 76, $h + 16 ), $h );
	}
	if ( $f ) {
		$css .= sprintf( '.footer-brand .brand__img{height:%dpx;max-width:%dpx}', $f, max( $w, 160, $f * 3 ) );
	}
	return $css;
}

add_action(
	'wp_enqueue_scripts',
	function () {
		$fonts_url = bagus_fonts_url();
		if ( $fonts_url ) {
			wp_enqueue_style( 'bagus-fonts', $fonts_url, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		}

		// main.min.css is built from main.css with `npx esbuild assets/css/main.css --minify --outfile=assets/css/main.min.css`.
		$css_file = file_exists( BAGUS_DIR . '/assets/css/main.min.css' ) ? 'main.min.css' : 'main.css';
		$css      = BAGUS_DIR . '/assets/css/' . $css_file;
		wp_enqueue_style( 'bagus', BAGUS_URI . '/assets/css/' . $css_file . '?b=' . ( file_exists( $css ) ? filemtime( $css ) : BAGUS_VERSION ), array(), BAGUS_VERSION . '.' . ( file_exists( $css ) ? filemtime( $css ) : '' ) );
		$bg = bagus_page_bg();
		wp_add_inline_style( 'bagus', bagus_fonts_css() . bagus_tokens_css() . ( $bg ? sprintf( ':root{--page-bg:url("%1$s");--page-bg-m:url("%2$s")}', esc_url( $bg[0] ), esc_url( $bg[1] ) ) : '' ) );

		// One bundled file (assets/js/app.min.js, built from app.js + lib/*.js with
		// `npx esbuild assets/js/app.js --bundle --minify --format=esm --outfile=assets/js/app.min.js`).
		// Separate module imports carry no version, so hosts/CDNs kept serving stale copies after updates.
		$js_file = file_exists( BAGUS_DIR . '/assets/js/app.min.js' ) ? 'app.min.js' : 'app.js';
		$js      = BAGUS_DIR . '/assets/js/' . $js_file;
		wp_enqueue_script_module(
			'bagus-app',
			BAGUS_URI . '/assets/js/' . $js_file . '?b=' . ( file_exists( $js ) ? filemtime( $js ) : BAGUS_VERSION ),
			array(),
			BAGUS_VERSION . '.' . ( file_exists( $js ) ? filemtime( $js ) : '' )
		);

		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}

		// The theme does not need jQuery / block library on the front page sections.
		if ( is_front_page() && 'sections' === get_theme_mod( 'bagus_home_mode', 'sections' ) ) {
			wp_dequeue_style( 'wp-block-library' );
			wp_dequeue_style( 'wp-block-library-theme' );
			wp_dequeue_style( 'global-styles' );
			wp_dequeue_style( 'classic-theme-styles' );
		}
	},
	20
);

/** Older WP (< 6.5) without the Script Modules API: print a module tag manually. */
if ( ! function_exists( 'wp_enqueue_script_module' ) ) {
	function wp_enqueue_script_module( $id, $src, $deps = array(), $ver = false ) { // phpcs:ignore
		add_action(
			'wp_footer',
			function () use ( $src, $ver ) {
				printf( '<script type="module" src="%s"></script>' . "\n", esc_url( add_query_arg( 'ver', $ver, $src ) ) );
			},
			99
		);
	}
}

/**
 * Flag JS early so reveal states never flash; if the module fails to boot
 * within 3.5s everything is revealed (content is never stuck hidden).
 */
add_action(
	'wp_head',
	function () {
		echo "<script>document.documentElement.classList.add('js');setTimeout(function(){if(!window.bagusReady)document.documentElement.classList.add('reveal-all')},3500)</script>\n";
	},
	0
);

/** Resource hints + LCP hero preload (Core Web Vitals). */
add_action(
	'wp_head',
	function () {
		if ( bagus_fonts_url() ) {
			echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
			echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
		} else {
			foreach ( bagus_fonts_preload() as $font ) {
				printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $font ) );
			}
		}
		$theme = bagus_colors()['primary'];
		printf( '<meta name="theme-color" content="%s">' . "\n", esc_attr( $theme ) );

		if ( is_front_page() && 'sections' === get_theme_mod( 'bagus_home_mode', 'sections' ) ) {
			$hero = bagus_data( 'hero' );
			$img  = bagus_image_attrs( $hero['image_id'] ?? ( $hero['image'] ?? '' ), 'full' );
			if ( $img['src'] ) {
				printf(
					'<link rel="preload" as="image" href="%s"%s%s fetchpriority="high">' . "\n",
					esc_url( $img['src'] ),
					$img['srcset'] ? ' imagesrcset="' . esc_attr( $img['srcset'] ) . '"' : '',
					$img['srcset'] ? ' imagesizes="100vw"' : ''
				);
			}
		}
	},
	2
);

/** Tag the Google Fonts stylesheet so it doesn't block rendering on slow links. */
add_filter(
	'style_loader_tag',
	function ( $html, $handle ) {
		if ( 'bagus-fonts' === $handle ) {
			$html = str_replace( "media='all'", "media='print' onload=\"this.media='all'\"", $html );
			$html .= '<noscript>' . str_replace( array( "media='print' onload=\"this.media='all'\"" ), "media='all'", $html ) . '</noscript>';
		}
		return $html;
	},
	10,
	2
);

/** Editor: same tokens so blocks preview with the brand colours. */
add_action(
	'enqueue_block_editor_assets',
	function () {
		$fonts_url = bagus_fonts_url();
		if ( $fonts_url ) {
			wp_enqueue_style( 'bagus-editor-fonts', $fonts_url, array(), null ); // phpcs:ignore
		}
		wp_register_style( 'bagus-editor-tokens', false, array(), BAGUS_VERSION );
		wp_enqueue_style( 'bagus-editor-tokens' );
		wp_add_inline_style( 'bagus-editor-tokens', bagus_fonts_css() . bagus_tokens_css() );
	}
);

/*
 * The older "Bagus Design System" plugin restyled the Elementor sites. With
 * this theme it only fights the theme's fonts, sizes and colours (Montserrat
 * 14px body, other kicker styles), so its front-end files are not loaded.
 * Deactivating the plugin is the clean fix; the notice says so.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		foreach ( array( 'bagus-ds-core', 'bagus-ds-site', 'bagus-ds-fonts', 'bagus-ds-print' ) as $h ) {
			wp_dequeue_style( $h );
			wp_deregister_style( $h );
		}
		wp_dequeue_script( 'bagus-ds-motion' );
	},
	999
);
add_action(
	'wp_print_styles',
	function () {
		global $wp_styles;
		foreach ( (array) ( $wp_styles->queue ?? array() ) as $h ) {
			$src = (string) ( $wp_styles->registered[ $h ]->src ?? '' );
			if ( false !== strpos( $src, 'bagus-design-system/' ) ) {
				wp_dequeue_style( $h );
			}
		}
	},
	1
);
add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'activate_plugins' ) || ! function_exists( 'is_plugin_active' ) ) {
			return;
		}
		foreach ( array_keys( get_plugins() ) as $file ) {
			if ( 0 === strpos( $file, 'bagus-design-system/' ) && is_plugin_active( $file ) ) {
				echo '<div class="notice notice-warning"><p>' . esc_html__( 'The Bagus theme now handles fonts, colours and layout itself. Please deactivate the old “Bagus Design System” plugin (Plugins → Deactivate); its styles are already switched off on the front end.', 'bagus' ) . '</p></div>';
				return;
			}
		}
	}
);
