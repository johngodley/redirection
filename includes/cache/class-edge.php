<?php

namespace Redirection\Cache;

/**
 * Detect CDN and proxy caches that sit in front of WordPress.
 */
class Edge {
	/**
	 * Get detected layers that none of the given providers clear.
	 *
	 * @param string[] $covered IDs of providers that are, or were, able to clear their cache.
	 * @return list<array{id: string, name: string, advice: string}>
	 */
	public static function get_uncovered( array $covered ): array {
		$found = [];

		foreach ( self::get_layers() as $id => $layer ) {
			if ( ! self::is_present( $layer ) || count( array_intersect( $layer['covered_by'], $covered ) ) > 0 ) {
				continue;
			}

			$found[] = [
				'id' => $id,
				'name' => $layer['name'],
				'advice' => $layer['advice'],
			];
		}

		return $found;
	}

	/**
	 * @param array{header: string, plugin?: string} $layer Layer details.
	 */
	private static function is_present( array $layer ): bool {
		if ( isset( $_SERVER[ $layer['header'] ] ) ) {
			return true;
		}

		return isset( $layer['plugin'] ) && class_exists( $layer['plugin'] );
	}

	/**
	 * @return array<string, array{name: string, header: string, plugin?: string, covered_by: string[], advice: string}>
	 */
	private static function get_layers(): array {
		$generic = __( 'Redirection does not clear this cache directly. If no caching plugin clears it for you, and an old page is still shown, purge that URL in your provider’s control panel.', 'redirection' );

		return [
			'cloudflare' => [
				'name' => 'Cloudflare',
				'header' => 'HTTP_CF_RAY',
				'plugin' => '\Cloudflare\APO\WordPress\Hooks',
				'covered_by' => [ 'kinsta' ],
				'advice' => __( 'Redirection does not clear Cloudflare, as that would empty your whole zone. Cloudflare does not cache pages by default. If you use "Cache Everything" or APO, purge the affected pages in the Cloudflare dashboard under Caching, Custom Purge.', 'redirection' ),
			],
			'varnish' => [
				'name' => 'Varnish',
				'header' => 'HTTP_X_VARNISH',
				'covered_by' => [ 'breeze', 'wp-engine' ],
				'advice' => $generic,
			],
			'fastly' => [
				'name' => 'Fastly',
				'header' => 'HTTP_FASTLY_CLIENT_IP',
				'covered_by' => [],
				'advice' => $generic,
			],
			'cloudfront' => [
				'name' => 'Amazon CloudFront',
				'header' => 'HTTP_X_AMZ_CF_ID',
				'covered_by' => [],
				'advice' => $generic,
			],
			'sucuri' => [
				'name' => 'Sucuri',
				'header' => 'HTTP_X_SUCURI_CLIENTIP',
				'covered_by' => [],
				'advice' => $generic,
			],
			'litespeed-server' => [
				'name' => 'LiteSpeed server cache',
				'header' => 'X-LSCACHE',
				'covered_by' => [ 'litespeed' ],
				'advice' => __( 'Install the LiteSpeed Cache plugin so that Redirection can clear the server cache.', 'redirection' ),
			],
		];
	}
}
