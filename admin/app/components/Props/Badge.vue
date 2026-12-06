<script setup lang="ts">
// Štítek v jednotném vzhledu (utils/badge.ts): šedá pilulka s barevnou tečkou.
defineProps({
  color: {
    type: String,
    required: false,
    default: 'slate',
  },
});
</script>

<template>
  <span :class="BADGE_BASE">
    <span
      :class="[BADGE_DOT_BASE, badgeDotClass(color)]"
      :style="badgeDotStyle(color)"
      aria-hidden="true"
    />
    <slot />
  </span>
</template>
