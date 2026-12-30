import { describe, test } from 'vitest';
import testItem from '../util';
import suite from './http.json';

describe( 'HTTP Redirect Tester', () => {
	test.each( suite )( 'Case %#: %s', ( comment, { source, target } ) => {
		return testItem( source, target );
	} );
} );
