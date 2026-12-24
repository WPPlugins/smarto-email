const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaultConfig,
	entry: {
		index: './src/index.js',
		'editor-blocks/form/index': './src/editor-blocks/form/index.js',
	},
};
