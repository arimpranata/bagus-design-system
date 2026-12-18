<?php
/**
 * Portable links: moving the site between staging and the main domain
 * (dev.bagusjati.com ⇄ bagusjati.com) never leaves links, images or pages
 * pointing at the other copy.
 *
 * 1. Front end: any URL on a sibling host (dev., staging., www., the main
 *    domain) is written as the current host. On the main domain this covers
 *    pages, images and files; on a staging copy only page links are moved
 *    (images stay where they are, a staging copy may not hold every upload).
 * 2. Tools → Bagus: Link check — lists links to the other copy, pages that
 *    do not exist and images whose file is missing, and can write the
 *    current host into the database for good.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

/** This site's host (no www.). */
function bagus_current_host() {
	return strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
}

/** Main domain: the current host without a staging prefix. */
function bagus_main_host() {
	return preg_replace( '/^(?:www|dev|staging|stg|stage|test|new|beta)\d*\./', '', bagus_current_host() );
}

/** Is this copy the main domain (or its www.)? */
function bagus_is_main_host() {
	return preg_replace( '/^www\./', '', bagus_current_host() ) === bagus_main_host();
}

/**
 * Hosts that belong to this site but are not the current host. Add more (an old
 * domain…) in Tools → Bagus: Link check or with the bagus_sibling_hosts filter.
 *
 * @return string[]
 */
function bagus_sibling_hosts() {
	$main  = bagus_main_host();
	$hosts = array( $main, 'www.' . $main, 'dev.' . $main, 'staging.' . $main, 'stg.' . $main );
	foreach ( preg_split( '/[\s,]+/', (string) get_option( 'bagus_old_hosts', '' ) ) as $h ) {
		$h = strtolower( trim( preg_replace( '#^https?://|/.*$#', '', $h ) ) );
		if ( $h ) {
			$hosts[] = $h;
		}
	}
	$cur = bagus_current_host();
	return array_values( array_diff( array_unique( apply_filters( 'bagus_sibling_hosts', $hosts ) ), array( $cur ) ) );
}

/** Media / file URL (left alone on a staging copy). */
function bagus_is_file_url( $path ) {
	return (bool) preg_match( '#/(wp-content|storage|core|wp-includes)/|\.(jpe?g|png|webp|gif|avif|svg|pdf|mp4|webm|zip|docx?|xlsx?|css|js|woff2?)(\?|$)#i', (string) $path );
}

/**
 * Rewrite sibling-host URLs in a piece of HTML/JSON to the current host.
 *
 * @param string $html  Markup.
 * @param bool   $files Also move image / file URLs.
 * @return string
 */
function bagus_portable_urls( $html, $files = null ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	$files = null === $files ? bagus_is_main_host() : $files;
	$cur   = bagus_current_host();
	foreach ( bagus_sibling_hosts() as $host ) {
		if ( false === stripos( $html, $host ) ) {
			continue;
		}
		$h = preg_quote( $host, '#' );
		// https://host/path, //host/path and the JSON-escaped https:\/\/host\/path.
		$html = preg_replace_callback(
			'#(https?:)?(//|\\\\/\\\\/)' . $h . '(?=[/\\\\"\'\s<>?\#)]|$)((?:\\\\/|/)[^"\'\s<>)]*)?#i',
			function ( $m ) use ( $cur, $files ) {
				$path = isset( $m[3] ) ? str_replace( '\\/', '/', $m[3] ) : '';
				if ( ! $files && bagus_is_file_url( $path ) ) {
					return $m[0];
				}
				return ( $m[1] ? 'https:' : '' ) . $m[2] . $cur . ( $m[3] ?? '' );
			},
			$html
		);
	}
	return $html;
}

/* Front end: one pass over the finished page (content, menus, widgets, JSON-LD, meta tags). */
add_action(
	'template_redirect',
	function () {
		if ( is_admin() || wp_doing_ajax() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_customize_preview() || ! bagus_sibling_hosts() ) {
			return;
		}
		ob_start( fn( $html ) => bagus_portable_urls( $html ) ); // ob_start passes a 2nd arg (phase); keep it out.
	},
	0
);

/**
 * Pictures and videos written as http:// are blocked or left blank by browsers
 * on an https page (mixed content, strict in Safari). Every such file URL is
 * served as https:// — all Bagus sites and the usual image hosts support it.
 */
function bagus_https_media( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, 'http://' ) ) {
		return $html;
	}
	return preg_replace( '#(?<=["\'(\s,=])http://(?=[^"\'\s)<>]+?\.(?:jpe?g|png|webp|gif|avif|svg|mp4|webm|ico)(?:[?\#"\'\s),]|$))#i', 'https://', $html );
}
add_action(
	'template_redirect',
	function () {
		if ( is_admin() || wp_doing_ajax() || is_feed() || ! is_ssl() ) {
			return;
		}
		ob_start( fn( $html ) => bagus_https_media( $html ) );
	},
	1
);

/* Converted content, menus and theme data also outside full pages (REST, feeds, shortcodes in widgets). */
foreach ( array( 'the_content', 'widget_text', 'widget_block_content', 'the_excerpt' ) as $bagus_hook ) {
	add_filter( $bagus_hook, 'bagus_portable_urls', 999 );
}
add_filter(
	'wp_nav_menu_objects',
	function ( $items ) {
		foreach ( $items as $item ) {
			$item->url = bagus_portable_urls( $item->url, true );
		}
		return $items;
	}
);

/* --------------------------------------------------------------------------
 * Tools → Bagus: Link check
 * ------------------------------------------------------------------------ */

/** Local file for an upload URL (works with a custom uploads path such as /storage/). */
function bagus_upload_file( $url ) {
	$up   = wp_get_upload_dir();
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	$base = (string) wp_parse_url( $up['baseurl'], PHP_URL_PATH );
	if ( $base && 0 === strpos( $path, $base . '/' ) ) {
		return $up['basedir'] . substr( rawurldecode( $path ), strlen( $base ) );
	}
	if ( false !== strpos( $path, '/wp-content/' ) ) {
		return untrailingslashit( ABSPATH ) . rawurldecode( $path );
	}
	return '';
}

/** Does a page / post / archive exist at this URL on this site? */
function bagus_url_resolves( $url ) {
	$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
	if ( '' === $path ) {
		return true;
	}
	if ( url_to_postid( home_url( '/' . $path . '/' ) ) ) {
		return true;
	}
	$pt = get_post_types( array( 'public' => true ) );
	if ( get_page_by_path( $path, OBJECT, array_values( $pt ) ) ) {
		return true;
	}
	return (bool) preg_match( '#^(wp-admin|wp-login\.php|feed|category|tag|author|page|search|sitemap|.*\.xml$)#', $path );
}

/**
 * Scan content, menus, meta and theme settings.
 *
 * @return array{other:array,pages:array,files:array,checked:int}
 */
function bagus_link_scan() {
	global $wpdb;
	$cur    = bagus_current_host();
	$hosts  = array_merge( array( $cur ), bagus_sibling_hosts() );
	$re     = '#(?:https?:)?(?://|\\\\/\\\\/)(' . implode( '|', array_map( fn( $h ) => preg_quote( $h, '#' ), $hosts ) ) . ')(?=[/\\\\"\'\s<>?\#)\]]|$)((?:\\\\/|/)[^"\'\s<>)\]]*)?#i';
	$out    = array( 'other' => array(), 'pages' => array(), 'files' => array(), 'checked' => 0 );
	$seen   = array();
	$where  = function ( $label, $edit ) {
		return array( $label, $edit );
	};
	$sources = array();
	$types   = array_values( array_diff( get_post_types( array( 'show_ui' => true ) ), array( 'attachment', 'bagus_entry', 'wp_block', 'wp_navigation' ) ) );
	$posts   = get_posts( array( 'post_type' => $types, 'post_status' => array( 'publish', 'private', 'draft', 'future' ), 'posts_per_page' => 3000, 'no_found_rows' => true ) );
	foreach ( $posts as $p ) {
		$sources[] = array( $p->post_content, $where( get_the_title( $p ) . ' (' . $p->post_type . ')', get_edit_post_link( $p->ID, 'raw' ) ) );
	}
	// Meta of those posts (list items, menu URLs, hero, Yoast images …).
	$meta = $wpdb->get_results( "SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE meta_value LIKE '%//%' AND meta_key NOT IN ('_elementor_data','_elementor_css','_elementor_page_assets','_wp_attachment_metadata','_bf_page','_bf_values') AND meta_key NOT LIKE '\\_oembed%' LIMIT 20000" ); // phpcs:ignore WordPress.DB
	foreach ( $meta as $m ) {
		$sources[] = array( $m->meta_value, $where( get_the_title( $m->post_id ) . ' — ' . $m->meta_key, get_edit_post_link( $m->post_id, 'raw' ) ) );
	}
	foreach ( (array) get_theme_mods() as $k => $v ) {
		if ( is_string( $v ) ) {
			$sources[] = array( $v, $where( 'Customizer — ' . $k, admin_url( 'customize.php' ) ) );
		}
	}
	foreach ( array( 'widget_text', 'widget_block', 'widget_custom_html', 'sidebars_widgets' ) as $opt ) {
		$sources[] = array( maybe_serialize( get_option( $opt ) ), $where( 'Widgets', admin_url( 'widgets.php' ) ) );
	}
	foreach ( $sources as list( $text, $loc ) ) {
		if ( ! is_string( $text ) || false === strpos( $text, '//' ) || ! preg_match_all( $re, $text, $mm, PREG_SET_ORDER ) ) {
			continue;
		}
		foreach ( $mm as $m ) {
			$host = strtolower( $m[1] );
			$path = str_replace( '\\/', '/', $m[2] ?? '/' );
			$path = preg_replace( '/[?#].*$|[.,;]+$/', '', $path ); // Query and #anchor don't change the page.
			$path = '' === $path ? '/' : $path;
			$key  = $host . $path . '|' . $loc[0];
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$out['checked']++;
			$url = 'https://' . $host . $path;
			if ( $host !== $cur ) {
				$out['other'][ $url ][] = $loc;
			}
			$local = home_url( $path );
			if ( bagus_is_file_url( $path ) ) {
				if ( preg_match( '#/(storage|wp-content/uploads)/#', $path ) ) {
					$file = bagus_upload_file( $local );
					if ( $file && ! file_exists( $file ) && ! file_exists( preg_replace( '/-\d+x\d+(\.\w+)$/', '$1', $file ) ) ) {
						$out['files'][ $path ][] = $loc;
					}
				} elseif ( preg_match( '#/(wp-content/plugins|core/modules)/#', $path ) ) {
					$out['files'][ $path ][] = $loc; // A plugin's demo image: gone once the plugin is removed.
				}
			} elseif ( ! bagus_url_resolves( $local ) ) {
				$out['pages'][ $path ][] = $loc;
			}
		}
	}
	return $out;
}

/**
 * Write the current host into the database (content, meta, menus, theme settings).
 * Serialized values are unserialized, fixed and saved again so their lengths stay right.
 *
 * @return int Rows changed.
 */
function bagus_link_fix_db() {
	global $wpdb;
	$n   = 0;
	$fix = function ( $v ) use ( &$fix ) {
		if ( is_string( $v ) ) {
			return bagus_portable_urls( $v, true );
		}
		if ( is_array( $v ) ) {
			return array_map( $fix, $v );
		}
		return $v;
	};
	$like = array();
	foreach ( bagus_sibling_hosts() as $h ) {
		$like[] = $wpdb->prepare( 'post_content LIKE %s', '%' . $wpdb->esc_like( '//' . $h ) . '%' );
	}
	if ( ! $like ) {
		return 0;
	}
	$rows = $wpdb->get_results( "SELECT ID, post_content FROM {$wpdb->posts} WHERE post_type NOT IN ('revision','bagus_entry') AND (" . implode( ' OR ', $like ) . ')' ); // phpcs:ignore WordPress.DB
	foreach ( $rows as $r ) {
		$new = bagus_portable_urls( $r->post_content, true );
		if ( $new !== $r->post_content ) {
			$wpdb->update( $wpdb->posts, array( 'post_content' => $new ), array( 'ID' => $r->ID ) ); // phpcs:ignore WordPress.DB
			clean_post_cache( $r->ID );
			$n++;
		}
	}
	$mlike = str_replace( 'post_content', 'meta_value', implode( ' OR ', $like ) );
	$metas = $wpdb->get_results( "SELECT meta_id, post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE meta_key NOT IN ('_bf_page','_bf_values') AND (" . $mlike . ')' ); // phpcs:ignore WordPress.DB
	foreach ( $metas as $m ) {
		$val = maybe_unserialize( $m->meta_value );
		$new = $fix( $val );
		if ( $new !== $val ) {
			update_metadata_by_mid( 'post', $m->meta_id, $new );
			$n++;
		}
	}
	$mods = get_theme_mods();
	$new  = $fix( $mods );
	if ( $new !== $mods ) {
		update_option( 'theme_mods_' . get_option( 'stylesheet' ), $new );
		$n++;
	}
	foreach ( array( 'widget_text', 'widget_block', 'widget_custom_html' ) as $opt ) {
		$v = get_option( $opt );
		$w = $fix( $v );
		if ( $w !== $v ) {
			update_option( $opt, $w );
			$n++;
		}
	}
	// Cached lookups that may hold old URLs.
	delete_transient( 'bagus_img_map2' );
	update_option( 'bagus_more_ver', time(), false );
	return $n;
}

add_action(
	'admin_menu',
	function () {
		add_management_page( __( 'Bagus: Link check', 'bagus' ), __( 'Bagus: Link check', 'bagus' ), 'manage_options', 'bagus-links', 'bagus_link_check_page' );
	}
);

function bagus_link_check_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$fixed = null;
	if ( isset( $_POST['bagus_links_action'] ) && check_admin_referer( 'bagus_links' ) ) {
		if ( 'hosts' === $_POST['bagus_links_action'] ) {
			update_option( 'bagus_old_hosts', sanitize_text_field( wp_unslash( $_POST['bagus_old_hosts'] ?? '' ) ), false );
		} elseif ( 'fix' === $_POST['bagus_links_action'] ) {
			$fixed = bagus_link_fix_db();
		}
	}
	$scan = isset( $_GET['scan'] ) || null !== $fixed ? bagus_link_scan() : null; // phpcs:ignore WordPress.Security.NonceVerification
	$list = function ( $title, $items, $hint ) {
		echo '<h2>' . esc_html( $title ) . ' <span class="count">(' . count( $items ) . ')</span></h2>';
		if ( ! $items ) {
			echo '<p>✓ ' . esc_html__( 'Nothing found.', 'bagus' ) . '</p>';
			return;
		}
		echo '<p class="description">' . esc_html( $hint ) . '</p><table class="widefat striped"><thead><tr><th>URL</th><th>' . esc_html__( 'Used in', 'bagus' ) . '</th></tr></thead><tbody>';
		foreach ( array_slice( $items, 0, 300, true ) as $url => $locs ) {
			$where = array();
			foreach ( array_slice( $locs, 0, 4 ) as $l ) {
				$where[] = $l[1] ? '<a href="' . esc_url( $l[1] ) . '">' . esc_html( $l[0] ) . '</a>' : esc_html( $l[0] );
			}
			echo '<tr><td><code>' . esc_html( $url ) . '</code></td><td>' . implode( ', ', $where ) . ( count( $locs ) > 4 ? ' …' : '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table>';
	};
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Bagus: Link check', 'bagus' ); ?></h1>
		<p><?php echo esc_html( sprintf( 'This site: %1$s. Links to %2$s are shown as %1$s automatically on the front end; on the main domain images and files too.', bagus_current_host(), implode( ', ', bagus_sibling_hosts() ) ) ); ?></p>
		<?php if ( null !== $fixed ) : ?>
			<div class="notice notice-success"><p><?php echo esc_html( sprintf( '%d items updated to %s.', $fixed, bagus_current_host() ) ); ?></p></div>
		<?php endif; ?>
		<form method="post" style="margin:12px 0">
			<?php wp_nonce_field( 'bagus_links' ); ?>
			<input type="hidden" name="bagus_links_action" value="hosts">
			<label><?php esc_html_e( 'Other domains of this site (old domain, other staging), comma separated:', 'bagus' ); ?><br>
			<input class="regular-text" name="bagus_old_hosts" value="<?php echo esc_attr( get_option( 'bagus_old_hosts', '' ) ); ?>"></label>
			<button class="button"><?php esc_html_e( 'Save', 'bagus' ); ?></button>
		</form>
		<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'tools.php?page=bagus-links&scan=1' ) ); ?>"><?php esc_html_e( 'Check all links', 'bagus' ); ?></a></p>
		<?php if ( $scan ) : ?>
			<p><?php echo esc_html( sprintf( '%d links and images checked.', $scan['checked'] ) ); ?></p>
			<?php
			$list( __( 'Links to the other copy', 'bagus' ), $scan['other'], __( 'They already show the right host on the front end. Press “Use this domain in the database” after moving staging to the main domain to make it permanent.', 'bagus' ) );
			$list( __( 'Pages that do not exist here', 'bagus' ), $scan['pages'], __( 'Create the page, fix the link, or add a redirect.', 'bagus' ) );
			$list( __( 'Images / files missing here', 'bagus' ), $scan['files'], __( 'Upload the file again (Media) or replace the image. Plugin demo images disappear when the plugin is removed.', 'bagus' ) );
			?>
			<?php if ( $scan['other'] ) : ?>
				<form method="post" style="margin-top:20px" onsubmit="return confirm('<?php echo esc_js( __( 'Make a database backup first. Continue?', 'bagus' ) ); ?>')">
					<?php wp_nonce_field( 'bagus_links' ); ?>
					<input type="hidden" name="bagus_links_action" value="fix">
					<button class="button button-primary"><?php echo esc_html( sprintf( /* translators: %s host */ __( 'Use %s in the database', 'bagus' ), bagus_current_host() ) ); ?></button>
					<span class="description"><?php esc_html_e( 'Content, list items, menus, theme settings and widgets. Run it on the main domain after publishing staging.', 'bagus' ); ?></span>
				</form>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
}
