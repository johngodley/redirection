import { beforeEach, describe, expect, test, vi } from 'vitest';
import type { MockedFunction } from 'vitest';
import { render, waitFor } from '@testing-library/react';
import { useImportRunner } from 'lib/api/hooks';
import StepImporting from './step-importing';

vi.mock( 'lib/api/hooks', () => ( {
	useImportRunner: vi.fn(),
} ) );

const mockUseImportRunner = useImportRunner as MockedFunction< typeof useImportRunner >;

describe( 'StepImporting', () => {
	beforeEach( () => {
		vi.clearAllMocks();
	} );

	test( 'imports every selected importer in one request', async () => {
		const mutate = vi.fn();

		mockUseImportRunner.mockReturnValue( {
			mutate,
			isPending: false,
			isSuccess: false,
			isError: false,
		} as ReturnType< typeof useImportRunner > );

		render(
			<StepImporting
				step={ 4 }
				setStep={ vi.fn() }
				options={ { importers: [ 'wordpress-old-slugs', 'safe-redirect-manager' ] } }
			/>
		);

		await waitFor( () =>
			expect( mutate ).toHaveBeenCalledWith( {
				sourceType: 'plugin',
				mode: 'import',
				pluginId: [ 'wordpress-old-slugs', 'safe-redirect-manager' ],
				groupId: 1,
				duplicateMode: 'ignore',
			} )
		);
	} );

	test( 'only imports once when the parent re-renders with a new setStep', async () => {
		const mutate = vi.fn();
		const options = { importers: [ 'wordpress-old-slugs' ] };

		mockUseImportRunner.mockReturnValue( {
			mutate,
			isPending: false,
			isSuccess: false,
			isError: false,
		} as ReturnType< typeof useImportRunner > );

		const { rerender } = render( <StepImporting step={ 5 } setStep={ vi.fn() } options={ options } /> );

		await waitFor( () => expect( mutate ).toHaveBeenCalledTimes( 1 ) );

		rerender( <StepImporting step={ 5 } setStep={ vi.fn() } options={ options } /> );
		rerender( <StepImporting step={ 5 } setStep={ vi.fn() } options={ options } /> );

		expect( mutate ).toHaveBeenCalledTimes( 1 );
	} );

	test( 'skips the step if there are no importers', async () => {
		const mutate = vi.fn();
		const setStep = vi.fn();

		mockUseImportRunner.mockReturnValue( {
			mutate,
			isPending: false,
			isSuccess: false,
			isError: false,
		} as ReturnType< typeof useImportRunner > );

		render( <StepImporting step={ 4 } setStep={ setStep } options={ { importers: [] } } /> );

		await waitFor( () => expect( setStep ).toHaveBeenCalledWith( 5 ) );
		expect( mutate ).not.toHaveBeenCalled();
	} );
} );
