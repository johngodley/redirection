<?php

require_once PLUGIN_PATH . '/includes/cache/class-provider.php';
require_once PLUGIN_PATH . '/includes/cache/class-registry.php';
require_once PLUGIN_PATH . '/includes/cache/class-generic.php';
require_once PLUGIN_PATH . '/includes/cache/class-invalidator.php';
require_once __DIR__ . '/class-fake-provider.php';

use Redirection\Cache\Invalidator;
use Redirection\Cache\Registry;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;

class CacheInvalidatorTest extends TestCase {
	private $scheduled = [];

	/**
	 * Schedule a purge, then run it as cron would.
	 */
	private function flush() {
		$this->scheduled = [];
		Invalidator::init()->dispatch();

		foreach ( $this->scheduled as $urls ) {
			Invalidator::run( $urls );
		}
	}

	protected function setUp(): void {
		parent::setUp();

		Invalidator::reset();

		Functions\when( 'home_url' )->alias(
			function ( $path = '' ) {
				return 'https://example.com' . $path;
			}
		);
		Functions\when( 'update_option' )->justReturn( true );
		Functions\when( 'wp_schedule_single_event' )->alias(
			function ( $time, $hook, $args ) {
				$this->scheduled[] = $args[0];

				return true;
			}
		);
		Functions\when( 'do_action' )->justReturn( null );
	}

	protected function tearDown(): void {
		Invalidator::reset();
		Registry::set_providers( null );

		parent::tearDown();
	}

	private function get_invalidator( array $providers = [], bool $enabled = true ) {
		if ( $this->getName() !== 'testDispatchStartsCron' ) {
			Functions\when( 'spawn_cron' )->justReturn( true );
		}

		Registry::set_providers( $providers );

		$invalidator = Invalidator::init();
		$invalidator->set_enabled( $enabled );

		return $invalidator;
	}

	public function testQueuedUrlPurgesBothTrailingSlashVariants() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );

		$invalidator->queue_url( '/old-page' );
		$this->flush();

		$this->assertSame(
			[ 'https://example.com/old-page', 'https://example.com/old-page/' ],
			$provider->purged_urls
		);
		$this->assertFalse( $provider->purged_all );
	}

	public function testAlreadySlashedUrlPurgesBothVariants() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );

		$invalidator->queue_url( '/old-page/' );
		$this->flush();

		$this->assertSame(
			[ 'https://example.com/old-page/', 'https://example.com/old-page' ],
			$provider->purged_urls
		);
	}

	public function testAbsoluteSourceUrlIsUsedAsIs() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );

		$invalidator->queue_url( 'https://example.com/old-page' );
		$this->flush();

		$this->assertSame(
			[ 'https://example.com/old-page', 'https://example.com/old-page/' ],
			$provider->purged_urls
		);
	}

	public function testSourceWithoutLeadingSlashIsMadeAbsolute() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );

		$invalidator->queue_url( 'old-page' );
		$this->flush();

		$this->assertContains( 'https://example.com/old-page', $provider->purged_urls );
	}

	public function testSubdirectoryHomeIsNotDuplicated() {
		Functions\when( 'home_url' )->alias(
			function ( $path = '' ) {
				return 'https://example.com:8080/blog' . $path;
			}
		);

		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );

		$invalidator->queue_url( '/blog/old-page' );
		$this->flush();

		$this->assertSame(
			[ 'https://example.com:8080/blog/old-page', 'https://example.com:8080/blog/old-page/' ],
			$provider->purged_urls
		);
	}

	public function testEmptySourceForcesFullPurge() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );

		$invalidator->queue_url( '' );
		$this->flush();

		$this->assertTrue( $provider->purged_all );
		$this->assertNull( $provider->purged_urls );
	}

	public function testManyUrlsEscalateToFullPurge() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );

		// 11 sources create 22 variants.
		for ( $i = 0; $i < 11; $i++ ) {
			$invalidator->queue_url( '/page-' . $i );
		}

		$this->flush();

		$this->assertTrue( $provider->purged_all );
		$this->assertNull( $provider->purged_urls );
	}

	public function testExactlyMaxUrlsStaysTargeted() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );

		// 10 sources create 20 variants.
		for ( $i = 0; $i < 10; $i++ ) {
			$invalidator->queue_url( '/page-' . $i );
		}

		$this->flush();

		$this->assertCount( 20, $provider->purged_urls );
		$this->assertFalse( $provider->purged_all );
	}

	public function testProviderWithoutUrlSupportIsEscalatedToFullPurge() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake', true, false );
		$invalidator = $this->get_invalidator( [ $provider ] );

		$invalidator->queue_url( '/old-page' );
		$this->flush();

		$this->assertTrue( $provider->purged_all );
		$this->assertNull( $provider->purged_urls );
	}

	public function testQueueFullPurgesEverything() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );

		$invalidator->queue_full();
		$this->flush();

		$this->assertTrue( $provider->purged_all );
	}

	public function testSecondDispatchSchedulesNothing() {
		$invalidator = $this->get_invalidator( [] );

		$invalidator->queue_url( '/old-page' );
		$this->flush();

		$this->assertNull( $invalidator->dispatch() );
	}

	public function testDuplicateUrlsArePurgedOnce() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );

		$invalidator->queue_url( '/old-page' );
		$invalidator->queue_url( '/old-page' );
		$this->flush();

		$this->assertSame(
			[ 'https://example.com/old-page', 'https://example.com/old-page/' ],
			$provider->purged_urls
		);
	}

	public function testThrowingProviderDoesNotStopOthers() {
		$broken = new Redirection_Cache_Fake_Provider( 'broken', true, true, true );
		$working = new Redirection_Cache_Fake_Provider( 'working' );
		$invalidator = $this->get_invalidator( [ $broken, $working ] );

		$invalidator->queue_url( '/old-page' );
		$this->flush();

		$this->assertNotNull( $working->purged_urls );
	}

	public function testThrowingProviderFilterStillSendsGenericSignal() {
		Registry::set_providers( null );
		Filters\expectApplied( 'redirection_cache_providers' )->andThrow( new \RuntimeException( 'broken' ) );
		$written = [];
		Functions\when( 'update_option' )->alias(
			function ( $name ) use ( &$written ) {
				$written[] = $name;

				return true;
			}
		);

		Invalidator::run( [ 'https://example.com/a' ] );

		$this->assertSame( [ 'redirection_flush' ], $written );
	}

	public function testRefusedScheduleIsPurgedNowAndNotReported() {
		Functions\when( 'wp_schedule_single_event' )->justReturn( false );
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );
		$invalidator->queue_full();

		$this->assertNull( $invalidator->dispatch() );
		$this->assertTrue( $provider->purged_all );
	}

	public function testDispatchStartsCron() {
		Functions\expect( 'spawn_cron' )->once();

		$invalidator = $this->get_invalidator( [] );
		$invalidator->queue_url( '/old-page' );
		$invalidator->dispatch();
		$invalidator->dispatch();
	}

	public function testDispatchDoesNotPurge() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );

		$invalidator->queue_url( '/old-page' );
		$invalidator->dispatch();

		$this->assertNull( $provider->purged_urls );
		$this->assertFalse( $provider->purged_all );
	}

	public function testInactiveProvidersAreNotPurged() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake', false );
		$invalidator = $this->get_invalidator( [ $provider ] );

		$invalidator->queue_url( '/old-page' );
		$this->flush();

		$this->assertNull( $provider->purged_urls );
	}

	public function testDisabledSettingSuppressesEverything() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ], false );

		$invalidator->queue_url( '/old-page' );

		$this->assertNull( $invalidator->dispatch() );
		$this->assertNull( $provider->purged_urls );
		$this->assertFalse( $provider->purged_all );
	}

	public function testDisabledSettingSuppressesGenericSignal() {
		$called = false;

		Functions\when( 'update_option' )->alias(
			function () use ( &$called ) {
				$called = true;

				return true;
			}
		);

		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ], false );

		$invalidator->queue_url( '/old-page' );
		$this->flush();

		$this->assertFalse( $called );
	}

	public function testFlushWithNothingQueuedDoesNothing() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );

		$this->assertNull( $invalidator->dispatch() );
		$this->assertFalse( $provider->purged_all );
	}

	public function testThrowingFlushHookDoesNotEscape() {
		Functions\when( 'do_action' )->alias(
			function () {
				throw new \RuntimeException( 'hook exploded' );
			}
		);

		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );
		$invalidator->queue_url( '/old-page' );
		$this->flush();

		$this->assertNotNull( $provider->purged_urls );
	}

	public function testFlushStillWritesGenericOptionWhenProviderFilterReturnsJunk() {
		Functions\when( 'apply_filters' )->alias(
			function ( $name, $value ) {
				return $name === 'redirection_cache_providers' ? 'not-an-array' : $value;
			}
		);

		$written = false;

		Functions\when( 'update_option' )->alias(
			function () use ( &$written ) {
				$written = true;

				return true;
			}
		);

		Registry::set_providers( null );

		$invalidator = Invalidator::init();
		$invalidator->set_enabled( true );
		$invalidator->queue_url( '/old-page' );
		$this->flush();

		$this->assertTrue( $written );
	}

	public function testUnlocatableChangeAmongOtherUrlsForcesFullPurge() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );

		$invalidator->queue_url( '' );
		$invalidator->queue_url( '/old-page' );
		$this->flush();

		$this->assertTrue( $provider->purged_all );
		$this->assertNull( $provider->purged_urls );
	}

	public function testFlushWritesGenericOptionWithNoProvidersRegistered() {
		$written = null;

		Functions\when( 'update_option' )->alias(
			function ( $name, $value ) use ( &$written ) {
				$written = $name;

				return true;
			}
		);

		$invalidator = $this->get_invalidator( [] );

		$invalidator->queue_url( '/old-page' );
		$this->flush();

		$this->assertSame( 'redirection_flush', $written );
	}

	/**
	 * @dataProvider sourceUrlProvider
	 */
	public function testSourceIsPurgedAsRequestedUrls( $source, $expected ) {
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );

		$invalidator->queue_url( $source );
		$this->flush();

		$this->assertSame( $expected, $provider->purged_urls );
	}

	public function sourceUrlProvider() {
		return [
			'query keeps slash variant on the path' => [
				'/page?a=b',
				[ 'https://example.com/page?a=b', 'https://example.com/page/?a=b' ],
			],
			'query with slashed path' => [
				'/page/?a=/b/',
				[ 'https://example.com/page/?a=/b/', 'https://example.com/page?a=/b/' ],
			],
			'non-ASCII in both encoding cases' => [
				'/café/',
				[
					'https://example.com/caf%C3%A9/',
					'https://example.com/caf%c3%a9/',
					'https://example.com/caf%C3%A9',
					'https://example.com/caf%c3%a9',
				],
			],
			'space' => [
				'/my page',
				[ 'https://example.com/my%20page', 'https://example.com/my%20page/' ],
			],
			'literal percent' => [
				'/50%-off',
				[ 'https://example.com/50%25-off', 'https://example.com/50%25-off/' ],
			],
			'already encoded is not encoded twice' => [
				'/my%20page',
				[ 'https://example.com/my%20page', 'https://example.com/my%20page/' ],
			],
			'double slash is a path' => [
				'//old-page',
				[ 'https://example.com//old-page', 'https://example.com//old-page/' ],
			],
		];
	}

	public function testRepeatedUrlDoesNotEscalateToFullPurge() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );

		for ( $i = 0; $i < 11; $i++ ) {
			$invalidator->queue_url( '/same' );
		}

		$this->flush();

		$this->assertFalse( $provider->purged_all );
		$this->assertSame( [ 'https://example.com/same', 'https://example.com/same/' ], $provider->purged_urls );
	}

	public function testFragmentSourceHasNoTrailingSlashVariant() {
		$provider = new Redirection_Cache_Fake_Provider( 'fake' );
		$invalidator = $this->get_invalidator( [ $provider ] );

		$invalidator->queue_url( '/page#section' );
		$this->flush();

		$this->assertSame( [ 'https://example.com/page#section' ], $provider->purged_urls );
	}
}
