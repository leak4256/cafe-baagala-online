<?php
/**
 * WP-CLI: `wp cafe import [--data=<path to repo>/data]` (see CB_Importer).
 */

defined( 'ABSPATH' ) || exit;

class CB_CLI {

	/**
	 * Import all site data.
	 *
	 * ## OPTIONS
	 * [--data=<dir>]
	 * : Path to the data folder. Default: the plugin's own data folder, else the repository's.
	 */
	public function import( $args, $assoc ) {
		$importer = new CB_Importer( $assoc['data'] ?? CB_Importer::default_dir(), static function ( $m ) {
			WP_CLI::log( $m );
		} );
		if ( ! $importer->valid() ) {
			WP_CLI::error( 'dishes.json not found. Pass --data=<path to the data folder>.' );
		}
		$importer->run();
		WP_CLI::success( 'Import finished.' );
	}
}

WP_CLI::add_command( 'cafe', 'CB_CLI' );
