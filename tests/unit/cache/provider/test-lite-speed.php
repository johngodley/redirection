<?php

require_once PLUGIN_PATH . '/includes/cache/class-provider.php';
require_once PLUGIN_PATH . '/includes/cache/provider/class-lite-speed.php';

use Redirection\Cache\Provider\LiteSpeed;
use Brain\Monkey\Actions;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CacheProviderLiteSpeedTest extends TestCase {
	public function testMissingPluginIsInactive() {
		$this->assertFalse( ( new LiteSpeed() )->is_active() );
	}

	public function testPurgesUrlsQuietly() {
		require __DIR__ . '/stub-lite-speed.php';
		define( 'LSCWP_V', '1' );

		$provider = new LiteSpeed();

		$this->assertTrue( $provider->is_active() );
		$provider->purge_urls( [ 'https://example.com/a' ] );
		$this->assertSame( [ [ 'https://example.com/a', false, true ] ], \LiteSpeed\Purge::$urls );
	}

	public function testPurgesOnlyThePageCache() {
		require __DIR__ . '/stub-lite-speed.php';
		add_action( 'litespeed_purge_all', '__return_true' );
		Actions\expectDone( 'litespeed_purge_all' )->never();

		( new LiteSpeed() )->purge_all();

		$this->assertSame( 1, \LiteSpeed\Purge::$page_purges );
	}

	public function testOlderVersionsUseThePurgeAllAction() {
		Actions\expectDone( 'litespeed_purge_all' )->once();

		( new LiteSpeed() )->purge_all();
	}
}
