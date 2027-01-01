<?php

require_once PLUGIN_PATH . '/includes/cache/class-provider.php';
require_once PLUGIN_PATH . '/includes/cache/provider/class-wp-engine.php';

use Redirection\Cache\Provider\WpEngine;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CacheProviderWpEngineTest extends TestCase {
	public function testMissingPluginIsInactive() {
		$this->assertFalse( ( new WpEngine() )->is_active() );
	}

	public function testPurgesVarnishForUrls() {
		require __DIR__ . '/stub-wp-engine.php';

		$provider = new WpEngine();

		$this->assertTrue( $provider->is_active() );
		$provider->purge_urls( [ 'https://example.com/a' ] );
		$this->assertSame( [ [ 'varnish', null, true ], [ 'cdn' ] ], WpeCommon::$calls );
	}
}
