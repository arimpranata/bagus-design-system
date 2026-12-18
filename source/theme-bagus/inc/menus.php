<?php
/**
 * Menus: one tree, two renderers (desktop dropdown + mobile drawer accordion).
 * Falls back to the preset menu so the site keeps its exact menu even before
 * a WordPress menu is assigned.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

/**
 * Menu tree for a location.
 *
 * @param string $location Theme location.
 * @return array<int,array{title:string,url:string,current:bool,target:string,children:array}>
 */
function bagus_menu_tree( $location = 'primary' ) {
	static $cache = array();
	if ( isset( $cache[ $location ] ) ) {
		return $cache[ $location ];
	}

	$tree      = array();
	$locations = get_nav_menu_locations();
	if ( ! empty( $locations[ $location ] ) ) {
		$items = wp_get_nav_menu_items( $locations[ $location ], array( 'update_post_term_cache' => false ) );
		if ( $items ) {
			_wp_menu_item_classes_by_context( $items );
			$by_id = array();
			foreach ( $items as $item ) {
				$by_id[ $item->ID ] = array(
					'title'    => $item->title,
					'url'      => $item->url,
					'target'   => $item->target,
					'current'  => (bool) array_intersect( (array) $item->classes, array( 'current-menu-item', 'current-menu-ancestor', 'current-menu-parent' ) ),
					'parent'   => (int) $item->menu_item_parent,
					'children' => array(),
				);
			}
			// Build the tree (supports 2 levels which is what the design shows).
			foreach ( $by_id as $id => &$node ) {
				if ( $node['parent'] && isset( $by_id[ $node['parent'] ] ) ) {
					$by_id[ $node['parent'] ]['children'][] = &$node;
				}
			}
			unset( $node );
			foreach ( $by_id as $node ) {
				if ( ! $node['parent'] ) {
					$tree[] = $node;
				}
			}
		}
	}

	if ( ! $tree && 'primary' === $location ) {
		$tree = bagus_normalize_menu( bagus_data( 'menu' ) );
	}
	if ( 'primary' === $location ) {
		$tree = bagus_menu_add_home_features( $tree );
	}

	return $cache[ $location ] = $tree;
}

/**
 * The homepage feature bands (Group Retreat, Organic Farm, Wedding & Event)
 * also appear under "Activities" in the menu, each with its own link.
 * Works for the preset menu and for a menu built in Appearance → Menus.
 *
 * @param array $tree Menu tree.
 * @return array
 */
function bagus_menu_add_home_features( $tree ) {
	$features = array();
	foreach ( (array) apply_filters( 'bagus_menu_feature_sections', array( 'retreat', 'farm', 'wedding' ) ) as $key ) {
		$d = bagus_data( $key );
		if ( ! empty( $d['title'] ) && ! empty( $d['link']['url'] ) && bagus_section_enabled( $key ) ) {
			$features[] = array( 'title' => wp_strip_all_tags( $d['title'] ), 'url' => $d['link']['url'] );
		}
	}
	if ( ! $features ) {
		return $tree;
	}
	foreach ( $tree as &$item ) {
		if ( ! preg_match( '/activit|aktivitas|kegiatan/i', $item['title'] ) ) {
			continue;
		}
		$have = array_map( fn( $c ) => strtolower( untrailingslashit( strtok( $c['url'], '#' ) ) ) . '|' . strtolower( $c['title'] ), $item['children'] );
		$current = untrailingslashit( strtok( home_url( add_query_arg( array() ) ), '?' ) );
		foreach ( $features as $f ) {
			$u = strtolower( untrailingslashit( strtok( $f['url'], '#' ) ) );
			$dup = false;
			foreach ( $have as $h ) {
				list( $hu, $ht ) = explode( '|', $h, 2 );
				if ( $hu === $u && false === strpos( $f['url'], '#' ) || $ht === strtolower( $f['title'] ) ) {
					$dup = true;
				}
			}
			if ( ! $dup ) {
				$is_cur            = untrailingslashit( strtok( $f['url'], '#' ) ) === $current;
				$item['children'][] = array( 'title' => $f['title'], 'url' => $f['url'], 'target' => '', 'current' => $is_cur, 'children' => array() );
				$item['current']    = $item['current'] || $is_cur;
			}
		}
		break;
	}
	unset( $item );
	return $tree;
}

/**
 * Normalize preset menu items and mark the current one.
 *
 * @param array $items Preset items.
 * @return array
 */
function bagus_normalize_menu( $items ) {
	$out     = array();
	$current = untrailingslashit( strtok( home_url( add_query_arg( array() ) ), '?' ) );
	foreach ( (array) $items as $item ) {
		$children = bagus_normalize_menu( $item['children'] ?? array() );
		$is_cur   = untrailingslashit( strtok( $item['url'], '#' ) ) === $current;
		foreach ( $children as $c ) {
			$is_cur = $is_cur || $c['current'];
		}
		$out[] = array(
			'title'    => $item['title'],
			'url'      => $item['url'],
			'target'   => '',
			'current'  => $is_cur,
			'children' => $children,
		);
	}
	return $out;
}

/**
 * Render a menu.
 *
 * @param string $variant desktop|drawer|footer.
 * @param string $location Theme location.
 */
function bagus_render_menu( $variant = 'desktop', $location = 'primary' ) {
	$tree = bagus_menu_tree( $location );
	if ( ! $tree ) {
		return;
	}
	echo '<ul class="menu menu--' . esc_attr( $variant ) . '">';
	foreach ( $tree as $i => $item ) {
		$has   = ! empty( $item['children'] ) && 'footer' !== $variant;
		$dummy = in_array( $item['url'], array( '', '#' ), true );
		$cls   = 'menu__item' . ( $has ? ' has-sub' : '' ) . ( $item['current'] ? ' is-current' : '' );
		echo '<li class="' . esc_attr( $cls ) . '"' . ( 'drawer' === $variant ? ' style="--i:' . (int) $i . '"' : '' ) . '>';

		$sub_id   = 'sub-' . $variant . '-' . $i;
		$children = $has ? $item['children'] : array();
		if ( $has && ! $dummy ) {
			// As on Bagus Jati the whole row opens the submenu; the parent's own page
			// becomes the first submenu link unless a child already points there.
			$path = untrailingslashit( (string) wp_parse_url( $item['url'], PHP_URL_PATH ) );
			$dupe = false;
			foreach ( $children as $c ) {
				$dupe = $dupe || ( untrailingslashit( (string) wp_parse_url( $c['url'], PHP_URL_PATH ) ) === $path && false === strpos( $c['url'], '#' ) );
			}
			if ( ! $dupe ) {
				array_unshift( $children, array( 'title' => $item['title'], 'url' => $item['url'], 'current' => untrailingslashit( strtok( $item['url'], '#' ) ) === untrailingslashit( strtok( home_url( add_query_arg( array() ) ), '?' ) ) ) );
			}
		}
		if ( $has ) {
			echo '<button type="button" class="menu__link menu__toggle" aria-expanded="false" aria-controls="' . esc_attr( $sub_id ) . '">' . esc_html( bagus_unshout( $item['title'] ) ) . bagus_icon( 'chevron-down' ) . '</button>'; // phpcs:ignore
		} else {
			echo '<a class="menu__link" href="' . esc_url( $item['url'] ) . '"' . ( $item['target'] ? ' target="' . esc_attr( $item['target'] ) . '" rel="noopener"' : '' ) . ( $item['current'] ? ' aria-current="page"' : '' ) . '>' . esc_html( bagus_unshout( $item['title'] ) ) . '</a>';
		}

		if ( $has ) {
			echo '<div class="menu__sub" id="' . esc_attr( $sub_id ) . '"><ul>';
			foreach ( $children as $child ) {
				echo '<li><a class="menu__sublink" href="' . esc_url( $child['url'] ) . '"' . ( $child['current'] ? ' aria-current="page"' : '' ) . '>' . esc_html( bagus_unshout( $child['title'] ) ) . '</a></li>';
			}
			echo '</ul></div>';
		}
		echo '</li>';
	}
	echo '</ul>';
}

/**
 * A menu label typed in capitals ("SARASWATI RESTAURANT AND BAR") reads in normal
 * case like the other sites ("Saraswati Restaurant and Bar"); short acronyms stay.
 */
function bagus_unshout( $text ) {
	$text = (string) $text;
	if ( ! preg_match( '/\p{Lu}{3}/u', $text ) || preg_match( '/\p{Ll}/u', $text ) ) {
		return $text;
	}
	$small = array( 'a', 'an', 'and', 'at', 'by', 'for', 'in', 'of', 'on', 'or', 'the', 'to', 'with', 'di', 'dan', 'ke', 'dari' );
	$keep  = array( 'BBQ', 'IDR', 'USD', 'MICE', 'FAQ', 'PDF', 'TV', 'VIP', 'II', 'III' );
	$words = preg_split( '/(\s+|-|\/)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
	$out   = '';
	$first = true;
	foreach ( $words as $w ) {
		if ( '' === $w || preg_match( '/^(\s+|-|\/)$/u', $w ) ) {
			$out .= $w;
			continue;
		}
		if ( in_array( $w, $keep, true ) ) {
			$out .= $w;
		} elseif ( ! $first && in_array( mb_strtolower( $w ), $small, true ) ) {
			$out .= mb_strtolower( $w );
		} else {
			$out .= mb_convert_case( mb_strtolower( $w ), MB_CASE_TITLE );
		}
		$first = false;
	}
	return $out;
}
