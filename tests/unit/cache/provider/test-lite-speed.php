<?php

require_once PLUGIN_PATH . '/includes/cache/class-provider.php';
require_once PLUGIN_PATH . '/includes/cache/provider/class-lite-speed.php';

use Redirection\Cache\Provider\LiteSpeed;
use Brain\Monkey\Actions;
use Brain\Monkey\Functions;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CacheProviderLiteSpeedTest extends TestCase {
	public function testMissingPluginIsInactive() {
		$this->assertFalse( ( new LiteSpeed() )->is_active() );
	}

	public function testPurgesUrlsQuietly() {
		Functions\when( 'wp_doing_cron' )->justReturn( false );
		require __DIR__ . '/stub-lite-speed.php';
		define( 'LSCWP_V', '1' );

		$provider = new LiteSpeed();

		$this->assertTrue( $provider->is_active() );
		$provider->purge_urls( [ 'https://example.com/a', 'https://example.com/b' ] );
		$this->assertSame( [ [ 'https://example.com/a', false, true ], [ 'https://example.com/b', false, true ] ], \LiteSpeed\Purge::$urls );
	}

	public function testPurgesOnlyThePageCache() {
		Functions\when( 'wp_doing_cron' )->justReturn( false );
		require __DIR__ . '/stub-lite-speed.php';
		add_action( 'litespeed_purge_all', '__return_true' );
		Actions\expectDone( 'litespeed_purge_all' )->never();

		( new LiteSpeed() )->purge_all();

		$this->assertSame( 1, \LiteSpeed\Purge::$page_purges );
	}

	public function testOlderVersionsUseThePurgeAllAction() {
		require __DIR__ . '/stub-lite-speed-old.php';
		Actions\expectDone( 'litespeed_purge_all' )->once();
		Functions\when( 'wp_doing_cron' )->justReturn( false );

		( new LiteSpeed() )->purge_all();
	}

	/**
	 * @dataProvider delivery
	 */
	public function testQueuedCronPurgeIsDelivered( $version, $cron, $requests ) {
		require __DIR__ . '/stub-lite-speed.php';
		define( 'LSCWP_V', $version );
		Functions\when( 'wp_doing_cron' )->justReturn( $cron );
		Functions\when( 'admin_url' )->alias( fn( $path ) => 'https://example.com/wp-admin/' . $path );
		Functions\expect( 'wp_remote_post' )->times( $requests );

		( new LiteSpeed() )->purge_urls( [ 'https://example.com/a' ] );
	}

	public function delivery() {
		return [
			'old version in cron' => [ '7.9.4', true, 1 ],
			'fixed version in cron' => [ '7.9.5', true, 0 ],
			'old version outside cron' => [ '7.9.4', false, 0 ],
		];
	}
}
