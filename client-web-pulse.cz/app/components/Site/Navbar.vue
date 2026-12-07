<script setup lang="ts">
import { ref } from 'vue';

const LINKS = [
  { label: 'Pro koho', to: '#obory' },
  { label: 'Co web umí', to: '#funkce' },
  { label: 'Ceník', to: '#cenik' },
  { label: 'O mně', to: '#o-mne' },
];

const mobileOpen = ref(false);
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

      <nav
        class="hidden items-center gap-7 text-[15px] font-medium lg:flex"
        aria-label="Hlavní menu"
      >
        <a
          v-for="link in LINKS"
          :key="link.to"
          :href="link.to"
          class="text-brand-ink transition-colors hover:text-brand"
        >
          {{ link.label }}
        </a>
        <a
          href="#kontakt"
          class="rounded-full bg-brand-ink px-5 py-2.5 font-semibold text-white transition-colors hover:bg-brand"
        >
          Chci ukázku zdarma
        </a>
      </nav>

      <button
        type="button"
        class="grid size-11 place-items-center rounded-xl text-brand-ink lg:hidden"
        :aria-label="mobileOpen ? 'Zavřít menu' : 'Otevřít menu'"
        @click="mobileOpen = !mobileOpen"
      >
        <span class="material-symbols-outlined">{{ mobileOpen ? 'close' : 'menu' }}</span>
      </button>
    </div>

    <nav
      v-if="mobileOpen"
      class="flex flex-col gap-1 border-t border-[#E4E1D8] bg-brand-cream px-5 py-4 text-[15px] font-semibold lg:hidden"
    >
      <a
        v-for="link in LINKS"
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
        Chci ukázku zdarma
      </a>
    </nav>
  </header>
</template>
