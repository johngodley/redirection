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
	private function install( $enable_purge, array $options = [] ) {
		$GLOBALS['nginx_helper_admin'] = (object) [ 'options' => [ 'enable_purge' => $enable_purge ] + $options ];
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
		$this->assertTrue( ( new NginxHelper() )->is_purge_disabled() );
	}

	public function testPurgesAll() {
		Actions\expectDone( 'rt_nginx_helper_purge_all' )->once();

		( new NginxHelper() )->purge_all();
	}

	public function queryDroppingOptions() {
		return [
			[ [ 'cache_method' => 'enable_redis', 'purge_method' => 'get_request' ] ],
			[ [ 'cache_method' => 'enable_fastcgi', 'purge_method' => 'unlink_files' ] ],
		];
	}

	/**
	 * @dataProvider queryDroppingOptions
	 */
	public function testQueryStringPurgesEverythingWhenItWouldBeDropped( $options ) {
		$this->install( 1, $options );
		Actions\expectDone( 'rt_nginx_helper_purge_all' )->once();

		( new NginxHelper() )->purge_urls( [ 'https://example.com/a?b=1' ] );

		$this->assertSame( [], $GLOBALS['nginx_purger']->urls );
	}

	public function testQueryStringIsPurgedByRequest() {
		$this->install( 1, [ 'cache_method' => 'enable_fastcgi', 'purge_method' => 'get_request' ] );
		Actions\expectDone( 'rt_nginx_helper_purge_all' )->never();

		( new NginxHelper() )->purge_urls( [ 'https://example.com/a?b=1' ] );

		$this->assertSame( [ [ 'https://example.com/a?b=1', false ] ], $GLOBALS['nginx_purger']->urls );
	}

	public function testPurgesEachUrlWithoutFeeds() {
		$this->install( 1 );
		$provider = new NginxHelper();

		$this->assertTrue( $provider->is_active() );
		$provider->purge_urls( [ 'https://example.com/a', 'https://example.com/b' ] );
		$this->assertSame( [ [ 'https://example.com/a', false ], [ 'https://example.com/b', false ] ], $GLOBALS['nginx_purger']->urls );
	}
}
