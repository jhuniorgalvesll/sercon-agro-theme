import globals from 'globals';

export default [
	{
		files: [ 'assets/js/**/*.js' ],
		ignores: [ 'assets/js/**/*.min.js' ],
		languageOptions: {
			ecmaVersion: 2017,
			sourceType: 'script',
			globals: { ...globals.browser },
		},
		rules: {
			'no-unused-vars': 'error',
			'no-undef': 'error',
			'no-eval': 'error',
			'no-implied-eval': 'error',
			'no-new-func': 'error',
			eqeqeq: 'error',
			strict: [ 'error', 'function' ],
		},
	},
];
