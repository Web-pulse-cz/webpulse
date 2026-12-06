<script setup lang="ts">
import { MagnifyingGlassIcon, XMarkIcon } from '@heroicons/vue/24/outline';

// Hledací pole nad seznamem. Hodnotu drží layout (provide 'searchString'),
// stránky ji sledují a promítají do dotazu na API.
withDefaults(
  defineProps<{
    id?: string;
    label?: string;
    placeholder?: string;
  }>(),
  { id: 'list-search', label: 'Hledat v seznamu', placeholder: 'Hledat v seznamu…' },
);

const model = defineModel<string | null | undefined>({ default: '' });
</script>

<template>
  <div class="relative w-full sm:max-w-xs">
    <label :for="id" class="sr-only">{{ label }}</label>
    <MagnifyingGlassIcon
      class="pointer-events-none absolute inset-y-0 left-3 h-full w-4 text-slate-500"
      aria-hidden="true"
    />
    <input
      :id="id"
      v-model="model"
      type="search"
      name="search"
      autocomplete="off"
      :placeholder="placeholder"
      class="block h-9 w-full rounded-lg border-0 bg-white py-2 pl-9 pr-8 text-sm text-slate-900 ring-1 ring-inset ring-slate-300 transition-colors placeholder:text-slate-500 hover:ring-slate-400 focus:outline-none focus:ring-2 focus:ring-primary-500 [&::-webkit-search-cancel-button]:hidden"
      @keydown.esc="model = ''"
    />
    <button
      v-if="model"
      type="button"
      class="absolute inset-y-0 right-1.5 my-auto flex size-6 items-center justify-center rounded-md text-slate-500 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
      @click="model = ''"
    >
      <span class="sr-only">Vymazat hledání</span>
      <XMarkIcon class="size-4" aria-hidden="true" />
    </button>
  </div>
</template>
