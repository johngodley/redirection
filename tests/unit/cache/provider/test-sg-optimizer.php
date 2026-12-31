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

	private function enable( array $options ) {
		Functions\when( 'get_option' )->alias( fn( $name ) => in_array( $name, $options, true ) ? 1 : 0 );
		Functions\when( 'home_url' )->justReturn( 'https://example.com/' );
	}

	public function testPurgesAll() {
		$this->enable( [ 'siteground_optimizer_enable_cache' ] );
		Functions\expect( 'sg_cachepress_purge_cache' )->once()->with( 'https://example.com/' );

		$provider = new SgOptimizer();

		$this->assertTrue( $provider->is_active() );
		$provider->purge_all();
	}

	public function testInactiveWithCachingOff() {
		$this->enable( [] );
		Functions\when( 'sg_cachepress_purge_cache' )->justReturn( null );

		$this->assertFalse( ( new SgOptimizer() )->is_active() );
	}

	public function testPurgesEachUrl() {
		$this->enable( [ 'siteground_optimizer_enable_cache' ] );
		Functions\expect( 'sg_cachepress_purge_cache' )->once()->with( 'https://example.com/a?b=1' );
		Functions\expect( 'sg_cachepress_purge_cache' )->once()->with( 'https://example.com/b' );

		( new SgOptimizer() )->purge_urls( [ 'https://example.com/a?b=1', 'https://example.com/b' ] );
	}

	public function testFileCacheIsPurgedCompletely() {
		$this->enable( [ 'siteground_optimizer_file_caching' ] );
		Functions\expect( 'sg_cachepress_purge_cache' )->once()->with( 'https://example.com/' );

		( new SgOptimizer() )->purge_urls( [ 'https://example.com/a' ] );
	}

	public function testQueryOnTheHomePagePurgesEverything() {
		$this->enable( [ 'siteground_optimizer_enable_cache' ] );
		Functions\expect( 'sg_cachepress_purge_cache' )->once()->with( 'https://example.com/' );

		( new SgOptimizer() )->purge_urls( [ 'https://example.com/?b=1' ] );
	}
}
