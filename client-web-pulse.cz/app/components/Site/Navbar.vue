<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const copy = useSiteCopy();
const { locale, locales } = useI18n();
const switchLocalePath = useSwitchLocalePath();

const mobileOpen = ref(false);
const langOpen = ref(false);
const langRoot = ref<HTMLElement | null>(null);

// Krátké označení jazyka v přepínači
const SHORT: Record<string, string> = { cs: 'CZ', sk: 'SK', en: 'EN', de: 'DE', pl: 'PL' };

const languages = computed(() =>
  (locales.value as { code: string; name?: string }[]).map((l) => ({
    code: l.code,
    name: l.name ?? l.code,
    short: SHORT[l.code] ?? l.code.toUpperCase(),
    to: switchLocalePath(l.code as never),
  })),
);
const current = computed(() => languages.value.find((l) => l.code === locale.value));

function onDocClick(e: MouseEvent) {
  if (langRoot.value && !langRoot.value.contains(e.target as Node)) langOpen.value = false;
}
function onKey(e: KeyboardEvent) {
  if (e.key === 'Escape') langOpen.value = false;
}
onMounted(() => {
  document.addEventListener('click', onDocClick);
  document.addEventListener('keydown', onKey);
});
onBeforeUnmount(() => {
  document.removeEventListener('click', onDocClick);
  document.removeEventListener('keydown', onKey);
});
</script>

<template>
  <header class="sticky top-0 z-50 border-b border-[#E4E1D8] bg-brand-cream/90 backdrop-blur-xl">
    <div class="container-x flex h-[72px] items-center justify-between gap-6">
      <a href="#uvod" class="flex items-center gap-2.5 text-lg font-bold text-brand-ink">
        <span class="grid size-9 place-items-center rounded-[10px] bg-brand-ink">
          <svg
            class="size-5"
            viewBox="0 0 24 24"
            fill="none"
            stroke="#fff"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <path d="M3 12h4l3-7 4 14 3-7h4" />
          </svg>
        </span>
        <span class="font-heading">Web Pulse</span>
      </a>

      <div class="flex items-center gap-2 lg:gap-7">
        <nav
          class="hidden items-center gap-7 text-[15px] font-medium lg:flex"
          :aria-label="copy.nav.mainMenu"
        >
          <a
            v-for="link in copy.nav.links"
            :key="link.to"
            :href="link.to"
            class="text-brand-ink transition-colors hover:text-brand"
          >
            {{ link.label }}
          </a>
        </nav>

        <!-- Přepínač jazyků -->
        <div ref="langRoot" class="relative">
          <button
            type="button"
            class="flex h-11 items-center gap-1.5 rounded-full px-3 text-sm font-semibold text-brand-ink transition-colors hover:bg-white"
            :aria-label="`${copy.nav.language}: ${current?.name}`"
            :aria-expanded="langOpen"
            aria-haspopup="true"
            @click="langOpen = !langOpen"
          >
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">language</span>
            {{ current?.short }}
            <span
              class="material-symbols-outlined text-[18px] transition-transform"
              :class="langOpen ? 'rotate-180' : ''"
              aria-hidden="true"
              >expand_more</span
            >
          </button>
          <ul
            v-if="langOpen"
            class="absolute right-0 top-full z-10 mt-2 w-48 overflow-hidden rounded-2xl border border-[#E4E1D8] bg-white py-1.5 shadow-[0_16px_40px_rgb(18_21_28/0.12)]"
          >
            <li v-for="lang in languages" :key="lang.code">
              <NuxtLink
                :to="lang.to"
                :hreflang="lang.code"
                :lang="lang.code"
                :aria-current="lang.code === locale ? 'true' : undefined"
                class="flex items-center justify-between gap-3 px-4 py-2.5 text-[15px] transition-colors hover:bg-brand-cream"
                :class="lang.code === locale ? 'font-semibold text-brand' : 'text-brand-ink'"
                @click="langOpen = false"
              >
                {{ lang.name }}
                <span class="text-xs font-semibold text-brand-muted">{{ lang.short }}</span>
              </NuxtLink>
            </li>
          </ul>
        </div>

        <a
          href="#kontakt"
          class="hidden rounded-full bg-brand-ink px-5 py-2.5 text-[15px] font-semibold text-white transition-colors hover:bg-brand lg:inline-block"
        >
          {{ copy.nav.cta }}
        </a>

        <button
          type="button"
          class="grid size-11 place-items-center rounded-xl text-brand-ink lg:hidden"
          :aria-label="mobileOpen ? copy.nav.closeMenu : copy.nav.openMenu"
          @click="mobileOpen = !mobileOpen"
        >
          <span class="material-symbols-outlined">{{ mobileOpen ? 'close' : 'menu' }}</span>
        </button>
      </div>
    </div>

    <nav
      v-if="mobileOpen"
      class="flex flex-col gap-1 border-t border-[#E4E1D8] bg-brand-cream px-5 py-4 text-[15px] font-semibold lg:hidden"
      :aria-label="copy.nav.mainMenu"
    >
      <a
        v-for="link in copy.nav.links"
        :key="link.to"
        :href="link.to"
        class="rounded-xl px-3 py-2.5 text-brand-ink transition-colors hover:bg-white"
        @click="mobileOpen = false"
      >
        {{ link.label }}
      </a>
      <a
        href="#kontakt"
        class="mt-2 rounded-full bg-brand-ink px-5 py-3 text-center font-semibold text-white"
        @click="mobileOpen = false"
      >
        {{ copy.nav.cta }}
      </a>
    </nav>
  </header>
</template>
