<script setup lang="ts">
import { ChevronRightIcon, HomeIcon } from '@heroicons/vue/24/outline';

defineProps({
  pages: {
    type: Array,
    required: true,
    default: [] as [],
  },
});
</script>

<template>
  <nav
    class="scrollbar-hide flex min-w-0 overflow-x-auto sm:overflow-visible"
    aria-label="Drobečková navigace"
  >
    <ol role="list" class="flex min-w-0 items-center space-x-2">
      <li class="shrink-0">
        <div class="flex items-center">
          <NuxtLink
            to="/"
            class="rounded text-slate-500 transition-colors duration-200 hover:text-primary-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
          >
            <HomeIcon class="size-4 shrink-0" aria-hidden="true" />
            <span class="sr-only">Domů</span>
          </NuxtLink>
        </div>
      </li>

      <li v-for="(page, index) in pages" :key="index" class="min-w-0 shrink-0 sm:shrink">
        <div class="flex min-w-0 items-center">
          <ChevronRightIcon class="size-4 shrink-0 text-slate-300" aria-hidden="true" />

          <NuxtLink
            :to="page.link"
            :title="page.name"
            :class="[
              page.current
                ? 'pointer-events-none font-medium text-slate-900'
                : 'text-slate-500 hover:text-primary-600',
              'ml-2 block max-w-[12rem] truncate rounded text-[13px] transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 sm:max-w-[16rem]',
            ]"
            :aria-current="page.current ? 'page' : undefined"
          >
            {{ page.name }}
          </NuxtLink>
        </div>
      </li>
    </ol>
  </nav>
</template>
