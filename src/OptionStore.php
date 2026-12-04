<?php
/**
 * Access to stored options for the migration.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes site and network options.
 *
 * Exists so that Migration can be unit tested without WordPress: the plugin
 * uses WordPressOptionStore, the tests an in-memory double. $network selects
 * the network level (get_site_option() and friends) instead of the current
 * site.
 */
interface OptionStore {

	/**
	 * Returns an option value, or null if the option does not exist.
	 *
	 * @param bool   $network Network level instead of the current site.
	 * @param string $name    Option name.
	 * @return mixed
	 */
	public function get( bool $network, string $name ): mixed;

	/**
	 * Adds an option only if it does not exist yet.
	 *
	 * @param bool   $network  Network level instead of the current site.
	 * @param string $name     Option name.
	 * @param mixed  $value    Value to store.
	 * @param bool   $autoload Whether a site option is autoloaded. Ignored for
	 *                         network options, which have no autoload.
	 * @return bool True if the option was added.
	 */
	public function add( bool $network, string $name, mixed $value, bool $autoload ): bool;

	/**
	 * Updates an option, creating it if it does not exist.
	 *
	 * @param bool   $network  Network level instead of the current site.
	 * @param string $name     Option name.
	 * @param mixed  $value    Value to store.
	 * @param bool   $autoload Whether a site option is autoloaded. Ignored for
	 *                         network options.
	 * @return void
	 */
	public function update( bool $network, string $name, mixed $value, bool $autoload ): void;

	/**
	 * Deletes an option.
	 *
	 * @param bool   $network Network level instead of the current site.
	 * @param string $name    Option name.
	 * @return void
	 */
	public function delete( bool $network, string $name ): void;

	/**
	 * Whether a site option is autoloaded. Always false for network options.
	 *
	 * @param bool   $network Network level instead of the current site.
	 * @param string $name    Option name.
	 * @return bool
	 */
	public function is_autoloaded( bool $network, string $name ): bool;
}
