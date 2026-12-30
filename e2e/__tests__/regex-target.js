import { describe, test } from 'vitest';
import testItem from '../util';
import suite from './regex-target.json';

describe( 'Regex Target Redirect Tester', () => {
	test.each( suite )( 'Case %#: %s', ( comment, { source, target } ) => {
		return testItem( source, target );
	} );
} );
