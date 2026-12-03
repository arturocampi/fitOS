export default defineNuxtConfig({
  compatibilityDate: '2026-11-08',
  ssr: false,
  devtools: { enabled: false },
  modules: ['@nuxt/ui', '@nuxt/eslint'],
  css: ['~/assets/themes.css', '~/assets/main.css'],
  ui: { safelistColors: ['primary', 'brand', 'lightbrand'] },
  typescript: { strict: true },
  icon: {
    provider: 'none',
    fallbackToApi: false,
    clientBundle: {
      icons: [
        'heroicons:arrow-path-20-solid',
        'heroicons:x-mark-20-solid',
        'heroicons:check-circle-20-solid',
      ],
    },
  },
  colorMode: { preference: 'dark' },
  runtimeConfig: {
    public: {
      apiBase:
        process.env.NUXT_PUBLIC_API_BASE ||
        (process.env.NODE_ENV === 'production' ? '/' : 'http://localhost:8000'),
    },
  },
  app: {
    head: {
      title: 'FitOS · Tu evolución, con perspectiva',
      htmlAttrs: { lang: 'es' },
      link: [{ rel: 'icon', type: 'image/svg+xml', href: '/favicon.svg' }],
      meta: [
        {
          name: 'description',
          content:
            'Registro privado de composición corporal, objetivos e informes.',
        },
      ],
    },
  },
})
