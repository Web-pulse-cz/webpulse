<script setup lang="ts">
import { computed } from 'vue';
import { useHead } from '#app';
import { useScrollReveal } from '~/../app/composables/useScrollReveal';

definePageMeta({ layout: false });

const copy = useSiteCopy();
const { locale } = useI18n();
// lang na <html>, hreflang alternativy a kanonická URL pro každý jazyk
const i18nHead = useLocaleHead({ seo: true });
const pageUrl = computed(() =>
  locale.value === 'cs' ? 'https://www.web-pulse.cz' : `https://www.web-pulse.cz/${locale.value}`,
);

useHead(() => ({
  title: copy.value.meta.title,
  htmlAttrs: { lang: i18nHead.value.htmlAttrs?.lang },
  link: [...(i18nHead.value.link ?? [])],
  meta: [
    ...(i18nHead.value.meta ?? []),
    { name: 'description', content: copy.value.meta.description },
    { property: 'og:title', content: `Web Pulse — ${copy.value.meta.title}` },
    { property: 'og:description', content: copy.value.meta.description },
    { property: 'og:type', content: 'website' },
    { property: 'og:url', content: pageUrl.value },
    { property: 'og:locale', content: copy.value.meta.ogLocale },
    { property: 'og:image', content: 'https://web-pulse.cz/images/og.png' },
    { name: 'twitter:card', content: 'summary_large_image' },
    { name: 'twitter:title', content: `Web Pulse — ${copy.value.meta.title}` },
    { name: 'twitter:description', content: copy.value.meta.description },
    { name: 'twitter:image', content: 'https://web-pulse.cz/images/og.png' },
  ],
}));

useScrollReveal();
</script>

<template>
  <div class="demo-root scroll-smooth" data-demo="pulse">
    <SiteNavbar />
    <main>
      <SiteHero />
      <SiteServices />
      <SiteFeatures />
      <SiteCms />
      <SiteProcess />
      <SitePricing />
      <SiteAbout />
      <SiteContact />
    </main>
    <SiteFooter />
  </div>
</template>
