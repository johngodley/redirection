import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vitest/config';

const src = ( path ) => fileURLToPath( new URL( `./src/${ path }`, import.meta.url ) );

export default defineConfig( {
	resolve: {
		alias: [
			{
				find: /^@wp-plugin-lib\/api-fetch\/api-method$/,
				replacement: src( '__mocks__/@wp-plugin-lib/api-method.ts' ),
			},
			{ find: /^@wp-plugin-lib\/api-fetch$/, replacement: src( '__mocks__/@wp-plugin-lib/api-fetch.ts' ) },
			{ find: /^@wp-plugin-lib(?=\/|$)/, replacement: src( 'wp-plugin-lib' ) },
			{ find: /^@wp-plugin-components(?=\/|$)/, replacement: src( 'wp-plugin-components' ) },
			{ find: /^(lib|component|state|page|stores|types)(?=\/|$)/, replacement: src( '$1' ) },
		],
	},
	test: {
		environment: 'jsdom',
		environmentOptions: { jsdom: { url: 'http://localhost' } },
		setupFiles: [ './vitest.setup.mjs' ],
		projects: [
			{
				extends: true,
				test: {
					name: 'plugin',
					include: [ 'src/**/*.test.{js,ts,tsx}' ],
					exclude: [ 'src/wp-plugin-*/**' ],
				},
			},
			{
				extends: true,
				test: {
					name: 'submodules',
					include: [ 'src/wp-plugin-*/**/*.test.{js,ts,tsx}' ],
					globals: true,
					setupFiles: [ './vitest.submodules.mjs' ],
				},
			},
		],
	},
} );
