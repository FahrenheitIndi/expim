import tailwindcss from '@tailwindcss/vite'

export default defineNuxtConfig({
  modules: ['shadcn-nuxt'],
  // Внутренней системе SSR не нужен: собираем статику, её раздаёт RoadRunner
  ssr: false,
  css: ['@fontsource-variable/roboto/wght.css', '~/assets/css/tailwind.css'],
  app: { head: { title: 'EXPIM Аналитика', htmlAttrs: { lang: 'ru' } } },
  vite: { plugins: [tailwindcss()] },
  shadcn: { prefix: '', componentDir: '@/components/ui' },
  // Для `npm run dev` вне контейнера
  nitro: { devProxy: { '/api': { target: 'http://localhost:8090/api', changeOrigin: true } } },
  compatibilityDate: '2026-08-20',
})
