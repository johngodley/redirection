<?php

namespace Redirection\Ability;

use Redirection\Core\Capabilities;
use Redirection\Group\Group as GroupItem;
use Redirection\Module\Apache;
use Redirection\Module\Nginx;
use Redirection\Module\Plugin;
use WP_Error;

/**
 * Group abilities
 */
class Group extends Ability {
	public function register(): void {
		$item = $this->get_item_schema();
		$module = [
			'type' => 'integer',
			'enum' => [ Plugin::MODULE_ID, Apache::MODULE_ID, Nginx::MODULE_ID ],
			'description' => '1 is WordPress, 2 is Apache, 3 is Nginx',
		];
		$name = [
			'type' => 'string',
			'minLength' => 1,
			'maxLength' => 50,
		];

		$this->add(
			'redirection/list-groups',
			[ Capabilities::CAP_GROUP_MANAGE, Capabilities::CAP_REDIRECT_MANAGE ],
			fn( array $input ) => GroupItem::get_filtered( $input ),
			[
				'label' => __( 'List groups', 'redirection' ),
				'description' => __( 'List redirect groups, with the number of redirects in each.', 'redirection' ),
				'input_schema' => $this->get_page_schema(
					[
						'status' => [
							'type' => 'string',
							'enum' => [ 'enabled', 'disabled' ],
						],
						'module' => $module,
						'name' => [
							'type' => 'string',
							'description' => 'Partial match on the name',
						],
					],
					[ 'name', 'id' ]
				),
				'output_schema' => $this->get_list_output( $item ),
				'annotations' => [
					'readonly' => true,
					'destructive' => false,
					'idempotent' => true,
				],
			]
		);

		$this->add(
			'redirection/create-group',
			[ Capabilities::CAP_GROUP_ADD ],
			fn( array $input ) => $this->create( $input ),
			[
				'label' => __( 'Create group', 'redirection' ),
				'description' => __( 'Create a redirect group.', 'redirection' ),
				'input_schema' => [
					'type' => 'object',
					'additionalProperties' => false,
					'properties' => [
						'name' => $name,
						'module_id' => array_merge( $module, [ 'default' => Plugin::MODULE_ID ] ),
					],
					'required' => [ 'name' ],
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
			'redirection/update-group',
			[ Capabilities::CAP_GROUP_ADD ],
			fn( array $input ) => $this->update( $input ),
			[
				'label' => __( 'Update group', 'redirection' ),
				'description' => __( 'Rename a group, or move it to another module. Fields that are not given keep their value.', 'redirection' ),
				'input_schema' => [
					'type' => 'object',
					'additionalProperties' => false,
					'properties' => [
						'id' => [
							'type' => 'integer',
							'minimum' => 1,
						],
						'name' => $name,
						'module_id' => $module,
					],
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
			'redirection/set-group-status',
			[ Capabilities::CAP_GROUP_ADD ],
			fn( array $input ) => $this->apply(
				$input['ids'],
				fn( int $id ) => GroupItem::get( $id, true ),
				function ( GroupItem $group ) use ( $input ) {
					if ( $input['status'] === 'enabled' ) {
						$group->enable();
					} else {
						$group->disable();
					}
				}
			),
			[
				'label' => __( 'Set group status', 'redirection' ),
				'description' => __( 'Enable or disable groups. This also changes every redirect in the group.', 'redirection' ),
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
			'redirection/delete-groups',
			[ Capabilities::CAP_GROUP_DELETE ],
			fn( array $input ) => $this->apply(
				$input['ids'],
				fn( int $id ) => GroupItem::get( $id, true ),
				fn( GroupItem $group ) => $group->delete()
			),
			[
				'label' => __( 'Delete groups', 'redirection' ),
				'description' => __( 'Permanently delete groups, and every redirect in them. Check the redirects count with redirection/list-groups first.', 'redirection' ),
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
		return [
			'type' => 'object',
			'properties' => [
				'id' => [ 'type' => 'integer' ],
				'name' => [ 'type' => 'string' ],
				'redirects' => [ 'type' => 'integer' ],
				'module_id' => [ 'type' => 'integer' ],
				'moduleName' => [ 'type' => 'string' ],
				'enabled' => [ 'type' => 'boolean' ],
				'default' => [ 'type' => 'boolean' ],
			],
		];
	}

	/**
	 * @param array<string, mixed> $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function create( array $input ) {
		$group = GroupItem::create( $input['name'], $input['module_id'] ?? Plugin::MODULE_ID );

		if ( $group === false ) {
			return new WP_Error( 'redirection_invalid_group', __( 'Invalid group details.', 'redirection' ) );
		}

		return [ 'item' => $group->to_json() ];
	}

	/**
	 * @param array<string, mixed> $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function update( array $input ) {
		// Clear the cache, as old values would be written back
		$group = GroupItem::get( $input['id'], true );
		if ( $group === false ) {
			return $this->get_not_found( __( 'Group not found.', 'redirection' ) );
		}

		// `Group::update()` would save a blank name
		if ( isset( $input['name'] ) && sanitize_text_field( $input['name'] ) === '' ) {
			return new WP_Error( 'redirection_invalid_group', __( 'Invalid group details.', 'redirection' ) );
		}

		$group->update(
			[
				'name' => $input['name'] ?? $group->get_name(),
				'moduleId' => $input['module_id'] ?? $group->get_module_id(),
			]
		);

		return [ 'item' => $group->to_json() ];
	}
}
