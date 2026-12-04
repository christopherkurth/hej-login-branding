<?php
/**
 * In-memory option storage for tests.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding\Tests;

use HejChris\LoginBranding\OptionStore;

/**
 * OptionStore double that keeps site and network options in arrays.
 *
 * Mirrors the WordPress semantics Migration relies on: add() refuses an
 * existing option, autoload exists only for site options.
 */
final class InMemoryOptionStore implements OptionStore {

	/**
	 * Stored options per level ('site', 'network'), name => value.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	public array $options = array(
		'site'    => array(),
		'network' => array(),
	);

	/**
	 * Names of autoloaded site options.
	 *
	 * @var array<string, true>
	 */
	public array $autoloaded = array();

	/**
	 * Number of reads per level, to check which levels were looked at.
	 *
	 * @var array<string, int>
	 */
	public array $reads = array(
		'site'    => 0,
		'network' => 0,
	);

	/**
	 * Stores a site option directly.
	 *
	 * @param string $name     Option name.
	 * @param mixed  $value    Value.
	 * @param bool   $autoload Whether it is autoloaded.
	 * @return void
	 */
	public function seed_site( string $name, mixed $value, bool $autoload = true ): void {
		$this->options['site'][ $name ] = $value;

		if ( $autoload ) {
			$this->autoloaded[ $name ] = true;
		}
	}

	/**
	 * Stores a network option directly.
	 *
	 * @param string $name  Option name.
	 * @param mixed  $value Value.
	 * @return void
	 */
	public function seed_network( string $name, mixed $value ): void {
		$this->options['network'][ $name ] = $value;
	}

	/**
	 * Returns an option value, or null if the option does not exist.
	 *
	 * @param bool   $network Network level instead of the current site.
	 * @param string $name    Option name.
	 * @return mixed
	 */
	public function get( bool $network, string $name ): mixed {
		++$this->reads[ self::level( $network ) ];

		return $this->options[ self::level( $network ) ][ $name ] ?? null;
	}

	/**
	 * Adds an option only if it does not exist yet.
	 *
	 * @param bool   $network  Network level instead of the current site.
	 * @param string $name     Option name.
	 * @param mixed  $value    Value to store.
	 * @param bool   $autoload Whether a site option is autoloaded.
	 * @return bool
	 */
	public function add( bool $network, string $name, mixed $value, bool $autoload ): bool {
		if ( array_key_exists( $name, $this->options[ self::level( $network ) ] ) ) {
			return false;
		}

		$this->update( $network, $name, $value, $autoload );

		return true;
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
		$this->options[ self::level( $network ) ][ $name ] = $value;

		if ( ! $network ) {
			if ( $autoload ) {
				$this->autoloaded[ $name ] = true;
			} else {
				unset( $this->autoloaded[ $name ] );
			}
		}
	}

	/**
	 * Deletes an option.
	 *
	 * @param bool   $network Network level instead of the current site.
	 * @param string $name    Option name.
	 * @return void
	 */
	public function delete( bool $network, string $name ): void {
		unset( $this->options[ self::level( $network ) ][ $name ] );

		if ( ! $network ) {
			unset( $this->autoloaded[ $name ] );
		}
	}

	/**
	 * Whether a site option is autoloaded.
	 *
	 * @param bool   $network Network level instead of the current site.
	 * @param string $name    Option name.
	 * @return bool
	 */
	public function is_autoloaded( bool $network, string $name ): bool {
		return ! $network && isset( $this->autoloaded[ $name ] );
	}

	/**
	 * Array key of a level.
	 *
	 * @param bool $network Network level.
	 * @return string
	 */
	private static function level( bool $network ): string {
		return $network ? 'network' : 'site';
	}
}
