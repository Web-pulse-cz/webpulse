import svgLoader from 'vite-svg-loader';

// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  modules: [
    [
      'nuxt-auth-sanctum',
      {
        baseUrl: process.env.API_URL ?? 'https://api.web-pulse.cz/',
        mode: 'token',
        csrf: {
          cookie: 'XSRF-TOKEN',
          header: 'X-XSRF-TOKEN',
        },
      },
    ],
    '@nuxt/eslint',
    '@nuxt/image',
    '@vee-validate/nuxt',
    '@pinia/nuxt',
    '@nuxtjs/tailwindcss',
    '@nuxtjs/i18n',
    'v-gsap-nuxt',
    'nuxt-toast',
  ],

  plugins: ['~/plugins/formatPrice.client.ts'],
  ssr: false,
  devtools: { enabled: false },

  app: {
    head: {
      charset: 'utf-8',
      viewport: 'width=device-width, initial-scale=1, shrink-to-fit=no',
      title: 'Weby pro restaurace, řemeslníky a salony',
      titleTemplate: '%s | Martin Hanzl',
      htmlAttrs: {
        lang: 'cs',
      },
      link: [
        {
          rel: 'apple-touch-icon',
          sizes: '180x180',
          href: '/apple-touch-icon.png',
        },
        {
          rel: 'icon',
          type: 'image/png',
          sizes: '32x32',
          href: '/favicon-32x32.png',
        },
        {
          rel: 'icon',
          type: 'image/png',
          sizes: '16x16',
          href: '/favicon-16x16.png',
        },
        {
          rel: 'shortcut icon',
          type: 'image/x-icon',
          href: '/favicon.ico',
        },
        {
          rel: 'stylesheet',
          href: 'https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&display=swap',
        },
        {
          rel: 'stylesheet',
          href: 'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200',
        },
      ],
      script: [
        {
          src: 'https://www.googletagmanager.com/gtag/js?id=G-C3CKR3BW8S',
          async: true,
        },
        {
          innerHTML:
            "window.dataLayer = window.dataLayer || [];function gtag(){dataLayer.push(arguments);}gtag('js', new Date());gtag('config', 'G-C3CKR3BW8S');",
        },
      ],
    },
  },

  css: [
    'material-symbols/outlined.css',
    '~/assets/css/style.css',
    '~/assets/css/theme.css',
  ],
  runtimeConfig: {
    public: {
      apiUrl: process.env.API_URL ?? 'https://api.web-pulse.cz',
      appUrl: process.env.APP_URL ?? 'https://api.web-pulse.cz',
      // Active theme for the real (non-/demo) site. Pick one of the demo slugs
      // (lawn | tree | landscaping). After copying /client for a client, set
      // NUXT_PUBLIC_SITE_THEME to the demo they chose and the whole site re-skins.
      siteTheme: process.env.SITE_THEME ?? 'lawn',
      siteHash:
        '190iI67CUn3twXVLhGJrpVPcuW325wksHOBE90epwiXCdVrTc3kmA7zf0GcmbhpVIuZrnVKJKpys6EVMFQTCIkryNfv3JoaRnvyscWe5EHaIcvExKIngXnnuqajL2WHL',
    },
  },

  routeRules: {
    '/api/**': {
      proxy: `${process.env.API_URL ?? 'https://api.web-pulse.cz/'}/api/**`,
    },
    '/content/**': {
      proxy: `${process.env.API_URL ?? 'https://api.web-pulse.cz/'}/content/**`,
    },
  },
  compatibilityDate: '2024-11-01',

  vite: {
    plugins: [svgLoader()],
  },

  eslint: {
    config: {
      stylistic: {
        indent: 'tab',
        semi: true,
      },
    },
  },

  i18n: {
    lazy: true,
    baseUrl: 'https://www.web-pulse.cz',
    defaultLocale: 'cs',
    compilation: {
      strictMessage: false,
    },
    strategy: 'prefix_except_default',
    customRoutes: 'config',
    // Jazyk prohlížeče se použije jen při první návštěvě úvodní stránky „/“.
    // Odkaz přímo na /de, /en… návštěvníka nepřesměruje a ruční volba
    // v přepínači se zapamatuje v cookie.
    detectBrowserLanguage: {
      useCookie: true,
      cookieKey: 'i18n_redirected',
      redirectOn: 'root',
      alwaysRedirect: false,
    },
    locales: [
      {
        code: 'cs',
        language: 'cs-CZ',
        name: 'Čeština',
        file: 'cs.ts',
      },
      {
        code: 'sk',
        language: 'sk-SK',
        name: 'Slovenčina',
        file: 'sk.ts',
      },
      {
        code: 'en',
        language: 'en-GB',
        name: 'English (UK)',
        file: 'en.ts',
      },
      {
        code: 'de',
        language: 'de-DE',
        name: 'Deutsch',
        file: 'de.ts',
      },
      {
        code: 'pl',
        language: 'pl-PL',
        name: 'Polski',
        file: 'pl.ts',
      },
    ],
  },

  image: {
    domains: ['https://api.web-pulse.cz/'],
    alias: {
      content: 'https://api.web-pulse.cz/content',
    },
  },

  vgsap: {
    presets: [],
    breakpoint: 768,
    scroller: '',
    composable: true,
  },
});
