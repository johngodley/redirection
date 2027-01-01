<?php

use Redirection\Cache\Invalidator;
use Redirection\Cache\Provider;
use Redirection\Cache\Registry;
use Redirection\Cache\Report;

class CacheReportTest extends WP_UnitTestCase {
	private $provider;

	public function setUp(): void {
		parent::setUp();

		Invalidator::reset();
		_set_cron_array( [] );
		red_set_options( [ 'cache_purge' => true ] );

		$this->provider = new class() extends Provider {
			public $purges = 0;

			public function get_id(): string {
				return 'fake';
			}

			public function get_name(): string {
				return 'Fake';
			}

			public function is_active(): bool {
				return true;
			}

			public function purge_all(): void {
				$this->purges++;
			}
		};

		Registry::set_providers( [ $this->provider ] );
	}

	public function tearDown(): void {
		Registry::set_providers( null );
		Invalidator::reset();

		parent::tearDown();
	}

	public function testNothingQueuedGivesNoReport() {
		$this->assertNull( Report::dispatch() );
	}

	public function testPurgeIsScheduledAndNotRun() {
		Invalidator::init()->queue_url( '/old' );

		$report = Report::dispatch();

		$this->assertSame( [ [ 'id' => 'fake', 'name' => 'Fake' ] ], $report['caches'] );
		$this->assertContains( home_url( '/old' ), $report['urls'] );
		$this->assertNotFalse( wp_next_scheduled( Invalidator::HOOK, [ $report['urls'] ] ) );
		$this->assertSame( 0, $this->provider->purges );
	}

	public function testScheduledEventPurges() {
		Invalidator::init()->queue_full();
		Report::dispatch();

		$this->assertNotFalse( wp_next_scheduled( Invalidator::HOOK, [ [] ] ) );
		do_action_ref_array( Invalidator::HOOK, [ [] ] );

		$this->assertSame( 1, $this->provider->purges );
	}

	public function testDisabledSettingSchedulesNothing() {
		red_set_options( [ 'cache_purge' => false ] );
		Invalidator::init()->queue_full();

		$this->assertNull( Report::dispatch() );
		$this->assertFalse( wp_next_scheduled( Invalidator::HOOK, [ [] ] ) );
	}

	public function testSecondDispatchGivesNoReport() {
		Invalidator::init()->queue_full();
		Report::dispatch();

		$this->assertNull( Report::dispatch() );
	}
}
