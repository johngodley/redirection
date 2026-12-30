<?php

use Redirection\Cache\Registry;
use Redirection\Plugin\SiteHealth;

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

	public function testUnclearableLayerIsNotAProblemToFix() {
		$_SERVER['HTTP_CF_RAY'] = 'x';

		$result = ( new SiteHealth() )->test_caches();
		unset( $_SERVER['HTTP_CF_RAY'] );

		$this->assertSame( 'good', $result['status'] );
		$this->assertStringContainsString( 'Cloudflare', $result['description'] );
	}
}
