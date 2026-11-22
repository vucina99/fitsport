import pluginVue from 'eslint-plugin-vue';
import { defineConfigWithVueTs, vueTsConfigs } from '@vue/eslint-config-typescript';
import prettier from 'eslint-config-prettier';

export default defineConfigWithVueTs(
    { ignores: ['public/**', 'bootstrap/ssr/**', 'vendor/**', 'node_modules/**', 'playwright-report/**', 'test-results/**'] },
    pluginVue.configs['flat/recommended'],
    vueTsConfigs.recommended,
    {
        rules: {
            // Project rule: Options API only, never <script setup>.
            'vue/component-api-style': ['error', ['options']],
            'vue/multi-word-component-names': 'off',
            'vue/max-attributes-per-line': 'off',
            'vue/singleline-html-element-content-newline': 'off',
            'vue/html-self-closing': 'off',
            'vue/html-indent': ['warn', 4],
            'vue/no-v-html': 'off',
            // Inertia's <Link> is not the HTML <link> element.
            'vue/no-reserved-component-names': ['error', { htmlElementCaseSensitive: true }],
        },
    },
    // Formatting is Prettier's job.
    prettier,
);
