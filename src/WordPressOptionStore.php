<?php
/**
 * Option access through the WordPress options API.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * OptionStore backed by the WordPress options API.
 *
 * Network options go through the *_site_option() functions. On a single
 * site WordPress stores them in wp_options, so the same code works there.
 */
final class WordPressOptionStore implements OptionStore {

	/**
	 * Marker that cannot be a stored value, to tell "missing" from false.
	 */
	private const MISSING = "\0hejchris_lb_missing";

	/**
	 * Returns an option value, or null if the option does not exist.
	 *
	 * @param bool   $network Network level instead of the current site.
	 * @param string $name    Option name.
	 * @return mixed
	 */
	public function get( bool $network, string $name ): mixed {
		$value = $network ? get_site_option( $name, self::MISSING ) : get_option( $name, self::MISSING );

		return self::MISSING === $value ? null : $value;
	}

	/**
	 * Adds an option only if it does not exist yet.
	 *
	 * @param bool   $network  Network level instead of the current site.
	 * @param string $name     Option name.
	 * @param mixed  $value    Value to store.
	 * @param bool   $autoload Whether a site option is autoloaded.
	 * @return bool True if the option was added.
	 */
	public function add( bool $network, string $name, mixed $value, bool $autoload ): bool {
		if ( $network ) {
			return add_site_option( $name, $value );
		}

		// A bool autoload is accepted since WordPress 6.4 ('yes'/'no' before).
		return add_option( $name, $value, '', $autoload );
	}

	/**
	 * Updates an option, creating it if it does not exist.
	 *
	 * @param bool   $network  Network level instead of the current site.
	 * @param string $name     Option name.
	 * @param mixed  $value    Value to store.
	 * @param bool   $autoload Whether a site option is autoloaded.
	 * @return void
	 */
	public function update( bool $network, string $name, mixed $value, bool $autoload ): void {
		if ( $network ) {
			update_site_option( $name, $value );

			return;
		}

		update_option( $name, $value, $autoload );
	}

	/**
	 * Deletes an option.
	 *
	 * @param bool   $network Network level instead of the current site.
	 * @param string $name    Option name.
	 * @return void
	 */
	public function delete( bool $network, string $name ): void {
		if ( $network ) {
			delete_site_option( $name );

			return;
		}

		delete_option( $name );
	}

	/**
	 * Whether a site option is autoloaded. Always false for network options.
	 *
	 * The result of wp_load_alloptions() holds exactly the autoloaded options of the
	 * current site (whatever the autoload column spells: yes, on, auto),
	 * and it is already in memory, so this costs no query.
	 *
	 * @param bool   $network Network level instead of the current site.
	 * @param string $name    Option name.
	 * @return bool
	 */
	public function is_autoloaded( bool $network, string $name ): bool {
		if ( $network ) {
			return false;
		}

		return array_key_exists( $name, wp_load_alloptions() );
	}
}
