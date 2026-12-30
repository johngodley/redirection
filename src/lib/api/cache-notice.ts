import { __, sprintf } from '@wordpress/i18n';
import type { CacheReport } from 'types';

/**
 * Add what happened to the caches to a success message.
 *
 * @param message What was done.
 * @param report  What happened to the caches.
 */
export function getCacheNotice( message: string, report?: CacheReport | null ): string {
	if ( ! report || report.results.length === 0 ) {
		return message;
	}

	const format = report.results.some( ( result ) => result.status === 'failed' )
		? // translators: %s: what was done, such as 'Redirect saved'
		  __( '%s, but cache flush failed', 'redirection' )
		: // translators: %s: what was done, such as 'Redirect saved'
		  __( '%s & cache flushed', 'redirection' );

	return sprintf( format, message );
}
