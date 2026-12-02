<?php
/**
 * Removal of the plugin's stored data.
 *
 * @package eriastudio\SiteLoginBranding
 */

namespace eriastudio\SiteLoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Deletes the options the plugin creates. Media attachments are kept.
 *
 * Called only from uninstall.php. Attachments stay because they belong to
 * the media library and may be used elsewhere; the plugin stores only
 * their IDs (option names come from Settings).
 */
final class Uninstaller {

	/**
	 * Number of sites loaded per batch.
	 */
	private const BATCH_SIZE = 100;

	/**
	 * Deletes the site option on every site and the network option.
	 *
	 * @return void
	 */
	public static function run(): void {
		if ( ! is_multisite() ) {
			delete_option( Settings::SITE_OPTION );
			// Safeguard: on a single site get/update_site_option() store in
			// wp_options. If the network option was ever written there (e.g. a
			// site taken over from a multisite), it is removed as well.
			// Harmless when it does not exist.
			delete_site_option( Settings::NETWORK_OPTION );

			return;
		}

		self::delete_site_options();
		self::delete_network_options();
	}

	/**
	 * Deletes the site option on all sites of all networks, in batches.
	 *
	 * Batches keep memory flat on large networks. Offset paging is safe here
	 * because deleting an option does not change the list of sites.
	 * delete_blog_option() switches to each site internally.
	 *
	 * @return void
	 */
	private static function delete_site_options(): void {
		$offset = 0;

		do {
			$site_ids = get_sites(
				array(
					'fields'                 => 'ids',
					'number'                 => self::BATCH_SIZE,
					'offset'                 => $offset,
					'orderby'                => 'id',
					'order'                  => 'ASC',
					'update_site_meta_cache' => false,
				)
			);

			foreach ( $site_ids as $site_id ) {
				delete_blog_option( (int) $site_id, Settings::SITE_OPTION );
			}

			$batch_count = count( $site_ids );
			$offset     += self::BATCH_SIZE;
		} while ( self::BATCH_SIZE === $batch_count );
	}

	/**
	 * Deletes the network option on all networks.
	 *
	 * An installation can host several networks, each with its own copy of
	 * the option; delete_site_option() would only reach the current one.
	 *
	 * @return void
	 */
	private static function delete_network_options(): void {
		$network_ids = get_networks(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);

		if ( ! is_array( $network_ids ) ) {
			return;
		}

		foreach ( $network_ids as $network_id ) {
			delete_network_option( (int) $network_id, Settings::NETWORK_OPTION );
		}
	}
}
