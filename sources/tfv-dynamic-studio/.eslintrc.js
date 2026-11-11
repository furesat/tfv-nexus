module.exports = {
	root: true,
	extends: [ 'plugin:@wordpress/eslint-plugin/recommended' ],
	rules: {
		// @wordpress/* packages are provided by WordPress at runtime (webpack externals).
		'import/no-unresolved': [ 'error', { ignore: [ '^@wordpress/' ] } ],
		'import/no-extraneous-dependencies': 'off',
	},
};
