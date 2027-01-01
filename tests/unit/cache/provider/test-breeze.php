<?php

require_once PLUGIN_PATH . '/includes/cache/class-provider.php';
require_once PLUGIN_PATH . '/includes/cache/provider/class-breeze.php';

use Redirection\Cache\Provider\Breeze;
use Brain\Monkey\Actions;
use Brain\Monkey\Functions;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CacheProviderBreezeTest extends TestCase {
	public function testMissingPluginIsInactive() {
		$this->assertFalse( ( new Breeze() )->is_active() );
	}

	public function testPurgesPageVarnishAndCloudflare() {
		require __DIR__ . '/stub-breeze.php';
		Functions\when( 'home_url' )->justReturn( 'https://example.com/' );
		add_action( 'breeze_clear_varnish', '__return_true' );
		Actions\expectDone( 'breeze_clear_varnish' )->once();

		$provider = new Breeze();

		$this->assertTrue( $provider->is_active() );
		$provider->purge_all();
		$this->assertSame( [ [ false, false, true ] ], Breeze_PurgeCache::$flushes );
		$this->assertSame( [ [ 'https://example.com/' ] ], Breeze_CloudFlare_Helper::$resets );
	}

	public function testPurgesEachUrl() {
		require __DIR__ . '/stub-breeze.php';
		Functions\expect( 'breeze_varnish_purge_cache' )->once()->with( 'https://example.com/a' );
		Functions\expect( 'breeze_varnish_purge_cache' )->once()->with( 'https://example.com/b' );

		( new Breeze() )->purge_urls( [ 'https://example.com/a', 'https://example.com/b' ] );

		$this->assertSame( [ [ 'https://example.com/a', 'https://example.com/b' ] ], Breeze_CloudFlare_Helper::$purges );
	}
}
