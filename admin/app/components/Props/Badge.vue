<script setup lang="ts">
// Neutrální štítek s barevnou tečkou – v tabulkách s mnoha štítky působí klidněji.
defineProps({
  color: {
    type: String,
    required: false,
    default: 'slate',
  },
});
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700"
  >
    <PropsBadgeDot :color="color" />
    <slot />
  </span>
</template>
