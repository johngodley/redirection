import { describe, expect, it } from 'vitest';
import { render, screen } from '@testing-library/react';
import CacheEnvironmentList from './cache-environment';

describe( 'CacheEnvironmentList', () => {
	it( 'names detected caches and explains uncleared layers', () => {
		render(
			<CacheEnvironmentList
				caches={ {
					detected: [ { id: 'wp-rocket', name: 'WP Rocket' } ],
					layers: [ { id: 'cloudflare', name: 'Cloudflare', advice: 'Purge it yourself.' } ],
				} }
			/>
		);

		expect( screen.getByText( /WP Rocket/ ) ).toBeTruthy();
		expect( screen.getByText( /Purge it yourself/ ) ).toBeTruthy();
	} );

	it( 'says when nothing was found', () => {
		render( <CacheEnvironmentList caches={ { detected: [], layers: [] } } /> );

		expect( screen.getByText( /No supported caches detected/ ) ).toBeTruthy();
	} );
} );
