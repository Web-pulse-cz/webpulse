<script setup lang="ts">
import { computed } from 'vue';
import { ComputerDesktopIcon, MoonIcon, SunIcon } from '@heroicons/vue/20/solid';
import type { ThemeMode } from '~/composables/useThemeMode';

// Přepínač vzhledu: Světlý / Tmavý / Podle systému. Ve sbaleném sidebaru jedno
// tlačítko, které volby střídá.
withDefaults(defineProps<{ collapsed?: boolean }>(), { collapsed: false });

const { mode, setMode } = useThemeMode();

const options: { value: ThemeMode; label: string; icon: typeof SunIcon }[] = [
  { value: 'light', label: 'Světlý', icon: SunIcon },
  { value: 'dark', label: 'Tmavý', icon: MoonIcon },
  { value: 'system', label: 'Systém', icon: ComputerDesktopIcon },
];

const current = computed(() => options.find((o) => o.value === mode.value) ?? options[0]!);

function cycle() {
  const index = options.findIndex((o) => o.value === mode.value);
  setMode(options[(index + 1) % options.length]!.value);
}
</script>

<template>
  <button
    v-if="collapsed"
    type="button"
    class="flex size-9 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
    :title="`Vzhled: ${current.label} (kliknutím přepnout)`"
    @click="cycle"
  >
    <component :is="current.icon" class="size-5" aria-hidden="true" />
    <span class="sr-only">Vzhled: {{ current.label }}, přepnout</span>
  </button>

  <div
    v-else
    role="radiogroup"
    aria-label="Vzhled"
    class="grid grid-cols-3 gap-1 rounded-lg bg-slate-100 p-1"
  >
    <button
      v-for="option in options"
      :key="option.value"
      type="button"
      role="radio"
      :aria-checked="mode === option.value"
      :class="[
        mode === option.value
          ? 'bg-white text-slate-900 shadow-sm ring-1 ring-slate-200'
          : 'text-slate-500 hover:text-slate-900',
        'flex h-7 items-center justify-center gap-1.5 rounded-md text-xs font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500',
      ]"
      @click="setMode(option.value)"
    >
      <component :is="option.icon" class="size-3.5 shrink-0" aria-hidden="true" />
      {{ option.label }}
    </button>
  </div>
</template>
