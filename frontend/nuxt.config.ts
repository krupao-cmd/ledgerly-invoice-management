import tailwindcss from '@tailwindcss/vite'

export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  devtools: { enabled: false },
  app: {
    head: {
      htmlAttrs: { lang: 'uk' },
      meta: [{ name: 'theme-color', content: '#203d2f' }],
    },
  },
  css: ['~/assets/css/main.css'],
  runtimeConfig: {
    apiBase: 'http://localhost:8080/api',
    public: {
      apiBase: 'http://localhost:8080/api',
    },
  },
  typescript: {
    typeCheck: true,
  },
  vite: {
    plugins: [tailwindcss()],
  },
})
