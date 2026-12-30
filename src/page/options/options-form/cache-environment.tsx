import { __, sprintf } from '@wordpress/i18n';
import type { CacheEnvironment } from 'types';

function CacheEnvironmentList( { caches }: { caches?: CacheEnvironment | undefined } ) {
	if ( ! caches ) {
		return null;
	}

	return (
		<>
			<p className="sub">
				{ caches.detected.length > 0
					? sprintf(
							// translators: %s: list of cache names
							__( 'Detected: %s', 'redirection' ),
							caches.detected.map( ( cache ) => cache.name ).join( ', ' )
					  )
					: __( 'No supported caches detected.', 'redirection' ) }
			</p>
			{ caches.layers.map( ( layer ) => (
				<p className="sub" key={ layer.id }>
					<strong>{ layer.name }</strong>: { layer.advice }
				</p>
			) ) }
		</>
	);
}

export default CacheEnvironmentList;
