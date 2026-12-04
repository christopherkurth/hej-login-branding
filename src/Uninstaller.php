<?php
/**
 * Removal of the plugin's stored data.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Deletes the options the plugin creates. Media attachments are kept.
 *
 * Called only from uninstall.php. Attachments stay because they belong to
 * the media library and may be used elsewhere; the plugin stores only
 * their IDs (option names come from Settings and Migration). The legacy
 * options from before 0.4.0 are deleted too, in case a site was never
 * loaded after the update and so never migrated.
 */
final class Uninstaller {

	/**
	 * Number of sites loaded per batch.
	 */
	private const BATCH_SIZE = 100;

	/**
	 * Deletes the site options on every site and the network options.
	 *
	 * @return void
	 */
	public static function run(): void {
		if ( ! is_multisite() ) {
			foreach ( self::site_option_names() as $name ) {
				delete_option( $name );
			}

			// Safeguard: on a single site get/update_site_option() store in
			// wp_options. If the network options were ever written there (the
			// migration does, and a site taken over from a multisite may have
			// them), they are removed as well. Harmless when they do not exist.
			foreach ( self::network_option_names() as $name ) {
				delete_site_option( $name );
			}

			return;
		}

		self::delete_site_options();
		self::delete_network_options();
	}

	/**
	 * Deletes the site options on all sites of all networks, in batches.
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
				foreach ( self::site_option_names() as $name ) {
					delete_blog_option( (int) $site_id, $name );
				}
			}

			$batch_count = count( $site_ids );
			$offset     += self::BATCH_SIZE;
		} while ( self::BATCH_SIZE === $batch_count );
	}

	/**
	 * Deletes the network options on all networks.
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
			foreach ( self::network_option_names() as $name ) {
				delete_network_option( (int) $network_id, $name );
			}
		}
	}

	/**
	 * Names of all options the plugin stores per site.
	 *
	 * @return list<string>
	 */
	private static function site_option_names(): array {
		return array( Settings::SITE_OPTION, Migration::VERSION_OPTION, Migration::LEGACY_SITE_OPTION );
	}

	/**
	 * Names of all options the plugin stores per network.
	 *
	 * @return list<string>
	 */
	private static function network_option_names(): array {
		return array( Settings::NETWORK_OPTION, Migration::VERSION_OPTION, Migration::LEGACY_NETWORK_OPTION );
	}
}
