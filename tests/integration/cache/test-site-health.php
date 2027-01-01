<?php

use Redirection\Cache\Registry;
use Redirection\Plugin\SiteHealth;

require_once __DIR__ . '/../../unit/cache/class-fake-provider.php';

class CacheSiteHealthTest extends WP_UnitTestCase {
	public function setUp(): void {
		parent::setUp();

		Registry::set_providers( [] );
		red_set_options( [ 'cache_purge' => true ] );
	}

	public function tearDown(): void {
		Registry::set_providers( null );

		parent::tearDown();
	}

	public function testHealthyByDefault() {
		$this->assertSame( 'good', ( new SiteHealth() )->test_caches()['status'] );
	}

	public function testDetectedCacheWithPurgingOffIsMentionedButNotAProblem() {
		Registry::set_providers(
			[
				new Redirection_Cache_Fake_Provider( 'fake' ),
			]
		);
		red_set_options( [ 'cache_purge' => false ] );

		$result = ( new SiteHealth() )->test_caches();

		$this->assertSame( 'good', $result['status'] );
		$this->assertStringContainsString( 'turned off', $result['description'] );
	}

	public function testCacheWithPurgingDisabledIsNotReportedAsCleared() {
		Registry::set_providers(
			[
				new class( 'fake', false ) extends Redirection_Cache_Fake_Provider {
					public function is_purge_disabled(): bool {
						return true;
					}
				},
			]
		);

		$result = ( new SiteHealth() )->test_caches();

		$this->assertSame( 'Some caches may need to be cleared by hand', $result['label'] );
		$this->assertStringContainsString( 'turned off for', $result['description'] );
	}

	public function testUnclearableLayerIsNotAProblemToFix() {
		$_SERVER['HTTP_CF_RAY'] = 'x';

		$result = ( new SiteHealth() )->test_caches();
		unset( $_SERVER['HTTP_CF_RAY'] );

		$this->assertSame( 'good', $result['status'] );
		$this->assertStringContainsString( 'Cloudflare', $result['description'] );
	}
}
