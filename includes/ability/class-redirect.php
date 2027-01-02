<?php

namespace Redirection\Ability;

use Redirection\Action\Action;
use Redirection\Compare\Compare;
use Redirection\Compare\Ip;
use Redirection\Core\Capabilities;
use Redirection\Group\Group;
use Redirection\Redirect\Redirect as RedirectItem;
use Redirection\Redirect\Sanitize;
use Redirection\Settings\Settings;
use Redirection\Url\SourceFlags;
use WP_Error;

/**
 * Redirect abilities
 */
class Redirect extends Ability {
	/**
	 * The `action_data` key that each match type needs for its condition
	 */
	const CONDITION_KEYS = [
		'agent' => 'agent',
		'referrer' => 'referrer',
		'header' => 'name',
		'cookie' => 'name',
		'custom' => 'filter',
		'role' => 'role',
		'server' => 'server',
		'ip' => 'ip',
		'language' => 'language',
	];

	public function register(): void {
		$item = $this->get_item_schema();
		$id = [
			'type' => 'integer',
			'minimum' => 1,
		];

		$this->add(
			'redirection/list-redirects',
			[ Capabilities::CAP_REDIRECT_MANAGE ],
			fn( array $input ) => RedirectItem::get_filtered( $input ),
			[
				'label' => __( 'List redirects', 'redirection' ),
				'description' => __( 'List redirects, with optional filtering and sorting.', 'redirection' ),
				'input_schema' => $this->get_page_schema( $this->get_filters(), [ 'id', 'source', 'last_count', 'last_access', 'position' ] ),
				'output_schema' => $this->get_list_output( $item ),
				'annotations' => [
					'readonly' => true,
					'destructive' => false,
					'idempotent' => true,
				],
			]
		);

		$this->add(
			'redirection/get-redirect',
			[ Capabilities::CAP_REDIRECT_MANAGE ],
			fn( array $input ) => $this->get_redirect( $input ),
			[
				'label' => __( 'Get redirect', 'redirection' ),
				'description' => __( 'Get a single redirect by ID.', 'redirection' ),
				'input_schema' => [
					'type' => 'object',
					'additionalProperties' => false,
					'properties' => [ 'id' => $id ],
					'required' => [ 'id' ],
				],
				'output_schema' => $this->get_item_output( $item ),
				'annotations' => [
					'readonly' => true,
					'destructive' => false,
					'idempotent' => true,
				],
			]
		);

		$this->add(
			'redirection/match-url',
			[ Capabilities::CAP_REDIRECT_MANAGE ],
			fn( array $input ) => $this->match_url( $input ),
			[
				'label' => __( 'Match URL', 'redirection' ),
				'description' => __( 'Get the redirects with a source that matches a URL. Results are in the order they are checked, and conditions such as IP or login status are not evaluated.', 'redirection' ),
				'input_schema' => [
					'type' => 'object',
					'additionalProperties' => false,
					'properties' => [
						'url' => [
							'type' => 'string',
							'minLength' => 1,
							'description' => 'Either a full URL or a path, with any query parameters',
						],
					],
					'required' => [ 'url' ],
				],
				'output_schema' => $this->get_list_output( $item ),
				'annotations' => [
					'readonly' => true,
					'destructive' => false,
					'idempotent' => true,
				],
			]
		);

		$this->add(
			'redirection/create-redirect',
			[ Capabilities::CAP_REDIRECT_ADD ],
			fn( array $input ) => $this->create( $input ),
			[
				'label' => __( 'Create redirect', 'redirection' ),
				'description' => __( 'Create a redirect. Only url and action_data.url are needed for a simple 301. Check for an existing redirect with redirection/match-url first.', 'redirection' ),
				'input_schema' => [
					'type' => 'object',
					'additionalProperties' => false,
					'properties' => array_merge(
						$this->get_fields(),
						[
							'enabled' => [
								'type' => 'boolean',
								'default' => true,
							],
						]
					),
					'required' => [ 'url' ],
				],
				'output_schema' => $this->get_item_output( $item ),
				'annotations' => [
					'readonly' => false,
					'destructive' => false,
					'idempotent' => false,
				],
			]
		);

		$this->add(
			'redirection/update-redirect',
			[ Capabilities::CAP_REDIRECT_ADD ],
			fn( array $input ) => $this->update( $input ),
			[
				'label' => __( 'Update redirect', 'redirection' ),
				'description' => __( 'Update a redirect. Fields that are not given keep their value, except that changing match_type needs a complete action_data. Use redirection/set-redirect-status to enable or disable.', 'redirection' ),
				'input_schema' => [
					'type' => 'object',
					'additionalProperties' => false,
					'properties' => array_merge( [ 'id' => $id ], $this->get_fields() ),
					'required' => [ 'id' ],
				],
				'output_schema' => $this->get_item_output( $item ),
				// No `idempotent`, as `destructive` with `idempotent` would make REST require DELETE instead of POST
				'annotations' => [
					'readonly' => false,
					'destructive' => true,
				],
			]
		);

		$this->add(
			'redirection/set-redirect-status',
			[ Capabilities::CAP_REDIRECT_ADD ],
			fn( array $input ) => $this->apply(
				$input['ids'],
				[ RedirectItem::class, 'get_by_id' ],
				function ( RedirectItem $redirect ) use ( $input ) {
					if ( $input['status'] === 'enabled' ) {
						$redirect->enable();
					} else {
						$redirect->disable();
					}
				}
			),
			[
				'label' => __( 'Set redirect status', 'redirection' ),
				'description' => __( 'Enable or disable redirects.', 'redirection' ),
				'input_schema' => $this->get_ids_schema(
					[
						'status' => [
							'type' => 'string',
							'enum' => [ 'enabled', 'disabled' ],
						],
					]
				),
				'output_schema' => $this->get_ids_output(),
				'annotations' => [
					'readonly' => false,
					'destructive' => true,
				],
			]
		);

		$this->add(
			'redirection/reset-redirect-hits',
			[ Capabilities::CAP_REDIRECT_ADD ],
			fn( array $input ) => $this->apply(
				$input['ids'],
				[ RedirectItem::class, 'get_by_id' ],
				fn( RedirectItem $redirect ) => $redirect->reset()
			),
			[
				'label' => __( 'Reset redirect hits', 'redirection' ),
				'description' => __( 'Reset the hit count and last access date of redirects.', 'redirection' ),
				'input_schema' => $this->get_ids_schema(),
				'output_schema' => $this->get_ids_output(),
				'annotations' => [
					'readonly' => false,
					'destructive' => true,
				],
			]
		);

		$this->add(
			'redirection/delete-redirects',
			[ Capabilities::CAP_REDIRECT_DELETE ],
			fn( array $input ) => $this->apply(
				$input['ids'],
				[ RedirectItem::class, 'get_by_id' ],
				fn( RedirectItem $redirect ) => $redirect->delete()
			),
			[
				'label' => __( 'Delete redirects', 'redirection' ),
				'description' => __( 'Permanently delete redirects. Disabling a redirect is reversible.', 'redirection' ),
				'input_schema' => $this->get_ids_schema(),
				'output_schema' => $this->get_ids_output(),
				'annotations' => [
					'readonly' => false,
					'destructive' => true,
					'idempotent' => true,
				],
			]
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private function get_item_schema(): array {
		$integer = [ 'type' => 'integer' ];
		$string = [ 'type' => 'string' ];
		$boolean = [ 'type' => 'boolean' ];
		$data = [ 'type' => [ 'object', 'null' ] ];

		return [
			'type' => 'object',
			'properties' => [
				'id' => $integer,
				'url' => $string,
				'match_url' => $string,
				'match_data' => $data,
				'action_code' => $integer,
				'action_type' => $string,
				'action_data' => $data,
				'match_type' => $string,
				'title' => $string,
				'hits' => $integer,
				'regex' => $boolean,
				'group_id' => $integer,
				'position' => $integer,
				'last_access' => $string,
				'enabled' => $boolean,
			],
		];
	}

	/**
	 * @return array<string, mixed>
	 */
	private function get_filters(): array {
		return [
			'status' => [
				'type' => 'string',
				'enum' => [ 'enabled', 'disabled' ],
			],
			'url-match' => [
				'type' => 'string',
				'enum' => [ 'regular', 'plain' ],
				'description' => '`regular` means regular expression',
			],
			'match' => [
				'type' => 'string',
				'enum' => Compare::types(),
			],
			'action' => [
				'type' => 'string',
				'enum' => Action::types(),
			],
			'http' => [
				'type' => 'integer',
				'enum' => array_merge( Sanitize::REDIRECT_CODES, Sanitize::ERROR_CODES ),
			],
			'access' => [
				'type' => 'string',
				'enum' => [ 'never', 'month', 'year' ],
				'description' => 'Not accessed ever, or within this period',
			],
			'url' => [
				'type' => 'string',
				'description' => 'Partial match on the source',
			],
			'target' => [
				'type' => 'string',
				'description' => 'Partial match on the target',
			],
			'title' => [
				'type' => 'string',
				'description' => 'Partial match on the title',
			],
			'group' => [
				'type' => 'integer',
				'minimum' => 1,
			],
		];
	}

	/**
	 * Input fields shared by create and update
	 *
	 * @return array<string, mixed>
	 */
	private function get_fields(): array {
		$string = [ 'type' => 'string' ];
		$boolean = [ 'type' => 'boolean' ];

		return [
			'url' => [
				'type' => 'string',
				'minLength' => 1,
				'description' => 'Source path such as `/old-page`, or a regular expression when `flag_regex` is set',
			],
			'action_type' => [
				'type' => 'string',
				'enum' => Action::types(),
				'description' => '`url` redirects, `error` returns an error code, `pass` passes through, `random` goes to a random post, `nothing` does nothing',
			],
			'action_code' => [
				'type' => 'integer',
				'enum' => array_merge( Sanitize::REDIRECT_CODES, Sanitize::ERROR_CODES ),
				'description' => '`url` and `random` take redirect codes (default 301), and `error` takes error codes (default 404)',
			],
			'match_type' => [
				'type' => 'string',
				'enum' => Compare::types(),
				'description' => '`url` matches the URL alone; every other type adds a condition',
			],
			'action_data' => [
				'type' => 'object',
				'additionalProperties' => false,
				'description' => 'The target is `url` for match types `url` and `page`; `logged_in` and `logged_out` for `login`; and `url_from` (condition met) and `url_notfrom` (condition not met) for the rest',
				'properties' => [
					'url' => $string,
					'url_from' => $string,
					'url_notfrom' => $string,
					'logged_in' => $string,
					'logged_out' => $string,
					'server' => $string,
					'agent' => $string,
					'referrer' => $string,
					'name' => $string,
					'value' => $string,
					'filter' => $string,
					'role' => $string,
					'language' => $string,
					'regex' => $boolean,
					'ip' => [
						'type' => 'array',
						'items' => $string,
						'minItems' => 1,
					],
					'page' => [
						'type' => 'string',
						'enum' => [ '404' ],
					],
				],
			],
			'match_data' => [
				'type' => 'object',
				'additionalProperties' => false,
				'properties' => [
					'source' => [
						'type' => 'object',
						'additionalProperties' => false,
						'properties' => [
							'flag_regex' => $boolean,
							'flag_case' => $boolean,
							'flag_trailing' => $boolean,
							'flag_query' => [
								'type' => 'string',
								'enum' => [ 'exact', 'exactorder', 'ignore', 'pass' ],
							],
						],
					],
					'options' => [
						'type' => 'object',
						'additionalProperties' => false,
						'properties' => [ 'log_exclude' => $boolean ],
					],
				],
			],
			'title' => [
				'type' => 'string',
				'maxLength' => 500,
			],
			'group_id' => [
				'type' => 'integer',
				'minimum' => 1,
			],
			'position' => [
				'type' => 'integer',
				'minimum' => 0,
			],
		];
	}

	/**
	 * @param array<string, mixed> $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function get_redirect( array $input ) {
		$redirect = RedirectItem::get_by_id( $input['id'] );

		if ( $redirect === false ) {
			return $this->get_not_found( __( 'Redirect not found.', 'redirection' ) );
		}

		return [ 'item' => $redirect->to_json() ];
	}

	/**
	 * @param array<string, mixed> $input Input.
	 * @return array<string, mixed>
	 */
	private function match_url( array $input ): array {
		$items = [];

		foreach ( RedirectItem::get_matching( $input['url'] ) as $redirect ) {
			$items[] = $redirect->to_json();
		}

		return [
			'items' => $items,
			'total' => count( $items ),
		];
	}

	/**
	 * @param array<string, mixed> $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function create( array $input ) {
		$details = $this->get_details(
			$input,
			[
				'match_type' => 'url',
				'action_type' => 'url',
				'action_data' => [],
				// The sanitizer doesn't use the site settings for missing flags
				'match_data' => [ 'source' => ( new SourceFlags( Settings::get() ) )->get_json() ],
				'group_id' => $this->get_default_group(),
			]
		);
		if ( is_wp_error( $details ) ) {
			return $details;
		}

		// @phpstan-ignore-next-line
		$redirect = RedirectItem::create( $details );
		if ( is_wp_error( $redirect ) ) {
			return $redirect;
		}

		return [ 'item' => $redirect->to_json() ];
	}

	/**
	 * @param array<string, mixed> $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function update( array $input ) {
		$redirect = RedirectItem::get_by_id( $input['id'] );
		if ( $redirect === false ) {
			return $this->get_not_found( __( 'Redirect not found.', 'redirection' ) );
		}

		// `hits` and `last_access` are left out, as saving the formatted date would lose the time
		$current = array_intersect_key(
			$redirect->to_json(),
			array_flip( [ 'url', 'match_type', 'match_data', 'action_type', 'action_code', 'action_data', 'title', 'group_id', 'position' ] )
		);

		unset( $input['id'] );

		// Action data is specific to the match type, so don't carry it over to a different type
		if ( isset( $input['match_type'] ) && $input['match_type'] !== strtolower( $current['match_type'] ) ) {
			unset( $current['action_data'] );
		}

		$details = $this->get_details( $input, $current );
		if ( is_wp_error( $details ) ) {
			return $details;
		}

		// @phpstan-ignore-next-line
		$result = $redirect->update( $details );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		// Load again, as `update()` leaves an old title on the object when the title is cleared
		return $this->get_redirect( [ 'id' => $redirect->get_id() ] );
	}

	/**
	 * Merge the input over the current details. The sanitizer resets every missing field, so it needs everything.
	 *
	 * @param array<string, mixed> $input Input.
	 * @param array<string, mixed> $current Current details.
	 * @return array<string, mixed>|WP_Error
	 */
	private function get_details( array $input, array $current ) {
		$details = array_merge( $current, $input );
		$details['match_data'] = [
			'source' => array_merge( $current['match_data']['source'] ?? [], $input['match_data']['source'] ?? [] ),
			'options' => array_merge( $current['match_data']['options'] ?? [], $input['match_data']['options'] ?? [] ),
		];
		$details['action_data'] = array_merge( $current['action_data'] ?? [], $input['action_data'] ?? [] );

		// The model would otherwise save something the caller did not ask for
		if ( ( new Sanitize() )->sanitize_url( trim( $details['url'] ), true ) === '' ) {
			return new WP_Error( 'redirection_invalid_source', __( 'Invalid source URL.', 'redirection' ) );
		}

		if ( isset( $input['url'] ) && preg_match( '@^https?://@', $input['url'] ) === 1 && $details['match_type'] !== 'url' ) {
			return new WP_Error( 'redirection_invalid_source', __( 'The source must be a path when the redirect has a condition.', 'redirection' ) );
		}

		if ( isset( $input['action_code'] ) && ! $this->is_valid_code( $details['action_type'], $input['action_code'] ) ) {
			return new WP_Error( 'redirection_invalid_code', __( 'This HTTP code cannot be used with this action.', 'redirection' ) );
		}

		$condition = self::CONDITION_KEYS[ $details['match_type'] ] ?? null;
		if ( $condition !== null && ! isset( $details['action_data'][ $condition ] ) ) {
			/* translators: %s: name of the missing field */
			return new WP_Error( 'redirection_missing_condition', sprintf( __( 'This match type needs action_data.%s.', 'redirection' ), $condition ) );
		}

		// The model would otherwise silently remove these
		if ( $details['match_type'] === 'ip' && isset( $input['action_data']['ip'] ) && in_array( false, array_map( [ Ip::class, 'sanitize_single_ip' ], $input['action_data']['ip'] ), true ) ) {
			return new WP_Error( 'redirection_invalid_ip', __( 'Invalid or unsupported IP address.', 'redirection' ) );
		}

		if ( ( $details['action_type'] === 'url' || $details['action_type'] === 'pass' ) && ! $this->has_target( $details['match_type'], $details['action_data'] ) ) {
			return new WP_Error( 'redirection_missing_target', __( 'A target URL is needed for this action.', 'redirection' ) );
		}

		// Clear the group cache, which can hold a group deleted earlier in the request
		if ( Group::get( $details['group_id'], true ) === false ) {
			return new WP_Error( 'redirection_invalid_group', __( 'Invalid group.', 'redirection' ) );
		}

		return $details;
	}

	/**
	 * @param string $action_type Action type.
	 * @param int $code HTTP code.
	 * @return bool
	 */
	private function is_valid_code( string $action_type, int $code ): bool {
		if ( $action_type === 'url' || $action_type === 'random' ) {
			return ( new Sanitize() )->is_valid_redirect_code( $code );
		}

		if ( $action_type === 'error' ) {
			return ( new Sanitize() )->is_valid_error_code( $code );
		}

		return true;
	}

	/**
	 * @param string $match_type Match type.
	 * @param array<string, mixed> $action_data Action data.
	 * @return bool
	 */
	private function has_target( string $match_type, array $action_data ): bool {
		if ( $match_type === 'url' || $match_type === 'page' ) {
			$keys = [ 'url' ];
		} elseif ( $match_type === 'login' ) {
			$keys = [ 'logged_in', 'logged_out' ];
		} else {
			$keys = [ 'url_from', 'url_notfrom' ];
		}

		foreach ( $keys as $key ) {
			if ( trim( $action_data[ $key ] ?? '' ) !== '' ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The last used group, or the first group if that no longer exists
	 *
	 * @return int Group ID, or 0 if there are no groups.
	 */
	private function get_default_group(): int {
		$last = Settings::get()['last_group_id'];

		if ( Group::get( $last, true ) !== false ) {
			return $last;
		}

		return Group::get_for_dropdown()['items'][0]['id'] ?? 0;
	}
}
