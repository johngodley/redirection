import { describe, expect, it } from 'vitest';
import { getCacheNotice } from './cache-notice';

const report = { caches: [], layers: [], urls: [], full: false };

describe( 'getCacheNotice', () => {
	it( 'leaves the message alone when there is no cache to flush', () => {
		const layers = [ { id: 'cloudflare', name: 'Cloudflare', advice: 'Purge it yourself.' } ];

		expect( getCacheNotice( 'Redirect saved', null ) ).toBe( 'Redirect saved' );
		expect( getCacheNotice( 'Redirect saved', { ...report, layers } ) ).toBe( 'Redirect saved' );
	} );

	it( 'says when the cache is being flushed', () => {
		const caches = [ { id: 'a', name: 'A' } ];

		expect( getCacheNotice( 'Redirect saved', { ...report, caches } ) ).toBe(
			'Redirect saved & cache flush scheduled'
		);
	} );
} );
