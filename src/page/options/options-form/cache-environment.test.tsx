import { describe, expect, it } from 'vitest';
import { render, screen } from '@testing-library/react';
import CacheEnvironmentList from './cache-environment';

describe( 'CacheEnvironmentList', () => {
	it( 'names detected caches and explains uncleared layers', () => {
		render(
			<CacheEnvironmentList
				caches={ {
					detected: [ { id: 'wp-rocket', name: 'WP Rocket' } ],
					disabled: [],
					layers: [ { id: 'cloudflare', name: 'Cloudflare', advice: 'Purge it yourself.' } ],
				} }
			/>
		);

		expect( screen.getByText( /WP Rocket/ ) ).toBeTruthy();
		expect( screen.getByText( /Purge it yourself/ ) ).toBeTruthy();
	} );

	it( 'names a cache with purging turned off, rather than saying none was found', () => {
		render( <CacheEnvironmentList caches={ { detected: [], disabled: [ 'Kinsta' ], layers: [] } } /> );

		expect( screen.getByText( /turned off for Kinsta/ ) ).toBeTruthy();
		expect( screen.queryByText( /No supported caches detected/ ) ).toBeNull();
	} );

	it( 'says when nothing was found', () => {
		render( <CacheEnvironmentList caches={ { detected: [], disabled: [], layers: [] } } /> );

		expect( screen.getByText( /No supported caches detected/ ) ).toBeTruthy();
	} );
} );
