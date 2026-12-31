<?php

namespace Redirection\Ability;

use Redirection\Core\Capabilities;
use Redirection\Database\Status;
use Redirection\Plugin\Admin;
use WP_Error;

/**
 * Base class for WordPress abilities
 */
abstract class Ability {
	const CATEGORY = 'redirection';

	/**
	 * Register all the abilities
	 *
	 * @return void
	 */
	abstract public function register(): void;

	/**
	 * Register a single ability
	 *
	 * @param lowercase-string&non-falsy-string $name Ability name.
	 * @param string[] $capabilities The user needs any one of these.
	 * @param callable $callback Called with the input, and returns the output or a `WP_Error`.
	 * @param array{label: string, description: string, input_schema: array<string, mixed>, output_schema: array<string, mixed>, annotations: array<string, bool>} $args Ability details.
	 * @return void
	 */
	protected function add( string $name, array $capabilities, callable $callback, array $args ): void {
		wp_register_ability(
			$name,
			[
				'label' => $args['label'],
				'description' => $args['description'],
				'category' => self::CATEGORY,
				'input_schema' => $args['input_schema'],
				'output_schema' => $args['output_schema'],
				'permission_callback' => static function () use ( $capabilities ): bool {
					foreach ( $capabilities as $capability ) {
						if ( Capabilities::has_access( $capability ) ) {
							return true;
						}
					}

					return false;
				},
				'execute_callback' => fn( $input = null ) => $this->run( $callback, $args['input_schema'], $input ),
				'meta' => [
					'public' => true,
					'show_in_rest' => true,
					'mcp' => [ 'public' => true ],
					'annotations' => $args['annotations'],
				],
			]
		);
	}

	/**
	 * Run an ability
	 *
	 * @param callable $callback Ability callback.
	 * @param array<string, mixed> $schema Input schema.
	 * @param mixed $input Validated input.
	 * @return mixed
	 */
	private function run( callable $callback, array $schema, $input ) {
		if ( ( new Status() )->needs_installing() ) {
			return new WP_Error( 'redirection_not_installed', __( 'Redirection has not been set up yet.', 'redirection' ), [ 'status' => 409 ] );
		}

		// This registers the listener that purges caches, and it isn't loaded for cron or front-end PHP calls
		Admin::init();

		// WordPress only does this itself from 7.2, and GET and DELETE input arrives as strings
		$input = rest_sanitize_value_from_schema( $input, $schema, 'input' );
		if ( is_wp_error( $input ) ) {
			return $input;
		}

		$result = $callback( $input );

		// REST reports a 500 for errors without a status
		if ( is_wp_error( $result ) && $result->get_error_data() === null ) {
			$result->add_data( [ 'status' => 400 ] );
		}

		return $result;
	}

	/**
	 * Input schema for a paged list
	 *
	 * @param array<string, mixed> $filters Filter properties.
	 * @param string[] $orderby Allowed sort columns.
	 * @return array<string, mixed>
	 */
	protected function get_page_schema( array $filters, array $orderby ): array {
		return [
			'type' => 'object',
			'default' => [],
			'additionalProperties' => false,
			'properties' => [
				'filterBy' => [
					'type' => 'object',
					'properties' => $filters,
					'additionalProperties' => false,
				],
				'orderby' => [
					'type' => 'string',
					'enum' => $orderby,
				],
				'direction' => [
					'type' => 'string',
					'enum' => [ 'asc', 'desc' ],
					'default' => 'desc',
				],
				'per_page' => [
					'type' => 'integer',
					'minimum' => 5,
					'maximum' => 200,
					'default' => 25,
				],
				'page' => [
					'type' => 'integer',
					'minimum' => 0,
					'default' => 0,
					'description' => 'Page of results, starting at 0',
				],
			],
		];
	}

	/**
	 * Input schema for an action on a list of IDs
	 *
	 * @param array<string, mixed> $properties Extra properties, all required.
	 * @return array<string, mixed>
	 */
	protected function get_ids_schema( array $properties = [] ): array {
		return [
			'type' => 'object',
			'additionalProperties' => false,
			'properties' => array_merge(
				[
					'ids' => [
						'type' => 'array',
						'items' => [
							'type' => 'integer',
							'minimum' => 1,
						],
						'minItems' => 1,
						'maxItems' => 200,
					],
				],
				$properties
			),
			'required' => array_merge( [ 'ids' ], array_keys( $properties ) ),
		];
	}

	/**
	 * @param array<string, mixed> $item Item schema.
	 * @return array<string, mixed>
	 */
	protected function get_list_output( array $item ): array {
		return [
			'type' => 'object',
			'properties' => [
				'items' => [
					'type' => 'array',
					'items' => $item,
				],
				'total' => [ 'type' => 'integer' ],
			],
		];
	}

	/**
	 * @param array<string, mixed> $item Item schema.
	 * @return array<string, mixed>
	 */
	protected function get_item_output( array $item ): array {
		return [
			'type' => 'object',
			'properties' => [ 'item' => $item ],
		];
	}

	/**
	 * @return array<string, mixed>
	 */
	protected function get_ids_output(): array {
		$ids = [
			'type' => 'array',
			'items' => [ 'type' => 'integer' ],
		];

		return [
			'type' => 'object',
			'properties' => [
				'ids' => $ids,
				'missing' => $ids,
			],
		];
	}

	/**
	 * Perform an action on each item. A missing ID does not stop the others.
	 *
	 * @param int[] $ids Item IDs.
	 * @param callable $find Returns the item for an ID, or `false`.
	 * @param callable $action Called with each found item.
	 * @return array{ids: list<int>, missing: list<int>}
	 */
	protected function apply( array $ids, callable $find, callable $action ): array {
		$result = [
			'ids' => [],
			'missing' => [],
		];

		foreach ( array_unique( $ids ) as $id ) {
			$item = $find( $id );

			if ( $item === false ) {
				$result['missing'][] = $id;
			} else {
				$action( $item );
				$result['ids'][] = $id;
			}
		}

		return $result;
	}

	/**
	 * @param string $message Error message.
	 * @return WP_Error
	 */
	protected function get_not_found( string $message ): WP_Error {
		return new WP_Error( 'redirection_not_found', $message, [ 'status' => 404 ] );
	}
}
