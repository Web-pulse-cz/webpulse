<script setup lang="ts">
// Štítek v jednotném vzhledu (utils/badge.ts).
defineProps({
  color: {
    type: String,
    required: false,
    default: 'slate',
  },
});
</script>

<template>
  <span :class="badgeClass(color)" :style="badgeStyle(color)">
    <slot />
  </span>
</template>
