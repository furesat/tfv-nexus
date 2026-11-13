/**
 * Extends the default @wordpress/scripts config with two extra entry points
 * that are not blocks: the shared base stylesheet and the editor extensions.
 */
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );
const path = require( 'path' );

const configs = Array.isArray( defaultConfig )
	? defaultConfig
	: [ defaultConfig ];
const [ scriptConfig, moduleConfig, ...rest ] = configs;

const blockEntries =
	typeof scriptConfig.entry === 'function'
		? scriptConfig.entry()
		: scriptConfig.entry;

module.exports = [
	{
		...scriptConfig,
		entry: {
			...blockEntries,
			'base/index': path.resolve( __dirname, 'src/base/index.js' ),
			'editor/index': path.resolve( __dirname, 'src/editor/index.js' ),
		},
	},
	// Interactivity API script modules, enqueued on demand by render.php files.
	...( moduleConfig
		? [
				{
					...moduleConfig,
					entry: {
						...( typeof moduleConfig.entry === 'function'
							? moduleConfig.entry()
							: moduleConfig.entry ),
						'modules/slider': path.resolve(
							__dirname,
							'src/modules/slider.js'
						),
						'modules/gallery': path.resolve(
							__dirname,
							'src/modules/gallery.js'
						),
						'modules/inquiry': path.resolve(
							__dirname,
							'src/modules/inquiry.js'
						),
					},
				},
		  ]
		: [] ),
	...rest,
];
