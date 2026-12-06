<script setup lang="ts">
defineProps({
  items: {
    type: Object,
    required: true,
  },
  activities: {
    type: Object,
    required: false,
    default: () => ({}),
  },
});
</script>

<template>
  <StatisticsActivityHeatmap
    title="Byznys po dnech"
    description="Kolikrát jste v daném dni udělal každou aktivitu. Čím sytější barva, tím víc."
    :series="items.business?.series ?? []"
    :axis="items.business?.axis ?? []"
  />
</template>
