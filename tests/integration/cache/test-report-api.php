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

	/**
	 * A missing `cache` must not pass as null, as warnings are silenced in these tests.
	 */
	private function assertCreatedWithoutReport() {
		$data = $this->create();

		// The list is empty for users who can't manage redirects, so check the database
		$this->assertSame( 1, \Red_Item::get_filtered( [] )['total'] );
		$this->assertArrayHasKey( 'cache', $data );
		$this->assertNull( $data['cache'] );
	}

	private function create() {
		$group = Red_Group::create( 'cache report', 1 );

		$response = $this->callApi(
			'redirect',
			[
				'url' => '/cache-report',
				'action_data' => [ 'url' => '/target' ],
				'action_type' => 'url',
				'match_type' => 'url',
				'group_id' => $group->get_id(),
			],
			'POST'
		);

		$this->assertSame( 200, $response->status );

		return $response->data;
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

		$this->assertCreatedWithoutReport();
	}

	public function testDisabledSettingReturnsNull() {
		red_set_options( [ 'cache_purge' => false ] );

		$this->assertCreatedWithoutReport();
	}

	public function testSettingsDescribeTheEnvironment() {
		$caches = $this->callApi( 'setting' )->data['caches'];

		$this->assertSame( [ 'detected', 'disabled', 'layers' ], array_keys( $caches ) );
	}
}
