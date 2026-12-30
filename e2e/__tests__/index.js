import { describe, test } from 'vitest';
import testItem from '../util';
import suite from './general.json';

describe( 'GeneralRedirect Tester', () => {
	test.each( suite )( 'Case %#: %s', ( comment, { source, target } ) => {
		return testItem( source, target );
	} );
} );
