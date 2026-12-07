<?php
/**
 * Cafe Baagala theme. Presentation only; business logic lives in the cafe-baagala-core plugin.
 */

defined( 'ABSPATH' ) || exit;

/* The site is Hebrew even when WordPress itself was installed in another language. */
add_action( 'after_setup_theme', function () {
	global $wp_locale;
	if ( ! is_admin() && $wp_locale ) {
		$wp_locale->text_direction = 'rtl';
	}
}, 1 );
add_filter( 'language_attributes', function ( $out ) {
	return is_admin() ? $out : 'dir="rtl" lang="he-IL"';
} );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'woocommerce' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
} );

add_action( 'wp_enqueue_scripts', function () {
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'cb-fonts', 'https://fonts.googleapis.com/css2?family=Rubik:wght@500;600;700;800&family=Heebo:wght@400;500;600;700&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	$deps = wp_style_is( 'woocommerce-general', 'registered' ) ? array( 'woocommerce-general' ) : array();
	wp_enqueue_style( 'cb-main', get_theme_file_uri( 'assets/css/main.css' ), $deps, $v );
	wp_enqueue_script( 'cb-site', get_theme_file_uri( 'assets/js/site.js' ), array(), $v, true );
} );

/* Browser tab icon: the man with the coffee cart from the logo (unless one is set under Appearance → Customize). */
add_action( 'wp_head', function () {
	if ( ! has_site_icon() ) {
		printf( '<link rel="icon" type="image/png" href="%s">' . "\n", esc_url( cb_t_img( 'icon.png' ) ) );
	}
} );

/* WooCommerce: no breadcrumbs or sidebar; our own wrappers. */
remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/* Cart count in the header updates after AJAX add-to-cart. */
add_filter( 'woocommerce_add_to_cart_fragments', function ( $f ) {
	$f['#cb-count'] = '<i id="cb-count">' . esc_html( WC()->cart->get_cart_contents_count() ) . '</i>';
	return $f;
} );

/* ---------- helpers used by the templates ---------- */

function cb_t_img( $file ) {
	return get_theme_file_uri( 'assets/img/' . $file );
}

/** Product id for a dish id from the old site (data/dishes.json). */
function cb_t_product( $legacy ) {
	static $map = null;
	if ( null === $map ) {
		$map = array();
		global $wpdb;
		foreach ( $wpdb->get_results( "SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE meta_key IN ('_cb_legacy_id','_cb_legacy_aliases') AND meta_value <> ''" ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			foreach ( explode( ',', $r->meta_value ) as $old_id ) {
				$map[ (int) $old_id ] = (int) $r->post_id;
			}
		}
	}
	return $map[ (int) $legacy ] ?? 0;
}

/** Image URL and name of a dish by its old-site id. */
function cb_t_dish( $legacy, $size = 'large' ) {
	$p = wc_get_product( cb_t_product( $legacy ) );
	if ( ! $p ) {
		return array( 'url' => cb_t_img( 'placeholder.jpg' ), 'name' => '', 'source' => 'missing', 'link' => '#' );
	}
	return array(
		'url'    => cb_dish_image_url( $p, $size ),
		'name'   => $p->get_name(),
		'source' => $p->get_meta( '_cb_image_source' ) ?: 'studio',
		'link'   => get_permalink( $p->get_id() ),
	);
}

/** <div class="ph"> with an image; marks AI and missing photos. */
function cb_t_ph( $url, $alt = '', $source = 'studio', $class = '' ) {
	$mark = in_array( $source, array( 'ai', 'missing' ), true ) ? ' is-' . $source : '';
	return sprintf( '<div class="ph%s%s"><img src="%s" alt="%s" loading="lazy"></div>', esc_attr( $mark ), $class ? ' ' . esc_attr( $class ) : '', esc_url( $url ), esc_attr( $alt ) );
}

/**
 * Source mark for a menu image: the placeholder is "missing"; the meat menus (choice) have no photos
 * of their own dishes yet, so their pictures are marked as illustrations.
 */
function cb_t_menu_src( $menu, $url ) {
	if ( false !== strpos( $url, 'placeholder' ) ) {
		return 'missing';
	}
	return 'choice' === $menu['type'] ? 'ai' : 'studio';
}

/** Crossfading images. */
function cb_t_rot( $urls, $class = '' ) {
	$out = '<div class="rot' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '">';
	foreach ( array_values( $urls ) as $i => $u ) {
		// Arches sit in the first screen: load all their images up front so none fades in empty.
		$lazy = $i && 'arch' !== $class ? ' loading="lazy"' : '';
		$out .= sprintf( '<img src="%s" alt=""%s%s>', esc_url( $u ), $lazy, $i ? '' : ' class="on"' );
	}
	return $out . '</div>';
}

function cb_t_dish_urls( $legacy_ids ) {
	return array_map( static fn( $id ) => cb_t_dish( $id )['url'], $legacy_ids );
}

/**
 * Page opening: a bold title and a short description, with up to two dish photos beside it.
 *
 * @param string $extra  HTML built by the template from escaped parts.
 * @param array  $dishes Old-site dish ids for the photos (none: text only).
 * @param string $kicker Small line above the title.
 */
function cb_t_phero( $title, $text, $extra = '', $dishes = array(), $kicker = '' ) {
	$pics = '';
	foreach ( array_slice( $dishes, 0, 2 ) as $i => $id ) {
		$d     = cb_t_dish( $id );
		$pics .= cb_t_ph( $d['url'], $i ? '' : $d['name'], $d['source'], $i ? 'pp-sub' : 'pp-main' );
	}
	printf(
		'<section class="band phero%s"><div class="wrap ph-in"><div class="ph-t">%s<h1>%s</h1>%s%s</div>%s</div></section>',
		$pics ? ' has-pics' : '',
		$kicker ? '<span class="kick">' . esc_html( $kicker ) . '</span>' : '',
		esc_html( $title ),
		$text ? '<p>' . esc_html( $text ) . '</p>' : '',
		$extra, // phpcs:ignore WordPress.Security.EscapeOutput
		$pics ? '<div class="ph-pics" aria-hidden="true">' . $pics . '</div>' : ''
	);
}

/** Top navigation: label => [url, is current]. */
function cb_t_nav() {
	$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	$blog = get_option( 'page_for_posts' ) ? get_permalink( get_option( 'page_for_posts' ) ) : home_url( '/blog/' );
	return array(
		'דף הבית'       => array( home_url( '/' ), is_front_page() ),
		'תפריטים'       => array( get_post_type_archive_link( 'cb_menu' ), is_post_type_archive( 'cb_menu' ) || is_singular( 'cb_menu' ) ),
		'מגשי אירוח'    => array( home_url( '/trays/' ), is_page( 'trays' ) ),
		'הזמנה אונליין' => array( $shop, function_exists( 'is_shop' ) && ( is_shop() || is_product_category() || is_product() ) ),
		'בלוג המתכונים' => array( $blog, is_home() || is_singular( 'post' ) ),
		'הסיפור שלנו'   => array( home_url( '/story/' ), is_page( 'story' ) ),
	);
}
