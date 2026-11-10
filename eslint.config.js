import compat from 'eslint-plugin-compat';
import globals from 'globals';

export default [
    {
        files: ['resources/js/**/*.js'],
        languageOptions: { ecmaVersion: 2020, sourceType: 'module', globals: { ...globals.browser } },
        plugins: { compat },
        rules: { 'compat/compat': 'error', 'no-alert': 'error' },
    },
];
