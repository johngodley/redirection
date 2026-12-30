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
	public function testMissingPluginIsInactiveAndFails() {
		$provider = new SgOptimizer();

		$this->assertFalse( $provider->is_active() );
		$this->assertFalse( $provider->purge_all() );
		$this->assertFalse( $provider->purge_urls( [ 'https://example.com/a' ] ) );
	}

	public function testPurgesAll() {
		Functions\expect( 'sg_cachepress_purge_cache' )->once()->withNoArgs();

		$this->assertTrue( ( new SgOptimizer() )->purge_all() );
	}

	public function testPurgesEachUrl() {
		Functions\expect( 'sg_cachepress_purge_cache' )->once()->with( 'https://example.com/a' );

		$this->assertTrue( ( new SgOptimizer() )->purge_urls( [ 'https://example.com/a' ] ) );
	}
}
