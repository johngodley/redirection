import { describe, test } from 'vitest';
import testItem from '../util';
import suite from './pagetype.json';

describe( 'PageType Redirect Tester', () => {
	test.each( suite )( 'Case %#: %s', ( comment, { source, target } ) => {
		return testItem( source, target );
	} );
} );
