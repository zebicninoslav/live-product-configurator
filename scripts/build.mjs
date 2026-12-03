/**
 * Build the configurator app with esbuild.
 * JSX → wp.element, @wordpress/* → wp.* globals, plus a .asset.php file with
 * the script dependencies (same contract as @wordpress/scripts).
 *
 * npm run build   |   npm run start (watch)
 */
import * as esbuild from 'esbuild';
import { writeFileSync, mkdirSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join( dirname( fileURLToPath( import.meta.url ) ), '..' );
const watch = process.argv.includes( '--watch' );
const toCamel = ( s ) => s.replace( /-([a-z])/g, ( _, c ) => c.toUpperCase() );
const deps = new Set( [ 'wp-element' ] );

const wpGlobals = {
	name: 'wp-globals',
	setup( build ) {
		build.onResolve( { filter: /^@wordpress\// }, ( args ) => ( { path: args.path, namespace: 'wp-global' } ) );
		build.onLoad( { filter: /.*/, namespace: 'wp-global' }, ( args ) => {
			const pkg = args.path.replace( '@wordpress/', '' );
			deps.add( 'wp-' + pkg );
			return { contents: `module.exports = window.wp.${ toCamel( pkg ) };`, loader: 'js' };
		} );
	},
	};

const writeAsset = () => {
	const list = [ ...deps ].sort().map( ( d ) => `'${ d }'` ).join( ', ' );
	writeFileSync( join( root, 'build/configurator.asset.php' ), `<?php return array( 'dependencies' => array( ${ list } ), 'version' => '${ Date.now().toString( 36 ) }' );\n` );
};

mkdirSync( join( root, 'build' ), { recursive: true } );
const options = {
	entryPoints: [ join( root, 'src/index.js' ) ],
	outfile: join( root, 'build/configurator.js' ),
	bundle: true,
	format: 'iife',
	target: 'es2020',
	minify: ! watch,
	jsx: 'transform',
	jsxFactory: 'window.wp.element.createElement',
	jsxFragment: 'window.wp.element.Fragment',
	loader: { '.js': 'jsx' },
	plugins: [ wpGlobals ],
	logLevel: 'info',
};

if ( watch ) {
	const ctx = await esbuild.context( { ...options, plugins: [ wpGlobals, { name: 'asset', setup: ( b ) => b.onEnd( writeAsset ) } ] } );
	await ctx.watch();
} else {
	await esbuild.build( options );
	writeAsset();
}
