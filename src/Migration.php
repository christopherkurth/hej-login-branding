<?php
/**
 * Upgrades of stored data between plugin versions.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Brings stored options up to the current data version, once per site and
 * once per network.
 *
 * The data version lives in VERSION_OPTION on both levels. Each upgrade step
 * is a version_compare() block in upgrade(); a future step adds a block and
 * raises DB_VERSION.
 *
 * Version 1 (plugin 0.4.0) takes over the options of the old internal prefix
 * `eriastudio_slb`. The legacy part (the LEGACY_* constants and
 * take_over()) can be removed once updating from a version before 0.4.0 is
 * no longer supported, at the earliest with 1.0.0. Keep the version option
 * and this class for later steps. Uninstaller keeps deleting the legacy
 * options until then.
 */
final class Migration {

	/**
	 * Current data version.
	 */
	public const DB_VERSION = '1';

	/**
	 * Option holding the data version, on site and network level.
	 */
	public const VERSION_OPTION = 'hejchris_lb_db_version';

	/**
	 * Site option name before 0.4.0.
	 */
	public const LEGACY_SITE_OPTION = 'eriastudio_slb_settings';

	/**
	 * Network option name before 0.4.0.
	 */
	public const LEGACY_NETWORK_OPTION = 'eriastudio_slb_network_settings';

	/**
	 * Option access.
	 *
	 * @var OptionStore
	 */
	private OptionStore $store;

	/**
	 * Sets up the migration.
	 *
	 * @param OptionStore $store Option access.
	 */
	public function __construct( OptionStore $store ) {
		$this->store = $store;
	}

	/**
	 * Runs all pending upgrades for the current site and its network.
	 *
	 * Runs on every request, so the common case must be cheap: the site
	 * version is autoloaded and costs no query. The network level is only
	 * checked while the site is behind. That is safe because a site run
	 * always upgrades the network first, and a new site or a second network
	 * is behind on its first request.
	 *
	 * @return void
	 */
	public function run(): void {
		if ( ! $this->is_behind( false ) ) {
			return;
		}

		if ( $this->is_behind( true ) ) {
			$this->upgrade( true );
		}

		$this->upgrade( false );
	}

	/**
	 * Whether the stored data version of a level is older than DB_VERSION.
	 *
	 * @param bool $network Network level instead of the current site.
	 * @return bool
	 */
	private function is_behind( bool $network ): bool {
		return version_compare( $this->stored_version( $network ), self::DB_VERSION, '<' );
	}

	/**
	 * Returns the stored data version of a level, '0' if there is none.
	 *
	 * @param bool $network Network level instead of the current site.
	 * @return string
	 */
	private function stored_version( bool $network ): string {
		$version = $this->store->get( $network, self::VERSION_OPTION );

		return is_string( $version ) || is_int( $version ) ? (string) $version : '0';
	}

	/**
	 * Runs the pending steps of one level and stores the new version.
	 *
	 * @param bool $network Network level instead of the current site.
	 * @return void
	 */
	private function upgrade( bool $network ): void {
		$stored = $this->stored_version( $network );

		if ( version_compare( $stored, '1', '<' ) ) {
			$this->take_over(
				$network,
				$network ? self::LEGACY_NETWORK_OPTION : self::LEGACY_SITE_OPTION,
				$network ? Settings::NETWORK_OPTION : Settings::SITE_OPTION
			);
		}

		// Autoloaded, so the check in run() costs no query on later requests.
		$this->store->update( $network, self::VERSION_OPTION, self::DB_VERSION, true );
	}

	/**
	 * Moves an option to its new name, keeping its value and autoload.
	 *
	 * Only when the new option does not exist yet, so nothing saved under
	 * the new name is ever overwritten. add() instead of update() keeps
	 * this true for two requests running at the same time: only one add
	 * succeeds, and only that one deletes the old option.
	 *
	 * @param bool   $network  Network level instead of the current site.
	 * @param string $old_name Old option name.
	 * @param string $new_name New option name.
	 * @return void
	 */
	private function take_over( bool $network, string $old_name, string $new_name ): void {
		$value = $this->store->get( $network, $old_name );

		if ( null === $value || null !== $this->store->get( $network, $new_name ) ) {
			return;
		}

		$autoload = $this->store->is_autoloaded( $network, $old_name );

		if ( $this->store->add( $network, $new_name, $value, $autoload ) ) {
			$this->store->delete( $network, $old_name );
		}
	}
}
