<?php
/**
 * Demo data for the WordPress.org plugin preview.
 *
 * Embedded into .wordpress-org/blueprints/blueprint.json by `pnpm preview:build`, and run by WordPress Playground
 * after the released plugin has been installed, so it can only use code that exists in that release.
 */

require_once '/wordpress/wp-load.php';

global $wpdb, $wp_rewrite;

$wp_rewrite->set_permalink_structure( '/%postname%/' );
flush_rewrite_rules();

// Real destinations for the redirects
foreach ( [ 'About us', 'Contact', 'Shop' ] as $page_title ) {
	wp_insert_post(
		[
			'post_type' => 'page',
			'post_status' => 'publish',
			'post_title' => $page_title,
			'post_content' => 'This page is the destination of a demo redirect.',
		]
	);
}

// Installing here skips the setup wizard, so the preview opens on a populated redirect list
( new Redirection\Database\Schema\Latest() )->install();

$group_table = "{$wpdb->prefix}redirection_groups";
$redirect_group = (int) $wpdb->get_var( "SELECT id FROM {$group_table} ORDER BY id LIMIT 1" );
$modified_group = (int) $wpdb->get_var( "SELECT id FROM {$group_table} ORDER BY id LIMIT 1, 1" );
$campaign_group = Redirection\Group\Group::create( 'Marketing campaigns', 1 )->get_id();

// Changing the permalink of a post or page in the preview creates a redirect. Also hide the release notes prompt
red_set_options(
	[
		'monitor_post' => $modified_group,
		'monitor_types' => [ 'post', 'page' ],
		'update_notice' => true,
	]
);

$redirects = [
	[
		'title' => 'Simple redirect - visit /about to try it',
		'url' => '/about',
		'action_code' => 301,
		'action_data' => [ 'url' => '/about-us/' ],
		'group_id' => $redirect_group,
		'hits' => 42,
	],
	[
		'title' => 'Temporary redirect - visit /get-in-touch',
		'url' => '/get-in-touch',
		'action_code' => 302,
		'action_data' => [ 'url' => '/contact/' ],
		'group_id' => $redirect_group,
		'hits' => 17,
	],
	[
		'title' => 'Regular expression - visit /blog/hello-world',
		'url' => '^/blog/(.*)',
		'regex' => true,
		'match_data' => [ 'source' => [ 'flag_regex' => true ] ],
		'action_code' => 301,
		'action_data' => [ 'url' => '/$1' ],
		'group_id' => $redirect_group,
		'hits' => 128,
	],
	[
		'title' => 'Removed content returns "410 Gone" - visit /discontinued-product',
		'url' => '/discontinued-product',
		'action_type' => 'error',
		'action_code' => 410,
		'group_id' => $redirect_group,
		'hits' => 5,
	],
	[
		'title' => 'Campaign link - visit /sale?utm_source=newsletter',
		'url' => '/sale',
		'match_data' => [ 'source' => [ 'flag_query' => 'pass' ] ],
		'action_code' => 302,
		'action_data' => [ 'url' => '/shop/' ],
		'group_id' => $campaign_group,
		'hits' => 311,
	],
	[
		'title' => 'Finished campaign, disabled',
		'url' => '/black-friday',
		'action_code' => 302,
		'action_data' => [ 'url' => '/shop/' ],
		'group_id' => $campaign_group,
		'status' => 'disabled',
		'hits' => 954,
	],
];

$host = wp_parse_url( home_url(), PHP_URL_HOST );
$agent = 'Mozilla/5.0 (compatible; DemoBrowser/1.0)';
$log_ids = [
	'redirection_logs' => [],
	'redirection_404' => [],
];

foreach ( $redirects as $details ) {
	$redirect = Redirection\Redirect\Redirect::create(
		array_merge(
			[
				'action_type' => 'url',
				'match_type' => 'url',
				'last_access' => gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS ),
			],
			$details
		)
	);

	// Fail the preview loudly rather than show a partial demo
	if ( is_wp_error( $redirect ) ) {
		throw new Exception( $details['url'] . ': ' . $redirect->get_error_message() );
	}
}

$hits = [
	[ '/about', '/about-us/', 301 ],
	[ '/sale?utm_source=newsletter', '/shop/?utm_source=newsletter', 302 ],
	[ '/blog/hello-world', '/hello-world', 301 ],
	[ '/sale', '/shop/', 302 ],
	[ '/get-in-touch', '/contact/', 302 ],
];

for ( $i = 0; $i < 25; $i++ ) {
	list( $url, $target, $code ) = $hits[ $i % count( $hits ) ];

	$log_ids['redirection_logs'][] = Redirection\Log\Redirect::create(
		$host,
		$url,
		'',
		[
			'target' => $target,
			'agent' => $agent,
			'http_code' => $code,
			'request_method' => 'GET',
			'redirect_by' => 'redirection',
		]
	);
}

// Repeated URLs make the "group by URL" view worthwhile
$missing = [ '/old-pricing', '/wp-login.bak', '/old-pricing', '/team', '/old-pricing', '/downloads/brochure.pdf', '/team' ];

for ( $i = 0; $i < 28; $i++ ) {
	$log_ids['redirection_404'][] = Redirection\Log\Error::create(
		$host,
		$missing[ $i % count( $missing ) ],
		'',
		[
			'agent' => $agent,
			'referrer' => $i % 3 === 0 ? 'https://example.com/links/' : '',
			'http_code' => 404,
			'request_method' => 'GET',
		]
	);
}

// Spread the logs over the last few days, inside the default 7 day expiry. Newest ID first, so it gets the newest date
foreach ( $log_ids as $table => $ids ) {
	foreach ( array_reverse( $ids ) as $position => $id ) {
		$wpdb->update(
			$wpdb->prefix . $table,
			[ 'created' => wp_date( 'Y-m-d H:i:s', time() - ( $position * 4 * HOUR_IN_SECONDS ) ) ],
			[ 'id' => $id ]
		);
	}
}
