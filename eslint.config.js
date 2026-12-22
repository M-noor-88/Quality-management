import js from '@eslint/js';
import jsxA11y from 'eslint-plugin-jsx-a11y';
import reactHooks from 'eslint-plugin-react-hooks';
import globals from 'globals';
import tseslint from 'typescript-eslint';
import prettier from 'eslint-config-prettier';

export default tseslint.config(
    {
        ignores: [
            'public/build',
            'vendor',
            'node_modules',
            'storage',
            'bootstrap/ssr',
            'resources/js/ziggy.js',
        ],
    },
    js.configs.recommended,
    ...tseslint.configs.recommended,
    {
        files: ['resources/js/**/*.{ts,tsx}'],
        languageOptions: {
            globals: { ...globals.browser },
        },
        plugins: {
            'react-hooks': reactHooks,
            'jsx-a11y': jsxA11y,
        },
        rules: {
            ...reactHooks.configs.recommended.rules,
            ...jsxA11y.configs.recommended.rules,
            '@typescript-eslint/no-explicit-any': 'error',
            '@typescript-eslint/consistent-type-imports': ['error', { prefer: 'type-imports' }],
            '@typescript-eslint/no-unused-vars': ['error', { argsIgnorePattern: '^_' }],
            // The rule allows `tabIndex` only on `role="tabpanel"` by default. A bounded scroll
            // region must also be focusable, or a keyboard user cannot scroll it at all
            // (WCAG 2.1.1) — so `role="region"` joins the list.
            'jsx-a11y/no-noninteractive-tabindex': [
                'error',
                { tags: [], roles: ['tabpanel', 'region'], allowExpressionValues: true },
            ],
        },
    },
    {
        // Build/test config files run under Node.
        files: ['*.{js,ts}', 'vite.config.ts', 'vitest.config.ts', 'eslint.config.js'],
        languageOptions: {
            globals: { ...globals.node },
        },
    },
    prettier,
);
