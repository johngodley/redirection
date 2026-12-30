import { z } from 'zod';

export const CacheLayerSchema = z.object( {
	id: z.string(),
	name: z.string(),
	advice: z.string(),
} );

export const CacheEnvironmentSchema = z.object( {
	detected: z.array( z.object( { id: z.string(), name: z.string() } ) ),
	layers: z.array( CacheLayerSchema ),
} );

export const CacheReportSchema = z.object( {
	results: z.array(
		z.object( {
			id: z.string(),
			name: z.string(),
			status: z.enum( [ 'purged-urls', 'purged-all', 'failed' ] ),
		} )
	),
	layers: z.array( CacheLayerSchema ),
	urls: z.array( z.string() ),
	full: z.boolean(),
} );

export type CacheEnvironment = z.infer< typeof CacheEnvironmentSchema >;
export type CacheReport = z.infer< typeof CacheReportSchema >;
