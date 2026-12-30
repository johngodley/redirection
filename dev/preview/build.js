/**
 * Generate the WordPress.org plugin preview blueprint. Blueprints are JSON, so the seed PHP is embedded as a string.
 */
const fs = require( 'fs' );
const path = require( 'path' );

const output = path.resolve( __dirname, '../../.wordpress-org/blueprints/blueprint.json' );

const blueprint = {
	$schema: 'https://playground.wordpress.net/blueprint-schema.json',
	landingPage: '/wp-admin/tools.php?page=redirection.php',
	preferredVersions: {
		php: '8.3',
		wp: 'latest',
	},
	steps: [
		{
			step: 'login',
		},
		{
			step: 'installPlugin',
			pluginData: {
				resource: 'wordpress.org/plugins',
				slug: 'redirection',
			},
			options: {
				activate: true,
			},
		},
		{
			step: 'runPHP',
			code: fs.readFileSync( path.join( __dirname, 'seed.php' ), 'utf8' ),
		},
	],
};

fs.mkdirSync( path.dirname( output ), { recursive: true } );
fs.writeFileSync( output, JSON.stringify( blueprint, null, '\t' ) + '\n' );
