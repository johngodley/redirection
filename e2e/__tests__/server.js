import { describe, test } from 'vitest';
import testItem from '../util';
import suite from './server.json';

describe( 'Server Redirect Tester', () => {
	test.each( suite )( 'Case %#: %s', ( comment, { source, target } ) => {
		return testItem( source, target );
	} );
} );
