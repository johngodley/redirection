import { cleanup } from '@testing-library/react';
import { afterEach, beforeEach, expect, vi } from 'vitest';

globalThis.SCRIPT_DEBUG = true;
// Without test globals React Testing Library does not set this, and React stays quiet about updates outside `act`
globalThis.IS_REACT_ACT_ENVIRONMENT = true;

// Shared mocks. A test that needs the real module can mock it again with `vi.importActual`
vi.mock( 'stores', () => import( './src/__mocks__/stores' ) );

let consoleSpies = [];

// Fail any test that logs to the console unexpectedly
beforeEach( () => {
	consoleSpies = [ 'error', 'warn', 'info', 'log' ].map( ( method ) => vi.spyOn( console, method ) );
} );

afterEach( () => {
	cleanup();

	for ( const spy of consoleSpies ) {
		expect( spy ).not.toHaveBeenCalled();
		spy.mockRestore();
	}
} );
