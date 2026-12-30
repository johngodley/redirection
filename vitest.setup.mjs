import { cleanup } from '@testing-library/react';
import { afterEach, beforeEach, expect, vi } from 'vitest';

globalThis.SCRIPT_DEBUG = true;

// Shared mocks. A test that needs the real module can mock it again with `vi.importActual`
vi.mock( 'stores', () => import( './src/__mocks__/stores' ) );

let consoleSpies = [];

// Fail any test that logs an unexpected warning or error
beforeEach( () => {
	consoleSpies = [ 'error', 'warn' ].map( ( method ) => vi.spyOn( console, method ) );
} );

afterEach( () => {
	cleanup();

	for ( const spy of consoleSpies ) {
		expect( spy ).not.toHaveBeenCalled();
		spy.mockRestore();
	}
} );
