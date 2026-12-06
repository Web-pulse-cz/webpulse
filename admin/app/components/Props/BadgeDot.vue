<script setup lang="ts">
import { computed } from 'vue';

// Barevná tečka štítku. Barva je název Tailwind barvy (z BaseFormColorPicker),
// u starších záznamů může být hex.
const props = defineProps<{ color?: string | null }>();

const dotMap: Record<string, string> = {
  red: 'bg-red-500',
  orange: 'bg-orange-500',
  amber: 'bg-amber-500',
  yellow: 'bg-yellow-400',
  lime: 'bg-lime-500',
  green: 'bg-green-500',
  emerald: 'bg-emerald-500',
  teal: 'bg-teal-500',
  cyan: 'bg-cyan-500',
  sky: 'bg-sky-500',
  blue: 'bg-blue-500',
  indigo: 'bg-indigo-500',
  violet: 'bg-violet-500',
  purple: 'bg-purple-500',
  fuchsia: 'bg-fuchsia-500',
  pink: 'bg-pink-500',
  rose: 'bg-rose-500',
  slate: 'bg-slate-400',
  gray: 'bg-gray-400',
  zinc: 'bg-zinc-400',
  stone: 'bg-stone-400',
  neutral: 'bg-neutral-400',
};

// Barevná pole v DB byla dřív ukládána jako hex (starý default #6366f1 z formulářů
// před zavedením BaseFormColorPicker) — pro takovou hodnotu obarvíme tečku inline stylem.
const isHexColor = computed(() => /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(props.color || ''));

const dotClass = computed(() => {
  const normalizedColor = (props.color || '').trim().toLowerCase();
  return dotMap[normalizedColor] || (isHexColor.value ? '' : dotMap.slate);
});

const dotStyle = computed(() => (isHexColor.value ? { backgroundColor: props.color } : {}));
</script>

<template>
  <span :class="['size-2 shrink-0 rounded-full', dotClass]" :style="dotStyle" aria-hidden="true" />
</template>
