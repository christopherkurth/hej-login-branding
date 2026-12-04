<?php
/**
 * Tests for the data migration.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding\Tests;

use HejChris\LoginBranding\Migration;
use HejChris\LoginBranding\Settings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * Tests for Migration.
 */
#[CoversClass( Migration::class )]
#[UsesClass( Settings::class )]
final class MigrationTest extends TestCase {

	/**
	 * Site settings as stored before 0.4.0.
	 *
	 * @var array<string, mixed>
	 */
	private const SITE_VALUE = array(
		'logo'           => 12,
		'box_background' => '#f8f9fa',
		'message'        => 'Hej',
	);

	/**
	 * Network settings as stored before 0.4.0.
	 *
	 * @var array<string, mixed>
	 */
	private const NETWORK_VALUE = array(
		'accent_color' => '#e63946',
		'locked'       => array( 'accent_color' ),
	);

	/**
	 * Option store under test.
	 *
	 * @var InMemoryOptionStore
	 */
	private InMemoryOptionStore $store;

	/**
	 * Fresh store per test.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->store = new InMemoryOptionStore();
	}

	/**
	 * Runs the migration on the store.
	 *
	 * @return void
	 */
	private function migrate(): void {
		( new Migration( $this->store ) )->run();
	}

	/**
	 * The legacy site option is moved to the new name and deleted.
	 *
	 * @return void
	 */
	public function test_moves_site_option(): void {
		$this->store->seed_site( Migration::LEGACY_SITE_OPTION, self::SITE_VALUE );

		$this->migrate();

		$this->assertSame( self::SITE_VALUE, $this->store->options['site'][ Settings::SITE_OPTION ] ?? null );
		$this->assertArrayNotHasKey( Migration::LEGACY_SITE_OPTION, $this->store->options['site'] );
	}

	/**
	 * The legacy network option is moved to the new name and deleted.
	 *
	 * @return void
	 */
	public function test_moves_network_option(): void {
		$this->store->seed_network( Migration::LEGACY_NETWORK_OPTION, self::NETWORK_VALUE );

		$this->migrate();

		$this->assertSame( self::NETWORK_VALUE, $this->store->options['network'][ Settings::NETWORK_OPTION ] ?? null );
		$this->assertArrayNotHasKey( Migration::LEGACY_NETWORK_OPTION, $this->store->options['network'] );
	}

	/**
	 * Autoload states of the legacy site option.
	 *
	 * @return array<string, array{bool}>
	 */
	public static function autoload_provider(): array {
		return array(
			'autoloaded'     => array( true ),
			'not autoloaded' => array( false ),
		);
	}

	/**
	 * The moved site option keeps the autoload state of the legacy one.
	 *
	 * @param bool $autoload Autoload state of the legacy option.
	 * @return void
	 */
	#[DataProvider( 'autoload_provider' )]
	public function test_keeps_autoload_of_site_option( bool $autoload ): void {
		$this->store->seed_site( Migration::LEGACY_SITE_OPTION, self::SITE_VALUE, $autoload );

		$this->migrate();

		$this->assertSame( $autoload, $this->store->is_autoloaded( false, Settings::SITE_OPTION ) );
	}

	/**
	 * The site version option is stored autoloaded, so checking it is free.
	 *
	 * @return void
	 */
	public function test_stores_versions_with_autoload(): void {
		$this->migrate();

		$this->assertSame( Migration::DB_VERSION, $this->store->options['site'][ Migration::VERSION_OPTION ] ?? null );
		$this->assertSame( Migration::DB_VERSION, $this->store->options['network'][ Migration::VERSION_OPTION ] ?? null );
		$this->assertTrue( $this->store->is_autoloaded( false, Migration::VERSION_OPTION ) );
	}

	/**
	 * Without legacy data only the versions are stored.
	 *
	 * @return void
	 */
	public function test_without_legacy_data_only_stores_versions(): void {
		$this->migrate();

		$this->assertSame( array( Migration::VERSION_OPTION ), array_keys( $this->store->options['site'] ) );
		$this->assertSame( array( Migration::VERSION_OPTION ), array_keys( $this->store->options['network'] ) );
	}

	/**
	 * An option already saved under the new name is never overwritten.
	 *
	 * The legacy option stays; uninstall removes it.
	 *
	 * @return void
	 */
	public function test_does_not_overwrite_new_options(): void {
		$this->store->seed_site( Migration::LEGACY_SITE_OPTION, self::SITE_VALUE );
		$this->store->seed_site( Settings::SITE_OPTION, array( 'message' => 'new' ) );
		$this->store->seed_network( Migration::LEGACY_NETWORK_OPTION, self::NETWORK_VALUE );
		$this->store->seed_network( Settings::NETWORK_OPTION, array( 'message' => 'new' ) );

		$this->migrate();

		$this->assertSame( array( 'message' => 'new' ), $this->store->options['site'][ Settings::SITE_OPTION ] );
		$this->assertSame( array( 'message' => 'new' ), $this->store->options['network'][ Settings::NETWORK_OPTION ] );
		$this->assertSame( self::SITE_VALUE, $this->store->options['site'][ Migration::LEGACY_SITE_OPTION ] );
		$this->assertSame( self::NETWORK_VALUE, $this->store->options['network'][ Migration::LEGACY_NETWORK_OPTION ] );
	}

	/**
	 * Once at the current version, nothing is moved again.
	 *
	 * @return void
	 */
	public function test_does_not_run_at_current_version(): void {
		$this->store->seed_site( Migration::VERSION_OPTION, Migration::DB_VERSION );
		$this->store->seed_network( Migration::VERSION_OPTION, Migration::DB_VERSION );
		$this->store->seed_site( Migration::LEGACY_SITE_OPTION, self::SITE_VALUE );
		$this->store->seed_network( Migration::LEGACY_NETWORK_OPTION, self::NETWORK_VALUE );

		$this->migrate();

		$this->assertArrayNotHasKey( Settings::SITE_OPTION, $this->store->options['site'] );
		$this->assertArrayNotHasKey( Settings::NETWORK_OPTION, $this->store->options['network'] );
	}

	/**
	 * A second run changes nothing.
	 *
	 * @return void
	 */
	public function test_second_run_changes_nothing(): void {
		$this->store->seed_site( Migration::LEGACY_SITE_OPTION, self::SITE_VALUE );
		$this->store->seed_network( Migration::LEGACY_NETWORK_OPTION, self::NETWORK_VALUE );
		$this->migrate();
		$after_first = $this->store->options;

		// Legacy data reappearing (e.g. an old copy activated again) is left alone.
		$this->store->seed_site( Migration::LEGACY_SITE_OPTION, array( 'message' => 'old' ) );
		$this->migrate();

		$this->assertSame( $after_first['site'][ Settings::SITE_OPTION ], $this->store->options['site'][ Settings::SITE_OPTION ] );
		$this->assertSame( $after_first['network'], $this->store->options['network'] );
	}

	/**
	 * Stored versions that count as "behind".
	 *
	 * @return array<string, array{mixed}>
	 */
	public static function outdated_version_provider(): array {
		return array(
			'zero string' => array( '0' ),
			'zero int'    => array( 0 ),
			'invalid'     => array( false ),
		);
	}

	/**
	 * A missing or older version runs the migration.
	 *
	 * @param mixed $version Stored version.
	 * @return void
	 */
	#[DataProvider( 'outdated_version_provider' )]
	public function test_runs_when_version_is_older( mixed $version ): void {
		$this->store->seed_site( Migration::VERSION_OPTION, $version );
		$this->store->seed_site( Migration::LEGACY_SITE_OPTION, self::SITE_VALUE );

		$this->migrate();

		$this->assertSame( self::SITE_VALUE, $this->store->options['site'][ Settings::SITE_OPTION ] ?? null );
		$this->assertSame( Migration::DB_VERSION, $this->store->options['site'][ Migration::VERSION_OPTION ] );
	}

	/**
	 * A site at the current version does not look at the network level.
	 *
	 * This keeps the per-request check free of network option queries.
	 *
	 * @return void
	 */
	public function test_current_site_skips_network_level(): void {
		$this->store->seed_site( Migration::VERSION_OPTION, Migration::DB_VERSION );
		$this->store->seed_network( Migration::LEGACY_NETWORK_OPTION, self::NETWORK_VALUE );

		$this->migrate();

		$this->assertSame( 0, $this->store->reads['network'] );
		$this->assertArrayNotHasKey( Settings::NETWORK_OPTION, $this->store->options['network'] );
	}

	/**
	 * A new site in a migrated network migrates only itself.
	 *
	 * @return void
	 */
	public function test_new_site_in_migrated_network_migrates_only_site(): void {
		$this->store->seed_network( Migration::VERSION_OPTION, Migration::DB_VERSION );
		$this->store->seed_network( Settings::NETWORK_OPTION, array( 'message' => 'network' ) );
		$this->store->seed_network( Migration::LEGACY_NETWORK_OPTION, self::NETWORK_VALUE );
		$this->store->seed_site( Migration::LEGACY_SITE_OPTION, self::SITE_VALUE );

		$this->migrate();

		$this->assertSame( self::SITE_VALUE, $this->store->options['site'][ Settings::SITE_OPTION ] ?? null );
		$this->assertSame( array( 'message' => 'network' ), $this->store->options['network'][ Settings::NETWORK_OPTION ] );
		$this->assertSame( self::NETWORK_VALUE, $this->store->options['network'][ Migration::LEGACY_NETWORK_OPTION ] );
	}
}
