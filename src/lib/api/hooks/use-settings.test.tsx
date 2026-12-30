import { beforeEach, describe, expect, it, vi } from 'vitest';
import type { Mock } from 'vitest';
import { act, renderHook, waitFor } from '@testing-library/react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import apiFetch from '@wp-plugin-lib/api-fetch';
import { getApiRequest, postApiRequest } from '@wp-plugin-lib/api-fetch/api-method';
import { useSettingsStore } from 'stores';
import { useSettings, useSettingsUpdate } from './use-settings';

// These are automatically mocked, but the test needs the real store and schema
vi.mock( 'stores', async () => await vi.importActual( '../../../stores' ) );
vi.mock( 'types', async () => await vi.importActual( '../../../types' ) );

const mockApiFetch = apiFetch as unknown as Mock;
const WARNING = 'Failed to open stream: No such file or directory';

function createWrapper() {
	const queryClient = new QueryClient( {
		defaultOptions: {
			queries: { retry: false },
			mutations: { retry: false },
		},
	} );

	return ( { children }: { children: React.ReactNode } ) => (
		<QueryClientProvider client={ queryClient }>{ children }</QueryClientProvider>
	);
}

describe( 'useSettingsUpdate', () => {
	let saveResponse: object;

	beforeEach( () => {
		useSettingsStore.getState().reset();
		( getApiRequest as Mock ).mockReturnValue( { method: 'GET' } );
		( postApiRequest as Mock ).mockReturnValue( { method: 'POST' } );
		mockApiFetch.mockImplementation( ( { method } ) =>
			Promise.resolve(
				method === 'POST' ? saveResponse : { settings: { location: '', token: 'old' }, installed: '/var/www/' }
			)
		);
	} );

	async function renderSettings() {
		// useSettings is also mounted on the options page, so any refetch would replace the saved values
		const { result } = renderHook( () => ( { query: useSettings(), update: useSettingsUpdate() } ), {
			wrapper: createWrapper(),
		} );

		await waitFor( () => expect( result.current.query.isSuccess ).toBe( true ) );

		return async ( response: object ) => {
			saveResponse = response;
			await act( async () => {
				await result.current.update.mutateAsync( {} );
			} );
			await waitFor( () => expect( result.current.query.isFetching ).toBe( false ) );
		};
	}

	it( 'keeps the warning returned by a save', async () => {
		const save = await renderSettings();

		await save( { settings: { location: '', token: 'new' }, warning: WARNING } );

		expect( useSettingsStore.getState().values ).toMatchObject( {
			warning: WARNING,
			token: 'new',
			installed: '/var/www/',
		} );
	} );

	it( 'clears the warning after a successful save', async () => {
		const save = await renderSettings();

		await save( { settings: { location: '' }, warning: WARNING } );
		await save( { settings: { location: '/var/www/.htaccess' } } );

		expect( useSettingsStore.getState().values?.warning ).toBeUndefined();
		expect( useSettingsStore.getState().values?.location ).toBe( '/var/www/.htaccess' );
	} );
} );
