<?php
/**
 * Plugin Name: Cafe Baagala Core
 * Description: תפריטים לאירוע ומחשבון כמויות, כללי הזמנה, סטטוסים, לוח הזמנות ורשימת הכנה לקפה בעגלא.
 * Version: 0.1.0
 * Requires Plugins: woocommerce
 * Text Domain: cafe-baagala
 */

defined( 'ABSPATH' ) || exit;

define( 'CB_VERSION', '0.1.0' );
define( 'CB_DIR', plugin_dir_path( __FILE__ ) );
define( 'CB_URL', plugin_dir_url( __FILE__ ) );

foreach ( array( 'settings', 'products', 'menus', 'cart', 'quote', 'checkout', 'orders', 'admin-pages', 'contact', 'recipes', 'importer', 'import-page' ) as $cb_file ) {
	require_once CB_DIR . "includes/{$cb_file}.php";
}
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once CB_DIR . 'includes/cli.php';
}

register_activation_hook( __FILE__, function () {
	cb_register_menu_post_type();
	cb_add_kitchen_role();
	flush_rewrite_rules();
} );
