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
	public function testMissingPluginIsInactiveAndFails() {
		$provider = new LiteSpeed();

		$this->assertFalse( $provider->is_active() );
		$this->assertFalse( $provider->purge_all() );
		$this->assertFalse( $provider->purge_urls( [ 'https://example.com/a' ] ) );
	}

	public function testPurgesUrlsQuietly() {
		require __DIR__ . '/stub-lite-speed.php';

		$this->assertTrue( ( new LiteSpeed() )->purge_urls( [ 'https://example.com/a' ] ) );
		$this->assertSame( [ [ 'https://example.com/a', false, true ] ], \LiteSpeed\Purge::$urls );
	}

	public function testPurgesOnlyThePageCache() {
		require __DIR__ . '/stub-lite-speed.php';
		add_action( 'litespeed_purge_all', '__return_true' );
		Actions\expectDone( 'litespeed_purge_all' )->never();

		$this->assertTrue( ( new LiteSpeed() )->purge_all() );
		$this->assertSame( 1, \LiteSpeed\Purge::$page_purges );
	}

	public function testOlderVersionsUseThePurgeAllAction() {
		add_action( 'litespeed_purge_all', '__return_true' );
		Actions\expectDone( 'litespeed_purge_all' )->once();

		$this->assertTrue( ( new LiteSpeed() )->purge_all() );
	}
}
