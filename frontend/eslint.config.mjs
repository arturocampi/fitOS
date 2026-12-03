import withNuxt from './.nuxt/eslint.config.mjs'
export default withNuxt({ ignores: ['test-results/**', 'playwright-report/**'] }, {
  rules: {
    'vue/multi-word-component-names': 'off',
    'vue/no-multiple-template-root': 'off',
    'vue/max-attributes-per-line': 'off',
    'vue/singleline-html-element-content-newline': 'off',
    'vue/html-self-closing': 'off',
  },
})
