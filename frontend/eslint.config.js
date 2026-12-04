import js from '@eslint/js'
import prettier from 'eslint-config-prettier'
import reactHooks from 'eslint-plugin-react-hooks'
import reactRefresh from 'eslint-plugin-react-refresh'
import { defineConfig, globalIgnores } from 'eslint/config'
import globals from 'globals'
import tseslint from 'typescript-eslint'

const apiRequestImport = {
  group: ['**/shared/api/client'],
  importNames: ['apiRequest'],
  message: 'Only feature API modules call the API client (ADR 0010).',
}

export default defineConfig([
  globalIgnores(['dist', 'playwright-report', 'test-results', 'coverage']),
  {
    files: ['**/*.{ts,tsx}'],
    extends: [
      js.configs.recommended,
      tseslint.configs.strictTypeChecked,
      reactHooks.configs.flat.recommended,
      reactRefresh.configs.vite,
    ],
    languageOptions: {
      ecmaVersion: 2023,
      globals: { ...globals.browser },
      parserOptions: {
        projectService: true,
        tsconfigRootDir: import.meta.dirname,
      },
    },
  },
  {
    // Feature API modules are the only callers of the API client (ADR 0010).
    files: ['src/**/*.{ts,tsx}'],
    ignores: ['src/features/*/api/**', 'src/shared/api/**', 'src/test/**', 'src/mocks/**'],
    rules: {
      'no-restricted-imports': ['error', { patterns: [apiRequestImport] }],
    },
  },
  {
    // Pages, components and layouts reach data through hooks (ADR 0010).
    files: [
      'src/features/*/{pages,components}/**/*.{ts,tsx}',
      'src/pages/**/*.{ts,tsx}',
      'src/app/**/*.{ts,tsx}',
      'src/shared/components/**/*.{ts,tsx}',
    ],
    ignores: ['**/*.test.{ts,tsx}'],
    rules: {
      'no-restricted-imports': [
        'error',
        {
          patterns: [
            apiRequestImport,
            {
              group: ['**/api/*', '!**/shared/api/*'],
              message: 'Pages and components reach feature API modules through hooks (ADR 0010).',
            },
          ],
        },
      ],
    },
  },
  {
    files: ['src/**/*.{ts,tsx}'],
    ignores: ['src/shared/api/client.ts', 'src/test/**', 'src/mocks/**', '**/*.test.{ts,tsx}'],
    rules: {
      'no-restricted-globals': [
        'error',
        {
          name: 'fetch',
          message: 'Use the shared Fetch client in src/shared/api/client.ts (ADR 0003).',
        },
      ],
    },
  },
  {
    files: ['src/app/router.tsx', 'src/test/**', '**/*.test.{ts,tsx}'],
    rules: { 'react-refresh/only-export-components': 'off' },
  },
  {
    files: ['*.config.ts', 'e2e/**/*.ts'],
    languageOptions: { globals: { ...globals.node } },
  },
  prettier,
])
