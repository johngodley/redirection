import { describe, test } from 'vitest';
import testItem from '../util';
import suite from './ip.json';

describe( 'IP Redirect Tester', () => {
	test.each( suite )( 'Case %#: %s', ( comment, { source, target } ) => {
		return testItem( source, target );
	} );
} );
