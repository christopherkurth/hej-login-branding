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
			delete_site_option( Settings::NETWORK_OPTION );

			return;
		}

		self::delete_site_options();
		self::delete_network_options();
	}

	/**
	 * Deletes the site option on all sites of all networks, in batches.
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
				SiteContext::run(
					$site_id,
					static fn(): bool => delete_option( Settings::SITE_OPTION )
				);
			}

			$batch_count = count( $site_ids );
			$offset     += self::BATCH_SIZE;
		} while ( self::BATCH_SIZE === $batch_count );
	}

	/**
	 * Deletes the network option on all networks.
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
