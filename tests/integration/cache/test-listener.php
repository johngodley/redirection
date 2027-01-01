<?php

use Redirection\Cache\Listener;
use Redirection\Cache\Invalidator;
use Redirection\Cache\Registry;

require_once __DIR__ . '/../../unit/cache/class-fake-provider.php';

class CacheListenerTest extends WP_UnitTestCase {
	private $provider;
	private $group;

	public function setUp(): void {
		parent::setUp();

		Invalidator::reset();

		$this->group = Red_Group::create( 'listener test', 1 );

		$this->provider = new Redirection_Cache_Fake_Provider( 'fake' );
		Registry::set_providers( [ $this->provider ] );

		red_set_options( [ 'cache_purge' => true ] );

		Listener::init();
	}

	public function tearDown(): void {
		remove_all_actions( 'redirection_redirect_updated' );
		remove_all_actions( 'redirection_redirect_deleted' );
		remove_all_actions( 'redirection_redirect_enabled' );
		remove_all_actions( 'redirection_redirect_disabled' );
		remove_all_actions( 'redirection_redirects_bulk_updated' );
		remove_all_actions( 'redirection_group_updated' );
		remove_all_actions( 'redirection_group_deleted' );
		remove_all_actions( 'shutdown' );

		Registry::set_providers( null );
		Invalidator::reset();

		parent::tearDown();
	}

	/**
	 * Schedule a purge, then run it as cron would.
	 */
	private function purge() {
		$scheduled = Invalidator::init()->dispatch();

		if ( $scheduled !== null ) {
			Invalidator::run( $scheduled['urls'] );
		}
	}

	private function make_redirect( $url = '/listener-test' ) {
		return Red_Item::create(
			[
				'url' => $url,
				'action_type' => 'url',
				'match_type' => 'url',
				'group_id' => $this->group->get_id(),
			]
		);
	}

	public function testCreatingARedirectQueuesItsUrl() {
		$this->make_redirect( '/listener-test' );

		$this->purge();

		$this->assertContains( home_url( '/listener-test' ), $this->provider->purged_urls );
	}

	public function testUpdatingARedirectQueuesItsOldAndNewUrls() {
		$redirect = $this->make_redirect( '/listener-old' );
		$this->purge();
		$this->provider->purged_urls = null;

		$redirect->update(
			[
				'url' => '/listener-new',
				'action_type' => 'url',
				'match_type' => 'url',
				'group_id' => $this->group->get_id(),
			]
		);
		$this->purge();

		$this->assertContains( home_url( '/listener-old' ), $this->provider->purged_urls );
		$this->assertContains( home_url( '/listener-new' ), $this->provider->purged_urls );
	}

	/**
	 * @dataProvider matchFlagProvider
	 */
	public function testChangingARedirectMatchFlagQueuesAFullPurge( $flag, $before, $after ) {
		$details = [
			'url' => '/listener-flags',
			'action_type' => 'url',
			'match_type' => 'url',
			'group_id' => $this->group->get_id(),
			'match_data' => [ 'source' => [ $flag => $before ] ],
		];
		$redirect = Red_Item::create( $details );
		$this->purge();
		$this->assertFalse( $this->provider->purged_all );

		$details['match_data'] = [ 'source' => [ $flag => $after ] ];
		$redirect->update( $details );
		$this->purge();

		$this->assertTrue( $this->provider->purged_all );
	}

	public function matchFlagProvider() {
		return [
			'case on' => [ 'flag_case', false, true ],
			'case off' => [ 'flag_case', true, false ],
			'query' => [ 'flag_query', 'ignore', 'exact' ],
		];
	}

	public function testChangingOnlyTheTargetDoesNotQueueAFullPurge() {
		$details = [
			'url' => '/listener-target',
			'action_type' => 'url',
			'action_data' => [ 'url' => '/before' ],
			'match_type' => 'url',
			'group_id' => $this->group->get_id(),
			'match_data' => [ 'source' => [ 'flag_case' => true, 'flag_query' => 'ignore' ] ],
		];
		$redirect = Red_Item::create( $details );
		$this->purge();
		$this->provider->purged_urls = null;

		$details['action_data'] = [ 'url' => '/after' ];
		$redirect->update( $details );
		$this->purge();

		$this->assertFalse( $this->provider->purged_all );
		$this->assertContains( home_url( '/listener-target' ), $this->provider->purged_urls );
	}

	public function testUpdatingARegexRedirectToStaticQueuesAFullPurge() {
		$redirect = $this->make_redirect( '/listener-regex-.*' );
		$redirect->update(
			[
				'url' => '/listener-regex-.*',
				'action_type' => 'url',
				'match_type' => 'url',
				'group_id' => $this->group->get_id(),
				'regex' => true,
			]
		);
		$this->purge();
		$this->provider->purged_all = false;
		$this->provider->purged_urls = null;

		$redirect->update(
			[
				'url' => '/listener-static',
				'action_type' => 'url',
				'match_type' => 'url',
				'group_id' => $this->group->get_id(),
			]
		);
		$this->purge();

		$this->assertTrue( $this->provider->purged_all );
		$this->assertNull( $this->provider->purged_urls );
	}

	public function testShutdownDispatchesQueuedChanges() {
		// Preserve PHPUnit's output buffer.
		remove_action( 'shutdown', 'wp_ob_end_flush_all', 1 );

		$this->make_redirect( '/listener-shutdown' );

		do_action( 'shutdown' );

		$this->assertNotFalse( wp_next_scheduled( Invalidator::HOOK, [ [ home_url( '/listener-shutdown' ), home_url( '/listener-shutdown/' ) ] ] ) );
		Invalidator::run( [ home_url( '/listener-shutdown' ) ] );

		$this->assertContains( home_url( '/listener-shutdown' ), $this->provider->purged_urls );
	}

	public function testDeletingARedirectQueuesItsUrl() {
		$redirect = $this->make_redirect( '/listener-delete' );
		$this->purge();
		$this->provider->purged_urls = null;

		$redirect->delete();
		$this->purge();

		$this->assertContains( home_url( '/listener-delete' ), $this->provider->purged_urls );
	}

	public function testDisablingARedirectQueuesItsUrl() {
		$redirect = $this->make_redirect( '/listener-disable' );
		$this->purge();
		$this->provider->purged_urls = null;

		$redirect->disable();
		$this->purge();

		$this->assertContains( home_url( '/listener-disable' ), $this->provider->purged_urls );
	}

	public function testDisablingByUrlQueuesItsUrl() {
		$this->make_redirect( '/listener-matches' );
		$this->purge();
		$this->provider->purged_urls = null;

		Red_Item::disable_where_matches( '/listener-matches' );
		$this->purge();

		$this->assertContains( home_url( '/listener-matches' ), $this->provider->purged_urls );
	}

	public function testDisablingByUrlWithoutAMatchQueuesNothing() {
		Red_Item::disable_where_matches( '/listener-no-match' );
		$this->purge();

		$this->assertNull( $this->provider->purged_urls );
		$this->assertFalse( $this->provider->purged_all );
	}

	public function testBulkDisableQueuesAFullPurge() {
		$this->make_redirect( '/listener-bulk' );
		$this->purge();

		Red_Item::set_status_all( 'disable', [] );
		$this->purge();

		$this->assertTrue( $this->provider->purged_all );
	}

	public function testBulkDeleteQueuesAFullPurge() {
		$this->make_redirect( '/listener-bulk' );
		$this->purge();

		Red_Item::delete_all( [] );
		$this->purge();

		$this->assertTrue( $this->provider->purged_all );
	}

	public function testBulkResetQueuesNothing() {
		$this->make_redirect( '/listener-bulk' );
		$this->purge();
		$this->provider->purged_urls = null;

		Red_Item::reset_all( [] );
		$this->purge();

		$this->assertNull( $this->provider->purged_urls );
		$this->assertFalse( $this->provider->purged_all );
	}

	public function testRegexRedirectQueuesAFullPurge() {
		Red_Item::create(
			[
				'url' => '/listener-regex-.*',
				'action_type' => 'url',
				'match_type' => 'url',
				'group_id' => $this->group->get_id(),
				'regex' => true,
			]
		);

		$this->purge();

		$this->assertTrue( $this->provider->purged_all );
		$this->assertNull( $this->provider->purged_urls );
	}

	public function testDynamicRedirectQueuesAFullPurge() {
		Red_Item::create(
			[
				'url' => '/listener-dynamic',
				'action_type' => 'url',
				'match_type' => 'agent',
				'group_id' => $this->group->get_id(),
				'action_data' => [ 'agent' => 'FeedBurner', 'url_from' => '/a', 'url_notfrom' => '/b' ],
			]
		);

		$this->purge();

		$this->assertTrue( $this->provider->purged_all );
		$this->assertNull( $this->provider->purged_urls );
	}

	public function testGroupChangeQueuesAFullPurge() {
		do_action( 'redirection_group_updated', 1 );

		$this->purge();

		$this->assertTrue( $this->provider->purged_all );
	}

	public function testGroupDeleteQueuesAFullPurge() {
		do_action( 'redirection_group_deleted', 1 );

		$this->purge();

		$this->assertTrue( $this->provider->purged_all );
	}

	public function testChangingAGlobalMatchFlagQueuesAFullPurge() {
		// Saving one flag resets the others, so start from a state where only this flag changes
		red_set_options( [ 'flag_trailing' => false ] );
		$this->purge();
		$this->provider->purged_all = false;

		red_set_options( [ 'flag_trailing' => true ] );

		$this->purge();

		$this->assertTrue( $this->provider->purged_all );
	}

	public function testChangingAnUnrelatedSettingQueuesNothing() {
		red_set_options( [ 'expire_404' => 30 ] );

		$this->purge();

		$this->assertFalse( $this->provider->purged_all );
		$this->assertNull( $this->provider->purged_urls );
	}

	public function testRedirectMutationStillBumpsTheCacheKey() {
		red_set_options( [ 'cache_key' => 1 ] );

		$this->make_redirect( '/listener-cache-key' );

		$options = red_get_options();
		$this->assertGreaterThan( 1, $options['cache_key'] );
	}

	public function testChangingAGlobalMatchFlagBumpsTheCacheKey() {
		red_set_options( [ 'flag_trailing' => false ] );
		red_set_options( [ 'cache_key' => 1 ] );

		red_set_options( [ 'flag_trailing' => true ] );

		$options = red_get_options();
		$this->assertGreaterThan( 1, $options['cache_key'] );
	}
}
