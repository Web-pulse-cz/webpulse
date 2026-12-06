<script setup lang="ts">
import { StarIcon } from '@heroicons/vue/24/solid';
import { ArrowTopRightOnSquareIcon } from '@heroicons/vue/24/outline';

// Rychlý přístup uživatele, zobrazený v sidebaru jako „Oblíbené“.
defineProps<{
  items: { name: string; link: string; target?: string | null }[];
}>();

const emit = defineEmits<{ navigate: [] }>();
</script>

<template>
  <div v-if="items.some((i) => i.name)" class="flex shrink-0 flex-col">
    <div class="flex items-center justify-between px-0.5 pb-1">
      <span class="label-caps text-slate-500">Oblíbené</span>
      <NuxtLink
        to="/profil/rychly-pristup"
        class="rounded text-xs font-medium text-slate-500 hover:text-primary-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
        @click="emit('navigate')"
      >
        Upravit
      </NuxtLink>
    </div>
    <ul role="list" class="-mx-2 space-y-0.5">
      <li v-for="item in items.filter((i) => i.name)" :key="item.name">
        <NuxtLink
          :to="item.link"
          :target="item.target || undefined"
          class="group flex items-center gap-x-3 rounded-lg px-2.5 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
          @click="emit('navigate')"
        >
          <StarIcon class="size-4 shrink-0 text-amber-400" aria-hidden="true" />
          <span class="truncate">{{ item.name }}</span>
          <template v-if="item.target === '_blank'">
            <ArrowTopRightOnSquareIcon class="ml-auto size-4 text-slate-400" aria-hidden="true" />
            <span class="sr-only">(otevře se v novém okně)</span>
          </template>
        </NuxtLink>
      </li>
    </ul>
  </div>
</template>
