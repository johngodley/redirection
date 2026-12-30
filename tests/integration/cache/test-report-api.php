<?php

use Redirection\Cache\Invalidator;
use Redirection\Cache\Listener;

class CacheReportApiTest extends Redirection_Api_Test {
	public function setUp(): void {
		parent::setUp();

		Invalidator::reset();
		Listener::init();
		red_set_options( [ 'cache_purge' => true ] );
		$this->setNonce();
	}

	private function create() {
		$group = Red_Group::create( 'cache report', 1 );

		return $this->callApi(
			'redirect',
			[
				'url' => '/cache-report',
				'action_data' => [ 'url' => '/target' ],
				'action_type' => 'url',
				'match_type' => 'url',
				'group_id' => $group->get_id(),
			],
			'POST'
		)->data;
	}

	public function testCreateReturnsReport() {
		$this->assertContains( home_url( '/cache-report' ), $this->create()['cache']['urls'] );
	}

	public function testUpdateAndBulkReturnReport() {
		$item = $this->create()['items'][0];
		$update = $this->callApi( 'redirect/' . $item['id'], array_merge( $item, [ 'url' => '/cache-report-2' ] ), 'POST' )->data;

		$this->assertContains( home_url( '/cache-report-2' ), $update['cache']['urls'] );

		$bulk = $this->callApi( 'bulk/redirect/delete', [ 'items' => [ $item['id'] ] ], 'POST' )->data;

		$this->assertNotNull( $bulk['cache'] );
	}

	public function testReportIsHiddenWithoutManageRights() {
		add_filter( 'redirection_capability_check', fn( $capability, $name ) => $name === Redirection_Capabilities::CAP_REDIRECT_MANAGE ? 'do_not_allow' : $capability, 10, 2 );

		$this->assertNull( $this->create()['cache'] );
	}

	public function testDisabledSettingReturnsNull() {
		red_set_options( [ 'cache_purge' => false ] );

		$this->assertNull( $this->create()['cache'] );
	}

	public function testSettingsDescribeTheEnvironment() {
		$caches = $this->callApi( 'setting' )->data['caches'];

		$this->assertSame( [ 'detected', 'layers' ], array_keys( $caches ) );
	}
}
