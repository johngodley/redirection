import { __, sprintf } from '@wordpress/i18n';
import type { CacheReport } from 'types';

/**
 * Add a cache flush to a success message. The flush runs in the background, so its outcome isn't known.
 *
 * @param message What was done, already translated.
 * @param report  What was scheduled.
 */
export function getCacheNotice( message: string, report?: CacheReport | null ): string {
	if ( ! report || report.caches.length === 0 ) {
		return message;
	}

	// translators: %s: what was done, such as 'Redirect saved'
	return sprintf( __( '%s & cache flush scheduled', 'redirection' ), message );
}
