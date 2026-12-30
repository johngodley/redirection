<?php

use Redirection\Cache\Registry;
use Redirection\Cache\Report;
use Redirection\Plugin\SiteHealth;

class CacheSiteHealthTest extends WP_UnitTestCase {
	public function setUp(): void {
		parent::setUp();

		Registry::set_providers( [] );
		delete_option( Report::OPTION );
		red_set_options( [ 'cache_purge' => true ] );
	}

	public function tearDown(): void {
		Registry::set_providers( null );

		parent::tearDown();
	}

	public function testHealthyByDefault() {
		$this->assertSame( 'good', ( new SiteHealth() )->test_caches()['status'] );
	}

	public function testFailedPurgeIsReported() {
		update_option(
			Report::OPTION,
			[
				'time' => time(),
				'full' => true,
				'urls' => 0,
				'results' => [
					[
						'id' => 'a',
						'name' => 'WP Rocket',
						'status' => 'failed',
					],
				],
			]
		);

		$result = ( new SiteHealth() )->test_caches();

		$this->assertSame( 'recommended', $result['status'] );
		$this->assertStringContainsString( 'WP Rocket', $result['description'] );
	}

	public function testDebugSectionListsLastPurge() {
		$info = ( new SiteHealth() )->debug_information( [] );

		$this->assertSame( 'Never', $info['redirection-cache']['fields']['last']['value'] );
	}
}
