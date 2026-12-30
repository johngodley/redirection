import { describe, test } from 'vitest';
import testItem from '../util';
import suite from './url.json';

describe( 'URL Redirect Tester', () => {
	test.each( suite )( 'Case %#: %s', ( comment, { source, target } ) => {
		return testItem( source, target );
	} );
} );
