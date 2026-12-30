import queryPlugin from '@tanstack/eslint-plugin-query';
import wpPlugin from '@wordpress/eslint-plugin';

export default [
	{ ignores: [ 'build/**', 'release/**', 'svn/**', 'vendor/**' ] },
	{ files: [ '**/*.{js,jsx,mjs,cjs,ts,tsx}' ] },
	...wpPlugin.configs.recommended,
	...queryPlugin.configs[ 'flat/recommended' ],
	...wpPlugin.configs[ 'test-unit' ].map( ( config ) => ( {
		...config,
		files: [ 'src/**/*.test.{js,ts,tsx}', 'e2e/**/*.js' ],
	} ) ),
	{
		// The wp-plugin-* submodules are shared with other projects, so follow their existing conventions
		files: [ 'src/wp-plugin-*/**' ],
		languageOptions: {
			globals: { describe: 'readonly', expect: 'readonly', it: 'readonly', jest: 'readonly', test: 'readonly' },
		},
	},
	{
		files: [ 'src/wp-plugin-*/**/*.{ts,tsx}' ],
		rules: {
			'@typescript-eslint/no-unused-vars': [ 'error', { caughtErrors: 'none', ignoreRestSiblings: true } ],
		},
	},
	{
		// Keep disable comments for rules that are off here, as they apply in the submodules' other projects
		linterOptions: { reportUnusedDisableDirectives: 'off' },
	},
	{
		files: [ 'e2e/**/*.js' ],
		rules: {
			// `testItem` makes the assertions
			'vitest/expect-expect': [ 'error', { assertFunctionNames: [ 'expect', 'testItem' ] } ],
		},
	},
	{
		rules: {
			// Changing existing translatable strings to satisfy these would discard their translations
			'@wordpress/i18n-no-concatenation': 'off',
			'@wordpress/i18n-plural-placeholder': 'off',

			'react-hooks/rules-of-hooks': 'error',
			'react-hooks/exhaustive-deps': 'warn',
			camelcase: 'off',
			'no-alert': 'off',
		},
		settings: {
			'import/resolver': {
				typescript: {
					alwaysTryTypes: true,
					project: './tsconfig.json',
				},
			},
		},
	},
];
