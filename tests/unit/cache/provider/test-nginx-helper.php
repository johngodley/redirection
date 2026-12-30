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

	public function testMissingPluginIsInactiveAndFails() {
		$provider = new NginxHelper();

		$this->assertFalse( $provider->is_active() );
		$this->assertFalse( $provider->purge_all() );
		$this->assertFalse( $provider->purge_urls( [ 'https://example.com/a' ] ) );
	}

	public function testDisabledPurgingIsInactive() {
		$this->install( 0 );

		$this->assertFalse( ( new NginxHelper() )->is_active() );
	}

	public function testPurgesAll() {
		add_action( 'rt_nginx_helper_purge_all', '__return_true' );
		Actions\expectDone( 'rt_nginx_helper_purge_all' )->once();

		$this->assertTrue( ( new NginxHelper() )->purge_all() );
	}

	public function testPurgesEachUrlWithoutFeeds() {
		$this->install( 1 );

		$this->assertTrue( ( new NginxHelper() )->is_active() );
		$this->assertTrue( ( new NginxHelper() )->purge_urls( [ 'https://example.com/a' ] ) );
		$this->assertSame( [ [ 'https://example.com/a', false ] ], $GLOBALS['nginx_purger']->urls );
	}
}
