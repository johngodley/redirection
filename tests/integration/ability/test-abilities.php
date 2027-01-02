<?php

use Redirection\Core\Capabilities;
use Redirection\Group\Group;
use Redirection\Log\Error as ErrorLog;
use Redirection\Log\Redirect as RedirectLog;
use Redirection\Redirect\Redirect;

class AbilitiesTest extends Redirection_Api_Test {
	const ABILITIES = [
		'list-redirects',
		'get-redirect',
		'match-url',
		'create-redirect',
		'update-redirect',
		'set-redirect-status',
		'reset-redirect-hits',
		'delete-redirects',
		'list-groups',
		'create-group',
		'update-group',
		'set-group-status',
		'delete-groups',
		'list-404s',
		'list-redirect-logs',
	];

	private $group_id;

	public static function setUpBeforeClass(): void {
		parent::setUpBeforeClass();

		if ( ! function_exists( 'wp_get_ability' ) ) {
			self::markTestSkipped( 'The Abilities API needs WordPress 6.9' );
		}
	}

	public function setUp(): void {
		parent::setUp();

		$this->setNonce();
		$this->group_id = Group::create( 'abilities', 1 )->get_id();
		red_set_options( [ 'last_group_id' => $this->group_id ] );
	}

	private function run_ability( $name, $input = null ) {
		return wp_get_ability( 'redirection/' . $name )->execute( $input );
	}

	private function create( array $input ) {
		$result = $this->run_ability( 'create-redirect', $input );
		$this->assertNotWPError( $result );

		return $result['item'];
	}

	private function count_redirects() {
		global $wpdb;

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}redirection_items" );
	}

	private function rest( $method, $ability, array $input ) {
		$request = new WP_REST_Request( $method, '/wp-abilities/v1/abilities/redirection/' . $ability . '/run' );

		if ( $method === 'POST' ) {
			$request->set_header( 'content-type', 'application/json' );
			$request->set_body( wp_json_encode( [ 'input' => $input ] ) );
		} else {
			$request->set_query_params( [ 'input' => $input ] );
		}

		return rest_do_request( $request );
	}

	public function testRegistered() {
		foreach ( self::ABILITIES as $name ) {
			$ability = wp_get_ability( 'redirection/' . $name );

			$this->assertNotNull( $ability, $name );
			$this->assertTrue( $ability->get_meta()['show_in_rest'], $name );
		}
	}

	public function testPermissions() {
		$allowed = [
			Capabilities::CAP_REDIRECT_MANAGE => [ 'list-redirects', 'get-redirect', 'match-url', 'list-groups' ],
			Capabilities::CAP_REDIRECT_ADD => [ 'create-redirect', 'update-redirect', 'set-redirect-status', 'reset-redirect-hits' ],
			Capabilities::CAP_REDIRECT_DELETE => [ 'delete-redirects' ],
			Capabilities::CAP_GROUP_MANAGE => [ 'list-groups' ],
			Capabilities::CAP_GROUP_ADD => [ 'create-group', 'update-group', 'set-group-status' ],
			Capabilities::CAP_GROUP_DELETE => [ 'delete-groups' ],
			Capabilities::CAP_404_MANAGE => [ 'list-404s' ],
			Capabilities::CAP_LOG_MANAGE => [ 'list-redirect-logs' ],
		];
		$inputs = [
			'get-redirect' => [ 'id' => 1 ],
			'match-url' => [ 'url' => '/' ],
			'create-redirect' => [ 'url' => '/a' ],
			'update-redirect' => [ 'id' => 1 ],
			'set-redirect-status' => [
				'ids' => [ 1 ],
				'status' => 'enabled',
			],
			'reset-redirect-hits' => [ 'ids' => [ 1 ] ],
			'delete-redirects' => [ 'ids' => [ 1 ] ],
			'create-group' => [ 'name' => 'a' ],
			'update-group' => [ 'id' => 1 ],
			'set-group-status' => [
				'ids' => [ 1 ],
				'status' => 'enabled',
			],
			'delete-groups' => [ 'ids' => [ 1 ] ],
		];

		$this->setEditor();

		foreach ( Capabilities::get_every_capability() as $capability ) {
			$this->add_capability( $capability );

			foreach ( self::ABILITIES as $name ) {
				$permitted = wp_get_ability( 'redirection/' . $name )->check_permissions( $inputs[ $name ] ?? [] );
				$this->assertSame( in_array( $name, $allowed[ $capability ] ?? [], true ), $permitted === true, $capability . ' ' . $name );
			}

			$this->clear_capability();
		}

		foreach ( self::ABILITIES as $name ) {
			$this->assertNotSame( true, wp_get_ability( 'redirection/' . $name )->check_permissions( $inputs[ $name ] ?? [] ), $name );
		}
	}

	public function testCreateDefaults() {
		$item = $this->create(
			[
				'url' => '/old',
				'action_data' => [ 'url' => '/new' ],
			]
		);

		$this->assertTrue( $item['enabled'] );
		$this->assertSame( 301, $item['action_code'] );
		$this->assertSame( 'url', $item['action_type'] );
		$this->assertSame( '/new', $item['action_data']['url'] );
		$this->assertSame( $this->group_id, $item['group_id'] );

		red_set_options( [ 'flag_case' => true ] );

		$item = $this->create(
			[
				'url' => '^/regex',
				'action_data' => [ 'url' => '/new' ],
				'match_data' => [ 'source' => [ 'flag_regex' => true ] ],
			]
		);

		$this->assertTrue( $item['regex'] );
		$this->assertTrue( $item['match_data']['source']['flag_case'] );
	}

	public function testPartialUpdate() {
		global $wpdb;

		$item = $this->create(
			[
				'url' => '/old',
				'action_data' => [ 'url' => '/new' ],
				'action_code' => 302,
				'match_data' => [ 'source' => [ 'flag_trailing' => true ] ],
				'title' => 'First',
				'position' => 7,
			]
		);
		$wpdb->update( $wpdb->prefix . 'redirection_items', [ 'last_count' => 5 ], [ 'id' => $item['id'] ] );

		$result = $this->run_ability(
			'update-redirect',
			[
				'id' => $item['id'],
				'title' => 'Second',
			]
		);

		$this->assertNotWPError( $result );
		$this->assertSame( 'Second', $result['item']['title'] );

		foreach ( [ 'url', 'action_data', 'action_code', 'match_data', 'position', 'group_id' ] as $key ) {
			$this->assertSame( $item[ $key ], $result['item'][ $key ], $key );
		}

		$this->assertSame( 5, $result['item']['hits'] );

		$result = $this->run_ability(
			'update-redirect',
			[
				'id' => $item['id'],
				'title' => '',
			]
		);

		$this->assertSame( '', $result['item']['title'] );
	}

	public function testPartialActionData() {
		$item = $this->create(
			[
				'url' => '/agent',
				'match_type' => 'agent',
				'action_data' => [
					'agent' => 'bot',
					'url_from' => '/from',
				],
			]
		);

		$result = $this->run_ability(
			'update-redirect',
			[
				'id' => $item['id'],
				'action_data' => [ 'url_notfrom' => '/notfrom' ],
			]
		);

		$this->assertNotWPError( $result );
		$this->assertSame( 'bot', $result['item']['action_data']['agent'] );
		$this->assertSame( '/from', $result['item']['action_data']['url_from'] );
		$this->assertSame( '/notfrom', $result['item']['action_data']['url_notfrom'] );
	}

	public function testChangingMatchTypeDoesNotKeepActionData() {
		$item = $this->create(
			[
				'url' => '/switch',
				'match_type' => 'header',
				'action_data' => [
					'name' => 'X-Test',
					'url_from' => '/from',
				],
			]
		);
		$input = [
			'id' => $item['id'],
			'match_type' => 'cookie',
		];

		$this->assertSame( 'redirection_missing_condition', $this->run_ability( 'update-redirect', $input )->get_error_code() );

		$result = $this->run_ability(
			'update-redirect',
			array_merge(
				$input,
				[
					'action_data' => [
						'name' => 'session',
						'url_notfrom' => '/notfrom',
					],
				]
			)
		);

		$this->assertNotWPError( $result );
		$this->assertSame( '', $result['item']['action_data']['url_from'] );
	}

	public function testRejectedDetails() {
		$target = [ 'url' => '/new' ];
		$cases = [
			[
				'redirection_invalid_source',
				[
					'url' => '<b></b>',
					'action_data' => $target,
				],
			],
			[
				'redirection_invalid_source',
				[
					'url' => 'https://other.com/page',
					'match_type' => 'agent',
					'action_data' => [
						'agent' => 'bot',
						'url_from' => '/new',
					],
				],
			],
			[
				'redirection_invalid_code',
				[
					'url' => '/a',
					'action_code' => 404,
					'action_data' => $target,
				],
			],
			[
				'redirection_invalid_code',
				[
					'url' => '/a',
					'action_type' => 'error',
					'action_code' => 301,
				],
			],
			[
				'redirection_missing_condition',
				[
					'url' => '/a',
					'match_type' => 'cookie',
					'action_data' => [ 'url_from' => '/new' ],
				],
			],
			[ 'redirection_missing_target', [ 'url' => '/a' ] ],
			[
				'redirection_invalid_group',
				[
					'url' => '/a',
					'action_data' => $target,
					'group_id' => 999999,
				],
			],
		];
		$before = $this->count_redirects();

		foreach ( $cases as $case ) {
			$result = $this->run_ability( 'create-redirect', $case[1] );

			$this->assertWPError( $result, $case[0] );
			$this->assertSame( $case[0], $result->get_error_code() );
		}

		$this->assertSame( $before, $this->count_redirects() );
	}

	public function testInvalidIp() {
		$redirect = [
			'url' => '/ip',
			'match_type' => 'ip',
			'action_data' => [
				'url_from' => '/allowed',
				'url_notfrom' => '/denied',
			],
		];
		$before = $this->count_redirects();

		// A range, a hostname, a blank, and a valid address mixed with an invalid one
		foreach ( [ [ '10.0.0.0/8' ], [ 'example.com' ], [ '' ], [ '10.0.0.1', '10.0.0.256' ] ] as $ips ) {
			$redirect['action_data']['ip'] = $ips;
			$result = $this->run_ability( 'create-redirect', $redirect );

			$this->assertWPError( $result );
			$this->assertSame( 'redirection_invalid_ip', $result->get_error_code() );
		}

		$this->assertSame( $before, $this->count_redirects() );

		// Valid addresses are normalised and duplicates removed, as before
		$redirect['action_data']['ip'] = [ ' 10.0.0.1 ', '10.0.0.1', '2001:DB8:0:0::1' ];
		$item = $this->create( $redirect );

		$this->assertSame( [ '10.0.0.1', '2001:db8::1' ], $item['action_data']['ip'] );

		// A failed update keeps the existing list
		$result = $this->run_ability(
			'update-redirect',
			[
				'id' => $item['id'],
				'action_data' => [ 'ip' => [ '10.0.0.0/8' ] ],
			]
		);

		$this->assertWPError( $result );
		$this->assertSame( 'redirection_invalid_ip', $result->get_error_code() );
		$this->assertSame( [ '10.0.0.1', '2001:db8::1' ], Redirect::get_by_id( $item['id'] )->to_json()['action_data']['ip'] );
	}

	public function testDelete() {
		$item = $this->create(
			[
				'url' => '/delete',
				'action_data' => [ 'url' => '/new' ],
			]
		);
		$before = $this->count_redirects();

		foreach ( [ [ 'ids' => [] ], null ] as $input ) {
			$this->assertSame( 'ability_invalid_input', $this->run_ability( 'delete-redirects', $input )->get_error_code() );
		}

		$this->assertSame( $before, $this->count_redirects() );

		$result = $this->run_ability( 'delete-redirects', [ 'ids' => [ 999999, $item['id'] ] ] );

		$this->assertSame( [ $item['id'] ], $result['ids'] );
		$this->assertSame( [ 999999 ], $result['missing'] );
		$this->assertFalse( Redirect::get_by_id( $item['id'] ) );
	}

	public function testInvalidFilters() {
		foreach ( [ [ 'status' => 'cats' ], [ 'http' => 999 ] ] as $filter ) {
			$result = $this->run_ability( 'list-redirects', [ 'filterBy' => $filter ] );

			$this->assertSame( 'ability_invalid_input', $result->get_error_code() );
		}
	}

	public function testGroups() {
		$item = $this->create(
			[
				'url' => '/grouped',
				'action_data' => [ 'url' => '/new' ],
			]
		);

		$this->run_ability(
			'update-group',
			[
				'id' => $this->group_id,
				'module_id' => 2,
			]
		);
		$result = $this->run_ability(
			'update-group',
			[
				'id' => $this->group_id,
				'name' => 'renamed',
			]
		);

		$this->assertSame( 'renamed', $result['item']['name'] );
		$this->assertSame( 2, $result['item']['module_id'] );

		$this->run_ability(
			'set-group-status',
			[
				'ids' => [ $this->group_id ],
				'status' => 'disabled',
			]
		);

		$this->assertFalse( Redirect::get_by_id( $item['id'] )->is_enabled() );
	}

	public function testLogPrivacy() {
		$details = [
			'agent' => 'bot',
			'request_data' => [ 'headers' => [ 'Cookie' => 'secret' ] ],
		];

		ErrorLog::create( 'example.org', '/missing', '192.168.1.1', $details );
		RedirectLog::create( 'example.org', '/redirected', '192.168.1.1', $details );

		foreach ( [ 'list-404s', 'list-redirect-logs' ] as $name ) {
			foreach ( [ [], [ 'groupBy' => 'url' ], [ 'groupBy' => 'agent' ] ] as $input ) {
				$result = $this->run_ability( $name, $input );

				$this->assertNotWPError( $result );
				$this->assertNotEmpty( $result['items'] );
				$this->assertArrayNotHasKey( 'ip', $result['items'][0] );
				$this->assertArrayNotHasKey( 'request_data', $result['items'][0] );
			}

			$result = $this->run_ability( $name, [ 'filterBy' => [ 'ip' => '192.168.1.1' ] ] );
			$this->assertSame( 'ability_invalid_input', $result->get_error_code() );
		}
	}

	public function testRest() {
		$item = $this->create(
			[
				'url' => '/rest',
				'action_data' => [ 'url' => '/new' ],
			]
		);

		$this->assertSame( 200, $this->rest( 'GET', 'list-redirects', [ 'per_page' => '5' ] )->get_status() );
		$this->assertSame( 404, $this->rest( 'GET', 'get-redirect', [ 'id' => '999999' ] )->get_status() );
		$this->assertSame( 400, $this->rest( 'POST', 'create-redirect', [ 'url' => '/no-target' ] )->get_status() );
		$this->assertSame( 200, $this->rest( 'DELETE', 'delete-redirects', [ 'ids' => [ (string) $item['id'] ] ] )->get_status() );
		$this->assertFalse( Redirect::get_by_id( $item['id'] ) );
	}

	public function testCreateNotifiesCachePurge() {
		$before = did_action( 'redirection_redirect_updated' );

		$this->create(
			[
				'url' => '/purge',
				'action_data' => [ 'url' => '/new' ],
			]
		);

		$this->assertSame( $before + 1, did_action( 'redirection_redirect_updated' ) );
	}
}
