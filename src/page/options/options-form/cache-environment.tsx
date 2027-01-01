import { __, sprintf } from '@wordpress/i18n';
import type { CacheEnvironment } from 'types';

function CacheEnvironmentList( { caches }: { caches?: CacheEnvironment | undefined } ) {
	if ( ! caches ) {
		return null;
	}

	return (
		<>
			{ caches.detected.length > 0 && (
				<p className="sub">
					{ sprintf(
						// translators: %s: list of cache names
						__( 'Detected: %s', 'redirection' ),
						caches.detected.map( ( cache ) => cache.name ).join( ', ' )
					) }
				</p>
			) }
			{ caches.disabled.map( ( name ) => (
				<p className="sub" key={ name }>
					{ sprintf(
						// translators: %s: cache name
						__( 'Cache purging is turned off for %s, so Redirection will not clear it.', 'redirection' ),
						name
					) }
				</p>
			) ) }
			{ caches.detected.length === 0 && caches.disabled.length === 0 && (
				<p className="sub">{ __( 'No supported caches detected.', 'redirection' ) }</p>
			) }
			{ caches.layers.map( ( layer ) => (
				<p className="sub" key={ layer.id }>
					<strong>{ layer.name }</strong>: { layer.advice }
				</p>
			) ) }
		</>
	);
}

export default CacheEnvironmentList;
