<?php

namespace Redirection\Ability;

/**
 * Register Redirection with the WordPress Abilities API
 */
class Registry {
	/**
	 * @return void
	 */
	public static function register_category(): void {
		wp_register_ability_category(
			Ability::CATEGORY,
			[
				'label' => __( 'Redirection', 'redirection' ),
				'description' => __( 'Manage redirects, groups, and logs.', 'redirection' ),
			]
		);
	}

	/**
	 * @return void
	 */
	public static function register(): void {
		( new Redirect() )->register();
		( new Group() )->register();
		( new Log() )->register();
	}
}
