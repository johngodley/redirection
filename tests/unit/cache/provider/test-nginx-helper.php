<?php

require_once PLUGIN_PATH . '/includes/cache/class-provider.php';
require_once PLUGIN_PATH . '/includes/cache/provider/class-nginx-helper.php';

use Redirection\Cache\Provider\NginxHelper;
use Brain\Monkey\Actions;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CacheProviderNginxHelperTest extends TestCase {
	private function install( $enable_purge ) {
		$GLOBALS['nginx_helper_admin'] = (object) [ 'options' => [ 'enable_purge' => $enable_purge ] ];
		$GLOBALS['nginx_purger'] = new class() {
			public $urls = [];

			public function purge_url( $url, $feed = true ) {
				$this->urls[] = [ $url, $feed ];
			}
		};
	}

	public function testMissingPluginIsInactive() {
		$this->assertFalse( ( new NginxHelper() )->is_active() );
	}

	public function testDisabledPurgingIsInactive() {
		$this->install( 0 );

		$this->assertFalse( ( new NginxHelper() )->is_active() );
	}

	public function testPurgesAll() {
		Actions\expectDone( 'rt_nginx_helper_purge_all' )->once();

		( new NginxHelper() )->purge_all();
	}

	public function testQueryStringPurgesEverything() {
		$this->install( 1 );
		Actions\expectDone( 'rt_nginx_helper_purge_all' )->once();

		( new NginxHelper() )->purge_urls( [ 'https://example.com/a?b=1' ] );

		$this->assertSame( [], $GLOBALS['nginx_purger']->urls );
	}

	public function testPurgesEachUrlWithoutFeeds() {
		$this->install( 1 );
		$provider = new NginxHelper();

		$this->assertTrue( $provider->is_active() );
		$provider->purge_urls( [ 'https://example.com/a', 'https://example.com/b' ] );
		$this->assertSame( [ [ 'https://example.com/a', false ], [ 'https://example.com/b', false ] ], $GLOBALS['nginx_purger']->urls );
	}
}
