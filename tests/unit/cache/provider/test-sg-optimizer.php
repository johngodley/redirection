<?php

require_once PLUGIN_PATH . '/includes/cache/class-provider.php';
require_once PLUGIN_PATH . '/includes/cache/provider/class-sg-optimizer.php';

use Redirection\Cache\Provider\SgOptimizer;
use Brain\Monkey\Functions;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CacheProviderSgOptimizerTest extends TestCase {
	public function testMissingPluginIsInactive() {
		$this->assertFalse( ( new SgOptimizer() )->is_active() );
	}

	public function testPurgesAll() {
		Functions\expect( 'sg_cachepress_purge_cache' )->once()->withNoArgs();

		$provider = new SgOptimizer();

		$this->assertTrue( $provider->is_active() );
		$provider->purge_all();
	}

	public function testPurgesEachUrl() {
		Functions\when( 'home_url' )->justReturn( 'https://example.com/' );
		Functions\expect( 'sg_cachepress_purge_cache' )->once()->with( 'https://example.com/a?b=1' );

		( new SgOptimizer() )->purge_urls( [ 'https://example.com/a?b=1' ] );
	}

	public function testQueryOnTheHomePagePurgesEverything() {
		Functions\when( 'home_url' )->justReturn( 'https://example.com/' );
		Functions\expect( 'sg_cachepress_purge_cache' )->once()->withNoArgs();

		( new SgOptimizer() )->purge_urls( [ 'https://example.com/?b=1' ] );
	}
}
