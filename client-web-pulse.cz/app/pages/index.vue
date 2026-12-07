<script setup lang="ts">
import { useHead } from '#app';
import { useScrollReveal } from '~/../app/composables/useScrollReveal';

definePageMeta({ layout: false });

const title = 'Weby pro restaurace, řemeslníky a salony';
const description =
  'Weby pro malé podniky v Praze. Rezervace, denní menu, objednávky i poptávky na jednom místě — měníte je z mobilu, zbytek běží sám. Bez provizí a bez agentury.';

useHead({
  title,
  meta: [
    { name: 'description', content: description },
    { property: 'og:title', content: `Web Pulse — ${title}` },
    { property: 'og:description', content: description },
    { property: 'og:type', content: 'website' },
    { property: 'og:url', content: 'https://web-pulse.cz' },
    { property: 'og:image', content: 'https://web-pulse.cz/images/og.png' },
    { name: 'twitter:card', content: 'summary_large_image' },
    { name: 'twitter:title', content: `Web Pulse — ${title}` },
    { name: 'twitter:description', content: description },
    { name: 'twitter:image', content: 'https://web-pulse.cz/images/og.png' },
  ],
});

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
