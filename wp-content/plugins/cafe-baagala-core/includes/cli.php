<?php
/**
 * WP-CLI: `wp cafe import --data=<path to repo>/data`
 * Imports dishes (products + images), event menus, sample recipes, pages and store settings.
 * Safe to run again: everything is matched by a stable key and updated in place.
 */

defined( 'ABSPATH' ) || exit;

class CB_CLI {

	private $dir;
	private $products = array(); // legacy dish id => product id
	private $images   = array(); // file name => attachment id

	/**
	 * Import all site data.
	 *
	 * ## OPTIONS
	 * --data=<dir>
	 * : Path to the repository's data folder.
	 */
	public function import( $args, $assoc ) {
		$this->dir = rtrim( $assoc['data'], '/' );
		if ( ! is_readable( "{$this->dir}/dishes.json" ) ) {
			WP_CLI::error( "dishes.json not found in {$this->dir}" );
		}
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$this->store_settings();
		$this->dishes();
		$this->menu_product();
		$this->menus();
		$this->recipes();
		$this->pages();
		flush_rewrite_rules();
		WP_CLI::success( 'Import finished.' );
	}

	private function json( $file ) {
		return json_decode( file_get_contents( "{$this->dir}/{$file}" ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	private function image( $file ) {
		if ( isset( $this->images[ $file ] ) ) {
			return $this->images[ $file ];
		}
		$src   = "{$this->dir}/images/{$file}";
		$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_cb_image_file', 'meta_value' => $file, 'fields' => 'ids', 'numberposts' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( $found ) {
			$this->refresh_image( $found[0], $src );
			return $this->images[ $file ] = $found[0];
		}
		if ( ! file_exists( $src ) ) {
			return 0;
		}
		$tmp = wp_tempnam( $file );
		copy( $src, $tmp );
		$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0 );
		if ( is_wp_error( $id ) ) {
			WP_CLI::warning( $file . ': ' . $id->get_error_message() );
			return 0;
		}
		update_post_meta( $id, '_cb_image_file', $file );
		update_post_meta( $id, '_cb_image_hash', md5_file( $src ) );
		return $this->images[ $file ] = $id;
	}

	/** When data/images has a new version of an image, replace the media file and its sizes. */
	private function refresh_image( $id, $src ) {
		if ( ! file_exists( $src ) ) {
			return;
		}
		$hash = md5_file( $src );
		$path = get_attached_file( $id );
		$old  = get_post_meta( $id, '_cb_image_hash', true ) ?: ( $path && file_exists( $path ) ? md5_file( $path ) : '' );
		if ( $old !== $hash && $path ) {
			copy( $src, $path );
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $path ) );
			WP_CLI::log( 'Image updated: ' . basename( $src ) );
		}
		update_post_meta( $id, '_cb_image_hash', $hash );
	}

	private function term( $name ) {
		$t = term_exists( $name, 'product_cat' );
		if ( ! $t ) {
			$t = wp_insert_term( $name, 'product_cat' );
		}
		return (int) ( is_array( $t ) ? $t['term_id'] : $t );
	}

	private function dishes() {
		$dishes = $this->json( 'dishes.json' );
		$bar    = WP_CLI\Utils\make_progress_bar( 'Dishes', count( $dishes ) );
		foreach ( $dishes as $d ) {
			$existing = wc_get_products( array( 'limit' => 1, 'return' => 'ids', 'status' => 'any', 'meta_key' => '_cb_legacy_id', 'meta_value' => $d['id'] ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			$p        = $existing ? wc_get_product( $existing[0] ) : new WC_Product_Simple();
			$p->set_name( $d['name'] );
			$p->set_description( $d['description'] );
			$p->set_short_description( $d['description'] );
			$p->set_regular_price( (string) $d['price'] );
			$p->set_status( 'publish' );
			$p->set_stock_status( $d['available'] ? 'instock' : 'outofstock' );
			$p->set_category_ids( array_map( array( $this, 'term' ), $d['categories'] ) );
			$p->set_image_id( $this->image( $d['image'] ) );
			$p->update_meta_data( '_cb_legacy_id', $d['id'] );
			$p->update_meta_data( '_cb_unit_kind', $d['unit_kind'] );
			$p->update_meta_data( '_cb_capacity', $d['capacity'] );
			$p->update_meta_data( '_cb_unit_label', $d['unit_label'] );
			$p->update_meta_data( '_cb_image_source', $d['image_source'] );
			$p->update_meta_data( '_cb_legacy_aliases', implode( ',', $d['aliases'] ?? array() ) );
			$this->products[ $d['id'] ] = $p->save();
			foreach ( $d['aliases'] ?? array() as $alias ) {
				$this->products[ $alias ] = $this->products[ $d['id'] ];
			}
			$bar->tick();
		}
		$bar->finish();
	}

	private function menu_product() {
		$id = (int) get_option( 'cb_menu_product_id' );
		$p  = $id ? wc_get_product( $id ) : null;
		if ( ! $p ) {
			$p = new WC_Product_Simple();
		}
		$p->set_name( 'תפריט לאירוע' );
		$p->set_regular_price( '0' );
		$p->set_catalog_visibility( 'hidden' );
		$p->set_virtual( true );
		$p->set_status( 'publish' );
		$p->set_image_id( $this->image( 'placeholder.jpg' ) );
		update_option( 'cb_menu_product_id', $p->save() );
	}

	private function dish_image( $legacy ) {
		if ( ! is_numeric( $legacy ) ) {
			return $this->image( $legacy );
		}
		$pid = $this->products[ (int) $legacy ] ?? 0;
		return $pid ? (int) get_post_thumbnail_id( $pid ) : 0;
	}

	private function menus() {
		foreach ( $this->json( 'menus.json' ) as $order => $m ) {
			$post = get_page_by_path( $m['slug'], OBJECT, 'cb_menu' );
			$id   = wp_insert_post( array(
				'ID'           => $post ? $post->ID : 0,
				'post_type'    => 'cb_menu',
				'post_status'  => 'publish',
				'post_title'   => $m['title'],
				'post_name'    => $m['slug'],
				'post_excerpt' => $m['description'],
				'menu_order'   => $order,
			) );
			$rows = array();
			foreach ( $m['rows'] ?? array() as $r ) {
				$rows[] = array( 'product' => $this->products[ $r['dish'] ], 'mode' => $r['mode'], 'value' => $r['value'], 'for' => $r['for'] );
			}
			update_post_meta( $id, '_cb_type', $m['type'] );
			update_post_meta( $id, '_cb_audience', $m['audience'] );
			update_post_meta( $id, '_cb_min_guests', $m['min_guests'] );
			update_post_meta( $id, '_cb_kids', $m['kids'] ? 1 : 0 );
			update_post_meta( $id, '_cb_tagline', $m['tagline'] );
			update_post_meta( $id, '_cb_source', $m['source'] );
			update_post_meta( $id, '_cb_rows', $rows );
			update_post_meta( $id, '_cb_groups', $m['groups'] ?? array() );
			update_post_meta( $id, '_cb_images', array_map( array( $this, 'dish_image' ), $m['images'] ) );
		}
		// The menu renamed from "קידוש ושבת חתן" keeps no old copy.
		WP_CLI::log( 'Menus imported.' );
	}

	private function recipes() {
		$cat = term_exists( 'מתכונים', 'category' ) ?: wp_insert_term( 'מתכונים', 'category' );
		foreach ( $this->json( 'recipes.json' ) as $r ) {
			$post = get_page_by_path( $r['slug'], OBJECT, 'post' );
			$id   = wp_insert_post( array(
				'ID'            => $post ? $post->ID : 0,
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_title'    => $r['title'],
				'post_name'     => $r['slug'],
				'post_excerpt'  => $r['excerpt'],
				'post_content'  => $r['excerpt'],
				'post_category' => array( (int) ( is_array( $cat ) ? $cat['term_id'] : $cat ) ),
				'tags_input'    => array( $r['category'] ),
			) );
			update_post_meta( $id, '_cb_time', $r['time'] );
			update_post_meta( $id, '_cb_yield', $r['yield'] );
			update_post_meta( $id, '_cb_ingredients', implode( "\n", $r['ingredients'] ) );
			update_post_meta( $id, '_cb_steps', implode( "\n", $r['steps'] ) );
			update_post_meta( $id, '_cb_dish', $this->products[ $r['dish'] ] ?? 0 );
			update_post_meta( $id, '_cb_sample', $r['sample'] ? 1 : 0 );
			set_post_thumbnail( $id, $this->dish_image( $r['image'] ) );
		}
		wp_delete_post( 1, true ); // "Hello world"
	}

	private function page( $slug, $title, $content = '', $template = '' ) {
		$p  = get_page_by_path( $slug );
		$id = wp_insert_post( array(
			'ID'           => $p ? $p->ID : 0,
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $content,
		) );
		if ( $template ) {
			update_post_meta( $id, '_wp_page_template', $template );
		}
		return $id;
	}

	private function pages() {
		$home = $this->page( 'home', 'דף הבית' );
		$blog = $this->page( 'blog', 'בלוג המתכונים' );
		$this->page( 'trays', 'מגשי אירוח', '', 'page-trays.php' );
		$this->page( 'story', 'הסיפור שלנו', '', 'page-story.php' );
		$this->page( 'terms', 'תקנון ומדיניות ביטולים', 'טיוטה: התקנון ייכתב לפני ההשקה, יחד עם מדיניות הביטולים והפרטיות.' );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home );
		update_option( 'page_for_posts', $blog );
		update_option( 'woocommerce_shop_page_id', $this->page( 'order-online', 'הזמנה אונליין' ) );
		update_option( 'woocommerce_cart_page_id', $this->page( 'cart', 'ההזמנה שלי', '[woocommerce_cart]' ) );
		update_option( 'woocommerce_checkout_page_id', $this->page( 'checkout', 'פרטי אירוע ותשלום', '[woocommerce_checkout]' ) );
		update_option( 'woocommerce_myaccount_page_id', $this->page( 'account', 'החשבון שלי', '[woocommerce_my_account]' ) );
		update_option( 'woocommerce_terms_page_id', get_page_by_path( 'terms' )->ID );
	}

	private function store_settings() {
		$opts = array(
			'blogname'                         => 'קפה בעגלא',
			'blogdescription'                  => 'קייטרינג ומגשי אירוח',
			'timezone_string'                  => 'Asia/Jerusalem',
			'date_format'                      => 'd.m.Y',
			'time_format'                      => 'H:i',
			'start_of_week'                    => 0,
			'permalink_structure'              => '/%postname%/',
			'woocommerce_currency'             => 'ILS',
			'woocommerce_currency_pos'         => 'left',
			'woocommerce_price_num_decimals'   => 0,
			'woocommerce_price_thousand_sep'   => ',',
			'woocommerce_default_country'      => 'IL',
			'woocommerce_store_address'        => 'הברוש 73',
			'woocommerce_store_city'           => 'גמזו',
			'woocommerce_allowed_countries'    => 'specific',
			'woocommerce_specific_allowed_countries' => array( 'IL' ),
			'woocommerce_ship_to_countries'    => 'disabled',
			'woocommerce_calc_taxes'           => 'no',
			'woocommerce_enable_guest_checkout' => 'yes',
			'woocommerce_enable_reviews'       => 'no',
			'woocommerce_coming_soon'          => 'no',
		);
		foreach ( $opts as $k => $v ) {
			update_option( $k, $v );
		}
		// Temporary payment method until the payment provider is chosen (Grow or PayPlus).
		update_option( 'woocommerce_cod_settings', array(
			'enabled'      => 'yes',
			'title'        => 'תשלום בתיאום טלפוני (זמני)',
			'description'  => 'זמני עד חיבור הסליקה: נחזור אליכם לתשלום מאובטח לפני האירוע.',
			'instructions' => 'נחזור אליכם לתשלום לפני האירוע.',
		) );
		update_option( 'woocommerce_new_order_settings', array( 'enabled' => 'yes', 'recipient' => 'shulamit@cafebaagala.co.il' ) );
	}
}

WP_CLI::add_command( 'cafe', 'CB_CLI' );
