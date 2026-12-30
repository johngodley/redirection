<?php

class RedirectionApiRedirectTest extends Redirection_Api_Test {
	private $group;
	private $group2;

	public function setUp(): void {
		parent::setUp();
		$this->group = Red_Group::create( 'group1', 1 );
		$this->group2 = Red_Group::create( 'group2', 1 );
	}

	private function createAB( $total = 2, $group = false, $clear = true ) {
		if ( $clear ) {
			global $wpdb;

			$wpdb->query( "DELETE FROM {$wpdb->prefix}redirection_items" );
		}

		for ( $i = 0; $i < $total; $i++ ) {
			Red_Item::create( [
				'url' => '/test' . ( $i + 1 ),
				'group_id' => $group ? $group : $this->group->get_id(),
				'action_type' => 'url',
				'match_type' => 'url',
				'title' => 'title' . ( $i + 1 ),
			] );
		}

		$this->setNonce();
	}

	private function createMatch( array $details ) {
		return Red_Item::create( array_merge( [
			'group_id' => $this->group->get_id(),
			'match_type' => 'url',
			'action_type' => 'url',
			'action_data' => [ 'url' => '/target' ],
		], $details ) );
	}

	private function isAthenB( $result ) {
		$this->assertEquals( '/test1', $result->data['items'][0]['url'] );
		$this->assertEquals( '/test2', $result->data['items'][1]['url'] );
	}

	private function isBthenA( $result ) {
		$this->assertEquals( '/test2', $result->data['items'][0]['url'] );
		$this->assertEquals( '/test1', $result->data['items'][1]['url'] );
	}

	private function get_endpoints() {
		return [
			[ 'redirect', 'GET', [] ],
			[ 'redirect', 'POST', [] ],
			[ 'redirect/1', 'POST', [] ],
			[ 'redirect/post', 'GET', [ 'text' => 'test' ] ],
			[ 'redirect/match', 'GET', [ 'url' => '/test' ] ],
			[ 'bulk/redirect/delete', 'POST', [ 'items' => '1' ] ],
			[ 'bulk/redirect/enable', 'POST', [ 'items' => '1' ] ],
			[ 'bulk/redirect/disable', 'POST', [ 'items' => '1' ] ],
			[ 'bulk/redirect/reset', 'POST', [ 'items' => '1' ] ],
		];
	}

	public function testNoPermission() {
		$this->setUnauthorised();

		// None of these should work
		$this->check_endpoints( $this->get_endpoints() );
	}

	public function testEditorPermission() {
		// Everything else is 403
		$working = [
			Redirection_Capabilities::CAP_REDIRECT_MANAGE => [
				[ 'redirect', 'GET' ],
				[ 'redirect/post', 'GET' ],
				[ 'redirect/match', 'GET' ],
			],
			Redirection_Capabilities::CAP_REDIRECT_DELETE => [ [ 'bulk/redirect/delete', 'POST' ] ],
			Redirection_Capabilities::CAP_REDIRECT_ADD => [
				[ 'redirect', 'POST' ],
				[ 'redirect/1', 'POST' ],
				[ 'bulk/redirect/enable', 'POST' ],
				[ 'bulk/redirect/disable', 'POST' ],
				[ 'bulk/redirect/reset', 'POST' ],
			],
		];

		$this->setEditor();

		foreach ( $working as $cap => $working_caps ) {
			$this->add_capability( $cap );
			$this->check_endpoints( $this->get_endpoints(), $working_caps );
			$this->clear_capability();
		}
	}

	public function testBulkDeleteNeedsDeleteCapability() {
		$this->createAB( 0 );
		$id = $this->createMatch( [ 'url' => '/test' ] )->get_id();

		$this->setEditor();
		$this->add_capability( Redirection_Capabilities::CAP_REDIRECT_ADD );

		// A body parameter overrides the URL, and must not be treated as `delete` after the permission check
		$this->callApi( 'bulk/redirect/enable', [ 'bulk' => 'delete ', 'items' => [ $id ] ], 'POST' );
		$this->callApi( 'bulk/redirect/enable', [ 'bulk' => 'delete ', 'global' => true ], 'POST' );
		$this->clear_capability();

		$this->assertNotFalse( Red_Item::get_by_id( $id ) );
	}

	public function testListNoParams() {
		$this->createAB();
		$result = $this->callApi( 'redirect' );
		$this->isBthenA( $result );
	}

	public function testListBadOrderBy() {
		$this->createAB();
		$result = $this->callApi( 'redirect', [ 'orderby' => 'cats' ] );
		$this->assertEquals( 'rest_invalid_param', $result->data['code'] );
	}

	public function testListOrderBy() {
		$this->createAB();
		$result = $this->callApi( 'redirect', [ 'orderby' => 'source' ] );
		$this->isBthenA( $result );
	}

	public function testListBadDirection() {
		$this->createAB();
		$result = $this->callApi( 'redirect', [ 'direction' => 'cats' ] );
		$this->assertEquals( 'rest_invalid_param', $result->data['code'] );
	}

	public function testListDirection() {
		$this->createAB();
		$result = $this->callApi( 'redirect', [ 'direction' => 'asc' ] );
		$this->isAthenB( $result );
	}

	public function testListBadFilter() {
		$this->createAB();
		$result = $this->callApi( 'redirect', [ 'filterBy' => 'cats' ] );
		$this->assertEquals( 'rest_invalid_param', $result->data['code'] );

		$result = $this->callApi( 'redirect', [ 'filterBy' => [ 'cats' => 'thing' ] ] );
		$this->assertEquals( 'rest_invalid_param', $result->data['code'] );
	}

	public function testListFilterUrl() {
		$this->createAB();
		$result = $this->callApi( 'redirect', [ 'filterBy' => [ 'url' => 'test1' ] ] );
		$this->assertEquals( 1, $result->data['total'] );
	}

	public function testListFilterTitle() {
		$this->createAB();
		$result = $this->callApi( 'redirect', [ 'filterBy' => [ 'title' => 'title1' ] ] );

		$this->assertEquals( 1, $result->data['total'] );
	}

	public function testListFilterGroup() {
		$this->createAB();
		$this->createAB( 1, $this->group2->get_id(), false );

		$result = $this->callApi( 'redirect', [ 'filterBy' => [ 'group' => (string) $this->group2->get_id() ] ] );
		$this->assertEquals( 1, $result->data['total'] );
	}

	public function testListFilterStatus() {
		$this->createAB();
		Red_Item::create( array( 'url' => '/', 'group_id' => $this->group->get_id(), 'action_type' => 'url', 'match_type' => 'url', 'status' => 'disabled' ) );

		$result = $this->callApi( 'redirect', [ 'filterBy' => [ 'status' => 'disabled' ] ] );
		$this->assertEquals( 1, $result->data['total'] );
	}

	public function testListFilterUrlMatch() {
		$this->createAB();
		Red_Item::create( array( 'url' => '/', 'group_id' => $this->group->get_id(), 'action_type' => 'url', 'match_type' => 'url', 'regex' => 1 ) );

		$result = $this->callApi( 'redirect', [ 'filterBy' => [ 'url-match' => 'regular' ] ] );
		$this->assertEquals( 1, $result->data['total'] );
	}

	public function testListFilterMatch() {
		$this->createAB();
		Red_Item::create( array( 'url' => '/', 'group_id' => $this->group->get_id(), 'action_type' => 'url', 'match_type' => 'login' ) );

		$result = $this->callApi( 'redirect', [ 'filterBy' => [ 'match' => 'login' ] ] );
		$this->assertEquals( 1, $result->data['total'] );
	}

	public function testListFilterActionType() {
		$this->createAB();
		Red_Item::create( array( 'url' => '/', 'group_id' => $this->group->get_id(), 'action_type' => 'pass', 'match_type' => 'url' ) );

		$result = $this->callApi( 'redirect', [ 'filterBy' => [ 'action' => 'pass' ] ] );
		$this->assertEquals( 1, $result->data['total'] );
	}

	public function testListFilterHTTP() {
		$this->createAB();

		Red_Item::create( array( 'url' => '/', 'group_id' => $this->group->get_id(), 'action_type' => 'url', 'match_type' => 'url', 'action_code' => 303 ) );

		$result = $this->callApi( 'redirect', [ 'filterBy' => [ 'http' => '303' ] ] );
		$this->assertEquals( 1, $result->data['total'] );
	}

	public function testListBadPerPage() {
		$this->createAB( 5 );

		$result = $this->callApi( 'redirect', array( 'per_page' => 'cats' ) );
		$this->assertEquals( 'rest_invalid_param', $result->data['code'] );
	}

	public function testListPerPageMin() {
		$this->createAB( 20 );

		$result = $this->callApi( 'redirect', array( 'per_page' => 5 ) );
		$this->assertEquals( 5, count( $result->data['items'] ) );
	}

	public function testListPerPageMax() {
		$this->createAB( 201 );

		$result = $this->callApi( 'redirect', array( 'per_page' => 201 ) );
		$this->assertEquals( 'rest_invalid_param', $result->data['code'] );
	}

	public function testListPerPage() {
		$this->createAB( 20 );

		$result = $this->callApi( 'redirect', array( 'per_page' => 12 ) );
		$this->assertEquals( 12, count( $result->data['items'] ) );
	}

	public function testListBadPage() {
		$this->createAB( 20 );

		$result = $this->callApi( 'redirect', array( 'per_page' => 10, 'page' => 'cats' ) );
		$this->assertEquals( 'rest_invalid_param', $result->data['code'] );
	}

	public function testListPage() {
		$this->createAB( 30 );

		$result = $this->callApi( 'redirect', array( 'per_page' => 10, 'page' => 2 ) );
		$this->assertEquals( 10, count( $result->data['items'] ) );
		$this->assertEquals( '/test10', $result->data['items'][0]['url'] );
	}

	public function testBadBulk() {
		$this->createAB();
		$redirect = Red_Item::create( array( 'url' => '/', 'group_id' => $this->group->get_id(), 'action_type' => 'url', 'match_type' => 'url' ) );

		$result = $this->callApi( 'bulk/redirect/cats', array( 'items' => $redirect->get_id() ), 'POST' );
		$this->assertEquals( 'rest_no_route', $result->data['code'] );

		// $result = $this->callApi( 'bulk/redirect/delete', array( 'items' => 'x' ), 'POST' );
		// $this->assertEquals( 'rest_invalid_param', $result->data['code'] );
	}

	public function testBulkDelete() {
		$this->createAB();
		$redirect = Red_Item::create( array( 'url' => '/', 'group_id' => $this->group->get_id(), 'action_type' => 'url', 'match_type' => 'url' ) );

		$result = $this->callApi( 'bulk/redirect/delete', array( 'items' => $redirect->get_id() ), 'POST' );
		$this->assertEquals( 2, count( $result->data['items'] ) );
	}

	public function testBulkDisable() {
		$this->createAB();
		$redirect = Red_Item::create( array( 'url' => '/', 'group_id' => $this->group->get_id(), 'action_type' => 'url', 'match_type' => 'url' ) );

		$result = $this->callApi( 'bulk/redirect/disable', array( 'items' => $redirect->get_id() ), 'POST' );
		$this->assertEquals( 3, count( $result->data['items'] ) );

		$redirect = Red_Item::get_by_id( $redirect->get_id() );
		$this->assertFalse( $redirect->is_enabled() );
	}

	public function testBulkEnable() {
		$this->createAB();
		$redirect = Red_Item::create( array( 'url' => '/', 'group_id' => $this->group->get_id(), 'action_type' => 'url', 'match_type' => 'url' ) );

		$result = $this->callApi( 'bulk/redirect/enable', array( 'items' => $redirect->get_id() ), 'POST' );
		$this->assertEquals( 3, count( $result->data['items'] ) );

		$redirect = Red_Item::get_by_id( $redirect->get_id() );
		$this->assertTrue( $redirect->is_enabled() );
	}

	public function testUpdateBadRedirect() {
		$this->createAB();

		$result = $this->callApi( 'redirect/cats', array(), 'POST' );
		$this->assertEquals( 'rest_no_route', $result->data['code'] );
	}

	public function testUpdate() {
		$this->createAB();
		$redirect = Red_Item::create( array( 'url' => '/', 'group_id' => $this->group->get_id(), 'action_type' => 'url', 'match_type' => 'url' ) );

		$result = $this->callApi( 'redirect/' . $redirect->get_id(), array( 'url' => '/cats', 'group_id' => $this->group->get_id(), 'action_type' => 'url', 'match_type' => 'url' ), 'POST' );
		$redirect = Red_Item::get_by_id( $redirect->get_id() );

		$this->assertEquals( '/cats', $redirect->get_url() );
	}

	// public function testCreateBadRedirect() {
	// 	$this->createAB();

	// 	$result = $this->callApi( 'redirect', array( 'group_id' => 5, 'url' => 'yes', 'match_type' => 'url', 'action_type' => 'url' ), 'POST' );
	// 	$this->assertEquals( 400, $result->status );
	// }

	public function testCreateRedirect() {
		$this->createAB();

		$result = $this->callApi( 'redirect', array( 'group_id' => $this->group->get_id(), 'url' => 'yes', 'id' => 0, 'match_type' => 'url', 'action_type' => 'url' ), 'POST' );
		$this->assertEquals( 3, count( $result->data['items'] ) );
	}

	public function testMatchBadUrl() {
		$this->createAB( 0 );

		$result = $this->callApi( 'redirect/match' );
		$this->assertEquals( 'rest_missing_callback_param', $result->data['code'] );

		$result = $this->callApi( 'redirect/match', [ 'url' => '' ] );
		$this->assertEquals( 'rest_invalid_param', $result->data['code'] );

		$result = $this->callApi( 'redirect/match', [ 'url' => [ '/test' ] ] );
		$this->assertEquals( 'rest_invalid_param', $result->data['code'] );
	}

	public function testMatchNone() {
		$this->createAB( 0 );
		$this->createMatch( [ 'url' => '/other' ] );

		$result = $this->callApi( 'redirect/match', [ 'url' => '/test' ] );
		$this->assertEquals( 200, $result->status );
		$this->assertSame( [], $result->data['items'] );
		$this->assertSame( 0, $result->data['total'] );
	}

	public function testMatchOrder() {
		$this->createAB( 0 );
		$this->createMatch( [ 'url' => '/test', 'position' => 5 ] );
		$this->createMatch( [ 'url' => '^/te.*', 'regex' => true, 'position' => 1 ] );
		$this->createMatch( [ 'url' => '^/nope', 'regex' => true, 'position' => 2 ] );
		$this->createMatch( [ 'url' => '/test', 'status' => 'disabled', 'position' => 3 ] );

		$result = $this->callApi( 'redirect/match', [ 'url' => '/test' ] );
		$this->assertSame( [ '^/te.*', '/test' ], array_column( $result->data['items'], 'url' ) );
		$this->assertSame( 2, $result->data['total'] );
	}

	public function testMatchFullUrl() {
		$this->createAB( 0 );
		$this->createMatch( [ 'url' => '^/test$', 'regex' => true ] );

		$result = $this->callApi( 'redirect/match', [ 'url' => 'https://example.com/test#section' ] );
		$this->assertCount( 1, $result->data['items'] );
	}

	public function testMatchQuery() {
		$this->createAB( 0 );
		$this->createMatch( [ 'url' => '/test', 'position' => 1, 'match_data' => [ 'source' => [ 'flag_query' => 'exact' ] ] ] );
		$ignore = $this->createMatch( [ 'url' => '/test', 'position' => 2, 'match_data' => [ 'source' => [ 'flag_query' => 'ignore' ] ] ] );

		$result = $this->callApi( 'redirect/match', [ 'url' => '/test?a=1' ] );
		$this->assertSame( [ $ignore->get_id() ], array_column( $result->data['items'], 'id' ) );
	}

	public function testMatchEncoded() {
		$this->createAB( 0 );
		$this->createMatch( [ 'url' => "/caf\u{e9}" ] );
		// A regular expression only matches if the requested URL is decoded
		$this->createMatch( [ 'url' => "^/caf\u{e9}$", 'regex' => true ] );

		$result = $this->callApi( 'redirect/match', [ 'url' => '/caf%C3%A9' ] );
		$this->assertCount( 2, $result->data['items'] );
	}

	public function testMatchRequestUrlFilter() {
		$this->createAB( 0 );
		$this->createMatch( [ 'url' => '/test' ] );
		add_filter(
			'redirection_request_url',
			static function ( $url ) {
				return preg_replace( '@^/blog@', '', $url );
			}
		);

		$result = $this->callApi( 'redirect/match', [ 'url' => 'https://example.com/blog/test' ] );
		$this->assertCount( 1, $result->data['items'] );
	}

	public function testMatchWhitespace() {
		$this->createAB( 0 );
		$this->createMatch( [ 'url' => '/' ] );
		$this->createMatch( [ 'url' => '/test' ] );

		foreach ( [ "\n/test", ' https://example.com/test', 'https://example.com/test ' ] as $url ) {
			$result = $this->callApi( 'redirect/match', [ 'url' => $url ] );
			$this->assertSame( [ '/test' ], array_column( $result->data['items'], 'url' ), wp_json_encode( $url ) );
		}
	}

	public function testMatchIgnoresConditions() {
		$this->createAB( 0 );
		// The caller does not have this IP, so the condition would fail
		$this->createMatch( [ 'url' => '/test', 'match_type' => 'ip', 'action_data' => [ 'ip' => [ '192.0.2.1' ], 'url_from' => '/out' ] ] );

		$result = $this->callApi( 'redirect/match', [ 'url' => '/test' ] );
		$this->assertCount( 1, $result->data['items'] );
		$this->assertEquals( 'ip', $result->data['items'][0]['match_type'] );
	}

	public function testMatchProtected() {
		$this->createAB( 0 );
		$this->createMatch( [ 'url' => '.*', 'regex' => true ] );

		$result = $this->callApi( 'redirect/match', [ 'url' => red_get_rest_api() . 'redirection/v1' ] );
		$this->assertCount( 0, $result->data['items'] );
	}

	public function testMatchNoSideEffects() {
		$this->createAB( 0 );
		$redirect = $this->createMatch( [ 'url' => '/test' ] );
		$action = new MockAction();

		// The last two of these write to the redirect cache
		foreach ( [ 'redirection_visit', 'redirection_first', 'redirection_matched', 'redirection_last' ] as $hook ) {
			add_action( $hook, [ $action, 'action' ] );
		}

		$result = $this->callApi( 'redirect/match', [ 'url' => '/test' ] );

		$this->assertCount( 1, $result->data['items'] );
		$this->assertSame( 0, $action->get_call_count() );
		$this->assertEquals( 0, Red_Item::get_by_id( $redirect->get_id() )->get_hits() );
	}

	public function testMatchIgnoresCache() {
		$this->createAB( 0 );
		$first = $this->createMatch( [ 'url' => '/test', 'position' => 1, 'hits' => 7 ] );
		$second = $this->createMatch( [ 'url' => '^/test', 'regex' => true, 'position' => 2 ] );

		red_set_options( [ 'cache_key' => 1 ] );
		$cache = Redirect_Cache::init();
		$cache->reset();

		// The cache will only contain the first redirect, as if it had been performed
		$this->assertTrue( $cache->set( '/test', $first, [ $first, $second ] ) );

		$result = $this->callApi( 'redirect/match', [ 'url' => '/test' ] );

		red_set_options( [ 'cache_key' => 0 ] );
		$cache->reset();

		$this->assertSame( [ $first->get_id(), $second->get_id() ], array_column( $result->data['items'], 'id' ) );
		$this->assertEquals( 7, $result->data['items'][0]['hits'] );
	}
}
