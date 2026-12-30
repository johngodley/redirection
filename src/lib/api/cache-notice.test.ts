import { getCacheNotice } from './cache-notice';

const report = { results: [], layers: [], urls: [], full: false };

describe( 'getCacheNotice', () => {
	it( 'leaves the message alone when no cache was flushed', () => {
		const layers = [ { id: 'cloudflare', name: 'Cloudflare', advice: 'Purge it yourself.' } ];

		expect( getCacheNotice( 'Redirect saved', null ) ).toBe( 'Redirect saved' );
		expect( getCacheNotice( 'Redirect saved', { ...report, layers } ) ).toBe( 'Redirect saved' );
	} );

	it( 'says when the cache was flushed', () => {
		const results = [ { id: 'a', name: 'A', status: 'purged-urls' as const } ];

		expect( getCacheNotice( 'Redirect saved', { ...report, results } ) ).toBe( 'Redirect saved & cache flushed' );
	} );

	it( 'says when any cache failed', () => {
		const results = [
			{ id: 'a', name: 'A', status: 'purged-all' as const },
			{ id: 'b', name: 'B', status: 'failed' as const },
		];

		expect( getCacheNotice( 'Redirect saved', { ...report, results } ) ).toBe(
			'Redirect saved, but cache flush failed'
		);
	} );
} );
