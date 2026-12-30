<?php

use Redirection\Cache\Invalidator;
use Redirection\Cache\Provider;
use Redirection\Cache\Registry;
use Redirection\Cache\Report;

class CacheReportTest extends WP_UnitTestCase {
	public function setUp(): void {
		parent::setUp();

		Invalidator::reset();
		delete_option( Report::OPTION );
		red_set_options( [ 'cache_purge' => true ] );

		Registry::set_providers(
			[
				new class() extends Provider {
					public function get_id(): string {
						return 'fake';
					}

					public function get_name(): string {
						return 'Fake';
					}

					public function is_active(): bool {
						return true;
					}

					public function purge_all(): bool {
						return true;
					}
				},
			]
		);
	}

	public function tearDown(): void {
		Registry::set_providers( null );
		Invalidator::reset();

		parent::tearDown();
	}

	public function testNothingQueuedGivesNoReport() {
		$this->assertNull( Report::dispatch() );
		$this->assertNull( Report::get_last() );
	}

	public function testReportsAndRecordsAPurge() {
		Invalidator::init()->queue_url( '/old' );

		$report = Report::dispatch();

		$this->assertSame( [ [ 'id' => 'fake', 'name' => 'Fake', 'status' => 'purged-all' ] ], $report['results'] );
		$this->assertFalse( $report['full'] );
		$this->assertContains( home_url( '/old' ), $report['urls'] );
		$this->assertSame( $report['results'], Report::get_last()['results'] );
	}

	public function testDisabledSettingGivesNoReport() {
		red_set_options( [ 'cache_purge' => false ] );
		Invalidator::init()->queue_full();

		$this->assertNull( Report::dispatch() );
	}

	public function testSecondDispatchGivesNoReport() {
		Invalidator::init()->queue_full();
		Report::dispatch();

		$this->assertNull( Report::dispatch() );
	}
}
