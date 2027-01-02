<?php

use Redirection\Database\Schema\Upgrade400;
use Redirection\Database\Status;

/**
 * Redirects created by 2.7.3 and earlier can have an HTTP code of 0
 */
class RedirectCodesTest extends WP_UnitTestCase {
	private function add_redirect( $action_type, $action_code ) {
		global $wpdb;

		$wpdb->insert(
			$wpdb->prefix . 'redirection_items',
			[
				'url' => '/old',
				'match_url' => '/old',
				'match_type' => 'url',
				'action_type' => $action_type,
				'action_code' => $action_code,
				'action_data' => '/new',
				'group_id' => 1,
			]
		);

		return $wpdb->insert_id;
	}

	private function get_stored_code( $id ) {
		global $wpdb;

		return intval( $wpdb->get_var( $wpdb->prepare( "SELECT action_code FROM {$wpdb->prefix}redirection_items WHERE id=%d", $id ) ), 10 );
	}

	public function getCodes() {
		return [
			[ 'url', 0, 301 ],
			[ 'url', 200, 301 ],
			[ 'url', 302, 302 ],
			[ 'url', 308, 308 ],
			[ 'random', 0, 301 ],
			[ 'pass', 0, 0 ],
			[ 'nothing', 0, 0 ],
			[ 'error', 410, 410 ],
		];
	}

	/**
	 * @dataProvider getCodes
	 */
	public function testLoadedCode( $action_type, $stored, $expected ) {
		$id = $this->add_redirect( $action_type, $stored );

		$this->assertSame( $expected, Red_Item::get_by_id( $id )->get_action_code() );
	}

	public function testUpgradeSetsMissingCodes() {
		$url = $this->add_redirect( 'url', 0 );
		$random = $this->add_redirect( 'random', 0 );
		$temporary = $this->add_redirect( 'url', 302 );
		$pass = $this->add_redirect( 'pass', 0 );

		$status = $this->createMock( Status::class );
		$status->method( 'get_current_stage' )->willReturn( 'fix_redirect_codes_400' );
		$status->expects( $this->once() )->method( 'set_ok' );
		( new Upgrade400() )->perform_stage( $status );

		$this->assertSame( 301, $this->get_stored_code( $url ) );
		$this->assertSame( 301, $this->get_stored_code( $random ) );
		$this->assertSame( 302, $this->get_stored_code( $temporary ) );
		$this->assertSame( 0, $this->get_stored_code( $pass ) );
	}
}
