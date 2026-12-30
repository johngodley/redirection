import { describe, test } from 'vitest';
import testItem from '../util';
import suite from './capability.json';

describe( 'Capability Redirect Tester', () => {
	test.each( suite )( 'Case %#: %s', ( comment, { source, target } ) => {
		return testItem( source, target );
	} );
} );
