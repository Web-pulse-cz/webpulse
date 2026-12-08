<script setup lang="ts">
import { computed } from 'vue';

// Rychlé přepnutí stavu rezervace podle toho, co v provozu následuje
// (Potvrdit → Usadit → Odešli). Velikost „lg“ je pro tablet u pultu.
const props = withDefaults(
  defineProps<{
    status: string;
    size?: 'sm' | 'lg';
    busy?: boolean;
  }>(),
  { size: 'sm', busy: false },
);

const emit = defineEmits<{ change: [status: string] }>();

const actions = computed(() => nextReservationActions(props.status));

const variantClass: Record<string, string> = {
  primary: 'bg-primary-600 text-white hover:bg-primary-700',
  success: 'bg-emerald-600 text-white hover:bg-emerald-700',
  secondary: 'bg-white text-slate-700 ring-1 ring-inset ring-slate-300 hover:bg-slate-50',
  danger: 'bg-white text-red-600 ring-1 ring-inset ring-red-200 hover:bg-red-50',
};
</script>

<template>
  <div v-if="actions.length" class="flex flex-wrap items-center gap-2">
    <button
      v-for="action in actions"
      :key="action.status"
      type="button"
      :disabled="busy"
      :class="[
        variantClass[action.variant],
        size === 'lg' ? 'min-h-12 px-5 text-base' : 'px-3 py-1.5 text-xs',
        'rounded-lg font-semibold transition-colors disabled:cursor-wait disabled:opacity-60',
      ]"
      @click.stop="emit('change', action.status)"
    >
      {{ action.label }}
    </button>
  </div>
</template>
